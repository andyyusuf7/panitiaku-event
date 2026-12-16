<?php
require_once __DIR__ . '/config.php';
$u = wajib_login();
$err = [];

if ($_SERVER['REQUEST_METHOD'] === 'POST') {
    csrf_verify();
    $aksi = $_POST['aksi'] ?? '';
    if ($aksi === 'nama') {
        $err = $u->ganti_nama($_POST['nama'] ?? '');
        if (!$err) { flash('Nama berhasil diperbarui.'); redirect('/profil.php'); }
    } elseif ($aksi === 'foto') {
        $err = $u->ganti_foto($_FILES['foto'] ?? []);
        if (!$err) { flash('Foto profil berhasil diperbarui.'); redirect('/profil.php'); }
    } elseif ($aksi === 'hapus_foto') {
        $u->hapus_foto();
        flash('Foto profil dihapus.');
        redirect('/profil.php');
    } elseif ($aksi === 'password') {
        $err = $u->ganti_password($_POST['password_lama'] ?? '', $_POST['password_baru'] ?? '', $_POST['konfirmasi'] ?? '');
        if (!$err) {
            session_regenerate_id(true);
            flash('Password berhasil diganti.');
            redirect('/profil.php');
        }
    }
}
$labelRole = ['admin' => 'Admin', 'koor' => 'Koordinator Divisi', 'panitia' => 'Panitia', 'calon' => 'Calon Panitia'];

page_header('Profil Saya', 'Ubah nama, foto, dan password akun.');
foreach ($err as $m) echo '<div class="alert alert-err">' . e($m) . '</div>';
?>
<section class="card profil-head">
    <?= avatar_html($u, 'avatar-xl') ?>
    <div>
        <h2 style="margin:0"><?= e($u->get_nama()) ?></h2>
        <p class="muted" style="margin:2px 0"><?= e($u->get_email()) ?></p>
        <span class="badge"><?= e($labelRole[$u->get_role()] ?? '') ?></span>
    </div>
</section>

<div class="profil-grid">
    <form method="post" class="card" data-validate>
        <h3>Nama</h3>
        <?= csrf_field() ?><input type="hidden" name="aksi" value="nama">
        <div class="field"><label for="nama">Nama lengkap</label>
            <input type="text" id="nama" name="nama" maxlength="100" value="<?= e($u->get_nama()) ?>" required data-pesan="Nama wajib diisi."></div>
        <button class="btn" type="submit">Simpan Nama</button>
    </form>

    <div class="card">
        <h3>Foto Profil</h3>
        <form method="post" enctype="multipart/form-data">
            <?= csrf_field() ?><input type="hidden" name="aksi" value="foto">
            <div class="field"><label for="foto">Pilih gambar (JPG, PNG, atau WebP, maksimal 2 MB)</label>
                <input type="file" id="foto" name="foto" accept="image/jpeg,image/png,image/webp" data-preview="fotoPratinjau" required></div>
            <img id="fotoPratinjau" class="foto-pratinjau" alt="Pratinjau foto" hidden>
            <p class="aksi"><button class="btn" type="submit">Unggah Foto</button></p>
        </form>
        <?php if ($u->get_foto()): ?>
        <form method="post" class="aksi">
            <?= csrf_field() ?><input type="hidden" name="aksi" value="hapus_foto">
            <button class="btn btn-ghost btn-small" type="submit" data-confirm="Hapus foto profil?">Hapus foto</button>
        </form>
        <?php endif; ?>
    </div>

    <form method="post" class="card" data-validate>
        <h3>Ganti Password</h3>
        <?= csrf_field() ?><input type="hidden" name="aksi" value="password">
        <div class="field"><label for="password_lama">Password lama</label>
            <input type="password" id="password_lama" name="password_lama" required autocomplete="current-password" data-pesan="Isi password lama."></div>
        <div class="field"><label for="password_baru">Password baru (minimal 8 karakter)</label>
            <input type="password" id="password_baru" name="password_baru" minlength="8" required autocomplete="new-password" data-pesan="Password baru minimal 8 karakter."></div>
        <div class="field"><label for="konfirmasi">Ulangi password baru</label>
            <input type="password" id="konfirmasi" name="konfirmasi" minlength="8" required autocomplete="new-password" data-pesan="Ulangi password baru."></div>
        <button class="btn" type="submit">Ganti Password</button>
    </form>
</div>
<?php page_footer();
