<?php
require_once __DIR__ . '/../config.php';
wajib_role(['admin']);

$kategori = trim($_GET['kategori'] ?? '');
$log = Audit::terbaru(300, $kategori);
$semuaKategori = Audit::kategori();

page_header('Audit Log', 'Jejak aktivitas penting: siapa melakukan apa dan kapan (300 catatan terbaru).');
?>
<form method="get" class="filter-bar card">
    <div class="field"><label for="kategori">Kategori</label>
        <select id="kategori" name="kategori">
            <option value="">Semua kategori</option>
            <?php foreach ($semuaKategori as $k): ?>
            <option value="<?= e($k) ?>" <?= $kategori === $k ? 'selected' : '' ?>><?= e(ucfirst($k)) ?></option>
            <?php endforeach; ?>
        </select></div>
    <button type="submit" class="btn">Terapkan</button>
</form>
<div class="table-wrap"><table>
    <thead><tr><th>Waktu</th><th>Pengguna</th><th>Kategori</th><th>Aktivitas</th></tr></thead>
    <tbody>
    <?php if (!$log): ?><tr><td colspan="4">Belum ada aktivitas tercatat.</td></tr><?php endif; ?>
    <?php foreach ($log as $l): ?>
    <tr>
        <td><?= e(date('d-m-Y H:i:s', strtotime($l['created_at']))) ?></td>
        <td><?= e($l['nama_user']) ?></td>
        <td><span class="badge"><?= e($l['aksi']) ?></span></td>
        <td><?= e($l['detail']) ?></td>
    </tr>
    <?php endforeach; ?>
    </tbody>
</table></div>
<?php page_footer();
