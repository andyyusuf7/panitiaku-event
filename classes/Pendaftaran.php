<?php
/**
 * Kelas Pendaftaran
 * Mengatur satu periode pendaftaran untuk seluruh divisi serta validasi formulir umum.
 * Alur status: belum -> dibuka -> ditutup -> disahkan -> diumumkan
 */
class Pendaftaran
{
    public const KATEGORI_UMUM = ['Umum', 'Mahasiswa', 'Pelajar', 'Komunitas', 'Pekerja/Profesional'];

    public static function ambil(): array
    {
        return Database::pdo()->query('SELECT * FROM pendaftaran WHERE id = 1')->fetch();
    }

    public static function status(): string
    {
        return self::ambil()['status'];
    }

    public static function jumlah_pending(): int
    {
        return (int)Database::pdo()->query("SELECT COUNT(*) FROM calon_panitia WHERE hasil = 'pending'")->fetchColumn();
    }

    /** Mengambil daftar pengumuman diterima & ditolak setelah status 'diumumkan'. */
    public static function daftar_pengumuman(?int $divisiId = null, ?string $hasil = null): array
    {
        $sql = "SELECT c.id, u.nama, c.no_identitas, c.kategori_pendaftar, c.instansi_asal,
                       c.domisili, d.nama_divisi, c.pilihan_divisi_id, c.hasil, c.catatan_seleksi
                FROM calon_panitia c
                JOIN users u ON u.id = c.user_id
                JOIN divisi d ON d.id = c.pilihan_divisi_id
                WHERE c.hasil IN ('diterima', 'ditolak')";
        $par = [];
        if ($divisiId !== null) {
            $sql .= ' AND c.pilihan_divisi_id = ?';
            $par[] = $divisiId;
        }
        if ($hasil !== null && in_array($hasil, ['diterima', 'ditolak'], true)) {
            $sql .= ' AND c.hasil = ?';
            $par[] = $hasil;
        }
        $sql .= " ORDER BY (c.hasil = 'diterima') DESC, d.nama_divisi, u.nama";
        $s = Database::pdo()->prepare($sql);
        $s->execute($par);
        return $s->fetchAll();
    }

    public function buka(): bool  { return $this->ubah('dibuka', ['belum']); }
    public function tutup(): bool { return $this->ubah('ditutup', ['dibuka']); }

    /** Gerbang persetujuan Admin: hanya berhasil jika semua calon sudah diseleksi koor. */
    public function sahkan(): bool
    {
        if (self::status() !== 'ditutup' || self::jumlah_pending() > 0) {
            return false;
        }
        return $this->ubah('disahkan', ['ditutup']);
    }

    /** Mempublikasikan pengumuman setelah status disahkan. */
    public function publikasi_hasil(): bool
    {
        if (self::status() !== 'disahkan') {
            return false;
        }
        $pdo = Database::pdo();
        $pdo->beginTransaction();
        try {
            // Semua calon diterima langsung menjadi panitia, tanpa menunggu mereka membuka halaman hasil.
            $baris = $pdo->query(
                "SELECT c.user_id, c.pilihan_divisi_id, c.no_identitas
                 FROM calon_panitia c JOIN users u ON u.id = c.user_id
                 WHERE c.hasil = 'diterima' AND u.role = 'calon'"
            )->fetchAll();
            $ubahRole = $pdo->prepare("UPDATE users SET role = 'panitia' WHERE id = ? AND role = 'calon'");
            foreach ($baris as $r) {
                $ubahRole->execute([(int)$r['user_id']]);
                Divisi::tambah_anggota((int)$r['pilihan_divisi_id'], (int)$r['user_id'], $r['no_identitas']);
            }
            $pdo->exec("UPDATE pendaftaran SET status = 'diumumkan', tgl_pengumuman = CURDATE() WHERE id = 1 AND status = 'disahkan'");
            $pdo->commit();
        } catch (Throwable $e) {
            $pdo->rollBack();
            error_log('Publikasi gagal: ' . $e->getMessage());
            return false;
        }
        Audit::catat('pendaftaran', 'Hasil seleksi dipublikasikan; ' . count($baris) . ' calon diterima otomatis menjadi panitia');
        return true;
    }

    /** Memulai periode baru: calon yang belum jadi panitia kembali 'pending'; panitia tetap. */
    public function mulai_ulang(): bool
    {
        if (self::status() === 'belum') {
            return false;
        }
        $pdo = Database::pdo();
        $pdo->beginTransaction();
        try {
            $pdo->exec("UPDATE calon_panitia c JOIN users u ON u.id = c.user_id SET c.hasil = 'pending', c.catatan_seleksi = NULL WHERE u.role = 'calon'");
            $pdo->exec("UPDATE pendaftaran SET status = 'belum', tgl_pengumuman = NULL WHERE id = 1");
            $pdo->commit();
            Audit::catat('pendaftaran', 'Memulai periode baru: calon kembali berstatus pending');
            return true;
        } catch (Throwable $e) {
            $pdo->rollBack();
            return false;
        }
    }

    /** Validasi kelengkapan dan format data formulir konsep umum. */
    public function validasi_data(array $d): array
    {
        $err = [];
        $noid     = trim($d['no_identitas'] ?? '');
        $hp       = trim($d['no_hp'] ?? '');
        $kategori = trim($d['kategori_pendaftar'] ?? '');
        $instansi = trim($d['instansi_asal'] ?? '');
        $domisili = trim($d['domisili'] ?? '');
        $tahun    = trim($d['tahun_lahir'] ?? '');
        $motivasi = trim($d['motivasi'] ?? '');
        $divisi   = (int)($d['pilihan_divisi'] ?? 0);

        if (!preg_match('/^[A-Za-z0-9-]{6,25}$/', $noid)) {
            $err[] = 'No. Identitas (NIK/NIM/NIS) harus 6 sampai 25 karakter huruf/angka.';
        }
        if (!preg_match('/^[0-9+]{9,15}$/', $hp)) {
            $err[] = 'No. HP/WhatsApp harus 9 sampai 15 digit angka.';
        }
        if (!in_array($kategori, self::KATEGORI_UMUM, true)) {
            $err[] = 'Kategori pendaftar tidak valid.';
        }
        if ($instansi === '' || mb_strlen($instansi) > 120) {
            $err[] = 'Instansi / Asal wajib diisi (maksimal 120 karakter).';
        }
        if ($domisili === '' || mb_strlen($domisili) > 100) {
            $err[] = 'Domisili (Kota/Kabupaten) wajib diisi (maksimal 100 karakter).';
        }
        $maxTahun = (int)date('Y') - 13;
        if (!ctype_digit($tahun) || (int)$tahun < 1960 || (int)$tahun > $maxTahun) {
            $err[] = 'Tahun lahir harus valid (1960 sampai ' . $maxTahun . ').';
        }
        if (mb_strlen($motivasi) < 15 || mb_strlen($motivasi) > 1000) {
            $err[] = 'Motivasi & pengalaman singkat wajib diisi (15 sampai 1000 karakter).';
        }
        if (!Divisi::cari($divisi)) {
            $err[] = 'Pilihan divisi tidak valid.';
        }
        return $err;
    }

    private function ubah(string $baru, array $dari): bool
    {
        if (!in_array(self::status(), $dari, true)) {
            return false;
        }
        Database::pdo()->prepare('UPDATE pendaftaran SET status = ? WHERE id = 1')->execute([$baru]);
        Audit::catat('pendaftaran', 'Tahap pendaftaran menjadi "' . label_status($baru) . '"');
        return true;
    }
}
