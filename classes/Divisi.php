<?php
/**
 * Kelas Divisi
 * Mengelola daftar divisi kepanitiaan, kuota, penetapan koordinator, dan penempatan anggota.
 * Kuota = batas total anggota divisi (anggota aktif + calon yang sudah diterima tetapi belum menjadi panitia).
 */
class Divisi
{
    public static function semua(): array
    {
        return Database::pdo()->query(
            "SELECT d.*, u.nama AS koor,
                    (SELECT COUNT(*) FROM panitia p WHERE p.divisi_id = d.id) AS jml_anggota,
                    (SELECT COUNT(*) FROM calon_panitia c JOIN users cu ON cu.id = c.user_id
                      WHERE c.pilihan_divisi_id = d.id AND c.hasil = 'diterima' AND cu.role = 'calon') AS diterima_baru,
                    (SELECT COUNT(*) FROM calon_panitia c WHERE c.pilihan_divisi_id = d.id) AS jml_pendaftar
             FROM divisi d LEFT JOIN users u ON u.id = d.koor_id
             ORDER BY d.nama_divisi"
        )->fetchAll();
    }

    public static function cari(int $id): ?array
    {
        $s = Database::pdo()->prepare('SELECT * FROM divisi WHERE id = ?');
        $s->execute([$id]);
        return $s->fetch() ?: null;
    }

    /**
     * Memastikan divisi masih punya slot kosong.
     * @throws KuotaPenuhException bila terisi sudah sama dengan atau melebihi kuota
     */
    public static function pastikan_kuota(int $divisiId, ?int $kecualiCalonId = null): void
    {
        $d = self::cari($divisiId);
        if (!$d) {
            throw new InvalidArgumentException('Divisi tidak ditemukan.');
        }
        $terisi = self::terisi($divisiId, $kecualiCalonId);
        if ($terisi >= (int)$d['kuota']) {
            throw new KuotaPenuhException($d['nama_divisi'], $terisi, (int)$d['kuota']);
        }
    }

    /** Jumlah slot kuota yang sudah terisi, opsional tanpa menghitung satu calon tertentu. */
    public static function terisi(int $divisiId, ?int $kecualiCalonId = null): int
    {
        $pdo = Database::pdo();
        $a = $pdo->prepare('SELECT COUNT(*) FROM panitia WHERE divisi_id = ?');
        $a->execute([$divisiId]);
        $sql = "SELECT COUNT(*) FROM calon_panitia c JOIN users u ON u.id = c.user_id
                WHERE c.pilihan_divisi_id = ? AND c.hasil = 'diterima' AND u.role = 'calon'";
        $par = [$divisiId];
        if ($kecualiCalonId !== null) {
            $sql .= ' AND c.id <> ?';
            $par[] = $kecualiCalonId;
        }
        $b = $pdo->prepare($sql);
        $b->execute($par);
        return (int)$a->fetchColumn() + (int)$b->fetchColumn();
    }

    /** Memasukkan seorang user ke dalam divisi sebagai panitia. */
    public static function tambah_anggota(int $divisiId, int $userId, string $noIdentitas, string $jabatan = 'Anggota'): bool
    {
        $cek = Database::pdo()->prepare('SELECT id FROM panitia WHERE user_id = ?');
        $cek->execute([$userId]);
        if ($cek->fetch()) {
            return false;
        }
        Database::pdo()->prepare('INSERT INTO panitia (user_id, no_identitas, jabatan, divisi_id) VALUES (?, ?, ?, ?)')
            ->execute([$userId, $noIdentitas, $jabatan, $divisiId]);
        return true;
    }

    public static function hitung_anggota(int $divisiId): int
    {
        $s = Database::pdo()->prepare('SELECT COUNT(*) FROM panitia WHERE divisi_id = ?');
        $s->execute([$divisiId]);
        return (int)$s->fetchColumn();
    }

    private static function validasi(string $nama, string $deskripsi, int $kuota, ?int $minKuota = null): array
    {
        $err = [];
        if ($nama === '' || mb_strlen($nama) > 100) {
            $err[] = 'Nama divisi wajib diisi (maksimal 100 karakter).';
        }
        if (mb_strlen($deskripsi) > 255) {
            $err[] = 'Deskripsi maksimal 255 karakter.';
        }
        if ($kuota < 1 || $kuota > 500) {
            $err[] = 'Kuota harus antara 1 sampai 500 orang.';
        } elseif ($minKuota !== null && $kuota < $minKuota) {
            $err[] = 'Kuota tidak boleh kurang dari jumlah yang sudah terisi (' . $minKuota . ').';
        }
        return $err;
    }

    public static function tambah_divisi(string $nama, string $deskripsi, int $kuota): array
    {
        $nama = trim($nama);
        $deskripsi = trim($deskripsi);
        $err = self::validasi($nama, $deskripsi, $kuota);
        if ($err) {
            return $err;
        }
        try {
            Database::pdo()->prepare('INSERT INTO divisi (nama_divisi, deskripsi, kuota) VALUES (?, ?, ?)')
                ->execute([$nama, $deskripsi !== '' ? $deskripsi : null, $kuota]);
        } catch (PDOException $e) {
            return ['Nama divisi sudah digunakan.'];
        }
        Audit::catat('divisi', 'Menambah divisi ' . $nama . ' (kuota ' . $kuota . ')');
        return [];
    }

    public static function ubah_divisi(int $id, string $nama, string $deskripsi, int $kuota): array
    {
        $lama = self::cari($id);
        if (!$lama) {
            return ['Divisi tidak ditemukan.'];
        }
        $nama = trim($nama);
        $deskripsi = trim($deskripsi);
        $err = self::validasi($nama, $deskripsi, $kuota, self::terisi($id));
        if ($err) {
            return $err;
        }
        try {
            Database::pdo()->prepare('UPDATE divisi SET nama_divisi = ?, deskripsi = ?, kuota = ? WHERE id = ?')
                ->execute([$nama, $deskripsi !== '' ? $deskripsi : null, $kuota, $id]);
        } catch (PDOException $e) {
            return ['Nama divisi sudah digunakan.'];
        }
        Audit::catat('divisi', 'Mengubah divisi ' . $lama['nama_divisi'] . ' (kuota ' . $lama['kuota'] . ' menjadi ' . $kuota . ')');
        return [];
    }

    /** Divisi hanya boleh dihapus bila belum punya anggota maupun pendaftar. */
    public static function hapus_divisi(int $id): array
    {
        $d = self::cari($id);
        if (!$d) {
            return ['Divisi tidak ditemukan.'];
        }
        $c = Database::pdo()->prepare(
            'SELECT (SELECT COUNT(*) FROM panitia WHERE divisi_id = ?) + (SELECT COUNT(*) FROM calon_panitia WHERE pilihan_divisi_id = ?)'
        );
        $c->execute([$id, $id]);
        if ((int)$c->fetchColumn() > 0) {
            return ['Divisi masih memiliki anggota atau pendaftar sehingga tidak dapat dihapus.'];
        }
        Database::pdo()->prepare('DELETE FROM divisi WHERE id = ?')->execute([$id]);
        Audit::catat('divisi', 'Menghapus divisi ' . $d['nama_divisi']);
        return [];
    }

    /** Panitia aktif dan koordinator yang dapat ditunjuk sebagai koordinator sebuah divisi. */
    public static function kandidat_koor(): array
    {
        return Database::pdo()->query(
            "SELECT u.id, u.nama, p.jabatan, d.nama_divisi
             FROM users u JOIN panitia p ON p.user_id = u.id JOIN divisi d ON d.id = p.divisi_id
             WHERE u.role IN ('koor', 'panitia') ORDER BY u.nama"
        )->fetchAll();
    }

    /** Menetapkan koordinator: koor lama turun menjadi anggota, calon koor dipindah ke divisi ini bila perlu. */
    public static function tetapkan_koor(int $divisiId, int $userId): array
    {
        $pdo = Database::pdo();
        $d = self::cari($divisiId);
        if (!$d) {
            return ['Divisi tidak ditemukan.'];
        }
        $s = $pdo->prepare("SELECT u.id, u.nama FROM users u JOIN panitia p ON p.user_id = u.id WHERE u.id = ? AND u.role IN ('koor', 'panitia')");
        $s->execute([$userId]);
        $u = $s->fetch();
        if (!$u) {
            return ['Koordinator harus dipilih dari panitia aktif.'];
        }
        $pdo->beginTransaction();
        try {
            if ($d['koor_id'] && (int)$d['koor_id'] !== $userId) {
                $pdo->prepare("UPDATE users SET role = 'panitia' WHERE id = ?")->execute([$d['koor_id']]);
                $pdo->prepare("UPDATE panitia SET jabatan = 'Anggota' WHERE user_id = ?")->execute([$d['koor_id']]);
            }
            $pdo->prepare('UPDATE divisi SET koor_id = NULL WHERE koor_id = ? AND id <> ?')->execute([$userId, $divisiId]);
            $pdo->prepare("UPDATE users SET role = 'koor' WHERE id = ?")->execute([$userId]);
            $pdo->prepare("UPDATE panitia SET divisi_id = ?, jabatan = 'Koordinator' WHERE user_id = ?")->execute([$divisiId, $userId]);
            $pdo->prepare('UPDATE divisi SET koor_id = ? WHERE id = ?')->execute([$userId, $divisiId]);
            $pdo->commit();
        } catch (Throwable $e) {
            $pdo->rollBack();
            return ['Gagal menetapkan koordinator.'];
        }
        Audit::catat('divisi', 'Menetapkan ' . $u['nama'] . ' sebagai koordinator divisi ' . $d['nama_divisi']);
        return [];
    }
}
