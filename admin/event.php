<?php
require_once __DIR__ . '/../config.php';
$u = wajib_role(['admin']);
$err = [];

if ($_SERVER['REQUEST_METHOD'] === 'POST') {
    csrf_verify();
    $aksi = $_POST['aksi'] ?? '';
    $r = new Rundown();
    if ($aksi === 'info') {
        $err = $r->ubah_info($_POST['nama_event'] ?? '', $_POST['tanggal'] ?? '');
        if (!$err) { Audit::catat('event', 'Mengubah info event menjadi "' . trim($_POST['nama_event']) . '"'); flash('Info event diperbarui.'); redirect('/admin/event.php'); }
    } elseif ($aksi === 'pamflet') {
        $err = $r->set_pamflet($_FILES['pamflet'] ?? []);
        if (!$err) { Audit::catat('event', 'Mengunggah pamflet event'); flash('Pamflet berhasil diunggah.'); redirect('/admin/event.php'); }
    } elseif ($aksi === 'hapus_pamflet') {
        $r->hapus_pamflet();
        Audit::catat('event', 'Menghapus pamflet event');
        flash('Pamflet dihapus; dashboard calon memakai pamflet otomatis.');
        redirect('/admin/event.php');
    }
}
$info = Rundown::info();
$url = foto_url($info['pamflet'] ?? null, 'pamflet');

page_header('Event & Pamflet', 'Atur nama, tanggal, dan pamflet event yang tampil di dashboard calon peserta.');
foreach ($err as $m) echo '<div class="alert alert-err">' . e($m) . '</div>';
?>
<form method="post" class="card form-card" data-validate>
    <?= csrf_field() ?><input type="hidden" name="aksi" value="info">
    <h3>Info Event</h3>
    <div class="field"><label for="nama_event">Nama event</label>
        <input type="text" id="nama_event" name="nama_event" maxlength="150" value="<?= e($info['nama_event']) ?>" required data-pesan="Nama event wajib diisi."></div>
    <div class="field"><label for="tanggal">Tanggal</label>
        <input type="date" id="tanggal" name="tanggal" value="<?= e($info['tanggal']) ?>" required data-pesan="Tanggal wajib diisi."></div>
    <button class="btn" type="submit">Simpan Info Event</button>
</form>

<div class="card form-card">
    <h3>Pamflet Event</h3>
    <p class="muted small">Unggah poster (JPG, PNG, atau WebP, maksimal 4 MB). Tanpa unggahan, dashboard calon menampilkan pamflet otomatis dari nama, tanggal, dan divisi.</p>
    <?php if ($url): ?><img class="pamflet-img" src="<?= e($url) ?>" alt="Pamflet <?= e($info['nama_event']) ?>"><?php endif; ?>
    <form method="post" enctype="multipart/form-data">
        <?= csrf_field() ?><input type="hidden" name="aksi" value="pamflet">
        <div class="field"><label for="pamflet">Pilih gambar pamflet</label>
            <input type="file" id="pamflet" name="pamflet" accept="image/jpeg,image/png,image/webp" data-preview="pamfletPratinjau" required></div>
        <img id="pamfletPratinjau" class="foto-pratinjau" alt="Pratinjau pamflet" hidden>
        <p class="aksi"><button class="btn" type="submit">Unggah Pamflet</button></p>
    </form>
    <?php if ($url): ?>
    <form method="post" class="aksi">
        <?= csrf_field() ?><input type="hidden" name="aksi" value="hapus_pamflet">
        <button class="btn btn-ghost btn-small" type="submit" data-confirm="Hapus pamflet yang diunggah?">Hapus pamflet</button>
    </form>
    <?php endif; ?>
</div>
<?php page_footer();
