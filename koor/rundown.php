<?php
require_once __DIR__ . '/../config.php';
$u = wajib_role(['koor']);

if ($_SERVER['REQUEST_METHOD'] === 'POST') {
    csrf_verify();
    $err = $u->kelola_rundown($_POST['aksi'] ?? '', $_POST);
    $err ? flash(implode(' ', $err), 'err') : flash('Rundown diperbarui.');
    redirect('/koor/rundown.php');
}
$info = Rundown::info();
$agenda = (new Rundown())->lihat_agenda();

page_header('Kelola Rundown', 'Tambah, ubah, hapus, dan urutkan agenda event.');
echo bentrok_alert();
?>
<form method="post" class="card form-card" data-validate>
    <?= csrf_field() ?><input type="hidden" name="aksi" value="ubah_info">
    <div class="field"><label for="nama_event">Nama event</label>
        <input type="text" id="nama_event" name="nama_event" maxlength="150" value="<?= e($info['nama_event']) ?>" required data-pesan="Nama event wajib diisi."></div>
    <div class="field"><label for="tanggal">Tanggal</label>
        <input type="date" id="tanggal" name="tanggal" value="<?= e($info['tanggal']) ?>" required data-pesan="Tanggal wajib diisi."></div>
    <button class="btn" type="submit">Simpan Info Event</button>
</form>

<h2 class="section-title">Agenda</h2>
<?php foreach ($agenda as $a): $aid = (int)$a['id']; ?>
<form method="post" class="agenda-card" data-validate>
    <?= csrf_field() ?><input type="hidden" name="agenda_id" value="<?= $aid ?>">
    <div class="agenda-grid">
        <div class="field"><label for="ag_nama_<?= $aid ?>">Agenda</label><input id="ag_nama_<?= $aid ?>" type="text" name="nama_agenda" maxlength="150" value="<?= e($a['nama_agenda']) ?>" required data-pesan="Nama agenda wajib diisi."></div>
        <div class="field"><label for="ag_mulai_<?= $aid ?>">Mulai</label><input id="ag_mulai_<?= $aid ?>" type="time" name="waktu_mulai" value="<?= e(substr($a['waktu_mulai'], 0, 5)) ?>" required data-pesan="Isi waktu mulai."></div>
        <div class="field"><label for="ag_selesai_<?= $aid ?>">Selesai</label><input id="ag_selesai_<?= $aid ?>" type="time" name="waktu_selesai" value="<?= e(substr($a['waktu_selesai'], 0, 5)) ?>" required data-pesan="Isi waktu selesai."></div>
        <div class="field"><label for="ag_pj_<?= $aid ?>">Penanggung jawab</label><input id="ag_pj_<?= $aid ?>" type="text" name="penanggung_jawab" maxlength="100" value="<?= e($a['penanggung_jawab']) ?>" required data-pesan="Wajib diisi."></div>
        <div class="field"><label for="ag_lok_<?= $aid ?>">Lokasi</label><input id="ag_lok_<?= $aid ?>" type="text" name="lokasi" maxlength="100" value="<?= e($a['lokasi']) ?>" required data-pesan="Wajib diisi."></div>
    </div>
    <div class="aksi">
        <button class="btn btn-small btn-ghost" name="aksi" value="naik" formnovalidate>&uarr; Naik</button>
        <button class="btn btn-small btn-ghost" name="aksi" value="turun" formnovalidate>&darr; Turun</button>
        <button class="btn btn-small btn-biru" name="aksi" value="simpan">Simpan</button>
        <button class="btn btn-small btn-merah" name="aksi" value="hapus" data-confirm="Hapus agenda ini?" formnovalidate>Hapus</button>
    </div>
</form>
<?php endforeach; ?>

<h2 class="section-title">Tambah Agenda</h2>
<form method="post" class="agenda-card" data-validate>
    <?= csrf_field() ?><input type="hidden" name="aksi" value="tambah">
    <div class="agenda-grid">
        <div class="field"><label for="add_nama_agenda">Agenda</label><input id="add_nama_agenda" type="text" name="nama_agenda" maxlength="150" required data-pesan="Nama agenda wajib diisi."></div>
        <div class="field"><label for="add_waktu_mulai">Mulai</label><input id="add_waktu_mulai" type="time" name="waktu_mulai" required data-pesan="Isi waktu mulai."></div>
        <div class="field"><label for="add_waktu_selesai">Selesai</label><input id="add_waktu_selesai" type="time" name="waktu_selesai" required data-pesan="Isi waktu selesai."></div>
        <div class="field"><label for="add_pj">Penanggung jawab</label><input id="add_pj" type="text" name="penanggung_jawab" maxlength="100" required data-pesan="Wajib diisi."></div>
        <div class="field"><label for="add_lokasi">Lokasi</label><input id="add_lokasi" type="text" name="lokasi" maxlength="100" required data-pesan="Wajib diisi."></div>
    </div>
    <button class="btn" type="submit">Tambah Agenda</button>
</form>
<?php page_footer();
