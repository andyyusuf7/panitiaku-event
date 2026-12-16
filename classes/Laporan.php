<?php
/**
 * Kelas Laporan
 * Menghitung seluruh rekap secara dinamis (Draft Laporan / Laporan Final) serta ekspor PDF & CSV.
 */
class Laporan implements Meringkas
{
    private string $tanggal_dibuat;

    public function __construct()
    {
        $this->tanggal_dibuat = date('d-m-Y H:i');
    }

    public function get_tanggal(): string
    {
        return $this->tanggal_dibuat;
    }

    public function status_dokumen(): string
    {
        return Pendaftaran::status() === 'diumumkan'
            ? 'Laporan Final (Hasil Telah Diumumkan)'
            : 'Draft Laporan (Belum Dipublikasikan)';
    }

    public function rekap_pendaftar(): array
    {
        $r = Database::pdo()->query(
            "SELECT COUNT(*) AS total,
                    SUM(hasil = 'diterima') AS diterima,
                    SUM(hasil = 'ditolak')  AS ditolak,
                    SUM(hasil = 'pending')  AS pending
             FROM calon_panitia"
        )->fetch();
        $total = (int)($r['total'] ?? 0);
        $diterima = (int)($r['diterima'] ?? 0);
        return [
            'total'    => $total,
            'diterima' => $diterima,
            'ditolak'  => (int)($r['ditolak'] ?? 0),
            'pending'  => (int)($r['pending'] ?? 0),
            'rasio'    => $total > 0 ? round(($diterima / $total) * 100, 1) : 0,
        ];
    }

    public function rekap_divisi(): array
    {
        return Database::pdo()->query(
            "SELECT d.nama_divisi, d.kuota, u.nama AS koor,
                    (SELECT COUNT(*) FROM calon_panitia c WHERE c.pilihan_divisi_id = d.id) AS pendaftar,
                    (SELECT COUNT(*) FROM calon_panitia c WHERE c.pilihan_divisi_id = d.id AND c.hasil = 'pending') AS pending,
                    (SELECT COUNT(*) FROM calon_panitia c JOIN users cu ON cu.id = c.user_id
                      WHERE c.pilihan_divisi_id = d.id AND c.hasil = 'diterima' AND cu.role = 'calon') AS diterima_baru,
                    (SELECT COUNT(*) FROM calon_panitia c WHERE c.pilihan_divisi_id = d.id AND c.hasil = 'diterima') AS diterima,
                    (SELECT COUNT(*) FROM calon_panitia c WHERE c.pilihan_divisi_id = d.id AND c.hasil = 'ditolak') AS ditolak,
                    (SELECT COUNT(*) FROM panitia p WHERE p.divisi_id = d.id) AS anggota
             FROM divisi d LEFT JOIN users u ON u.id = d.koor_id
             ORDER BY d.nama_divisi"
        )->fetchAll();
    }

    public function rekap_keputusan(): array
    {
        return Database::pdo()->query(
            "SELECT u.nama, c.no_identitas, c.kategori_pendaftar, c.instansi_asal, c.domisili,
                    d.nama_divisi, c.hasil, c.catatan_seleksi
             FROM calon_panitia c
             JOIN users u ON u.id = c.user_id
             JOIN divisi d ON d.id = c.pilihan_divisi_id
             ORDER BY FIELD(c.hasil, 'diterima', 'pending', 'ditolak'), d.nama_divisi, u.nama"
        )->fetchAll();
    }

    public function rekap_rundown(): array
    {
        $agenda = (new Rundown())->lihat_agenda();
        $menit = 0;
        foreach ($agenda as $a) {
            $menit += (strtotime($a['waktu_selesai']) - strtotime($a['waktu_mulai'])) / 60;
        }
        return ['info' => Rundown::info(), 'agenda' => $agenda, 'jumlah' => count($agenda), 'menit' => (int)$menit];
    }

    /** Status persiapan event dihitung otomatis dari 4 butir kesiapan. */
    public function status_persiapan(): array
    {
        $butir = [
            'Hasil seleksi sudah diumumkan'         => Pendaftaran::status() === 'diumumkan',
            'Tidak ada pendaftar berstatus pending' => Pendaftaran::jumlah_pending() === 0,
            'Rundown memiliki minimal 3 agenda'     => $this->rekap_rundown()['jumlah'] >= 3,
            'Seluruh 8 divisi memiliki anggota'     => !array_filter(Divisi::semua(), fn($d) => (int)$d['jml_anggota'] === 0),
        ];
        $ok = count(array_filter($butir));
        return ['persen' => (int)round($ok / count($butir) * 100), 'butir' => $butir];
    }

    /** Kontrak Meringkas: ringkasan singkat kesiapan laporan. */
    public function ringkasan(): array
    {
        return ['tanggal' => $this->tanggal_dibuat, 'persiapan' => $this->status_persiapan()['persen']];
    }

    public function ekspor_pdf(): string
    {
        return BASE_URL . '/admin/laporan.php?cetak=1';
    }

    public function ekspor_csv(): string
    {
        return BASE_URL . '/admin/laporan.php?csv=1';
    }
}
