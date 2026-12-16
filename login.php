<?php
require_once __DIR__ . '/config.php';
if (pengguna()) redirect('/dashboard.php');

$err = '';
if ($_SERVER['REQUEST_METHOD'] === 'POST') {
    csrf_verify();
    $email = trim($_POST['email'] ?? '');
    $sisa = LoginGuard::sisa_detik($email);
    if ($sisa > 0) {
        $err = 'Terlalu banyak percobaan login gagal. Coba lagi dalam ' . (int)ceil($sisa / 60) . ' menit.';
    } else {
        $user = User::login($email, $_POST['password'] ?? '');
        if ($user) {
            LoginGuard::reset($email);
            session_regenerate_id(true);
            $_SESSION['user_id'] = $user->get_id();
            redirect('/dashboard.php');
        }
        LoginGuard::gagal($email);
        $err = 'Email atau password salah.';
    }
}

page_header('Login', 'Masuk untuk mengakses dashboard sesuai peranmu.');
if ($err) echo '<div class="alert alert-err">' . e($err) . '</div>';
?>
<form method="post" class="card form-card" data-validate>
    <?= csrf_field() ?>
    <div class="field"><label for="email">Email</label>
        <input type="email" id="email" name="email" required data-pesan="Masukkan email yang valid."></div>
    <div class="field"><label for="password">Password</label>
        <input type="password" id="password" name="password" required data-pesan="Password wajib diisi."></div>
    <button type="submit" class="btn">Login</button>
</form>
<?php page_footer();
