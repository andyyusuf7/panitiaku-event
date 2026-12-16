<?php
require_once __DIR__ . '/config.php';

$lap = new Laporan();
$r = $lap->rekap_pendaftar();
$divisi = Divisi::semua();
$status = Pendaftaran::status();

page_header('Open Recruitment Panitia', 'Terbuka untuk umum (pelajar, mahasiswa, komunitas, maupun profesional). Pilih dari 8 divisi dan pantau hasil seleksimu di satu tempat.');
?>
<p><span class="status-live" id="statusLive"><?= e(label_status($status)) ?></span></p>
<p class="aksi">
    <?php if (pengguna()): ?>
        <a class="btn" href="<?= BASE_URL ?>/dashboard.php">Ke Dashboard</a>
    <?php else: ?>
        <a class="btn" href="<?= BASE_URL ?>/register.php">Daftar Akun Umum</a>
        <a class="btn btn-ghost" href="<?= BASE_URL ?>/login.php">Login</a>
    <?php endif; ?>
    <a class="btn btn-ghost" href="<?= BASE_URL ?>/pengumuman.php">Lihat Pengumuman</a>
</p>

<section class="grid reveal" aria-label="Statistik">
    <div class="card"><div class="nilai" data-stat="pendaftar"><?= $r['total'] ?></div><div class="label">Total pendaftar</div></div>
    <div class="card"><div class="nilai" data-stat="diterima"><?= $r['diterima'] ?></div><div class="label">Calon diterima</div></div>
    <div class="card"><div class="nilai" data-stat="divisi"><?= count($divisi) ?></div><div class="label">Divisi tersedia</div></div>
    <div class="card"><div class="nilai" data-stat="panitia"><?= count(Panitia::daftar()) ?></div><div class="label">Panitia aktif</div></div>
</section>

<h2 class="section-title">8 Divisi yang Dibuka</h2>
<p class="lead">Satu periode pendaftaran berlaku untuk seluruh divisi kepanitiaan.</p>
<section class="grid">
    <?php foreach ($divisi as $d): ?>
    <article class="card reveal">
        <h3><?= e($d['nama_divisi']) ?></h3>
        <p><?= e($d['deskripsi']) ?></p>
        <span class="badge">Koor: <?= e($d['koor'] ?? 'belum ada') ?></span>
        <span class="badge badge-wait"><?= (int)$d['jml_anggota'] + (int)$d['diterima_baru'] ?> / <?= (int)$d['kuota'] ?> kuota</span>
    </article>
    <?php endforeach; ?>
</section>

<h2 class="section-title">Alur Rekrutmen</h2>
<ol class="timeline reveal">
    <li><strong>Persiapan.</strong> Admin membuka pendaftaran; koordinator 8 divisi menyiapkan divisi dan rundown.</li>
    <li><strong>Pendaftaran Umum.</strong> Calon panitia dari berbagai latar belakang mengisi formulir dan memilih divisi.</li>
    <li><strong>Seleksi.</strong> Koordinator menilai calon divisinya (diterima/ditolak + catatan), lalu admin mengesahkan hasil.</li>
    <li><strong>Pengumuman.</strong> Admin mempublikasikan pengumuman resmi diterima &amp; ditolak; calon diterima menjadi panitia.</li>
    <li><strong>Pelaporan.</strong> Admin menyusun draft hingga laporan final rekap divisi dan rundown (PDF &amp; CSV).</li>
</ol>
<?php page_footer();
