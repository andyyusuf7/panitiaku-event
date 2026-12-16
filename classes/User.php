<?php
/**
 * Kelas abstrak induk User.
 * Menerapkan konsep OOP:
 * - Encapsulation: atribut $nama bersifat private, diakses melalui getter/setter.
 * - Inheritance: diwarisi oleh Admin, CalonPanitia, Panitia, dan KoorDivisi.
 * - Polymorphism: method abstrak get_dashboard() di-override oleh tiap subclass.
 */
abstract class User
{
    protected int $id;
    private string $nama;
    protected string $email;
    protected string $role;
    protected ?string $foto;

    public function __construct(array $row)
    {
        $this->id    = (int)$row['id'];
        $this->nama  = $row['nama'];
        $this->email = $row['email'];
        $this->role  = $row['role'];
        $this->foto  = $row['foto'] ?? null;
    }

    public function get_id(): int      { return $this->id; }
    public function get_nama(): string { return $this->nama; }
    public function get_email(): string { return $this->email; }
    public function get_role(): string { return $this->role; }
    public function get_foto(): ?string { return $this->foto; }

    public function set_nama(string $nama): void
    {
        $nama = trim($nama);
        Database::pdo()->prepare('UPDATE users SET nama = ? WHERE id = ?')->execute([$nama, $this->id]);
        $this->nama = $nama;
    }

    public function set_password(string $pw): void
    {
        Database::pdo()->prepare('UPDATE users SET password = ? WHERE id = ?')
            ->execute([password_hash($pw, PASSWORD_DEFAULT), $this->id]);
    }

    /** Mengubah nama profil dengan validasi; mengembalikan daftar pesan error. */
    public function ganti_nama(string $nama): array
    {
        $nama = trim($nama);
        if ($nama === '' || mb_strlen($nama) > 100) {
            return ['Nama wajib diisi (maksimal 100 karakter).'];
        }
        $this->set_nama($nama);
        Audit::catat('profil', 'Mengubah nama profil menjadi ' . $nama);
        return [];
    }

    /** Mengganti password: wajib memasukkan password lama, minimal 8 karakter, dan konfirmasi sama. */
    public function ganti_password(string $lama, string $baru, string $konfirmasi): array
    {
        $s = Database::pdo()->prepare('SELECT password FROM users WHERE id = ?');
        $s->execute([$this->id]);
        $err = [];
        if (!password_verify($lama, (string)$s->fetchColumn())) {
            $err[] = 'Password lama salah.';
        }
        if (strlen($baru) < 8) {
            $err[] = 'Password baru minimal 8 karakter.';
        }
        if ($baru !== $konfirmasi) {
            $err[] = 'Konfirmasi password baru tidak sama.';
        }
        if (!$err && $baru === $lama) {
            $err[] = 'Password baru harus berbeda dari password lama.';
        }
        if ($err) {
            return $err;
        }
        $this->set_password($baru);
        Audit::catat('profil', 'Mengganti password akun');
        return [];
    }

    /** Mengganti foto profil (JPG/PNG/WebP, maksimal 2 MB). */
    public function ganti_foto(array $file): array
    {
        [$nama, $pesan] = Upload::gambar($file, 'foto', 'u' . $this->id);
        if ($nama === null) {
            return [$pesan];
        }
        Upload::hapus($this->foto, 'foto');
        Database::pdo()->prepare('UPDATE users SET foto = ? WHERE id = ?')->execute([$nama, $this->id]);
        $this->foto = $nama;
        Audit::catat('profil', 'Mengganti foto profil');
        return [];
    }

    public function hapus_foto(): void
    {
        Upload::hapus($this->foto, 'foto');
        Database::pdo()->prepare('UPDATE users SET foto = NULL WHERE id = ?')->execute([$this->id]);
        $this->foto = null;
        Audit::catat('profil', 'Menghapus foto profil');
    }

    /** Autentikasi user dan mengembalikan instance subclass sesuai role (polimorfisme). */
    public static function login(string $email, string $pw): ?User
    {
        $s = Database::pdo()->prepare('SELECT * FROM users WHERE email = ?');
        $s->execute([$email]);
        $r = $s->fetch();
        if ($r && password_verify($pw, $r['password'])) {
            return self::dari_baris($r);
        }
        return null;
    }

    public static function dari_id(int $id): ?User
    {
        $s = Database::pdo()->prepare('SELECT * FROM users WHERE id = ?');
        $s->execute([$id]);
        $r = $s->fetch();
        return $r ? self::dari_baris($r) : null;
    }

    public static function dari_baris(array $r): User
    {
        return match ($r['role']) {
            'admin' => new Admin($r),
            'calon' => new CalonPanitia($r),
            'koor'  => new KoorDivisi($r),
            default => new Panitia($r),
        };
    }

    /** Setiap peran menyediakan kartu statistik dashboard yang berbeda. */
    abstract public function get_dashboard(): array;
}
