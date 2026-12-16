<?php
require_once __DIR__ . '/../config.php';
wajib_role(['admin', 'koor', 'panitia']);
$info = Rundown::info();
$agenda = (new Rundown())->lihat_agenda();

page_header('Rundown Event', $info['nama_event'] . ' | ' . date('d-m-Y', strtotime($info['tanggal'])));
echo bentrok_alert();
?>
<div class="table-wrap"><table>
    <thead><tr><th>No</th><th>Waktu</th><th>Agenda</th><th>Penanggung jawab</th><th>Lokasi</th></tr></thead>
    <tbody>
    <?php if (!$agenda): ?><tr><td colspan="5">Rundown belum disusun.</td></tr><?php endif; ?>
    <?php foreach ($agenda as $i => $a): ?>
    <tr><td><?= $i + 1 ?></td><td><?= e(substr($a['waktu_mulai'], 0, 5)) ?> - <?= e(substr($a['waktu_selesai'], 0, 5)) ?></td>
        <td><?= e($a['nama_agenda']) ?></td><td><?= e($a['penanggung_jawab']) ?></td><td><?= e($a['lokasi']) ?></td></tr>
    <?php endforeach; ?>
    </tbody>
</table></div>
<?php page_footer();
