<?php
require_once __DIR__ . '/../config.php';
$u = wajib_role(['admin', 'koor', 'panitia']);
$role = $u->get_role();
$info = Rundown::info();
$tahun = date('Y', strtotime($info['tanggal']));
$divisi = Divisi::semua();
$divisiId = isset($_GET['divisi_id']) && $_GET['divisi_id'] !== '' ? (int)$_GET['divisi_id'] : null;
$semua = false;

if ($role === 'admin') {
    $kartu = Panitia::kartu($divisiId);
    $semua = true;
} elseif ($role === 'koor' && isset($_GET['semua'])) {
    $d = $u->divisi();
    $kartu = $d ? Panitia::kartu((int)$d['id']) : [];
    $semua = true;
} else {
    $kartu = Panitia::kartu(null, $u->get_id());
}

page_header('Kartu Tanda Panitia', $semua ? 'Kartu ID otomatis untuk panitia yang sudah disahkan.' : 'Kartu ID digitalmu. Cetak atau simpan sebagai PDF.');
?>
<div class="no-print">
    <?php if ($role === 'admin'): ?>
    <form method="get" class="card filter-bar">
        <div class="field"><label for="divisi_id">Divisi</label>
            <select id="divisi_id" name="divisi_id">
                <option value="">Semua divisi</option>
                <?php foreach ($divisi as $d): ?>
                <option value="<?= (int)$d['id'] ?>" <?= $divisiId === (int)$d['id'] ? 'selected' : '' ?>><?= e($d['nama_divisi']) ?></option>
                <?php endforeach; ?>
            </select></div>
        <button type="submit" class="btn">Tampilkan</button>
    </form>
    <?php endif; ?>
    <p class="aksi">
        <button type="button" class="btn" data-print>Cetak / Simpan PDF</button>
        <?php if ($role === 'koor'): ?>
            <?php if ($semua): ?><a class="btn btn-ghost" href="<?= BASE_URL ?>/panitia/kartu.php">Kartu saya saja</a>
            <?php else: ?><a class="btn btn-ghost" href="<?= BASE_URL ?>/panitia/kartu.php?semua=1">Kartu seluruh anggota divisi</a><?php endif; ?>
        <?php endif; ?>
        <a class="btn btn-ghost" href="<?= BASE_URL ?>/profil.php">Ganti foto profil</a>
    </p>
    <p class="muted small">Pada dialog cetak pilih &ldquo;Save as PDF&rdquo; untuk menyimpan sebagai PDF. Foto diambil dari profil; tanpa foto, kartu menampilkan inisial nama.</p>
</div>

<?php if (!$kartu): ?><div class="card">Belum ada data panitia untuk dicetak.</div><?php endif; ?>
<div class="kartu-grid">
<?php foreach ($kartu as $p):
    $foto = foto_url($p['foto']);
    $noKartu = 'PNT-' . $tahun . '-' . str_pad((string)$p['id'], 3, '0', STR_PAD_LEFT);
?>
    <article class="idcard" aria-label="Kartu panitia <?= e($p['nama']) ?>">
        <header class="idcard-top"><b>Panitia.</b><span><?= e($info['nama_event']) ?></span></header>
        <div class="idcard-body">
            <div class="idcard-foto">
                <?php if ($foto): ?><img src="<?= e($foto) ?>" alt="Foto <?= e($p['nama']) ?>">
                <?php else: ?><span><?= e(mb_strtoupper(mb_substr($p['nama'], 0, 1))) ?></span><?php endif; ?>
            </div>
            <div class="idcard-data">
                <strong><?= e($p['nama']) ?></strong>
                <span class="idcard-jabatan"><?= e($p['jabatan']) ?></span>
                <small>Divisi <?= e($p['nama_divisi']) ?></small>
            </div>
        </div>
        <footer class="idcard-bawah"><span><?= e($noKartu) ?></span><span>Event: <?= e(tgl_indo($info['tanggal'], false)) ?></span></footer>
    </article>
<?php endforeach; ?>
</div>
<?php page_footer();
