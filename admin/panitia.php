<?php
require_once __DIR__ . '/../config.php';
$u = wajib_role(['admin']);

if ($_SERVER['REQUEST_METHOD'] === 'POST') {
    csrf_verify();
    $aksi = $_POST['aksi'] ?? '';
    if ($aksi === 'tambah') {
        $err = $u->tambah_panitia($_POST);
        $err ? flash(implode(' ', $err), 'err') : flash('Panitia baru ditambahkan.');
    } elseif ($aksi === 'edit') {
        $err = $u->edit_panitia((int)($_POST['panitia_id'] ?? 0), $_POST['nama'] ?? '', $_POST['jabatan'] ?? '', (int)($_POST['divisi_id'] ?? 0));
        $err ? flash(implode(' ', $err), 'err') : flash('Data panitia diperbarui.');
    } elseif ($aksi === 'hapus') {
        $u->hapus_panitia((int)($_POST['panitia_id'] ?? 0)) ? flash('Panitia dan akunnya dihapus.') : flash($u->alasan_gagal() ?: 'Panitia tidak ditemukan.', 'err');
    }
    redirect('/admin/panitia.php');
}

$divisi = Divisi::semua();
$list = Panitia::daftar();

page_header('Kelola Panitia', 'Admin menambah, mengubah, memindahkan divisi, dan menghapus panitia.');
?>
<p class="lead">Jabatan Koordinator ditetapkan lewat menu <a href="<?= BASE_URL ?>/admin/divisi.php">Divisi &amp; Kuota</a>. Menghapus panitia juga menghapus akun loginnya.</p>

<div class="table-wrap"><table>
    <thead><tr><th>Panitia</th><th>Ubah data</th></tr></thead>
    <tbody>
    <?php foreach ($list as $p): $pid = (int)$p['id']; $koor = $p['jabatan'] === 'Koordinator'; ?>
    <tr>
        <td><strong><?= e($p['nama']) ?></strong><br><small class="muted"><?= e($p['no_identitas']) ?></small></td>
        <td>
            <form method="post" class="aksi" data-validate>
                <?= csrf_field() ?><input type="hidden" name="panitia_id" value="<?= $pid ?>">
                <div class="field" style="margin:0"><input type="text" name="nama" value="<?= e($p['nama']) ?>" maxlength="100" required data-pesan="Nama wajib diisi." aria-label="Nama panitia"></div>
                <?php if ($koor): ?>
                    <span class="badge badge-ok">Koordinator</span>
                    <span class="small muted"><?= e($p['nama_divisi']) ?></span>
                <?php else: ?>
                    <div class="field" style="margin:0"><input type="text" name="jabatan" value="<?= e($p['jabatan']) ?>" maxlength="50" required data-pesan="Jabatan wajib diisi." aria-label="Jabatan"></div>
                    <div class="field" style="margin:0"><select name="divisi_id" aria-label="Divisi">
                        <?php foreach ($divisi as $d): ?>
                        <option value="<?= (int)$d['id'] ?>" <?= (int)$p['divisi_id'] === (int)$d['id'] ? 'selected' : '' ?>><?= e($d['nama_divisi']) ?></option>
                        <?php endforeach; ?>
                    </select></div>
                <?php endif; ?>
                <button class="btn btn-small btn-biru" name="aksi" value="edit">Simpan</button>
                <?php if (!$koor): ?>
                <button class="btn btn-small btn-merah" name="aksi" value="hapus" formnovalidate data-confirm="Hapus panitia ini beserta akunnya?">Hapus</button>
                <?php else: ?>
                <span class="muted small">Ganti koordinator dulu</span>
                <?php endif; ?>
            </form>
        </td>
    </tr>
    <?php endforeach; ?>
    </tbody>
</table></div>

<h2 class="section-title">Tambah Panitia Manual</h2>
<form method="post" class="card form-card" data-validate>
    <?= csrf_field() ?><input type="hidden" name="aksi" value="tambah">
    <div class="field"><label for="t_nama">Nama lengkap</label>
        <input id="t_nama" type="text" name="nama" maxlength="100" required data-pesan="Nama wajib diisi."></div>
    <div class="field"><label for="t_email">Email</label>
        <input id="t_email" type="email" name="email" maxlength="100" required data-pesan="Masukkan email yang valid."></div>
    <div class="field"><label for="t_pw">Password awal (minimal 8 karakter)</label>
        <input id="t_pw" type="password" name="password" minlength="8" required autocomplete="new-password" data-pesan="Password minimal 8 karakter."></div>
    <div class="field"><label for="t_noid">No. Identitas (NIK / NIM / NIS / lainnya)</label>
        <input id="t_noid" type="text" name="no_identitas" pattern="[A-Za-z0-9-]{6,25}" maxlength="25" required data-pesan="6 sampai 25 karakter huruf/angka."></div>
    <div class="field"><label for="t_jab">Jabatan</label>
        <input id="t_jab" type="text" name="jabatan" maxlength="50" value="Anggota" required data-pesan="Jabatan wajib diisi."></div>
    <div class="field"><label for="t_div">Divisi</label>
        <select id="t_div" name="divisi_id" required data-pesan="Pilih divisi.">
            <option value="">-- pilih divisi --</option>
            <?php foreach ($divisi as $d): ?><option value="<?= (int)$d['id'] ?>"><?= e($d['nama_divisi']) ?></option><?php endforeach; ?>
        </select></div>
    <button class="btn" type="submit">Tambah Panitia</button>
</form>
<?php page_footer();
