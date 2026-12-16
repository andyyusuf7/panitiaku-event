<?php
require_once __DIR__ . '/../config.php';
$u = wajib_role(['admin']);

if ($_SERVER['REQUEST_METHOD'] === 'POST') {
    csrf_verify();
    $aksi = $_POST['aksi'] ?? '';
    if ($aksi === 'koor') {
        $err = $u->buat_koordinator($_POST);
        $err ? flash(implode(' ', $err), 'err') : flash('Akun koordinator dibuat dan ditetapkan pada divisinya.');
    } elseif ($aksi === 'hapus') {
        $u->hapus_akun((int)($_POST['user_id'] ?? 0)) ? flash('Akun dan datanya dihapus.') : flash($u->alasan_gagal() ?: 'Akun tidak ditemukan.', 'err');
    } elseif ($aksi === 'reset') {
        [$err, $pw] = $u->reset_password((int)($_POST['user_id'] ?? 0), $_POST['password_baru'] ?? '');
        $err ? flash(implode(' ', $err), 'err')
             : flash('Password akun diganti menjadi: ' . $pw . ' (catat sekarang; pesan ini tidak ditampilkan lagi).');
    }
    redirect('/admin/akun.php');
}

$q = trim($_GET['q'] ?? '');
$role = $_GET['role'] ?? '';
$akun = Admin::daftar_akun($q, $role);
$divisi = Divisi::semua();
$labelRole = ['admin' => 'Admin', 'koor' => 'Koordinator', 'panitia' => 'Panitia', 'calon' => 'Calon'];
$badge = ['admin' => 'badge-bad', 'koor' => 'badge-ok', 'panitia' => '', 'calon' => 'badge-wait'];

page_header('Akun Pengguna', 'Daftar akun (email = username login), buat akun koordinator, reset password, dan hapus akun.');
?>
<p class="lead">Password disimpan dalam bentuk hash sehingga tidak bisa dilihat siapa pun, termasuk Admin. Bila ada yang lupa password, gunakan <strong>Reset</strong>: kosongkan kolom untuk membuat password acak, lalu berikan ke pemilik akun.</p>

<form method="get" class="filter-bar card">
    <div class="field"><label for="q">Cari nama atau email</label>
        <input type="text" id="q" name="q" value="<?= e($q) ?>" placeholder="Contoh: koor.acara"></div>
    <div class="field"><label for="role">Peran</label>
        <select id="role" name="role">
            <option value="">Semua peran</option>
            <?php foreach ($labelRole as $k => $l): ?>
            <option value="<?= e($k) ?>" <?= $role === $k ? 'selected' : '' ?>><?= e($l) ?></option>
            <?php endforeach; ?>
        </select></div>
    <button type="submit" class="btn">Terapkan</button>
</form>

<div class="table-wrap"><table>
    <thead><tr><th>Nama</th><th>Email / Username</th><th>Peran</th><th>Divisi</th><th>Reset password</th><th>Hapus akun</th></tr></thead>
    <tbody>
    <?php if (!$akun): ?><tr><td colspan="6">Tidak ada akun yang cocok.</td></tr><?php endif; ?>
    <?php foreach ($akun as $a): $saya = (int)$a['id'] === $u->get_id(); ?>
    <tr>
        <td><strong><?= e($a['nama']) ?></strong><?= $saya ? ' <span class="muted small">(Anda)</span>' : '' ?></td>
        <td><?= e($a['email']) ?></td>
        <td><span class="badge <?= e($badge[$a['role']] ?? '') ?>"><?= e($labelRole[$a['role']] ?? $a['role']) ?></span></td>
        <td><?= e($a['nama_divisi'] ?? '-') ?><?= $a['jabatan'] ? '<br><small class="muted">' . e($a['jabatan']) . '</small>' : '' ?></td>
        <td>
            <?php if ($saya): ?><span class="muted small">Gunakan Profil Saya</span>
            <?php else: ?>
            <form method="post" class="aksi">
                <?= csrf_field() ?><input type="hidden" name="aksi" value="reset"><input type="hidden" name="user_id" value="<?= (int)$a['id'] ?>">
                <input type="password" name="password_baru" placeholder="Kosong = acak" autocomplete="new-password" aria-label="Password baru untuk <?= e($a['nama']) ?>" style="min-width:150px">
                <button class="btn btn-small btn-biru" type="submit" data-confirm="Reset password akun ini?">Reset</button>
            </form>
            <?php endif; ?>
        </td>
        <td>
            <?php if ($saya): ?><span class="muted small">-</span>
            <?php elseif ($a['role'] === 'admin'): ?><span class="muted small">Dilindungi</span>
            <?php elseif ($a['role'] === 'koor'): ?><span class="muted small">Ganti koordinator dulu</span>
            <?php else: ?>
            <form method="post" class="aksi">
                <?= csrf_field() ?><input type="hidden" name="aksi" value="hapus"><input type="hidden" name="user_id" value="<?= (int)$a['id'] ?>">
                <button class="btn btn-small btn-merah" type="submit" formnovalidate data-confirm="Hapus akun <?= e($a['nama']) ?> beserta datanya? Tindakan ini tidak dapat dibatalkan.">Hapus</button>
            </form>
            <?php endif; ?>
        </td>
    </tr>
    <?php endforeach; ?>
    </tbody>
</table></div>

<h2 class="section-title">Buat Akun Koordinator</h2>
<form method="post" class="card form-card" data-validate>
    <?= csrf_field() ?><input type="hidden" name="aksi" value="koor">
    <div class="field"><label for="n_nama">Nama koordinator</label>
        <input id="n_nama" type="text" name="nama" maxlength="100" required data-pesan="Nama wajib diisi."></div>
    <div class="field"><label for="n_email">Email (dipakai sebagai username login)</label>
        <input id="n_email" type="email" name="email" maxlength="100" required data-pesan="Masukkan email yang valid."></div>
    <div class="field"><label for="n_pw">Password awal (minimal 8 karakter)</label>
        <input id="n_pw" type="password" name="password" minlength="8" required autocomplete="new-password" data-pesan="Password minimal 8 karakter."></div>
    <div class="field"><label for="n_noid">No. Identitas (NIK / NIM / NIS / lainnya)</label>
        <input id="n_noid" type="text" name="no_identitas" pattern="[A-Za-z0-9-]{6,25}" maxlength="25" required data-pesan="6 sampai 25 karakter huruf/angka."></div>
    <div class="field"><label for="n_div">Divisi yang dipimpin</label>
        <select id="n_div" name="divisi_id" required data-pesan="Pilih divisi.">
            <option value="">-- pilih divisi --</option>
            <?php foreach ($divisi as $d): ?>
            <option value="<?= (int)$d['id'] ?>"><?= e($d['nama_divisi']) ?> (koordinator saat ini: <?= e($d['koor'] ?? 'belum ada') ?>)</option>
            <?php endforeach; ?>
        </select>
        <span class="hint">Jika divisi sudah punya koordinator, koordinator lama turun menjadi anggota.</span></div>
    <button class="btn" type="submit" data-confirm="Buat akun koordinator ini?">Buat Akun Koordinator</button>
</form>
<?php page_footer();
