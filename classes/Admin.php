<?php
/**
 * Kelas Admin (mewarisi User).
 * Mengawasi tahap rekrutmen, mengesahkan & mempublikasikan hasil, serta membuat laporan.
 */
class Admin extends User
{
    public function buka_pendaftaran(): bool       { return (new Pendaftaran())->buka(); }
    public function tutup_pendaftaran(): bool      { return (new Pendaftaran())->tutup(); }
    public function validasi_hasil_seleksi(): bool { return (new Pendaftaran())->sahkan(); }
    public function publikasi_hasil(): bool        { return (new Pendaftaran())->publikasi_hasil(); }
    public function mulai_periode_baru(): bool     { return (new Pendaftaran())->mulai_ulang(); }

    public function lihat_panitia(string $q = '', ?int $divisiId = null): array
    {
        return Panitia::daftar($q, $divisiId);
    }

    public function lihat_rundown(): array { return (new Rundown())->lihat_agenda(); }
    public function buat_laporan(): Laporan { return new Laporan(); }

    // ---------- Kelola panitia (wewenang tambah, ubah, hapus ada pada Admin) ----------

    /** Membuat akun panitia (users + panitia) dalam satu transaksi. @return array{0:array,1:int} [error, id user] */
    private function buat_akun_panitia(array $d, string $jabatan): array
    {
        $nama  = trim($d['nama'] ?? '');
        $email = trim($d['email'] ?? '');
        $pw    = $d['password'] ?? '';
        $noid  = trim($d['no_identitas'] ?? '');
        $jab   = trim($jabatan);
        $divisiId = (int)($d['divisi_id'] ?? 0);
        $pdo = Database::pdo();

        $err = [];
        if ($nama === '' || mb_strlen($nama) > 100) $err[] = 'Nama wajib diisi (maksimal 100 karakter).';
        if (!filter_var($email, FILTER_VALIDATE_EMAIL) || strlen($email) > 100) $err[] = 'Format email tidak valid.';
        if (strlen($pw) < 8) $err[] = 'Password minimal 8 karakter.';
        if (!preg_match('/^[A-Za-z0-9-]{6,25}$/', $noid)) $err[] = 'No. Identitas harus 6 sampai 25 karakter huruf/angka.';
        if ($jab === '' || mb_strlen($jab) > 50) $err[] = 'Jabatan wajib diisi (maksimal 50 karakter).';
        if (!Divisi::cari($divisiId)) $err[] = 'Divisi tidak valid.';
        if ($err) return [$err, 0];

        $c = $pdo->prepare('SELECT (SELECT COUNT(*) FROM users WHERE email = ?), (SELECT COUNT(*) FROM calon_panitia WHERE no_identitas = ?) + (SELECT COUNT(*) FROM panitia WHERE no_identitas = ?)');
        $c->execute([$email, $noid, $noid]);
        [$adaEmail, $adaId] = $c->fetch(PDO::FETCH_NUM);
        if ((int)$adaEmail > 0) $err[] = 'Email sudah digunakan.';
        if ((int)$adaId > 0) $err[] = 'No. Identitas sudah terdaftar.';
        if ($err) return [$err, 0];

        $pdo->beginTransaction();
        try {
            $pdo->prepare("INSERT INTO users (nama, email, password, role) VALUES (?, ?, ?, 'panitia')")
                ->execute([$nama, $email, password_hash($pw, PASSWORD_DEFAULT)]);
            $uid = (int)$pdo->lastInsertId();
            Divisi::tambah_anggota($divisiId, $uid, $noid, $jab);
            $pdo->commit();
        } catch (Throwable $e) {
            $pdo->rollBack();
            return [['Gagal membuat akun.'], 0];
        }
        return [[], $uid];
    }

    public function tambah_panitia(array $d): array
    {
        $jab = trim($d['jabatan'] ?? '');
        if (strtolower($jab) === 'koordinator') {
            return ["Jabatan 'Koordinator' ditetapkan lewat menu Akun Pengguna atau Divisi & Kuota."];
        }
        [$err] = $this->buat_akun_panitia($d, $jab);
        if (!$err) {
            Audit::catat('panitia', 'Admin menambah panitia ' . trim($d['nama']) . ' (' . $jab . ')');
        }
        return $err;
    }

    /** Membuat akun baru langsung sebagai koordinator divisi (koordinator lama divisi itu turun menjadi anggota). */
    public function buat_koordinator(array $d): array
    {
        [$err, $uid] = $this->buat_akun_panitia($d, 'Anggota');
        if ($err) return $err;
        $err = Divisi::tetapkan_koor((int)$d['divisi_id'], $uid);
        if (!$err) {
            Audit::catat('akun', 'Admin membuat akun koordinator ' . trim($d['nama']));
        }
        return $err;
    }

    /**
     * Mereset password akun lain. Password disimpan sebagai hash sehingga tidak bisa dilihat;
     * bila $baru kosong dibuatkan password acak yang ditampilkan satu kali.
     * @return array{0:array,1:string} [error, password baru]
     */
    public function reset_password(int $userId, string $baru = ''): array
    {
        if ($userId === $this->id) {
            return [['Untuk password sendiri gunakan menu Profil Saya.'], ''];
        }
        $pdo = Database::pdo();
        $s = $pdo->prepare('SELECT nama FROM users WHERE id = ?');
        $s->execute([$userId]);
        $nama = $s->fetchColumn();
        if ($nama === false) {
            return [['Akun tidak ditemukan.'], ''];
        }
        if ($baru === '') {
            $baru = ucfirst(bin2hex(random_bytes(4))) . random_int(10, 99);
        } elseif (strlen($baru) < 8) {
            return [['Password baru minimal 8 karakter.'], ''];
        }
        $pdo->prepare('UPDATE users SET password = ? WHERE id = ?')->execute([password_hash($baru, PASSWORD_DEFAULT), $userId]);
        Audit::catat('akun', 'Admin mereset password akun ' . $nama);
        return [[], $baru];
    }

    /** Daftar seluruh akun (email = username login) beserta peran dan divisinya. */
    public static function daftar_akun(string $q = '', string $role = ''): array
    {
        $sql = 'SELECT u.id, u.nama, u.email, u.role, u.created_at, d.nama_divisi, p.jabatan
                FROM users u LEFT JOIN panitia p ON p.user_id = u.id LEFT JOIN divisi d ON d.id = p.divisi_id WHERE 1 = 1';
        $par = [];
        if ($q !== '') {
            $sql .= ' AND (u.nama LIKE ? OR u.email LIKE ?)';
            $par[] = '%' . $q . '%';
            $par[] = '%' . $q . '%';
        }
        if (in_array($role, ['admin', 'koor', 'panitia', 'calon'], true)) {
            $sql .= ' AND u.role = ?';
            $par[] = $role;
        }
        $sql .= " ORDER BY FIELD(u.role, 'admin', 'koor', 'panitia', 'calon'), d.nama_divisi, u.nama LIMIT 500";
        $s = Database::pdo()->prepare($sql);
        $s->execute($par);
        return $s->fetchAll();
    }

    public function edit_panitia(int $panitiaId, string $nama, string $jabatan, int $divisiId): array
    {
        $pdo = Database::pdo();
        $s = $pdo->prepare('SELECT p.id, p.user_id, p.divisi_id, u.role FROM panitia p JOIN users u ON u.id = p.user_id WHERE p.id = ?');
        $s->execute([$panitiaId]);
        $p = $s->fetch();
        if (!$p) return ['Panitia tidak ditemukan.'];

        $nama = trim($nama);
        $jabatan = trim($jabatan);
        $err = [];
        if ($nama === '' || mb_strlen($nama) > 100) $err[] = 'Nama wajib diisi (maksimal 100 karakter).';
        $koor = $p['role'] === 'koor';
        if (!$koor) {
            if ($jabatan === '' || mb_strlen($jabatan) > 50) $err[] = 'Jabatan wajib diisi (maksimal 50 karakter).';
            if (strtolower($jabatan) === 'koordinator') $err[] = "Jabatan 'Koordinator' ditetapkan lewat menu Divisi & Kuota.";
            if (!Divisi::cari($divisiId)) $err[] = 'Divisi tidak valid.';
        }
        if ($err) return $err;

        $pdo->prepare('UPDATE users SET nama = ? WHERE id = ?')->execute([$nama, $p['user_id']]);
        if (!$koor) {
            $pdo->prepare('UPDATE panitia SET jabatan = ?, divisi_id = ? WHERE id = ?')->execute([$jabatan, $divisiId, $panitiaId]);
        }
        Audit::catat('panitia', 'Admin mengubah data panitia ' . $nama);
        return [];
    }

    /** Alasan penolakan terakhir (diisi bila hapus_panitia() mengembalikan false). */
    private string $alasan = '';

    /** Alasan kegagalan aksi terakhir (getter; atribut dienkapsulasi agar tidak diubah dari luar). */
    public function alasan_gagal(): string { return $this->alasan; }

    public function hapus_panitia(int $panitiaId): bool
    {
        $this->alasan = '';
        $pdo = Database::pdo();
        $s = $pdo->prepare('SELECT p.user_id, u.nama, u.role FROM panitia p JOIN users u ON u.id = p.user_id WHERE p.id = ?');
        $s->execute([$panitiaId]);
        $p = $s->fetch();
        if (!$p) { $this->alasan = 'Panitia tidak ditemukan.'; return false; }
        if ($p['role'] === 'koor') {
            $this->alasan = 'Koordinator tidak dapat dihapus. Tetapkan koordinator pengganti lewat Divisi & Kuota terlebih dahulu.';
            return false;
        }
        $pdo->prepare('DELETE FROM users WHERE id = ?')->execute([$p['user_id']]);
        Audit::catat('panitia', 'Admin menghapus panitia ' . $p['nama']);
        return true;
    }

    /**
     * Menghapus akun calon atau panitia beserta datanya (formulir, keanggotaan) lewat ON DELETE CASCADE.
     * Dilindungi: akun sendiri, Admin, dan Koordinator (harus diganti dulu agar divisi tidak tanpa pemimpin).
     */
    public function hapus_akun(int $userId): bool
    {
        $this->alasan = '';
        $pdo = Database::pdo();
        $s = $pdo->prepare('SELECT id, nama, role, foto FROM users WHERE id = ?');
        $s->execute([$userId]);
        $a = $s->fetch();
        if (!$a) { $this->alasan = 'Akun tidak ditemukan.'; return false; }
        if ($userId === $this->get_id()) { $this->alasan = 'Akun yang sedang Anda pakai tidak dapat dihapus.'; return false; }
        if ($a['role'] === 'admin') { $this->alasan = 'Akun Admin tidak dapat dihapus.'; return false; }
        if ($a['role'] === 'koor') {
            $this->alasan = 'Koordinator tidak dapat dihapus. Tetapkan koordinator pengganti lewat Buat Akun Koordinator (atau Divisi & Kuota) terlebih dahulu.';
            return false;
        }
        $pdo->prepare('DELETE FROM users WHERE id = ?')->execute([$userId]);
        Upload::hapus($a['foto'], 'foto');
        Audit::catat('akun', 'Admin menghapus akun ' . $a['nama'] . ' (' . $a['role'] . ')');
        return true;
    }

    public function get_dashboard(): array
    {
        $l = new Laporan();
        $r = $l->rekap_pendaftar();
        $kuota = 0;
        $terisi = 0;
        foreach (Divisi::semua() as $d) {
            $kuota += (int)$d['kuota'];
            $terisi += (int)$d['jml_anggota'] + (int)$d['diterima_baru'];
        }
        return [
            'kartu' => [
                ['Total pendaftar', $r['total']],
                ['Diterima / Ditolak', $r['diterima'] . ' / ' . $r['ditolak']],
                ['Jumlah divisi', count(Divisi::semua())],
                ['Kuota terisi', $terisi . ' / ' . $kuota],
                ['Panitia aktif', count(Panitia::daftar())],
                ['Status persiapan', $l->status_persiapan()['persen'] . '%'],
            ],
            'info' => 'Tahap saat ini: ' . label_status(Pendaftaran::status()),
        ];
    }
}
