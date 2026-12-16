<?php
require_once __DIR__ . '/config.php';
if (pengguna()) redirect('/dashboard.php');

$err = [];
$nama = $email = '';
if ($_SERVER['REQUEST_METHOD'] === 'POST') {
    csrf_verify();
    $nama = trim($_POST['nama'] ?? '');
    $email = trim($_POST['email'] ?? '');
    $pw = $_POST['password'] ?? '';

    if ($nama === '' || mb_strlen($nama) > 100) $err[] = 'Nama wajib diisi (maksimal 100 karakter).';
    if (!filter_var($email, FILTER_VALIDATE_EMAIL) || strlen($email) > 100) $err[] = 'Format email tidak valid.';
    if (strlen($pw) < 8) $err[] = 'Password minimal 8 karakter.';
    if (!$err) {
        $cek = Database::pdo()->prepare('SELECT id FROM users WHERE email = ?');
        $cek->execute([$email]);
        if ($cek->fetch()) $err[] = 'Email sudah digunakan.';
    }
    if (!$err) {
        Database::pdo()->prepare("INSERT INTO users (nama, email, password, role) VALUES (?, ?, ?, 'calon')")
            ->execute([$nama, $email, password_hash($pw, PASSWORD_DEFAULT)]);
        flash('Akun calon panitia berhasil dibuat. Silakan login untuk mengisi formulir umum.');
        redirect('/login.php');
    }
}

page_header('Daftar Akun Umum', 'Buat akun calon panitia terbuka untuk umum (pelajar, mahasiswa, komunitas, pekerja).');
foreach ($err as $m) echo '<div class="alert alert-err">' . e($m) . '</div>';
?>
<form method="post" class="card form-card" data-validate>
    <?= csrf_field() ?>
    <div class="field"><label for="nama">Nama lengkap</label>
        <input type="text" id="nama" name="nama" maxlength="100" value="<?= e($nama) ?>" required data-pesan="Nama wajib diisi."></div>
    <div class="field"><label for="email">Email aktif</label>
        <input type="email" id="email" name="email" maxlength="100" value="<?= e($email) ?>" required data-pesan="Masukkan email yang valid."></div>
    <div class="field"><label for="password">Password (minimal 8 karakter)</label>
        <input type="password" id="password" name="password" minlength="8" required data-pesan="Password minimal 8 karakter."></div>
    <button type="submit" class="btn">Buat Akun</button>
</form>
<?php page_footer();
