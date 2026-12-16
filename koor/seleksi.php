<?php
require_once __DIR__ . '/../config.php';
$u = wajib_role(['koor']);
$divisi = $u->divisi();
$status = Pendaftaran::status();

if ($_SERVER['REQUEST_METHOD'] === 'POST') {
    csrf_verify();
    if ($u->seleksi_pendaftar((int)($_POST['calon_id'] ?? 0), $_POST['hasil'] ?? '', $_POST['catatan_seleksi'] ?? '')) {
        flash('Keputusan seleksi dan catatan berhasil disimpan.');
    } else {
        flash($u->alasan_gagal() ?: 'Seleksi gagal. Pastikan masa seleksi berlangsung (pendaftaran ditutup) dan calon memilih divisi Anda.', 'err');
    }
    redirect('/koor/seleksi.php');
}
$list = $u->pendaftar();
$kuota = $divisi ? (int)$divisi['kuota'] : 0;
$terisi = $divisi ? Divisi::terisi((int)$divisi['id']) : 0;
$penuh = $divisi && $terisi >= $kuota;
$badge = ['pending' => 'badge-wait', 'diterima' => 'badge-ok', 'ditolak' => 'badge-bad'];

page_header('Seleksi Pendaftar', 'Hanya calon yang memilih divisi Anda yang tampil di sini.');
if (!$divisi) { echo '<div class="alert alert-err">Anda belum ditetapkan sebagai koordinator divisi.</div>'; page_footer(); exit; }
if ($status !== 'ditutup') echo '<div class="alert alert-err">Seleksi dibuka setelah pendaftaran ditutup. Tahap saat ini: ' . e(label_status($status)) . '.</div>';
?>
<h2>Divisi <?= e($divisi['nama_divisi']) ?></h2>
<p><span class="badge <?= $penuh ? 'badge-bad' : 'badge-ok' ?>">Kuota terisi <?= $terisi ?> dari <?= $kuota ?></span>
    <?= $penuh ? '<span class="muted small">Kuota penuh: calon baru tidak dapat diterima. Hubungi Admin untuk menambah kuota.</span>' : '' ?></p>
<div class="table-wrap"><table>
    <thead><tr><th>Nama &amp; Identitas</th><th>Kategori &amp; Asal</th><th>Domisili</th><th>Motivasi</th><th>Hasil</th><th>Aksi &amp; Catatan</th></tr></thead>
    <tbody>
    <?php if (!$list): ?><tr><td colspan="6">Belum ada pendaftar untuk divisi ini.</td></tr><?php endif; ?>
    <?php foreach ($list as $c): ?>
    <tr>
        <td><strong><?= e($c['nama']) ?></strong><br><small class="muted"><?= e($c['no_identitas']) ?> &middot; <?= e($c['no_hp']) ?></small></td>
        <td><span class="badge"><?= e($c['kategori_pendaftar']) ?></span><br><small><?= e($c['instansi_asal']) ?> (<?= (int)$c['tahun_lahir'] ?>)</small></td>
        <td><?= e($c['domisili']) ?></td>
        <td class="motivasi-cell"><?= e($c['motivasi']) ?></td>
        <td><span class="badge <?= $badge[$c['hasil']] ?>"><?= e($c['hasil']) ?></span></td>
        <td>
            <form method="post" class="aksi">
                <?= csrf_field() ?>
                <input type="hidden" name="calon_id" value="<?= (int)$c['id'] ?>">
                <input type="text" class="catatan-input" name="catatan_seleksi" maxlength="255"
                       value="<?= e($c['catatan_seleksi'] ?? '') ?>" placeholder="Catatan (opsional)"
                       aria-label="Catatan seleksi untuk <?= e($c['nama']) ?>" <?= $status === 'ditutup' ? '' : 'disabled' ?>>
                <button class="btn btn-small btn-hijau" name="hasil" value="diterima" <?= ($status === 'ditutup' && (!$penuh || $c['hasil'] === 'diterima')) ? '' : 'disabled' ?>>Terima</button>
                <button class="btn btn-small btn-merah" name="hasil" value="ditolak" <?= $status === 'ditutup' ? '' : 'disabled' ?>>Tolak</button>
            </form>
        </td>
    </tr>
    <?php endforeach; ?>
    </tbody>
</table></div>
<?php page_footer();
