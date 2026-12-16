<?php
require_once __DIR__ . '/config.php';
$u = wajib_login();
$role = $u->get_role();
$d = $u->get_dashboard();
$judul = ['admin' => 'Dashboard Admin', 'koor' => 'Dashboard Koordinator Divisi',
          'panitia' => 'Dashboard Panitia', 'calon' => 'Dashboard Calon Panitia'][$role];

page_header($judul, 'Selamat datang, ' . $u->get_nama() . '.');
?>
<section class="grid">
    <?php foreach ($d['kartu'] as [$label, $nilai]): ?>
    <div class="card reveal"><div class="nilai"><?= e($nilai) ?></div><div class="label"><?= e($label) ?></div></div>
    <?php endforeach; ?>
</section>
<p><?= e($d['info']) ?></p>
<?php if ($role === 'panitia' && ($asal = CalonPanitia::profil_user($u->get_id())) && $asal['hasil'] === 'diterima'): ?>
<div class="alert alert-ok" role="status">
    <strong>Selamat! Anda diterima dan kini resmi menjadi panitia Divisi <?= e($asal['nama_divisi']) ?>.</strong>
    <?php if (!empty($asal['catatan_seleksi'])): ?> Catatan koordinator: <?= e($asal['catatan_seleksi']) ?><?php endif; ?>
</div>
<?php endif; ?>

<?php if ($role === 'admin'):
    $rd = (new Laporan())->rekap_divisi();
    $int = fn(string $k) => array_map(fn($x) => (int)$x[$k], $rd);
    $terisi = array_map(fn($x) => (int)$x['anggota'] + (int)$x['diterima_baru'], $rd);
    $sisa = array_map(fn($x, $t) => max(0, (int)$x['kuota'] - $t), $rd, $terisi);
    $labels = array_column($rd, 'nama_divisi');
    $grafikPendaftar = ['labels' => $labels, 'series' => [
        ['nama' => 'Diterima', 'warna' => '#10b981', 'nilai' => $int('diterima')],
        ['nama' => 'Belum diseleksi', 'warna' => '#f59e0b', 'nilai' => $int('pending')],
        ['nama' => 'Ditolak', 'warna' => '#e11d48', 'nilai' => $int('ditolak')],
    ]];
    $grafikKuota = ['labels' => $labels, 'series' => [
        ['nama' => 'Terisi', 'warna' => '#2563eb', 'nilai' => $terisi],
        ['nama' => 'Sisa kuota', 'warna' => '#e9ddf9', 'teks' => '#5b2a99', 'nilai' => $sisa],
    ]];
?>
<h2 class="section-title">Pendaftar per Divisi</h2>
<div class="card">
    <div class="chart" role="img" aria-label="Grafik batang pendaftar per divisi berdasarkan hasil seleksi"
         data-chart="<?= e(json_encode($grafikPendaftar, JSON_UNESCAPED_UNICODE)) ?>"></div>
</div>
<h2 class="section-title">Kuota Terisi per Divisi</h2>
<div class="card">
    <div class="chart" role="img" aria-label="Grafik kuota terisi dan sisa kuota per divisi"
         data-chart="<?= e(json_encode($grafikKuota, JSON_UNESCAPED_UNICODE)) ?>"></div>
</div>
<?php endif; ?>

<?php if ($role === 'koor' && $u->divisi()):
    $rs = $u->ringkasan();
    $g1 = ['labels' => ['Pendaftar divisi'], 'series' => [
        ['nama' => 'Diterima', 'warna' => '#10b981', 'nilai' => [$rs['diterima']]],
        ['nama' => 'Belum diseleksi', 'warna' => '#f59e0b', 'nilai' => [$rs['pending']]],
        ['nama' => 'Ditolak', 'warna' => '#e11d48', 'nilai' => [$rs['ditolak']]],
    ]];
    $g2 = ['labels' => ['Kuota divisi'], 'series' => [
        ['nama' => 'Terisi', 'warna' => '#2563eb', 'nilai' => [$rs['terisi']]],
        ['nama' => 'Sisa kuota', 'warna' => '#e9ddf9', 'teks' => '#5b2a99', 'nilai' => [$rs['sisa']]],
    ]];
?>
<h2 class="section-title">Ringkasan Divisi <?= e($u->divisi()['nama_divisi']) ?></h2>
<div class="card">
    <div class="chart" role="img" aria-label="Ringkasan hasil seleksi pendaftar divisi"
         data-chart="<?= e(json_encode($g1, JSON_UNESCAPED_UNICODE)) ?>"></div>
    <div class="chart" role="img" aria-label="Ringkasan kuota divisi"
         data-chart="<?= e(json_encode($g2, JSON_UNESCAPED_UNICODE)) ?>"></div>
    <p class="aksi"><a class="btn btn-small" href="<?= BASE_URL ?>/koor/seleksi.php">Buka Seleksi</a>
        <a class="btn btn-small btn-ghost" href="<?= BASE_URL ?>/koor/rundown.php">Susun Rundown</a></p>
</div>
<?php endif; ?>

<?php if ($role === 'calon'):
    $info = Rundown::info();
    $agenda = (new Rundown())->lihat_agenda();
    $divisiList = Divisi::semua();
    $ps = Pendaftaran::status();
    $p = $u->profil();
    $pamflet = foto_url($info['pamflet'] ?? null, 'pamflet');

    $langkah = [
        ['Akun dibuat', 'Akun calon panitia sudah aktif.'],
        ['Isi formulir', $p ? 'Formulir terkirim untuk divisi ' . $p['nama_divisi'] . '.' : ($ps === 'dibuka' ? 'Pendaftaran dibuka, lengkapi formulirmu.' : 'Menunggu pendaftaran dibuka admin.')],
        ['Seleksi koordinator', 'Koordinator divisi menilai pendaftar setelah pendaftaran ditutup.'],
        ['Pengesahan admin', 'Admin mengesahkan seluruh hasil seleksi.'],
        ['Pengumuman', 'Hasil diterima atau belum diterima diumumkan.'],
    ];
    $aktif = 1;
    if ($p) $aktif = 2;
    if ($p && $ps === 'disahkan') $aktif = 3;
    if ($p && $ps === 'diumumkan') $aktif = 4;
?>
<section class="pamflet-wrap">
<?php if ($pamflet): ?>
    <figure class="pamflet-img-box"><img class="pamflet-img" src="<?= e($pamflet) ?>" alt="Pamflet <?= e($info['nama_event']) ?>"></figure>
<?php else: ?>
    <article class="pamflet" aria-label="Pamflet event">
        <span class="pamflet-tag">Open Recruitment Panitia</span>
        <h2><?= e($info['nama_event']) ?></h2>
        <p class="pamflet-tgl"><?= e(tgl_indo($info['tanggal'])) ?></p>
        <div class="pamflet-chips">
            <?php foreach ($divisiList as $dv): ?><span><?= e($dv['nama_divisi']) ?></span><?php endforeach; ?>
        </div>
        <p class="pamflet-foot">Terbuka untuk umum: pelajar, mahasiswa, komunitas, dan profesional.</p>
    </article>
<?php endif; ?>
    <div class="pamflet-aksi">
        <h3><?= e($info['nama_event']) ?></h3>
        <p class="muted"><?= e(tgl_indo($info['tanggal'])) ?> &middot; <?= count($agenda) ?> agenda</p>
        <p class="aksi">
            <a class="btn" href="<?= BASE_URL ?>/calon/daftar.php"><?= $p ? 'Perbarui Formulir' : 'Isi Formulir' ?></a>
            <a class="btn btn-ghost" href="<?= BASE_URL ?>/pengumuman.php">Pengumuman</a>
        </p>
    </div>
</section>

<h2 class="section-title">Perjalanan Pendaftaranmu</h2>
<ol class="timeline-v">
    <?php foreach ($langkah as $i => [$t, $ket]): ?>
    <li class="<?= $i < $aktif ? 'selesai' : ($i === $aktif ? 'aktif' : '') ?>">
        <strong><?= e($t) ?></strong>
        <span><?= e($ket) ?></span>
        <?php if ($i === $aktif): ?><em class="badge badge-wait">Tahap saat ini</em><?php endif; ?>
    </li>
    <?php endforeach; ?>
</ol>

<h2 class="section-title">Rangkaian Acara</h2>
<?php if (!$agenda): ?><p class="muted">Rundown belum disusun.</p><?php endif; ?>
<ol class="timeline-v acara">
    <?php foreach ($agenda as $a): ?>
    <li>
        <strong><?= e(substr($a['waktu_mulai'], 0, 5)) ?> - <?= e(substr($a['waktu_selesai'], 0, 5)) ?> &middot; <?= e($a['nama_agenda']) ?></strong>
        <span><?= e($a['lokasi']) ?> &middot; <?= e($a['penanggung_jawab']) ?></span>
    </li>
    <?php endforeach; ?>
</ol>
<?php endif; ?>

<h2 class="section-title">Menu Cepat</h2>
<p class="aksi">
    <?php foreach (menu_role($role) as [$pth, $l]): if ($pth === '/dashboard.php') continue; ?>
        <a class="btn btn-biru" href="<?= BASE_URL ?>/<?= ltrim($pth, '/') ?>"><?= e($l) ?></a>
    <?php endforeach; ?>
</p>
<?php page_footer();
