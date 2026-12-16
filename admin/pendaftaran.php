<?php
require_once __DIR__ . '/../config.php';
$u = wajib_role(['admin']);

if ($_SERVER['REQUEST_METHOD'] === 'POST') {
    csrf_verify();
    $aksi = $_POST['aksi'] ?? '';
    $ok = false;
    $pesan = 'Aksi tidak dapat dilakukan pada tahap ini.';
    if ($aksi === 'buka')      { $ok = $u->buka_pendaftaran();       $pesan = 'Pendaftaran umum dibuka untuk seluruh 8 divisi.'; }
    if ($aksi === 'tutup')     { $ok = $u->tutup_pendaftaran();      $pesan = 'Pendaftaran ditutup. Koordinator 8 divisi dapat mulai menyeleksi.'; }
    if ($aksi === 'sahkan')    {
        $ok = $u->validasi_hasil_seleksi();
        $pesan = $ok ? 'Hasil seleksi disahkan. Silakan publikasikan pengumuman.' : 'Gagal: masih ada ' . Pendaftaran::jumlah_pending() . ' calon yang belum diseleksi koordinator.';
    }
    if ($aksi === 'publikasi') { $ok = $u->publikasi_hasil();        $pesan = 'Hasil seleksi diterima & ditolak resmi dipublikasikan.'; }
    if ($aksi === 'ulang')     { $ok = $u->mulai_periode_baru();     $pesan = 'Periode baru dimulai. Silakan buka pendaftaran lagi.'; }
    $ok ? flash($pesan) : flash($pesan, 'err');
    redirect('/admin/pendaftaran.php');
}

$status = Pendaftaran::status();
$tahap = ['belum' => 'Persiapan', 'dibuka' => 'Pendaftaran', 'ditutup' => 'Seleksi', 'disahkan' => 'Disahkan', 'diumumkan' => 'Diumumkan'];
$urut = array_keys($tahap);
$posisi = array_search($status, $urut, true);
$r = (new Laporan())->rekap_pendaftar();

page_header('Kelola Pendaftaran', 'Admin membuka, menutup, mengesahkan, dan mengumumkan hasil seleksi.');
?>
<ol class="stepper" aria-label="Tahap rekrutmen">
    <?php foreach ($urut as $i => $k): ?>
    <li class="<?= $i < $posisi ? 'selesai' : ($i === $posisi ? 'aktif' : '') ?>"><?= e($tahap[$k]) ?></li>
    <?php endforeach; ?>
</ol>

<section class="grid">
    <div class="card"><div class="nilai"><?= $r['total'] ?></div><div class="label">Total pendaftar</div></div>
    <div class="card"><div class="nilai"><?= $r['pending'] ?></div><div class="label">Belum diseleksi</div></div>
    <div class="card"><div class="nilai"><?= $r['diterima'] ?></div><div class="label">Diterima</div></div>
    <div class="card"><div class="nilai"><?= $r['ditolak'] ?></div><div class="label">Ditolak</div></div>
</section>

<form method="post" class="card aksi">
    <?= csrf_field() ?>
    <button class="btn" name="aksi" value="buka" <?= $status === 'belum' ? '' : 'disabled' ?>>1. Buka Pendaftaran</button>
    <button class="btn" name="aksi" value="tutup" <?= $status === 'dibuka' ? '' : 'disabled' ?> data-confirm="Tutup pendaftaran sekarang?">2. Tutup Pendaftaran</button>
    <button class="btn btn-biru" name="aksi" value="sahkan" <?= $status === 'ditutup' ? '' : 'disabled' ?> data-confirm="Sahkan seluruh hasil seleksi?">3. Validasi Hasil Seleksi</button>
    <button class="btn btn-hijau" name="aksi" value="publikasi" <?= $status === 'disahkan' ? '' : 'disabled' ?> data-confirm="Umumkan daftar diterima dan ditolak ke publik?">4. Publikasi Pengumuman</button>
    <button class="btn btn-ghost" name="aksi" value="ulang" <?= $status === 'belum' ? 'disabled' : '' ?> data-confirm="Mulai periode baru? Calon yang belum menjadi panitia kembali berstatus pending. Panitia aktif tidak berubah.">Mulai Periode Baru</button>
</form>

<p class="aksi">
    <a class="btn btn-ghost" href="<?= BASE_URL ?>/admin/laporan.php">Lihat Draft Laporan</a>
    <?php if ($status === 'diumumkan'): ?>
    <a class="btn" href="<?= BASE_URL ?>/pengumuman.php">Buka Halaman Pengumuman Resmi</a>
    <?php endif; ?>
</p>
<p class="lead">Tombol hanya aktif pada tahap yang sesuai. Pengesahan membutuhkan seluruh calon sudah diseleksi oleh koordinator divisi.</p>
<?php page_footer();
