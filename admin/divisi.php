<?php
require_once __DIR__ . '/../config.php';
$u = wajib_role(['admin']);

if ($_SERVER['REQUEST_METHOD'] === 'POST') {
    csrf_verify();
    $aksi = $_POST['aksi'] ?? '';
    $id = (int)($_POST['divisi_id'] ?? 0);
    $err = ['Aksi tidak dikenali.'];
    $ok = 'Perubahan disimpan.';
    if ($aksi === 'tambah') {
        $err = Divisi::tambah_divisi($_POST['nama_divisi'] ?? '', $_POST['deskripsi'] ?? '', (int)($_POST['kuota'] ?? 0));
        $ok = 'Divisi baru ditambahkan.';
        if (!$err && trim($_POST['koor_email'] ?? '') !== '') {
            $q = Database::pdo()->prepare('SELECT id FROM divisi WHERE nama_divisi = ?');
            $q->execute([trim($_POST['nama_divisi'] ?? '')]);
            $err2 = $u->buat_koordinator([
                'nama' => $_POST['koor_nama'] ?? '', 'email' => $_POST['koor_email'] ?? '', 'password' => $_POST['koor_password'] ?? '',
                'no_identitas' => $_POST['koor_noid'] ?? '', 'divisi_id' => (int)$q->fetchColumn(),
            ]);
            if ($err2) {
                $err = ['Divisi dibuat, tetapi akun koordinator gagal: ' . implode(' ', $err2) . ' Buat koordinatornya lewat menu Akun Pengguna.'];
            } else {
                $ok = 'Divisi dan akun koordinatornya berhasil dibuat.';
            }
        }
    } elseif ($aksi === 'ubah') {
        $err = Divisi::ubah_divisi($id, $_POST['nama_divisi'] ?? '', $_POST['deskripsi'] ?? '', (int)($_POST['kuota'] ?? 0));
        $ok = 'Divisi dan kuota diperbarui.';
    } elseif ($aksi === 'hapus') {
        $err = Divisi::hapus_divisi($id);
        $ok = 'Divisi dihapus.';
    } elseif ($aksi === 'koor') {
        $err = Divisi::tetapkan_koor($id, (int)($_POST['koor_id'] ?? 0));
        $ok = 'Koordinator divisi ditetapkan.';
    }
    $err ? flash(implode(' ', $err), 'err') : flash($ok);
    redirect('/admin/divisi.php');
}

$divisi = Divisi::semua();
$kandidat = Divisi::kandidat_koor();

page_header('Divisi & Kuota', 'Admin menambah, mengubah, dan menghapus divisi, mengatur kuota, serta menetapkan koordinator.');
?>
<p class="lead">Kuota adalah batas total anggota sebuah divisi (anggota aktif + calon yang sudah diterima). Koordinator tidak dapat menerima calon bila kuota penuh.</p>
<?php foreach ($divisi as $d):
    $id = (int)$d['id'];
    $terisi = (int)$d['jml_anggota'] + (int)$d['diterima_baru'];
    $kuota = (int)$d['kuota'];
    $persen = $kuota > 0 ? min(100, (int)round($terisi / $kuota * 100)) : 0;
?>
<section class="agenda-card">
    <h3 style="margin-bottom:2px"><?= e($d['nama_divisi']) ?>
        <span class="badge <?= $terisi >= $kuota ? 'badge-bad' : 'badge-ok' ?>"><?= $terisi >= $kuota ? 'Kuota penuh' : 'Sisa ' . ($kuota - $terisi) ?></span></h3>
    <p class="muted small" style="margin:0 0 8px">Koordinator: <?= e($d['koor'] ?? 'belum ditetapkan') ?> &middot;
        <?= (int)$d['jml_anggota'] ?> anggota aktif + <?= (int)$d['diterima_baru'] ?> calon diterima &middot; <?= (int)$d['jml_pendaftar'] ?> pendaftar</p>
    <div class="kuota-bar" role="img" aria-label="Kuota terisi <?= $terisi ?> dari <?= $kuota ?>"><span style="width:<?= $persen ?>%"></span></div>
    <p class="small muted" style="margin:4px 0 10px">Terisi <?= $terisi ?> dari <?= $kuota ?></p>

    <form method="post" data-validate>
        <?= csrf_field() ?><input type="hidden" name="divisi_id" value="<?= $id ?>">
        <div class="agenda-grid">
            <div class="field"><label for="nm_<?= $id ?>">Nama divisi</label>
                <input id="nm_<?= $id ?>" type="text" name="nama_divisi" maxlength="100" value="<?= e($d['nama_divisi']) ?>" required data-pesan="Nama divisi wajib diisi."></div>
            <div class="field"><label for="ds_<?= $id ?>">Deskripsi</label>
                <input id="ds_<?= $id ?>" type="text" name="deskripsi" maxlength="255" value="<?= e($d['deskripsi'] ?? '') ?>"></div>
            <div class="field"><label for="kq_<?= $id ?>">Kuota (min. <?= $terisi ?>)</label>
                <input id="kq_<?= $id ?>" type="number" name="kuota" min="<?= max(1, $terisi) ?>" max="500" value="<?= $kuota ?>" required data-pesan="Kuota minimal <?= max(1, $terisi) ?> (jumlah yang sudah terisi)."></div>
        </div>
        <div class="aksi">
            <button class="btn btn-small btn-biru" name="aksi" value="ubah">Simpan</button>
            <button class="btn btn-small btn-merah" name="aksi" value="hapus" formnovalidate data-confirm="Hapus divisi ini? Hanya bisa jika belum ada anggota dan pendaftar.">Hapus</button>
        </div>
    </form>

    <form method="post" class="aksi" style="margin-top:10px">
        <?= csrf_field() ?><input type="hidden" name="divisi_id" value="<?= $id ?>"><input type="hidden" name="aksi" value="koor">
        <div class="field" style="margin:0;flex:1 1 260px"><label for="kr_<?= $id ?>">Tetapkan koordinator</label>
            <select id="kr_<?= $id ?>" name="koor_id" required>
                <option value="">-- pilih dari panitia aktif --</option>
                <?php foreach ($kandidat as $k): ?>
                <option value="<?= (int)$k['id'] ?>" <?= (int)($d['koor_id'] ?? 0) === (int)$k['id'] ? 'selected' : '' ?>><?= e($k['nama']) ?> (<?= e($k['jabatan']) ?>, <?= e($k['nama_divisi']) ?>)</option>
                <?php endforeach; ?>
            </select></div>
        <button class="btn btn-small" type="submit" data-confirm="Tetapkan sebagai koordinator? Koordinator lama kembali menjadi anggota.">Tetapkan</button>
    </form>
</section>
<?php endforeach; ?>

<h2 class="section-title">Tambah Divisi Baru</h2>
<form method="post" class="agenda-card" data-validate>
    <?= csrf_field() ?><input type="hidden" name="aksi" value="tambah">
    <div class="agenda-grid">
        <div class="field"><label for="n_nama">Nama divisi</label>
            <input id="n_nama" type="text" name="nama_divisi" maxlength="100" required data-pesan="Nama divisi wajib diisi."></div>
        <div class="field"><label for="n_desk">Deskripsi</label>
            <input id="n_desk" type="text" name="deskripsi" maxlength="255"></div>
        <div class="field"><label for="n_kuota">Kuota</label>
            <input id="n_kuota" type="number" name="kuota" min="1" max="500" value="5" required data-pesan="Kuota 1 sampai 500."></div>
    </div>
    <h3 style="margin-top:14px">Akun koordinator (opsional)</h3>
    <p class="small muted">Isi untuk sekalian membuat akun koordinator divisi baru ini. Kosongkan bila ingin menetapkan koordinator nanti.</p>
    <div class="agenda-grid">
        <div class="field"><label for="k_nama">Nama koordinator</label><input id="k_nama" type="text" name="koor_nama" maxlength="100"></div>
        <div class="field"><label for="k_email">Email (username login)</label><input id="k_email" type="email" name="koor_email" maxlength="100" data-pesan="Format email tidak valid."></div>
        <div class="field"><label for="k_pw">Password awal (min. 8 karakter)</label><input id="k_pw" type="password" name="koor_password" minlength="8" autocomplete="new-password" data-pesan="Password minimal 8 karakter."></div>
        <div class="field"><label for="k_noid">No. Identitas</label><input id="k_noid" type="text" name="koor_noid" pattern="[A-Za-z0-9-]{6,25}" maxlength="25" data-pesan="6 sampai 25 karakter huruf/angka."></div>
    </div>
    <button class="btn" type="submit">Tambah Divisi</button>
</form>
<?php page_footer();
