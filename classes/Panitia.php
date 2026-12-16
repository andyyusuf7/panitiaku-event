<?php
/**
 * Kelas Panitia (mewarisi User).
 * Dapat melihat dan mencari daftar panitia lintas 8 divisi serta melihat rundown event.
 */
class Panitia extends User
{
    /** Pilihan pengurutan daftar panitia (kunci => [label, klausa ORDER BY]); hanya kunci ini yang diterima. */
    public const URUTAN = [
        'divisi'     => ['Divisi (koordinator dulu)', "d.nama_divisi, (p.jabatan = 'Koordinator') DESC, u.nama"],
        'nama'       => ['Nama A-Z', 'u.nama'],
        'nama_desc'  => ['Nama Z-A', 'u.nama DESC'],
        'jabatan'    => ['Jabatan', 'p.jabatan, u.nama'],
        'terbaru'    => ['Bergabung terbaru', 'p.created_at DESC, u.nama'],
        'terlama'    => ['Bergabung terlama', 'p.created_at, u.nama'],
    ];

    public static function daftar(string $q = '', ?int $divisiId = null, ?string $kategori = null, ?int $tahun = null, string $urut = 'divisi'): array
    {
        $sql = 'SELECT p.id, p.user_id, u.nama, u.foto, p.no_identitas, p.jabatan, d.nama_divisi, p.divisi_id,
                       c.kategori_pendaftar AS kategori, c.instansi_asal AS asal, YEAR(p.created_at) AS bergabung
                FROM panitia p
                JOIN users u ON u.id = p.user_id
                JOIN divisi d ON d.id = p.divisi_id
                LEFT JOIN calon_panitia c ON c.user_id = p.user_id
                WHERE 1 = 1';
        $par = [];
        if ($q !== '') {
            $sql .= ' AND (u.nama LIKE ? OR p.no_identitas LIKE ? OR p.jabatan LIKE ? OR d.nama_divisi LIKE ? OR c.instansi_asal LIKE ?)';
            $like = '%' . $q . '%';
            array_push($par, $like, $like, $like, $like, $like);
        }
        if ($divisiId !== null) {
            $sql .= ' AND p.divisi_id = ?';
            $par[] = $divisiId;
        }
        if ($kategori !== null && in_array($kategori, Pendaftaran::KATEGORI_UMUM, true)) {
            $sql .= ' AND c.kategori_pendaftar = ?';
            $par[] = $kategori;
        }
        if ($tahun !== null) {
            $sql .= ' AND YEAR(p.created_at) = ?';
            $par[] = $tahun;
        }
        $sql .= ' ORDER BY ' . (self::URUTAN[$urut] ?? self::URUTAN['divisi'])[1];
        $s = Database::pdo()->prepare($sql);
        $s->execute($par);
        return $s->fetchAll();
    }

    /** Tahun bergabung yang tersedia untuk filter. */
    public static function tahun_tersedia(): array
    {
        return array_map('intval', Database::pdo()->query('SELECT DISTINCT YEAR(created_at) FROM panitia ORDER BY 1 DESC')->fetchAll(PDO::FETCH_COLUMN));
    }

    /** Data untuk kartu ID: semua panitia, per divisi, atau satu pengguna. */
    public static function kartu(?int $divisiId = null, ?int $userId = null): array
    {
        $sql = 'SELECT p.id, p.user_id, p.no_identitas, p.jabatan, u.nama, u.foto, d.nama_divisi
                FROM panitia p JOIN users u ON u.id = p.user_id JOIN divisi d ON d.id = p.divisi_id WHERE 1 = 1';
        $par = [];
        if ($divisiId !== null) {
            $sql .= ' AND p.divisi_id = ?';
            $par[] = $divisiId;
        }
        if ($userId !== null) {
            $sql .= ' AND p.user_id = ?';
            $par[] = $userId;
        }
        $sql .= " ORDER BY d.nama_divisi, (p.jabatan = 'Koordinator') DESC, u.nama";
        $s = Database::pdo()->prepare($sql);
        $s->execute($par);
        return $s->fetchAll();
    }

    public function cari_panitia(string $q, ?int $divisiId = null): array { return self::daftar(trim($q), $divisiId); }
    public function lihat_panitia(): array { return self::daftar(); }
    public function lihat_rundown(): array { return (new Rundown())->lihat_agenda(); }

    public function get_jabatan(): string
    {
        $s = Database::pdo()->prepare('SELECT jabatan FROM panitia WHERE user_id = ?');
        $s->execute([$this->id]);
        return (string)($s->fetchColumn() ?: '-');
    }

    public function nama_divisi(): string
    {
        $s = Database::pdo()->prepare(
            'SELECT d.nama_divisi FROM panitia p JOIN divisi d ON d.id = p.divisi_id WHERE p.user_id = ?'
        );
        $s->execute([$this->id]);
        return (string)($s->fetchColumn() ?: '-');
    }

    public function get_dashboard(): array
    {
        return [
            'kartu' => [
                ['Jabatan', $this->get_jabatan()],
                ['Divisi', $this->nama_divisi()],
                ['Total panitia', count(self::daftar())],
                ['Jumlah agenda', count($this->lihat_rundown())],
            ],
            'info' => 'Anda dapat melihat daftar panitia per divisi, pengumuman, dan rundown terbaru.',
        ];
    }

    /**
     * Padanan "method overloading" di PHP (PHP tidak punya overloading native).
     * Dipetakan lewat method sihir __call: satu nama cari() berperilaku berbeda menurut jumlah dan tipe argumen.
     *   cari('budi')        -> cari berdasarkan nama/email/jabatan
     *   cari(3)             -> semua panitia di divisi dengan id 3
     *   cari('budi', 3)     -> nama 'budi' di divisi 3
     */
    public function __call(string $nama, array $arg): array
    {
        if ($nama === 'cari') {
            if (count($arg) === 1 && is_string($arg[0])) { return self::daftar($arg[0]); }
            if (count($arg) === 1 && is_int($arg[0]))    { return self::daftar('', $arg[0]); }
            if (count($arg) === 2 && is_string($arg[0]) && is_int($arg[1])) { return self::daftar($arg[0], $arg[1]); }
            throw new InvalidArgumentException('Kombinasi argumen cari() tidak dikenali.');
        }
        throw new BadMethodCallException('Method ' . $nama . '() tidak ada.');
    }
}
