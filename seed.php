<?php
// Jalankan SEKALI lewat browser setelah import database.sql, lalu HAPUS file ini.
if (!in_array($_SERVER['REMOTE_ADDR'] ?? '', ['127.0.0.1', '::1'], true)) {
    http_response_code(403);
    exit('Hanya dapat dijalankan dari localhost.');
}
require_once __DIR__ . '/config.php';
$pdo = Database::pdo();

function buat_user(PDO $pdo, string $nama, string $email, string $pw, string $role): int
{
    $s = $pdo->prepare('SELECT id FROM users WHERE email = ?');
    $s->execute([$email]);
    if ($id = $s->fetchColumn()) return (int)$id;
    $pdo->prepare('INSERT INTO users (nama, email, password, role) VALUES (?, ?, ?, ?)')
        ->execute([$nama, $email, password_hash($pw, PASSWORD_DEFAULT), $role]);
    return (int)$pdo->lastInsertId();
}

function id_divisi(PDO $pdo, string $nama): int
{
    $s = $pdo->prepare('SELECT id FROM divisi WHERE nama_divisi = ?');
    $s->execute([$nama]);
    return (int)$s->fetchColumn();
}

$akun = [];

// 1. Admin
buat_user($pdo, 'Administrator', 'admin@panitia.test', 'Admin123', 'admin');
$akun[] = ['Admin', 'Administrator', 'admin@panitia.test', 'Admin123', 'Semua Divisi'];

// 2. 8 Koordinator Divisi
$koor = [
    ['Koor Acara',           'koor.acara@panitia.test',           'ID-KOOR-001', 'Acara'],
    ['Koor Humas',           'koor.humas@panitia.test',           'ID-KOOR-002', 'Humas'],
    ['Koor Publikasi',       'koor.pubdok@panitia.test',          'ID-KOOR-003', 'Publikasi dan Dokumentasi'],
    ['Koor Perlengkapan',    'koor.perlengkapan@panitia.test',    'ID-KOOR-004', 'Perlengkapan'],
    ['Koor Konsumsi',        'koor.konsumsi@panitia.test',        'ID-KOOR-005', 'Konsumsi'],
    ['Koor Keamanan',        'koor.keamanan@panitia.test',        'ID-KOOR-006', 'Keamanan'],
    ['Koor Sponsorship',     'koor.sponsorship@panitia.test',     'ID-KOOR-007', 'Sponsorship'],
    ['Koor Kesekretariatan', 'koor.kesekretariatan@panitia.test', 'ID-KOOR-008', 'Kesekretariatan'],
];
foreach ($koor as [$nama, $email, $noid, $div]) {
    $uid = buat_user($pdo, $nama, $email, 'Koor123', 'koor');
    $did = id_divisi($pdo, $div);
    Divisi::tambah_anggota($did, $uid, $noid, 'Koordinator');
    $pdo->prepare('UPDATE divisi SET koor_id = ? WHERE id = ?')->execute([$uid, $did]);
    $akun[] = ['Koordinator', $nama, $email, 'Koor123', $div];
}

// 3. 2 Panitia Aktif Contoh
$panitiaContoh = [
    ['Budi Santoso', 'panitia@panitia.test',  'ID-PAN-001', 'Acara',        'Anggota'],
    ['Rina Wijaya',  'panitia2@panitia.test', 'ID-PAN-002', 'Perlengkapan', 'Anggota'],
];
foreach ($panitiaContoh as [$nama, $email, $noid, $div, $jab]) {
    $uid = buat_user($pdo, $nama, $email, 'Panitia123', 'panitia');
    Divisi::tambah_anggota(id_divisi($pdo, $div), $uid, $noid, $jab);
    $akun[] = ['Panitia', $nama, $email, 'Panitia123', $div];
}

// 4. 30 Calon Panitia Umum (20 sudah mengisi formulir lengkap & terseleksi untuk demo Pengumuman/Laporan/Kuota; 10 akun baru siap isi formulir)
$calonTerisi = [
    ['Alya Putri Rahma',    'calon1@panitia.test',  '3578011203040001', '081234560001', 'Mahasiswa',           'UNESA - Manajemen Informatika',  'Surabaya',   2004, 'Acara',                     'Berpengalaman menjadi MC dan stage manager seminar.',        'diterima', 'Pengalaman panggung sangat sesuai kebutuhan divisi.'],
    ['Dimas Pratama',       'calon2@panitia.test',  '3578021506020002', '081234560002', 'Umum',                'Relawan Event Surabaya',         'Surabaya',   2002, 'Humas',                     'Terbiasa menghubungi media partner dan pembicara.',           'diterima', 'Komunikasi baik dan memiliki jejaring media lokal.'],
    ['Nadia Kusuma',        'calon3@panitia.test',  '3515032109050003', '081234560003', 'Mahasiswa',           'ITS - Desain Komunikasi Visual', 'Sidoarjo',   2005, 'Publikasi dan Dokumentasi', 'Menguasai desain poster, fotografi, dan editing reels.',     'diterima', 'Portofolio visual dan dokumentasi sangat kuat.'],
    ['Fajar Nugroho',       'calon4@panitia.test',  '3578040811010004', '081234560004', 'Pekerja/Profesional', 'Teknisi Audio Visual Mandiri',   'Surabaya',   2001, 'Perlengkapan',              'Berpengalaman setup sound system, proyektor, dan lighting.', 'diterima', 'Keahlian teknis AV sangat dibutuhkan di aula utama.'],
    ['Siti Rahmawati',      'calon5@panitia.test',  '3515051904030005', '081234560005', 'Umum',                'Pengelola Katering Rumahan',     'Sidoarjo',   2003, 'Konsumsi',                  'Terbiasa mengatur pengadaan dan distribusi konsumsi event.', 'diterima', 'Rapi dalam estimasi porsi dan koordinasi vendor.'],
    ['Bagas Mahendra',      'calon6@panitia.test',  '3525062507000006', '081234560006', 'Komunitas',           'Komunitas Relawan Tanggap',      'Gresik',     2000, 'Keamanan',                  'Berpengalaman mengatur alur massa dan koordinasi parkir.',   'diterima', 'Sigap dan berpengalaman manajemen kerumunan.'],
    ['Clara Angelina',      'calon7@panitia.test',  '3578073001030007', '081234560007', 'Pekerja/Profesional', 'Staf Marketing Kreatif',         'Surabaya',   2003, 'Sponsorship',               'Terbiasa menyusun deck proposal dan negosiasi sponsor.',     'diterima', 'Pengalaman negosiasi brand sangat relevan.'],
    ['Reza Firmansyah',     'calon8@panitia.test',  '3578081408040008', '081234560008', 'Mahasiswa',           'UNAIR - Administrasi Publik',    'Surabaya',   2004, 'Kesekretariatan',           'Teliti mengelola surat-menyurat, presensi, dan sertifikat.', 'diterima', 'Pengalaman administrasi rapi dan teliti.'],
    ['Kevin Wijaya',        'calon9@panitia.test',  '3573090205060009', '081234560009', 'Pelajar',             'SMKN 2 Surabaya',                'Surabaya',   2006, 'Acara',                     'Ingin belajar kepanitiaan event skala nasional.',            'ditolak',  'Kuota divisi Acara sudah terpenuhi; terima kasih sudah mendaftar.'],
    ['Tari Melati',         'calon10@panitia.test', '3515101102050010', '081234560010', 'Umum',                'Freelancer Konten Sosial',       'Sidoarjo',   2005, 'Sponsorship',               'Tertarik mencoba mencari sponsor event teknologi.',          'ditolak',  'Belum memenuhi kriteria pengalaman negosiasi periode ini.'],
    ['Hendra Setiawan',     'calon11@panitia.test', '3525112709010011', '081234560011', 'Komunitas',           'Komunitas Fotografi Gresik',     'Gresik',     2001, 'Perlengkapan',              'Siap membantu logistik event di akhir pekan.',               'ditolak',  'Jadwal ketersediaan belum sesuai hari persiapan H-1.'],
    ['Putri Amanda',        'calon12@panitia.test', '3578120512060012', '081234560012', 'Pelajar',             'SMAN 5 Surabaya',                'Surabaya',   2006, 'Konsumsi',                  'Pernah ikut kepanitiaan pentas seni sekolah.',               'ditolak',  'Kuota divisi Konsumsi telah penuh pada gelombang ini.'],
    ['Maya Safitri', 'calon13@panitia.test', '3573130702040013', '081234560013', 'Mahasiswa', 'UB - Ilmu Komunikasi', 'Malang', 2004, 'Humas', 'Aktif di organisasi kampus dan terbiasa menulis siaran pers.', 'diterima', 'Kemampuan komunikasi dan penulisan sangat baik.'],
    ['Rizky Ramadhan', 'calon14@panitia.test', '3578140509010014', '081234560014', 'Komunitas', 'Karang Taruna Gubeng', 'Surabaya', 2001, 'Keamanan', 'Pernah menjadi koordinator lapangan acara kampung dan memahami alur evakuasi.', 'diterima', 'Tegas dan terbiasa mengatur massa.'],
    ['Intan Permatasari', 'calon15@panitia.test', '3515150311060015', '081234560015', 'Pelajar', 'SMAN 1 Sidoarjo', 'Sidoarjo', 2006, 'Publikasi dan Dokumentasi', 'Hobi fotografi dan membuat konten video pendek untuk sekolah.', 'diterima', 'Portofolio konten sekolah menjanjikan.'],
    ['Yoga Pratama', 'calon16@panitia.test', '3578160807990016', '081234560016', 'Pekerja/Profesional', 'Teknisi Sound System Freelance', 'Surabaya', 1999, 'Perlengkapan', 'Sering menjadi kru panggung dan paham instalasi daya serta kabel.', 'diterima', 'Pengalaman teknis lapangan sangat dibutuhkan.'],
    ['Sinta Dewi', 'calon17@panitia.test', '3525170102030017', '081234560017', 'Umum', 'Wirausaha Merchandise Kreatif', 'Gresik', 2003, 'Sponsorship', 'Memiliki jejaring UMKM dan pernah menyusun proposal kemitraan.', 'diterima', 'Jejaring UMKM dapat memperkuat sponsor lokal.'],
    ['Aldo Prasetyo', 'calon18@panitia.test', '3573180606050018', '081234560018', 'Mahasiswa', 'UM - Pendidikan Teknik Informatika', 'Malang', 2005, 'Acara', 'Ingin belajar menjadi stage manager dan pemandu acara.', 'ditolak', 'Kuota divisi Acara sudah terpenuhi; terima kasih sudah mendaftar.'],
    ['Wulan Anggraini', 'calon19@panitia.test', '3578191412020019', '081234560019', 'Umum', 'Admin Kantor Swasta', 'Surabaya', 2002, 'Kesekretariatan', 'Terbiasa membuat notulen dan mengelola arsip surat kantor.', 'diterima', 'Rapi dan disiplin dalam administrasi.'],
    ['Bima Saputra', 'calon20@panitia.test', '3515201009060020', '081234560020', 'Pelajar', 'SMKN 3 Buduran', 'Sidoarjo', 2006, 'Konsumsi', 'Belajar tata boga dan ingin berlatih mengelola dapur acara.', 'ditolak', 'Kuota divisi Konsumsi telah penuh pada gelombang ini.'],
];

$insCalon = $pdo->prepare(
    'INSERT IGNORE INTO calon_panitia
     (user_id, no_identitas, no_hp, kategori_pendaftar, instansi_asal, domisili, tahun_lahir, pilihan_divisi_id, motivasi, hasil, catatan_seleksi)
     VALUES (?, ?, ?, ?, ?, ?, ?, ?, ?, ?, ?)'
);

foreach ($calonTerisi as $c) {
    [$nama, $email, $noid, $hp, $kat, $inst, $dom, $thn, $div, $mot, $hasil, $cat] = $c;
    $uid = buat_user($pdo, $nama, $email, 'Calon123', 'calon');
    $insCalon->execute([$uid, $noid, $hp, $kat, $inst, $dom, $thn, id_divisi($pdo, $div), $mot, $hasil, $cat]);
    $akun[] = ['Calon (' . $kat . ')', $nama, $email, 'Calon123', $div . ' [' . $hasil . ']'];
}

// 10 Akun Calon Umum Baru (belum isi formulir — siap untuk uji coba isi formulir)
$calonBaru = [
    ['Arif Hidayat',      'calon21@panitia.test'],
    ['Dewi Kartika',      'calon22@panitia.test'],
    ['Gilang Ramadhan',   'calon23@panitia.test'],
    ['Larasati Permata',  'calon24@panitia.test'],
    ['Hasan Basri',       'calon25@panitia.test'],
    ['Mega Lestari',      'calon26@panitia.test'],
    ['Fikri Aulia',       'calon27@panitia.test'],
    ['Anisa Fitri',       'calon28@panitia.test'],
    ['Rendi Kurniawan',   'calon29@panitia.test'],
    ['Zahra Nabila',      'calon30@panitia.test'],
];
foreach ($calonBaru as [$nama, $email]) {
    buat_user($pdo, $nama, $email, 'Calon123', 'calon');
    $akun[] = ['Calon Baru (Umum)', $nama, $email, 'Calon123', 'Belum isi formulir'];
}
?>
<!DOCTYPE html>
<html lang="id">
<head>
<meta charset="UTF-8">
<title>Seed Data PanitiaKu v2</title>
<style>body{font-family:sans-serif;padding:24px;line-height:1.5}table{border-collapse:collapse;width:100%;max-width:980px}th,td{border:1px solid #ddd;padding:8px 10px;text-align:left}th{background:#f3e8ff}</style>
</head>
<body>
<h2>Akun &amp; Data Contoh PanitiaKu v2 Berhasil Dibuat</h2>
<p>Total 8 Divisi, 1 Admin, 8 Koordinator, 2 Panitia Aktif, dan 30 Calon Panitia Umum (20 terisi formulir untuk demo Pengumuman, Draft Laporan, dan Kuota; 10 akun baru siap uji formulir).</p>
<table>
    <thead><tr><th>Peran</th><th>Nama</th><th>Email</th><th>Password</th><th>Keterangan</th></tr></thead>
    <tbody>
    <?php foreach ($akun as [$p, $n, $e, $pw, $ket]): ?>
    <tr>
        <td><?= htmlspecialchars($p) ?></td>
        <td><?= htmlspecialchars($n) ?></td>
        <td><?= htmlspecialchars($e) ?></td>
        <td><?= htmlspecialchars($pw) ?></td>
        <td><?= htmlspecialchars($ket) ?></td>
    </tr>
    <?php endforeach; ?>
    </tbody>
</table>
<p><strong>Hapus file <code>seed.php</code> setelah selesai.</strong> Lanjut ke <a href="index.php">Beranda</a>.</p>
</body>
</html>
