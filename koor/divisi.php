<?php
require_once __DIR__ . '/../config.php';
$u = wajib_role(['koor']);
$divisi = $u->divisi();
if (!$divisi) { http_response_code(404); exit('Anda belum ditetapkan sebagai koordinator divisi.'); }

if ($_SERVER['REQUEST_METHOD'] === 'POST') {
    csrf_verify();
    $aksi = $_POST['aksi'] ?? '';
    if ($aksi === 'divisi') {
        $err = $u->atur_divisi($_POST['nama_divisi'] ?? '', $_POST['deskripsi'] ?? '');
        $err ? flash(implode(' ', $err), 'err') : flash('Pengaturan divisi disimpan.');
    } elseif ($aksi === 'edit') {
        $err = $u->edit_panitia((int)($_POST['panitia_id'] ?? 0), $_POST['nama'] ?? '', $_POST['jabatan'] ?? '');
        $err ? flash(implode(' ', $err), 'err') : flash('Data anggota diperbarui.');
    } elseif ($aksi === 'hapus') {
        $u->hapus_panitia((int)($_POST['panitia_id'] ?? 0)) ? flash('Anggota dihapus.') : flash('Anggota tidak dapat dihapus.', 'err');
    }
    redirect('/koor/divisi.php');
}
$anggota = Panitia::daftar('', (int)$divisi['id']);

page_header('Divisi Saya', 'Atur divisi dan kelola anggota divisi Anda.');
?>
<form method="post" class="card form-card" data-validate>
    <?= csrf_field() ?><input type="hidden" name="aksi" value="divisi">
    <div class="field"><label for="nama_divisi">Nama divisi</label>
        <input type="text" id="nama_divisi" name="nama_divisi" maxlength="100" value="<?= e($divisi['nama_divisi']) ?>" required data-pesan="Nama divisi wajib diisi."></div>
    <div class="field"><label for="deskripsi">Deskripsi</label>
        <input type="text" id="deskripsi" name="deskripsi" maxlength="255" value="<?= e($divisi['deskripsi']) ?>"></div>
    <button class="btn" type="submit">Simpan Divisi</button>
</form>

<h2 class="section-title">Anggota Divisi</h2>
<div class="table-wrap"><table>
    <thead><tr><th>Nama</th><th>No. Identitas</th><th>Jabatan</th><th>Aksi</th></tr></thead>
    <tbody>
    <?php foreach ($anggota as $a): $saya = (int)$a['user_id'] === $u->get_id(); ?>
    <tr>
        <?php if ($saya): ?>
            <td><?= e($a['nama']) ?> (Anda)</td><td><?= e($a['no_identitas']) ?></td><td><?= e($a['jabatan']) ?></td><td>-</td>
        <?php else: ?>
            <td colspan="4">
                <form method="post" class="aksi" data-validate>
                    <?= csrf_field() ?><input type="hidden" name="panitia_id" value="<?= (int)$a['id'] ?>">
                    <div class="field" style="margin:0"><input type="text" name="nama" value="<?= e($a['nama']) ?>" maxlength="100" required data-pesan="Nama wajib diisi." aria-label="Nama anggota"></div>
                    <span style="align-self:center"><?= e($a['no_identitas']) ?></span>
                    <div class="field" style="margin:0"><input type="text" name="jabatan" value="<?= e($a['jabatan']) ?>" maxlength="50" required data-pesan="Jabatan wajib diisi." aria-label="Jabatan anggota"></div>
                    <button class="btn btn-small btn-biru" name="aksi" value="edit">Simpan</button>
                    <button class="btn btn-small btn-merah" name="aksi" value="hapus" data-confirm="Hapus anggota ini beserta akunnya?">Hapus</button>
                </form>
            </td>
        <?php endif; ?>
    </tr>
    <?php endforeach; ?>
    </tbody>
</table></div>
<?php page_footer();
