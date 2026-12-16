<?php
require_once __DIR__ . '/config.php';

$pendaftaran = Pendaftaran::ambil();
$status = $pendaftaran['status'];
$diumumkan = ($status === 'diumumkan');
$divisiSemua = Divisi::semua();
$filterDiv = isset($_GET['divisi_id']) && $_GET['divisi_id'] !== '' ? (int)$_GET['divisi_id'] : null;
$filterHasil = isset($_GET['hasil']) && in_array($_GET['hasil'], ['diterima', 'ditolak'], true) ? $_GET['hasil'] : null;

$semuaKeputusan = $diumumkan ? Pendaftaran::daftar_pengumuman($filterDiv, $filterHasil) : [];
$daftarDiterima = array_values(array_filter($semuaKeputusan, fn($x) => $x['hasil'] === 'diterima'));
$daftarDitolak  = array_values(array_filter($semuaKeputusan, fn($x) => $x['hasil'] === 'ditolak'));
$rekap = (new Laporan())->rekap_pendaftar();

page_header('Pengumuman Hasil Seleksi', 'Daftar resmi calon panitia yang diterima dan belum diterima (ditolak).');

if (!$diumumkan): ?>
<div class="card">
    <span class="badge badge-wait"><?= e(label_status($status)) ?></span>
    <h2>Pengumuman Resmi Belum Dipublikasikan</h2>
    <p class="muted">Daftar calon diterima dan ditolak hanya ditampilkan secara terbuka setelah tahap seleksi selesai, disahkan, dan dipublikasikan oleh Admin.</p>
    <p class="aksi">
        <a class="btn" href="<?= BASE_URL ?>/index.php">Kembali ke Beranda</a>
        <?php if (!pengguna()): ?><a class="btn btn-ghost" href="<?= BASE_URL ?>/login.php">Login untuk Cek Status</a><?php endif; ?>
    </p>
</div>
<?php else: ?>
<div class="draft-banner final">
    <span>Pengumuman Resmi Dipublikasikan</span>
    <span>Tanggal: <?= e($pendaftaran['tgl_pengumuman'] ? date('d-m-Y', strtotime($pendaftaran['tgl_pengumuman'])) : date('d-m-Y')) ?></span>
</div>

<section class="grid">
    <div class="card"><div class="nilai"><?= $rekap['total'] ?></div><div class="label">Total Pendaftar</div></div>
    <div class="card"><div class="nilai"><?= $rekap['diterima'] ?></div><div class="label">Diterima</div></div>
    <div class="card"><div class="nilai"><?= $rekap['ditolak'] ?></div><div class="label">Belum Diterima</div></div>
    <div class="card"><div class="nilai"><?= $rekap['rasio'] ?>%</div><div class="label">Tingkat Penerimaan</div></div>
</section>

<form method="get" class="card filter-bar">
    <div class="field">
        <label for="f_divisi">Filter Divisi</label>
        <select id="f_divisi" name="divisi_id">
            <option value="">Semua 8 Divisi</option>
            <?php foreach ($divisiSemua as $d): ?>
            <option value="<?= (int)$d['id'] ?>" <?= $filterDiv === (int)$d['id'] ? 'selected' : '' ?>><?= e($d['nama_divisi']) ?></option>
            <?php endforeach; ?>
        </select>
    </div>
    <div class="field">
        <label for="f_hasil">Filter Status</label>
        <select id="f_hasil" name="hasil">
            <option value="">Semua (Diterima &amp; Ditolak)</option>
            <option value="diterima" <?= $filterHasil === 'diterima' ? 'selected' : '' ?>>Diterima</option>
            <option value="ditolak" <?= $filterHasil === 'ditolak' ? 'selected' : '' ?>>Belum Diterima (Ditolak)</option>
        </select>
    </div>
    <button type="submit" class="btn">Terapkan Filter</button>
    <?php if ($filterDiv !== null || $filterHasil !== null): ?>
    <a class="btn btn-ghost" href="<?= BASE_URL ?>/pengumuman.php">Reset</a>
    <?php endif; ?>
</form>

<?php if ($filterHasil !== 'ditolak'): ?>
<h2 class="section-title">1. Daftar Calon Diterima (<?= count($daftarDiterima) ?>)</h2>
<div class="hasil-banner terima"><p><strong>Selamat kepada peserta yang lolos!</strong> Akun yang diterima otomatis menjadi Panitia resmi; login untuk melihat dashboard panitia dan mencetak kartu.</p></div>
<div class="table-wrap hasil-terima"><table>
    <thead><tr><th>No</th><th>Nama</th><th>Kategori</th><th>Instansi / Asal</th><th>Domisili</th><th>Divisi</th><th>Status</th><th>Catatan</th></tr></thead>
    <tbody>
    <?php if (!$daftarDiterima): ?>
        <tr><td colspan="8">Tidak ada data calon diterima untuk filter ini.</td></tr>
    <?php endif; ?>
    <?php foreach ($daftarDiterima as $i => $c): ?>
    <tr style="--i:<?= min($i, 14) ?>">
        <td><?= $i + 1 ?></td>
        <td><strong><?= e($c['nama']) ?></strong></td>
        <td><?= e($c['kategori_pendaftar']) ?></td>
        <td><?= e($c['instansi_asal']) ?></td>
        <td><?= e($c['domisili']) ?></td>
        <td><?= e($c['nama_divisi']) ?></td>
        <td><span class="badge badge-ok">Diterima</span></td>
        <td class="motivasi-cell"><?= e($c['catatan_seleksi'] ?: 'Lolos seleksi divisi.') ?></td>
    </tr>
    <?php endforeach; ?>
    </tbody>
</table></div>
<?php endif; ?>

<?php if ($filterHasil !== 'diterima'): ?>
<h2 class="section-title">2. Daftar Calon Belum Diterima / Ditolak (<?= count($daftarDitolak) ?>)</h2>
<div class="hasil-banner tolak"><p>Terima kasih atas antusiasme dan partisipasinya. Mohon maaf belum dapat bergabung pada periode ini; sampai jumpa di kesempatan event berikutnya.</p></div>
<div class="table-wrap hasil-tolak"><table>
    <thead><tr><th>No</th><th>Nama</th><th>Kategori</th><th>Instansi / Asal</th><th>Domisili</th><th>Divisi Pilihan</th><th>Status</th><th>Catatan Evaluasi</th></tr></thead>
    <tbody>
    <?php if (!$daftarDitolak): ?>
        <tr><td colspan="8">Tidak ada data calon ditolak untuk filter ini.</td></tr>
    <?php endif; ?>
    <?php foreach ($daftarDitolak as $i => $c): ?>
    <tr style="--i:<?= min($i, 14) ?>">
        <td><?= $i + 1 ?></td>
        <td><?= e($c['nama']) ?></td>
        <td><?= e($c['kategori_pendaftar']) ?></td>
        <td><?= e($c['instansi_asal']) ?></td>
        <td><?= e($c['domisili']) ?></td>
        <td><?= e($c['nama_divisi']) ?></td>
        <td><span class="badge badge-bad">Ditolak</span></td>
        <td class="motivasi-cell"><?= e($c['catatan_seleksi'] ?: 'Belum memenuhi kuota/kriteria periode ini.') ?></td>
    </tr>
    <?php endforeach; ?>
    </tbody>
</table></div>
<?php endif; ?>

<?php endif;
page_footer();
