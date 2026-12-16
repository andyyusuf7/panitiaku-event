<?php
/**
 * Kelas Agenda (bagian dari Rundown).
 */
class Agenda
{
    public static function validasi(array $d): array
    {
        $err = [];
        $nama = trim($d['nama_agenda'] ?? '');
        $mulai = $d['waktu_mulai'] ?? '';
        $selesai = $d['waktu_selesai'] ?? '';
        if ($nama === '' || mb_strlen($nama) > 150) $err[] = 'Nama agenda wajib diisi (maksimal 150 karakter).';
        if (!preg_match('/^\d{2}:\d{2}$/', $mulai) || !preg_match('/^\d{2}:\d{2}$/', $selesai)) {
            $err[] = 'Waktu mulai dan selesai wajib diisi.';
        } elseif ($mulai >= $selesai) {
            $err[] = 'Waktu selesai harus setelah waktu mulai.';
        }
        $pj = trim($d['penanggung_jawab'] ?? '');
        $lokasi = trim($d['lokasi'] ?? '');
        if ($pj === '' || mb_strlen($pj) > 100)         $err[] = 'Penanggung jawab wajib diisi.';
        if ($lokasi === '' || mb_strlen($lokasi) > 100) $err[] = 'Lokasi wajib diisi.';
        return $err;
    }

    public function edit(int $id, array $d): array
    {
        $err = self::validasi($d);
        if ($err) return $err;
        Database::pdo()->prepare(
            'UPDATE agenda SET nama_agenda=?, waktu_mulai=?, waktu_selesai=?, penanggung_jawab=?, lokasi=? WHERE id=?'
        )->execute([trim($d['nama_agenda']), $d['waktu_mulai'], $d['waktu_selesai'],
                    trim($d['penanggung_jawab']), trim($d['lokasi']), $id]);
        return [];
    }

    public function hapus(int $id): void
    {
        Database::pdo()->prepare('DELETE FROM agenda WHERE id = ?')->execute([$id]);
    }
}
