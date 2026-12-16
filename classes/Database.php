<?php
/**
 * Kelas Database (Singleton PDO)
 * Menyediakan satu koneksi PDO yang digunakan bersama oleh seluruh kelas model.
 */
class Database
{
    private static ?PDO $pdo = null;

    public static function pdo(): PDO
    {
        if (self::$pdo === null) {
            try {
                self::$pdo = new PDO(
                    'mysql:host=' . DB_HOST . ';dbname=' . DB_NAME . ';charset=utf8mb4',
                    DB_USER,
                    DB_PASS,
                    [
                        PDO::ATTR_ERRMODE            => PDO::ERRMODE_EXCEPTION,
                        PDO::ATTR_DEFAULT_FETCH_MODE => PDO::FETCH_ASSOC,
                        PDO::ATTR_EMULATE_PREPARES   => false,
                    ]
                );
                self::$pdo->exec("SET time_zone = '+07:00'");   // samakan NOW()/CURDATE() dengan zona waktu PHP (WIB)
            } catch (PDOException $e) {
                error_log($e->getMessage());
                http_response_code(500);
                exit('Koneksi database gagal. Pastikan MySQL menyala dan database sudah di-import.');
            }
        }
        return self::$pdo;
    }
}
