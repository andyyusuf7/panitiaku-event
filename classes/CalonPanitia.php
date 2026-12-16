<?php
/**
 * Kelas CalonPanitia (mewarisi User).
 * Mengelola pengisian formulir pendaftaran umum, pengecekan hasil, dan transisi menjadi Panitia.
 */
class CalonPanitia extends User
{
    public function profil(): ?array
    {
        return self::profil_user($this->id);
    }

    /** Data formulir seorang user (juga untuk panitia yang berasal dari calon). */
    public static function profil_user(int $userId): ?array
    {
        $s = Database::pdo()->prepare(
            'SELECT c.*, d.nama_divisi FROM calon_panitia c
             JOIN divisi d ON d.id = c.pilihan_divisi_id WHERE c.user_id = ?'
        );
        $s->execute([$userId]);
        return $s->fetch() ?: null;
    }

    /** Mengisi atau memperbarui formulir umum; hanya diizinkan saat pendaftaran dibuka. */
    public function isi_formulir(array $d): array
    {
        if (Pendaftaran::status() !== 'dibuka') {
            return ['Pendaftaran sedang tidak dibuka.'];
        }
        $err = (new Pendaftaran())->validasi_data($d);
        if ($err) return $err;

        $pdo = Database::pdo();
        $noid = trim($d['no_identitas']);
        $cek = $pdo->prepare('SELECT id FROM calon_panitia WHERE no_identitas = ? AND user_id <> ?');
        $cek->execute([$noid, $this->id]);
        if ($cek->fetch()) return ['No. Identitas sudah terdaftar atas nama lain.'];

        $nilai = [
            $noid,
            trim($d['no_hp']),
            trim($d['kategori_pendaftar']),
            trim($d['instansi_asal']),
            trim($d['domisili']),
            (int)$d['tahun_lahir'],
            (int)$d['pilihan_divisi'],
            trim($d['motivasi']),
        ];
        if ($this->profil()) {
            $pdo->prepare(
                'UPDATE calon_panitia
                 SET no_identitas=?, no_hp=?, kategori_pendaftar=?, instansi_asal=?, domisili=?, tahun_lahir=?, pilihan_divisi_id=?, motivasi=?
                 WHERE user_id=?'
            )->execute([...$nilai, $this->id]);
        } else {
            $pdo->prepare(
                'INSERT INTO calon_panitia
                 (no_identitas, no_hp, kategori_pendaftar, instansi_asal, domisili, tahun_lahir, pilihan_divisi_id, motivasi, user_id)
                 VALUES (?,?,?,?,?,?,?,?,?)'
            )->execute([...$nilai, $this->id]);
        }
        return [];
    }

    /** Hasil hanya terlihat setelah dipublikasikan. Calon diterima otomatis menjadi Panitia. */
    public function cek_hasil(): array
    {
        $p = $this->profil();
        if (!$p) return ['status' => 'tidak_ada_formulir'];
        if (Pendaftaran::status() !== 'diumumkan') return ['status' => 'belum_diumumkan'];
        if ($p['hasil'] === 'diterima') {
            $this->jadikan_panitia();
            return [
                'status'  => 'diterima',
                'divisi'  => $p['nama_divisi'],
                'catatan' => $p['catatan_seleksi'] ?? '',
            ];
        }
        return [
            'status'  => $p['hasil'],
            'divisi'  => $p['nama_divisi'],
            'catatan' => $p['catatan_seleksi'] ?? '',
        ];
    }

    /** Mengubah role user menjadi panitia dan memasukkan ke divisi terpilih dalam satu transaksi. */
    public function jadikan_panitia(): bool
    {
        $p = $this->profil();
        if (!$p || $p['hasil'] !== 'diterima') return false;
        $pdo = Database::pdo();
        $pdo->beginTransaction();
        try {
            $pdo->prepare("UPDATE users SET role = 'panitia' WHERE id = ? AND role = 'calon'")->execute([$this->id]);
            Divisi::tambah_anggota((int)$p['pilihan_divisi_id'], $this->id, $p['no_identitas']);
            $pdo->commit();
            return true;
        } catch (Throwable $e) {
            $pdo->rollBack();
            return false;
        }
    }

    public function get_dashboard(): array
    {
        $p = $this->profil();
        $ps = Pendaftaran::status();
        if (!$p)                           $tahap = 'Belum mendaftar';
        elseif ($ps === 'diumumkan')       $tahap = 'Diumumkan';
        elseif ($ps === 'disahkan')        $tahap = 'Disahkan';
        elseif ($p['hasil'] !== 'pending') $tahap = 'Diseleksi';
        else                               $tahap = 'Terdaftar';
        return [
            'kartu' => [
                ['Status pendaftaran', $tahap],
                ['Divisi pilihan', $p['nama_divisi'] ?? '-'],
                ['Kategori', $p['kategori_pendaftar'] ?? '-'],
                ['Periode', label_status($ps)],
            ],
            'info' => $p ? 'Hasil seleksi (diterima/ditolak) tampil setelah diumumkan oleh Admin.'
                         : 'Lengkapi formulir pendaftaran umum saat periode pendaftaran dibuka.',
        ];
    }
}
