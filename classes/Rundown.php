<?php
/**
 * Kelas Rundown (relasi komposisi 1..* dengan Agenda).
 */
class Rundown implements Meringkas
{
    public static function info(): array
    {
        return Database::pdo()->query('SELECT * FROM rundown WHERE id = 1')->fetch();
    }

    /** Kontrak Meringkas: jumlah agenda dan jumlah pasangan agenda bentrok. */
    public function ringkasan(): array
    {
        return ['agenda' => count($this->lihat_agenda()), 'bentrok' => count(self::bentrok())];
    }

    public function lihat_agenda(): array
    {
        return Database::pdo()->query('SELECT * FROM agenda WHERE rundown_id = 1 ORDER BY urutan, id')->fetchAll();
    }

    public function ubah_info(string $nama, string $tanggal): array
    {
        $nama = trim($nama);
        $err = [];
        if ($nama === '' || mb_strlen($nama) > 150) $err[] = 'Nama event wajib diisi (maksimal 150 karakter).';
        if (!preg_match('/^\d{4}-\d{2}-\d{2}$/', $tanggal)) $err[] = 'Tanggal event tidak valid.';
        if ($err) return $err;
        Database::pdo()->prepare('UPDATE rundown SET nama_event = ?, tanggal = ? WHERE id = 1')->execute([$nama, $tanggal]);
        return [];
    }

    /** Mengunggah pamflet event (JPG/PNG/WebP, maksimal 4 MB) dan mengganti pamflet lama. */
    public function set_pamflet(array $file): array
    {
        [$nama, $pesan] = Upload::gambar($file, 'pamflet', 'pamflet', 4 * 1048576);
        if ($nama === null) {
            return [$pesan];
        }
        Upload::hapus(self::info()['pamflet'] ?? null, 'pamflet');
        Database::pdo()->prepare('UPDATE rundown SET pamflet = ? WHERE id = 1')->execute([$nama]);
        return [];
    }

    public function hapus_pamflet(): void
    {
        Upload::hapus(self::info()['pamflet'] ?? null, 'pamflet');
        Database::pdo()->exec('UPDATE rundown SET pamflet = NULL WHERE id = 1');
    }

    /**
     * Mendeteksi agenda yang bentrok: waktu beririsan DAN (lokasi sama ATAU penanggung jawab sama).
     * Agenda yang berurutan (selesai tepat saat berikutnya mulai) tidak dianggap bentrok.
     */
    public static function bentrok(): array
    {
        $ag = (new self())->lihat_agenda();
        $hasil = [];
        $n = count($ag);
        for ($i = 0; $i < $n; $i++) {
            for ($j = $i + 1; $j < $n; $j++) {
                $a = $ag[$i];
                $b = $ag[$j];
                if (!($a['waktu_mulai'] < $b['waktu_selesai'] && $b['waktu_mulai'] < $a['waktu_selesai'])) {
                    continue;
                }
                $alasan = [];
                if (mb_strtolower(trim($a['lokasi'])) === mb_strtolower(trim($b['lokasi']))) {
                    $alasan[] = 'lokasi sama (' . $a['lokasi'] . ')';
                }
                if (mb_strtolower(trim($a['penanggung_jawab'])) === mb_strtolower(trim($b['penanggung_jawab']))) {
                    $alasan[] = 'penanggung jawab sama (' . $a['penanggung_jawab'] . ')';
                }
                if ($alasan) {
                    $hasil[] = ['a' => $a, 'b' => $b, 'alasan' => implode(' dan ', $alasan)];
                }
            }
        }
        return $hasil;
    }

    public function tambah_agenda(array $d): array
    {
        $err = Agenda::validasi($d);
        if ($err) return $err;
        $pdo = Database::pdo();
        $urutan = (int)$pdo->query('SELECT COALESCE(MAX(urutan), 0) + 1 FROM agenda WHERE rundown_id = 1')->fetchColumn();
        $pdo->prepare(
            'INSERT INTO agenda (rundown_id, nama_agenda, waktu_mulai, waktu_selesai, penanggung_jawab, lokasi, urutan)
             VALUES (1, ?, ?, ?, ?, ?, ?)'
        )->execute([trim($d['nama_agenda']), $d['waktu_mulai'], $d['waktu_selesai'],
                    trim($d['penanggung_jawab']), trim($d['lokasi']), $urutan]);
        return [];
    }

    public function hapus_agenda(int $id): void
    {
        (new Agenda())->hapus($id);
        $this->rapikan();
    }

    public function urutkan_agenda(int $id, string $arah): void
    {
        $ids = array_map('intval', array_column($this->lihat_agenda(), 'id'));
        $i = array_search($id, $ids, true);
        if ($i === false) return;
        $j = $arah === 'naik' ? $i - 1 : $i + 1;
        if (!isset($ids[$j])) return;
        [$ids[$i], $ids[$j]] = [$ids[$j], $ids[$i]];
        $this->simpan_urutan($ids);
    }

    private function rapikan(): void
    {
        $this->simpan_urutan(array_map('intval', array_column($this->lihat_agenda(), 'id')));
    }

    private function simpan_urutan(array $ids): void
    {
        $s = Database::pdo()->prepare('UPDATE agenda SET urutan = ? WHERE id = ?');
        foreach ($ids as $n => $id) {
            $s->execute([$n + 1, $id]);
        }
    }
}
