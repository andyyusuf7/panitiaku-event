<?php
require_once __DIR__ . '/../config.php';
$u = wajib_role(['calon', 'panitia', 'koor']);
if ($u->get_role() !== 'calon') {
    redirect('/dashboard.php');   // sudah menjadi panitia: ucapan diterima tampil di dashboard
}
$h = $u->cek_hasil();

// Calon yang diterima otomatis menjadi panitia dan diarahkan ke dashboard baru
if ($h['status'] === 'diterima') {
    $cat = !empty($h['catatan']) ? ' Catatan koor: ' . $h['catatan'] : '';
    flash('Selamat! Anda DITERIMA dan kini resmi menjadi panitia Divisi ' . $h['divisi'] . '.' . $cat);
    redirect('/dashboard.php');
}

page_header('Hasil Seleksi Saya', 'Pengumuman pribadi hasil seleksi panitia (diterima / belum diterima).');
switch ($h['status']) {
    case 'tidak_ada_formulir':
        echo '<div class="card"><p>Anda belum mengisi formulir pendaftaran umum.</p><a class="btn" href="' . BASE_URL . '/calon/daftar.php">Isi Formulir</a></div>';
        break;
    case 'belum_diumumkan':
        echo '<div class="card"><span class="badge badge-wait">Menunggu Pengumuman</span><p>Hasil seleksi belum dipublikasikan oleh Admin. Silakan cek kembali secara berkala.</p></div>';
        break;
    default:
        echo '<div class="card"><span class="badge badge-bad">Belum Diterima (Ditolak)</span>';
        echo '<h3>Mohon Maaf, Anda Belum Lolos Periode Ini</h3>';
        echo '<p>Terima kasih telah mendaftar pada Divisi <strong>' . e($h['divisi']) . '</strong>. Keputusan ini didasarkan pada kuota dan kebutuhan divisi saat ini.</p>';
        if (!empty($h['catatan'])) {
            echo '<p><strong>Catatan Koordinator:</strong> ' . e($h['catatan']) . '</p>';
        }
        echo '<p class="aksi"><a class="btn btn-ghost" href="' . BASE_URL . '/pengumuman.php">Lihat Daftar Pengumuman Lengkap</a></p></div>';
}
page_footer();
