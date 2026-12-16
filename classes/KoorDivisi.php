<?php
/**
 * Kelas KoorDivisi (mewarisi Panitia — pewarisan bertingkat).
 * Memiliki wewenang menyeleksi pendaftar divisinya, mengelola anggota divisi, dan menyusun rundown.
 */
class KoorDivisi extends Panitia implements Meringkas
{
    private string $alasan = '';

    /** Alasan kegagalan aksi terakhir (misalnya kuota penuh) untuk ditampilkan ke pengguna. */
    public function alasan_gagal(): string { return $this->alasan; }

    public function divisi(): ?array
    {
        $s = Database::pdo()->prepare('SELECT * FROM divisi WHERE koor_id = ?');
        $s->execute([$this->id]);
        return $s->fetch() ?: null;
    }

    public function pendaftar(): array
    {
        $d = $this->divisi();
        if (!$d) return [];
        $s = Database::pdo()->prepare(
            'SELECT c.id, u.nama, c.no_identitas, c.kategori_pendaftar, c.instansi_asal,
                    c.domisili, c.tahun_lahir, c.no_hp, c.motivasi, c.hasil, c.catatan_seleksi
             FROM calon_panitia c JOIN users u ON u.id = c.user_id
             WHERE c.pilihan_divisi_id = ? ORDER BY u.nama'
        );
        $s->execute([$d['id']]);
        return $s->fetchAll();
    }

    /** Menyeleksi calon (diterima/ditolak) beserta catatan evaluasi opsional saat masa seleksi. */
    public function seleksi_pendaftar(int $calonId, string $hasil, string $catatan = ''): bool
    {
        $d = $this->divisi();
        if (!$d || Pendaftaran::status() !== 'ditutup' || !in_array($hasil, ['diterima', 'ditolak'], true)) {
            return false;
        }
        $cek = Database::pdo()->prepare(
            'SELECT u.nama FROM calon_panitia c JOIN users u ON u.id = c.user_id WHERE c.id = ? AND c.pilihan_divisi_id = ?'
        );
        $cek->execute([$calonId, $d['id']]);
        $namaCalon = $cek->fetchColumn();
        if ($namaCalon === false) return false;
        if ($hasil === 'diterima') {
            try {
                Divisi::pastikan_kuota((int)$d['id'], $calonId);   // melempar KuotaPenuhException bila penuh
            } catch (KuotaPenuhException $e) {
                $this->alasan = $e->getMessage();
                return false;
            }
        }
        $cat = trim($catatan);
        if (mb_strlen($cat) > 255) {
            $cat = mb_substr($cat, 0, 255);
        }
        Database::pdo()->prepare('UPDATE calon_panitia SET hasil = ?, catatan_seleksi = ? WHERE id = ?')
            ->execute([$hasil, $cat !== '' ? $cat : null, $calonId]);
        Audit::catat('seleksi', ($hasil === 'diterima' ? 'Menerima ' : 'Menolak ') . $namaCalon . ' pada divisi ' . $d['nama_divisi']);
        return true;
    }

    public function edit_panitia(int $panitiaId, string $nama, string $jabatan): array
    {
        $nama = trim($nama);
        $jabatan = trim($jabatan);
        $err = [];
        if ($nama === '' || mb_strlen($nama) > 100) $err[] = 'Nama wajib diisi (maksimal 100 karakter).';
        if ($jabatan === '' || mb_strlen($jabatan) > 50) $err[] = 'Jabatan wajib diisi (maksimal 50 karakter).';
        if (strtolower($jabatan) === 'koordinator') $err[] = "Jabatan 'Koordinator' tidak dapat diberikan.";
        $anggota = $this->anggota_saya($panitiaId);
        if (!$anggota) $err[] = 'Anggota tidak ditemukan di divisi Anda.';
        if ($err) return $err;
        $pdo = Database::pdo();
        $pdo->prepare('UPDATE users SET nama = ? WHERE id = ?')->execute([$nama, $anggota['user_id']]);
        $pdo->prepare('UPDATE panitia SET jabatan = ? WHERE id = ?')->execute([$jabatan, $panitiaId]);
        Audit::catat('panitia', 'Koordinator mengubah anggota ' . $nama . ' (jabatan ' . $jabatan . ')');
        return [];
    }

    /** Menghapus akun anggota (cascade ke panitia); koordinator tidak bisa menghapus dirinya sendiri. */
    public function hapus_panitia(int $panitiaId): bool
    {
        $a = $this->anggota_saya($panitiaId);
        if (!$a) return false;
        Database::pdo()->prepare('DELETE FROM users WHERE id = ?')->execute([$a['user_id']]);
        Audit::catat('panitia', 'Koordinator menghapus anggota ' . $a['nama'] . ' dari divisi ' . ($this->divisi()['nama_divisi'] ?? ''));
        return true;
    }

    public function atur_divisi(string $nama, string $deskripsi): array
    {
        $d = $this->divisi();
        $nama = trim($nama);
        $deskripsi = trim($deskripsi);
        if (!$d) return ['Anda belum ditetapkan sebagai koordinator divisi.'];
        if ($nama === '' || mb_strlen($nama) > 100 || mb_strlen($deskripsi) > 255) {
            return ['Nama divisi wajib diisi (maks. 100) dan deskripsi maksimal 255 karakter.'];
        }
        try {
            Database::pdo()->prepare('UPDATE divisi SET nama_divisi = ?, deskripsi = ? WHERE id = ?')
                ->execute([$nama, $deskripsi, $d['id']]);
        } catch (PDOException $e) {
            return ['Nama divisi sudah digunakan.'];
        }
        Audit::catat('divisi', 'Koordinator memperbarui divisi ' . $nama);
        return [];
    }

    public function kelola_rundown(string $aksi, array $d): array
    {
        $r = new Rundown();
        $id = (int)($d['agenda_id'] ?? 0);
        $nama = trim($d['nama_agenda'] ?? '');
        switch ($aksi) {
            case 'ubah_info':
                $err = $r->ubah_info($d['nama_event'] ?? '', $d['tanggal'] ?? '');
                $log = 'Mengubah info event menjadi "' . trim($d['nama_event'] ?? '') . '"';
                break;
            case 'tambah':
                $err = $r->tambah_agenda($d);
                $log = 'Menambah agenda "' . $nama . '"';
                break;
            case 'simpan':
                $err = (new Agenda())->edit($id, $d);
                $log = 'Mengubah agenda "' . $nama . '"';
                break;
            case 'hapus':
                $r->hapus_agenda($id);
                $err = [];
                $log = 'Menghapus sebuah agenda rundown';
                break;
            case 'naik':
            case 'turun':
                $r->urutkan_agenda($id, $aksi);
                return [];
            default:
                return ['Aksi tidak dikenali.'];
        }
        if (!$err) {
            Audit::catat('rundown', $log);
        }
        return $err;
    }

    /** Ringkasan seleksi dan kuota divisi untuk dashboard koordinator. */
    public function ringkasan(): array
    {
        $d = $this->divisi();
        $list = $this->pendaftar();
        $hitung = ['pending' => 0, 'diterima' => 0, 'ditolak' => 0];
        foreach ($list as $c) {
            $hitung[$c['hasil']]++;
        }
        $kuota = (int)($d['kuota'] ?? 0);
        $terisi = $d ? Divisi::terisi((int)$d['id']) : 0;
        return $hitung + ['total' => count($list), 'kuota' => $kuota, 'terisi' => $terisi, 'sisa' => max(0, $kuota - $terisi)];
    }

    /**
     * Overriding sekaligus menambah parameter opsional (pola "overloading" ala materi kuliah):
     * - tanpa argumen  -> perilaku induk (seluruh agenda) lewat parent::
     * - dengan nama PJ -> hanya agenda milik penanggung jawab tersebut
     */
    public function lihat_rundown(?string $penanggungJawab = null): array
    {
        $semua = parent::lihat_rundown();
        if ($penanggungJawab === null || trim($penanggungJawab) === '') {
            return $semua;
        }
        return array_values(array_filter(
            $semua,
            fn($a) => stripos((string)($a['penanggung_jawab'] ?? ''), trim($penanggungJawab)) !== false
        ));
    }

    public function get_dashboard(): array
    {
        $d = $this->divisi();
        $r = $this->ringkasan();
        return [
            'kartu' => [
                ['Divisi', $d['nama_divisi'] ?? '-'],
                ['Pendaftar divisi', $r['total']],
                ['Belum diseleksi', $r['pending']],
                ['Kuota terisi', $r['terisi'] . ' / ' . $r['kuota']],
            ],
            'info' => 'Tahap saat ini: ' . label_status(Pendaftaran::status()),
        ];
    }

    private function anggota_saya(int $panitiaId): ?array
    {
        $d = $this->divisi();
        if (!$d) return null;
        $s = Database::pdo()->prepare('SELECT p.id, p.user_id, u.nama FROM panitia p JOIN users u ON u.id = p.user_id WHERE p.id = ? AND p.divisi_id = ? AND p.user_id <> ?');
        $s->execute([$panitiaId, $d['id'], $this->id]);
        return $s->fetch() ?: null;
    }
}
