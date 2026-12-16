<?php
/**
 * Kelas LoginGuard
 * Membatasi percobaan login: setelah MAKS kali gagal untuk kombinasi email + alamat IP,
 * login ditolak selama MENIT menit. Tabel login_gagal dibuat otomatis bila belum ada.
 * Jika database tidak bisa dipakai untuk pencatatan, login tetap berjalan (tidak memblokir pengguna sah).
 */
class LoginGuard
{
    private const MAKS = 5;
    private const MENIT = 10;

    private static function siap(): void
    {
        Database::pdo()->exec(
            'CREATE TABLE IF NOT EXISTS login_gagal (
                id INT AUTO_INCREMENT PRIMARY KEY,
                email VARCHAR(100) NOT NULL,
                ip VARCHAR(45) NOT NULL,
                waktu TIMESTAMP DEFAULT CURRENT_TIMESTAMP,
                INDEX idx_login_gagal (email, ip, waktu)
            )'
        );
    }

    private static function ip(): string
    {
        return mb_substr((string)($_SERVER['REMOTE_ADDR'] ?? '-'), 0, 45);
    }

    /** Sisa detik penguncian; 0 bila boleh mencoba login. */
    public static function sisa_detik(string $email): int
    {
        try {
            self::siap();
            $s = Database::pdo()->prepare(
                'SELECT COUNT(*) AS n, TIMESTAMPDIFF(SECOND, NOW(), MIN(waktu) + INTERVAL ' . self::MENIT . ' MINUTE) AS sisa
                 FROM login_gagal WHERE email = ? AND ip = ? AND waktu > (NOW() - INTERVAL ' . self::MENIT . ' MINUTE)'
            );
            $s->execute([mb_substr($email, 0, 100), self::ip()]);
            $r = $s->fetch();
            if ($r && (int)$r['n'] >= self::MAKS) {
                return max(1, (int)$r['sisa']);
            }
        } catch (Throwable $e) {
            error_log('LoginGuard: ' . $e->getMessage());
        }
        return 0;
    }

    public static function gagal(string $email): void
    {
        try {
            self::siap();
            Database::pdo()->prepare('INSERT INTO login_gagal (email, ip) VALUES (?, ?)')
                ->execute([mb_substr($email, 0, 100), self::ip()]);
            Audit::catat('login', 'Login gagal untuk email ' . mb_substr($email, 0, 100));
        } catch (Throwable $e) {
            error_log('LoginGuard: ' . $e->getMessage());
        }
    }

    public static function reset(string $email): void
    {
        try {
            Database::pdo()->prepare('DELETE FROM login_gagal WHERE email = ? AND ip = ?')
                ->execute([mb_substr($email, 0, 100), self::ip()]);
        } catch (Throwable $e) {
            error_log('LoginGuard: ' . $e->getMessage());
        }
    }
}
