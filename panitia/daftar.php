<?php
require_once __DIR__ . '/../config.php';
$u = wajib_role(['admin', 'koor', 'panitia']);

$q = trim($_GET['q'] ?? '');
$divisiId = isset($_GET['divisi_id']) && $_GET['divisi_id'] !== '' ? (int)$_GET['divisi_id'] : null;
$kategori = in_array($_GET['kategori'] ?? '', Pendaftaran::KATEGORI_UMUM, true) ? $_GET['kategori'] : null;
$tahun = isset($_GET['tahun']) && ctype_digit((string)$_GET['tahun']) ? (int)$_GET['tahun'] : null;
$urut = array_key_exists($_GET['urut'] ?? '', Panitia::URUTAN) ? $_GET['urut'] : 'divisi';
$list = Panitia::daftar($q, $divisiId, $kategori, $tahun, $urut);

// Ekspor CSV mengikuti filter dan urutan yang sedang dipilih
if (isset($_GET['csv'])) {
    Audit::catat('ekspor', 'Mengekspor daftar panitia ke CSV (' . count($list) . ' baris)');
    header('Content-Type: text/csv; charset=utf-8');
    header('Content-Disposition: attachment; filename="daftar-panitia-' . date('Ymd') . '.csv"');
    $out = fopen('php://output', 'w');
    fwrite($out, "\xEF\xBB\xBF");
    fputcsv($out, ['No', 'Nama', 'No Identitas', 'Jabatan', 'Divisi', 'Kategori', 'Instansi/Asal', 'Tahun Bergabung']);
    foreach ($list as $i => $p) {
        fputcsv($out, array_map('csv_aman', [$i + 1, $p['nama'], $p['no_identitas'], $p['jabatan'], $p['nama_divisi'], $p['kategori'] ?? '-', $p['asal'] ?? '-', $p['bergabung']]));
    }
    fclose($out);
    exit;
}

$divisi = Divisi::semua();
$tahunList = Panitia::tahun_tersedia();
$qs = http_build_query(array_filter(['q' => $q, 'divisi_id' => $divisiId, 'kategori' => $kategori, 'tahun' => $tahun, 'urut' => $urut !== 'divisi' ? $urut : null],
    fn($v) => $v !== null && $v !== ''));

page_header('Daftar Panitia', 'Lihat seluruh panitia lintas divisi, filter, urutkan, dan ekspor ke CSV.');
?>
<form method="get" class="filter-bar" id="formPanitia">
    <div class="field cari"><label for="cariPanitia">Cari panitia</label>
        <input type="text" id="cariPanitia" name="q" value="<?= e($q) ?>" placeholder="Nama, No. Identitas, jabatan, divisi, atau asal" autocomplete="off"></div>
    <div class="field"><label for="filterDivisi">Divisi</label>
        <select id="filterDivisi" name="divisi_id">
            <option value="">Semua divisi</option>
            <?php foreach ($divisi as $d): ?>
            <option value="<?= (int)$d['id'] ?>" <?= $divisiId === (int)$d['id'] ? 'selected' : '' ?>><?= e($d['nama_divisi']) ?></option>
            <?php endforeach; ?>
        </select></div>
    <div class="field"><label for="filterKategori">Kategori</label>
        <select id="filterKategori" name="kategori">
            <option value="">Semua kategori</option>
            <?php foreach (Pendaftaran::KATEGORI_UMUM as $k): ?>
            <option value="<?= e($k) ?>" <?= $kategori === $k ? 'selected' : '' ?>><?= e($k) ?></option>
            <?php endforeach; ?>
        </select></div>
    <div class="field"><label for="filterTahun">Tahun bergabung</label>
        <select id="filterTahun" name="tahun">
            <option value="">Semua tahun</option>
            <?php foreach ($tahunList as $t): ?>
            <option value="<?= $t ?>" <?= $tahun === $t ? 'selected' : '' ?>><?= $t ?></option>
            <?php endforeach; ?>
        </select></div>
    <div class="field"><label for="urutPanitia">Urutkan</label>
        <select id="urutPanitia" name="urut">
            <?php foreach (Panitia::URUTAN as $kunci => [$label]): ?>
            <option value="<?= e($kunci) ?>" <?= $urut === $kunci ? 'selected' : '' ?>><?= e($label) ?></option>
            <?php endforeach; ?>
        </select></div>
    <noscript><button type="submit" class="btn">Terapkan</button></noscript>
</form>
<p class="aksi no-print">
    <a class="btn btn-biru" id="unduhCsv" href="<?= BASE_URL ?>/panitia/daftar.php?<?= e(($qs !== '' ? $qs . '&' : '') . 'csv=1') ?>">Unduh CSV</a>
    <span class="muted small" id="jumlahPanitia"><?= count($list) ?> panitia</span>
</p>
<div class="table-wrap"><table>
    <thead><tr><th>No</th><th>Nama</th><th>No. Identitas</th><th>Jabatan</th><th>Divisi</th><th>Kategori</th><th>Asal</th><th>Bergabung</th></tr></thead>
    <tbody id="tbPanitia">
    <?php if (!$list): ?><tr><td colspan="8">Tidak ada panitia yang cocok.</td></tr><?php endif; ?>
    <?php foreach ($list as $i => $p): ?>
    <tr><td><?= $i + 1 ?></td><td><?= e($p['nama']) ?></td><td><?= e($p['no_identitas']) ?></td><td><?= e($p['jabatan']) ?></td>
        <td><?= e($p['nama_divisi']) ?></td><td><?= e($p['kategori'] ?? '-') ?></td><td><?= e($p['asal'] ?? '-') ?></td><td><?= e($p['bergabung']) ?></td></tr>
    <?php endforeach; ?>
    </tbody>
</table></div>
<?php page_footer();
