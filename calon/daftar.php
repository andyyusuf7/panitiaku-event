<?php
require_once __DIR__ . '/../config.php';
$u = wajib_role(['calon']);
$status = Pendaftaran::status();
$profil = $u->profil();
$err = [];
$f = $profil ? [
    'no_identitas'       => $profil['no_identitas'],
    'no_hp'              => $profil['no_hp'],
    'kategori_pendaftar' => $profil['kategori_pendaftar'],
    'instansi_asal'      => $profil['instansi_asal'],
    'domisili'           => $profil['domisili'],
    'tahun_lahir'        => $profil['tahun_lahir'],
    'pilihan_divisi'     => $profil['pilihan_divisi_id'],
    'motivasi'           => $profil['motivasi'],
] : [
    'no_identitas' => '', 'no_hp' => '', 'kategori_pendaftar' => 'Umum',
    'instansi_asal' => '', 'domisili' => '', 'tahun_lahir' => '',
    'pilihan_divisi' => '', 'motivasi' => '',
];

if ($_SERVER['REQUEST_METHOD'] === 'POST') {
    csrf_verify();
    foreach ($f as $k => $_) { $f[$k] = trim($_POST[$k] ?? ''); }
    $err = $u->isi_formulir($f);
    if (!$err) {
        flash('Formulir pendaftaran umum berhasil disimpan. Status Anda: terdaftar.');
        redirect('/dashboard.php');
    }
}
$buka = $status === 'dibuka';
$maxTahun = (int)date('Y') - 13;

page_header('Formulir Pendaftaran Umum', 'Terbuka untuk umum, pelajar, mahasiswa, komunitas, dan pekerja. Pilih salah satu dari 8 divisi.');
foreach ($err as $m) echo '<div class="alert alert-err">' . e($m) . '</div>';
if (!$buka) echo '<div class="alert alert-err">Pendaftaran sedang tidak dibuka (' . e(label_status($status)) . ').</div>';
?>
<form method="post" class="card form-card" data-validate>
    <?= csrf_field() ?>
    <div class="field"><label for="no_identitas">No. Identitas (NIK / NIM / NIS)</label>
        <input type="text" id="no_identitas" name="no_identitas" pattern="[A-Za-z0-9-]{6,25}" maxlength="25" value="<?= e($f['no_identitas']) ?>" required
               placeholder="Contoh: 3578011203040001 atau 23051204001"
               data-pesan="No. Identitas harus 6 sampai 25 karakter huruf/angka." <?= $buka ? '' : 'disabled' ?>>
        <span class="hint" id="identitasHint"></span></div>

    <div class="field"><label for="no_hp">No. HP / WhatsApp</label>
        <input type="text" id="no_hp" name="no_hp" pattern="[0-9+]{9,15}" maxlength="15" value="<?= e($f['no_hp']) ?>" required
               placeholder="Contoh: 081234567890"
               data-pesan="No. HP/WhatsApp harus 9 sampai 15 digit." <?= $buka ? '' : 'disabled' ?>></div>

    <div class="field"><label for="kategori_pendaftar">Kategori Pendaftar</label>
        <select id="kategori_pendaftar" name="kategori_pendaftar" required data-pesan="Pilih kategori pendaftar." <?= $buka ? '' : 'disabled' ?>>
            <?php foreach (Pendaftaran::KATEGORI_UMUM as $kat): ?>
            <option value="<?= e($kat) ?>" <?= $f['kategori_pendaftar'] === $kat ? 'selected' : '' ?>><?= e($kat) ?></option>
            <?php endforeach; ?>
        </select></div>

    <div class="field"><label for="instansi_asal">Instansi / Kampus / Sekolah / Komunitas</label>
        <input type="text" id="instansi_asal" name="instansi_asal" maxlength="120" value="<?= e($f['instansi_asal']) ?>" required
               placeholder="Contoh: UNESA, SMAN 5 Surabaya, Relawan Surabaya, atau Umum"
               data-pesan="Instansi atau asal wajib diisi." <?= $buka ? '' : 'disabled' ?>></div>

    <div class="field"><label for="domisili">Domisili (Kota / Kabupaten)</label>
        <input type="text" id="domisili" name="domisili" maxlength="100" value="<?= e($f['domisili']) ?>" required
               placeholder="Contoh: Surabaya, Sidoarjo, Gresik"
               data-pesan="Domisili wajib diisi." <?= $buka ? '' : 'disabled' ?>></div>

    <div class="field"><label for="tahun_lahir">Tahun Lahir</label>
        <input type="number" id="tahun_lahir" name="tahun_lahir" min="1960" max="<?= $maxTahun ?>" value="<?= e($f['tahun_lahir']) ?>" required
               placeholder="Contoh: 2004"
               data-pesan="Isi tahun lahir yang valid (1960-<?= $maxTahun ?>)." <?= $buka ? '' : 'disabled' ?>></div>

    <div class="field"><label for="pilihan_divisi">Pilihan Divisi (8 Divisi)</label>
        <select id="pilihan_divisi" name="pilihan_divisi" required data-pesan="Pilih salah satu divisi." <?= $buka ? '' : 'disabled' ?>>
            <option value="">-- pilih divisi --</option>
            <?php foreach (Divisi::semua() as $d): ?>
            <?php $sisa = (int)$d['kuota'] - (int)$d['jml_anggota'] - (int)$d['diterima_baru']; ?>
            <option value="<?= (int)$d['id'] ?>" <?= (string)$f['pilihan_divisi'] === (string)$d['id'] ? 'selected' : '' ?>><?= e($d['nama_divisi']) ?> (<?= $sisa > 0 ? 'sisa kuota ' . $sisa : 'kuota penuh' ?>)</option>
            <?php endforeach; ?>
        </select>
        <span class="hint">Divisi berkuota penuh tetap dapat dipilih; penerimaan mengikuti sisa kuota saat seleksi.</span></div>

    <div class="field"><label for="motivasi">Motivasi &amp; Pengalaman Singkat</label>
        <textarea id="motivasi" name="motivasi" rows="4" minlength="15" maxlength="1000" required
                  placeholder="Ceritakan alasan bergabung dan pengalaman kepanitiaan/kegiatan yang relevan (minimal 15 karakter)."
                  data-pesan="Isi motivasi minimal 15 karakter." <?= $buka ? '' : 'disabled' ?>><?= e($f['motivasi']) ?></textarea></div>

    <button type="submit" class="btn" <?= $buka ? '' : 'disabled' ?>><?= $profil ? 'Perbarui Formulir' : 'Kirim Pendaftaran' ?></button>
</form>
<?php page_footer();
