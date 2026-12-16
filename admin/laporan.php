<?php
require_once __DIR__ . '/../config.php';
$u = wajib_role(['admin']);
$lap = $u->buat_laporan();
$rp = $lap->rekap_pendaftar();
$rd = $lap->rekap_divisi();
$rk = $lap->rekap_keputusan();
$rr = $lap->rekap_rundown();
$ps = $lap->status_persiapan();
$isFinal = Pendaftaran::status() === 'diumumkan';
$cetak = isset($_GET['cetak']);

// Ekspor CSV rekap divisi & daftar keputusan seleksi
if (isset($_GET['csv'])) {
    header('Content-Type: text/csv; charset=utf-8');
    header('Content-Disposition: attachment; filename="draft-laporan-panitiaku-' . date('Ymd') . '.csv"');
    $out = fopen('php://output', 'w');
    fputcsv($out, ['=== REKAP 8 DIVISI ===']);
    fputcsv($out, ['Divisi', 'Koordinator', 'Kuota', 'Pendaftar', 'Diterima', 'Ditolak', 'Anggota Aktif']);
    foreach ($rd as $d) {
        fputcsv($out, array_map('csv_aman', [$d['nama_divisi'], $d['koor'] ?? '-', (int)$d['kuota'], (int)$d['pendaftar'], (int)$d['diterima'], (int)$d['ditolak'], (int)$d['anggota']]));
    }
    fputcsv($out, []);
    fputcsv($out, ['=== DAFTAR KEPUTUSAN SELEKSI (DITERIMA / DITOLAK / PENDING) ===']);
    fputcsv($out, ['Nama', 'No Identitas', 'Kategori', 'Instansi/Asal', 'Domisili', 'Divisi', 'Hasil', 'Catatan']);
    foreach ($rk as $k) {
        fputcsv($out, array_map('csv_aman', [$k['nama'], $k['no_identitas'], $k['kategori_pendaftar'], $k['instansi_asal'], $k['domisili'], $k['nama_divisi'], $k['hasil'], $k['catatan_seleksi'] ?? '-']));
    }
    fclose($out);
    exit;
}

function isi_laporan(Laporan $lap, array $rp, array $rd, array $rk, array $rr, array $ps, bool $isFinal): void {
    $badge = ['pending' => 'badge-wait', 'diterima' => 'badge-ok', 'ditolak' => 'badge-bad'];
?>
    <div class="draft-banner <?= $isFinal ? 'final' : '' ?>">
        <span><?= e($lap->status_dokumen()) ?></span>
        <span>Dibuat: <?= e($lap->get_tanggal()) ?> &middot; Tahap: <?= e(label_status(Pendaftaran::status())) ?></span>
    </div>

    <h2>1. Rekapitulasi Pendaftar</h2>
    <div class="table-wrap"><table>
        <thead><tr><th>Total Pendaftar</th><th>Diterima</th><th>Ditolak</th><th>Belum Diseleksi</th><th>Rasio Penerimaan</th></tr></thead>
        <tbody><tr>
            <td><?= $rp['total'] ?></td>
            <td><?= $rp['diterima'] ?></td>
            <td><?= $rp['ditolak'] ?></td>
            <td><?= $rp['pending'] ?></td>
            <td><?= $rp['rasio'] ?>%</td>
        </tr></tbody>
    </table></div>

    <h2>2. Rekapitulasi 8 Divisi</h2>
    <div class="table-wrap"><table>
        <thead><tr><th>No</th><th>Divisi</th><th>Koordinator</th><th>Kuota</th><th>Pendaftar</th><th>Diterima</th><th>Ditolak</th><th>Anggota Aktif</th></tr></thead>
        <tbody>
        <?php foreach ($rd as $i => $d): ?>
        <tr>
            <td><?= $i + 1 ?></td>
            <td><?= e($d['nama_divisi']) ?></td>
            <td><?= e($d['koor'] ?? '-') ?></td>
            <td><?= (int)$d['kuota'] ?></td>
            <td><?= (int)$d['pendaftar'] ?></td>
            <td><?= (int)$d['diterima'] ?></td>
            <td><?= (int)$d['ditolak'] ?></td>
            <td><?= (int)$d['anggota'] ?></td>
        </tr>
        <?php endforeach; ?>
        </tbody>
    </table></div>

    <h2>3. Daftar Keputusan Seleksi (Diterima &amp; Ditolak)</h2>
    <div class="table-wrap"><table>
        <thead><tr><th>No</th><th>Nama</th><th>Kategori</th><th>Instansi / Asal</th><th>Divisi</th><th>Status</th><th>Catatan</th></tr></thead>
        <tbody>
        <?php if (!$rk): ?><tr><td colspan="7">Belum ada pendaftar yang mengisi formulir.</td></tr><?php endif; ?>
        <?php foreach ($rk as $i => $k): ?>
        <tr>
            <td><?= $i + 1 ?></td>
            <td><?= e($k['nama']) ?></td>
            <td><?= e($k['kategori_pendaftar']) ?></td>
            <td><?= e($k['instansi_asal']) ?> (<?= e($k['domisili']) ?>)</td>
            <td><?= e($k['nama_divisi']) ?></td>
            <td><span class="badge <?= $badge[$k['hasil']] ?>"><?= e($k['hasil']) ?></span></td>
            <td class="motivasi-cell"><?= e($k['catatan_seleksi'] ?: '-') ?></td>
        </tr>
        <?php endforeach; ?>
        </tbody>
    </table></div>

    <h2>4. Rekap Rundown Acara</h2>
    <p><strong><?= e($rr['info']['nama_event']) ?></strong> (<?= e(date('d-m-Y', strtotime($rr['info']['tanggal']))) ?>) &middot; <?= $rr['jumlah'] ?> agenda &middot; total durasi <?= $rr['menit'] ?> menit</p>
    <div class="table-wrap"><table>
        <thead><tr><th>No</th><th>Waktu</th><th>Agenda</th><th>Penanggung Jawab</th><th>Lokasi</th></tr></thead>
        <tbody>
        <?php foreach ($rr['agenda'] as $i => $a): ?>
        <tr>
            <td><?= $i + 1 ?></td>
            <td><?= e(substr($a['waktu_mulai'], 0, 5)) ?> - <?= e(substr($a['waktu_selesai'], 0, 5)) ?></td>
            <td><?= e($a['nama_agenda']) ?></td>
            <td><?= e($a['penanggung_jawab']) ?></td>
            <td><?= e($a['lokasi']) ?></td>
        </tr>
        <?php endforeach; ?>
        </tbody>
    </table></div>

    <h2>5. Status Persiapan Event: <?= $ps['persen'] ?>%</h2>
    <ul>
        <?php foreach ($ps['butir'] as $label => $ok): ?>
        <li><?= $ok ? '&#10003;' : '&#10007;' ?> <?= e($label) ?></li>
        <?php endforeach; ?>
    </ul>
<?php }

if ($cetak) { ?>
<!DOCTYPE html>
<html lang="id"><head><meta charset="UTF-8"><meta name="viewport" content="width=device-width, initial-scale=1">
<title><?= $isFinal ? 'Laporan Final' : 'Draft Laporan' ?> Rekrutmen PanitiaKu</title>
<link rel="stylesheet" href="https://fonts.googleapis.com/css2?family=Poppins:wght@400;500;600;700&amp;display=swap">
<link rel="stylesheet" href="<?= BASE_URL ?>/assets/css/style.css?v=<?= (int)@filemtime(__DIR__ . '/../assets/css/style.css') ?>"></head>
<body data-base="<?= e(BASE_URL) ?>" data-autoprint="1"><main class="site-main">
<h1><?= $isFinal ? 'Laporan Final' : 'Draft Laporan' ?> Rekrutmen dan Persiapan Panitia</h1>
<?php isi_laporan($lap, $rp, $rd, $rk, $rr, $ps, $isFinal); ?>
</main><script src="<?= BASE_URL ?>/assets/js/app.js?v=<?= (int)@filemtime(__DIR__ . '/../assets/js/app.js') ?>"></script></body></html>
<?php exit; }

page_header('Draft Laporan', 'Rekap pendaftar umum, 8 divisi, daftar diterima/ditolak, rundown, dan status persiapan.');
?>
<p class="no-print aksi">
    <a class="btn" href="<?= e($lap->ekspor_pdf()) ?>" target="_blank" rel="noopener">Ekspor PDF</a>
    <a class="btn btn-biru" href="<?= e($lap->ekspor_csv()) ?>">Unduh CSV</a>
    <button type="button" class="btn btn-ghost" data-print>Cetak Halaman Ini</button>
</p>
<?php isi_laporan($lap, $rp, $rd, $rk, $rr, $ps, $isFinal); ?>
<p class="lead no-print">Pada dialog cetak, pilih printer &ldquo;Save as PDF&rdquo; untuk menyimpan sebagai dokumen PDF, atau gunakan tombol Unduh CSV untuk diolah di Excel.</p>
<?php page_footer();
