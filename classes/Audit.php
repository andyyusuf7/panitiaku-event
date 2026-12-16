<?php
/**
 * Kelas Audit (Audit Trail)
 * Mencatat siapa melakukan apa dan kapan. Kegagalan mencatat tidak boleh menghentikan aplikasi,
 * sehingga semua error ditulis ke log saja.
 */
class Audit
{
    public static function catat(string $aksi, string $detail = ''): void
    {
        try {
            $pdo = Database::pdo();
            $uid = isset($_SESSION['user_id']) ? (int)$_SESSION['user_id'] : 0;
            $nama = 'Sistem';
            if ($uid > 0) {
                $s = $pdo->prepare('SELECT nama FROM users WHERE id = ?');
                $s->execute([$uid]);
                $n = $s->fetchColumn();
                if ($n === false) {
                    $uid = 0;
                } else {
                    $nama = (string)$n;
                }
            }
            $pdo->prepare('INSERT INTO audit_log (user_id, nama_user, aksi, detail) VALUES (?, ?, ?, ?)')
                ->execute([$uid > 0 ? $uid : null, mb_substr($nama, 0, 100), mb_substr($aksi, 0, 60), mb_substr($detail, 0, 255)]);
        } catch (Throwable $e) {
            error_log('Audit gagal: ' . $e->getMessage());
        }
    }

    public static function terbaru(int $batas = 300, string $aksi = ''): array
    {
        $batas = max(1, min($batas, 1000));
        $sql = 'SELECT * FROM audit_log';
        $par = [];
        if ($aksi !== '') {
            $sql .= ' WHERE aksi = ?';
            $par[] = $aksi;
        }
        $sql .= ' ORDER BY id DESC LIMIT ' . $batas;
        $s = Database::pdo()->prepare($sql);
        $s->execute($par);
        return $s->fetchAll();
    }

    public static function kategori(): array
    {
        return Database::pdo()->query('SELECT DISTINCT aksi FROM audit_log ORDER BY aksi')->fetchAll(PDO::FETCH_COLUMN);
    }
}
