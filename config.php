<?php
// Konfigurasi aplikasi, autoload kelas, session, dan fungsi bantu.
date_default_timezone_set('Asia/Jakarta');   // jam PHP dan MySQL (lihat Database) sama-sama WIB
const DB_HOST = 'localhost';
const DB_NAME = 'panitia_event';
const DB_USER = 'root';
const DB_PASS = '';                // isi jika MySQL Anda memakai password
const BASE_URL = '/panitia_event'; // nama folder proyek di htdocs

spl_autoload_register(function (string $kelas) {
    $file = __DIR__ . '/classes/' . $kelas . '.php';
    if (is_file($file)) {
        require_once $file;
    }
});

if (session_status() === PHP_SESSION_NONE) {
    session_set_cookie_params(['path' => '/', 'httponly' => true, 'samesite' => 'Lax']);
    session_start();
}

function e($teks): string
{
    return htmlspecialchars((string)$teks, ENT_QUOTES, 'UTF-8');
}

function redirect(string $path): void
{
    header('Location: ' . BASE_URL . $path);
    exit;
}

/** Netralkan sel CSV yang diawali = + - @ agar tidak dieksekusi sebagai rumus oleh Excel/Sheets. */
function csv_aman($v)
{
    if (is_string($v) && $v !== '' && $v !== '-' && strpos("=+-@\t\r", $v[0]) !== false) {
        return "'" . $v;
    }
    return $v;
}

/** URL publik berkas unggahan (foto profil atau pamflet). */
function foto_url(?string $berkas, string $sub = 'foto'): ?string
{
    if (!$berkas || !preg_match('/^[A-Za-z0-9_.-]+$/', $berkas)) {
        return null;
    }
    return BASE_URL . '/uploads/' . $sub . '/' . rawurlencode($berkas);
}

/** Avatar pengguna: foto bila ada, jika tidak huruf pertama nama. */
function avatar_html(User $u, string $kelas = ''): string
{
    $url = foto_url($u->get_foto());
    $cls = trim('avatar ' . $kelas);
    if ($url) {
        return '<span class="' . e($cls) . '"><img src="' . e($url) . '" alt=""></span>';
    }
    return '<span class="' . e($cls) . '" aria-hidden="true">' . e(mb_strtoupper(mb_substr($u->get_nama(), 0, 1))) . '</span>';
}

/** Tanggal berbahasa Indonesia, mis. "Sabtu, 23 Januari 2027". */
function tgl_indo(string $ymd, bool $denganHari = true): string
{
    $t = strtotime($ymd);
    if ($t === false) {
        return $ymd;
    }
    $bulan = ['', 'Januari', 'Februari', 'Maret', 'April', 'Mei', 'Juni', 'Juli', 'Agustus', 'September', 'Oktober', 'November', 'Desember'];
    $hari = ['Minggu', 'Senin', 'Selasa', 'Rabu', 'Kamis', 'Jumat', 'Sabtu'];
    return ($denganHari ? $hari[(int)date('w', $t)] . ', ' : '') . (int)date('j', $t) . ' ' . $bulan[(int)date('n', $t)] . ' ' . date('Y', $t);
}

/** Banner peringatan bila ada agenda rundown yang bentrok (kosong bila aman). */
function bentrok_alert(): string
{
    $b = Rundown::bentrok();
    if (!$b) {
        return '';
    }
    $h = '<div class="alert alert-warn" role="alert"><strong>Peringatan: ' . count($b) . ' agenda bentrok.</strong><ul>';
    foreach ($b as $x) {
        $h .= '<li>&ldquo;' . e($x['a']['nama_agenda']) . '&rdquo; (' . e(substr($x['a']['waktu_mulai'], 0, 5)) . '-' . e(substr($x['a']['waktu_selesai'], 0, 5))
            . ') dengan &ldquo;' . e($x['b']['nama_agenda']) . '&rdquo; (' . e(substr($x['b']['waktu_mulai'], 0, 5)) . '-' . e(substr($x['b']['waktu_selesai'], 0, 5))
            . '): ' . e($x['alasan']) . '.</li>';
    }
    return $h . '</ul></div>';
}

// ---------- CSRF ----------
function csrf_token(): string
{
    if (empty($_SESSION['csrf_token'])) {
        $_SESSION['csrf_token'] = bin2hex(random_bytes(32));
    }
    return $_SESSION['csrf_token'];
}

function csrf_field(): string
{
    return '<input type="hidden" name="csrf_token" value="' . e(csrf_token()) . '">';
}

function csrf_verify(): void
{
    $t = $_POST['csrf_token'] ?? '';
    if (!is_string($t) || !hash_equals($_SESSION['csrf_token'] ?? '', $t)) {
        http_response_code(403);
        exit('403 - Token CSRF tidak valid.');
    }
}

// ---------- Flash ----------
function flash(?string $pesan = null, string $tipe = 'ok'): string
{
    if ($pesan !== null) {
        $_SESSION['flash'] = [$pesan, $tipe];
        return '';
    }
    if (isset($_SESSION['flash'])) {
        [$m, $t] = $_SESSION['flash'];
        unset($_SESSION['flash']);
        return '<div class="alert alert-' . e($t) . '" role="alert">' . e($m) . '</div>';
    }
    return '';
}

// ---------- Autentikasi & otorisasi ----------
// Role selalu dibaca dari database agar perubahan role langsung berlaku.
function pengguna(): ?User
{
    static $u = false;
    if ($u === false) {
        $u = isset($_SESSION['user_id']) ? User::dari_id((int)$_SESSION['user_id']) : null;
    }
    return $u;
}

function wajib_login(): User
{
    $u = pengguna();
    if (!$u) {
        redirect('/login.php');
    }
    return $u;
}

function wajib_role(array $roles): User
{
    $u = wajib_login();
    if (!in_array($u->get_role(), $roles, true)) {
        http_response_code(403);
        exit('403 - Anda tidak memiliki hak akses.');
    }
    return $u;
}

function label_status(string $s): string
{
    return [
        'belum'     => 'Belum dibuka',
        'dibuka'    => 'Pendaftaran dibuka',
        'ditutup'   => 'Pendaftaran ditutup (masa seleksi)',
        'disahkan'  => 'Hasil seleksi disahkan',
        'diumumkan' => 'Hasil diumumkan',
    ][$s] ?? $s;
}

function menu_role(string $role): array
{
    return match ($role) {
        'admin' => [['/dashboard.php', 'Dashboard'], ['/admin/pendaftaran.php', 'Pendaftaran'],
                    ['/admin/divisi.php', 'Divisi & Kuota'], ['/admin/panitia.php', 'Kelola Panitia'],
                    ['/admin/akun.php', 'Akun Pengguna'],
                    ['/pengumuman.php', 'Pengumuman'], ['/panitia/daftar.php', 'Daftar Panitia'],
                    ['/panitia/rundown.php', 'Rundown'], ['/admin/event.php', 'Event & Pamflet'],
                    ['/panitia/kartu.php', 'Kartu Panitia'], ['/admin/laporan.php', 'Draft Laporan'],
                    ['/admin/audit.php', 'Audit Log']],
        'koor'  => [['/dashboard.php', 'Dashboard'], ['/koor/seleksi.php', 'Seleksi'],
                    ['/koor/divisi.php', 'Divisi Saya'], ['/koor/rundown.php', 'Kelola Rundown'],
                    ['/panitia/daftar.php', 'Panitia'], ['/panitia/kartu.php', 'Kartu Panitia'],
                    ['/pengumuman.php', 'Pengumuman']],
        'panitia' => [['/dashboard.php', 'Dashboard'], ['/panitia/daftar.php', 'Panitia'],
                      ['/panitia/rundown.php', 'Rundown'], ['/panitia/kartu.php', 'Kartu Panitia'],
                      ['/pengumuman.php', 'Pengumuman']],
        default => [['/dashboard.php', 'Dashboard'], ['/calon/daftar.php', 'Formulir'],
                    ['/calon/hasil.php', 'Hasil Saya'], ['/pengumuman.php', 'Pengumuman']],
    };
}

// ---------- Tampilan ----------
function page_header(string $judul, string $deskripsi = '', string $aktif = ''): void
{
    $u = pengguna();
    $self = $_SERVER['SCRIPT_NAME'] ?? '';
    $file = basename($self);
    $layout = $u ? 'app' : (in_array($file, ['login.php', 'register.php'], true) ? 'auth' : 'public');
    $GLOBALS['layout_halaman'] = $layout;
    $link = function (string $path, string $label) use ($self) {
        $cls = $self === BASE_URL . $path ? ' class="active"' : '';
        return '<a' . $cls . ' href="' . BASE_URL . $path . '">' . e($label) . '</a>';
    };
    $labelRole = ['admin' => 'Admin', 'koor' => 'Koordinator Divisi', 'panitia' => 'Panitia', 'calon' => 'Calon Panitia'];
    ?>
<!DOCTYPE html>
<html lang="id">
<head>
<meta charset="UTF-8">
<meta name="viewport" content="width=device-width, initial-scale=1">
<meta name="description" content="PanitiaKu - Sistem rekrutmen dan manajemen panitia event terbuka untuk umum.">
<title><?= e($judul) ?> | Panitia.</title>
<link rel="preconnect" href="https://fonts.googleapis.com">
<link rel="preconnect" href="https://fonts.gstatic.com" crossorigin>
<link rel="stylesheet" href="https://fonts.googleapis.com/css2?family=Poppins:wght@400;500;600;700&amp;display=swap">
<link rel="stylesheet" href="<?= BASE_URL ?>/assets/css/style.css?v=<?= (int)@filemtime(__DIR__ . '/assets/css/style.css') ?>">
</head>
<body class="<?= $layout === 'auth' ? 'auth' : '' ?>" data-base="<?= e(BASE_URL) ?>">
<?php if ($layout === 'app'): ?>
<div class="shell">
    <button class="menu-toggle" id="navToggle" type="button" aria-expanded="false" aria-controls="mainNav">Menu</button>
    <aside class="side" id="mainNav">
        <div class="side-title">Panitia.</div>
        <div class="who">
            <?= avatar_html($u) ?>
            <span><b><?= e($u->get_nama()) ?></b><small><?= e($labelRole[$u->get_role()] ?? '') ?></small></span>
        </div>
        <nav aria-label="Menu utama">
            <?php foreach (menu_role($u->get_role()) as [$p, $l]) { echo $link($p, $l); } ?>
            <span class="nav-sep"></span>
            <?= $link('/profil.php', 'Profil Saya') ?>
            <?= $link('/index.php', 'Beranda') ?>
            <?= $link('/tentang.php', 'Tentang Kami') ?>
        </nav>
        <form method="post" action="<?= BASE_URL ?>/logout.php" class="no-print"><?= csrf_field() ?><button class="btn block" type="submit">Logout</button></form>
    </aside>
    <main class="main">
        <?= flash() ?>
        <header class="page-head">
            <h1><?= e($judul) ?></h1>
            <?php if ($deskripsi !== ''): ?><p class="muted"><?= e($deskripsi) ?></p><?php endif; ?>
        </header>
<?php elseif ($layout === 'auth'):
    $masuk = $file === 'login.php'; ?>
<div class="auth-card">
    <section class="auth-aside">
        <p class="auth-brand">Panitia.</p>
        <div>
            <p class="auth-head">Kelola kepanitiaan <span>terbuka untuk umum</span></p>
            <p class="auth-sub">Pendaftaran umum 8 divisi, seleksi, pengumuman, dan laporan dalam satu aplikasi.</p>
        </div>
        <div class="chips" aria-hidden="true"><span>&#127908;</span><span>&#129309;</span><span>&#128248;</span><span>&#129520;</span></div>
    </section>
    <section class="auth-form">
        <?= flash() ?>
        <h1><?= $masuk ? 'Selamat datang kembali &#128075;' : e($judul) ?></h1>
        <p class="muted"><?= $masuk ? 'Masuk untuk melanjutkan.' : e($deskripsi) ?></p>
<?php else: ?>
<header class="topbar">
    <a class="brand" href="<?= BASE_URL ?>/index.php">Panitia.</a>
    <button class="menu-toggle" id="navToggle" type="button" aria-expanded="false" aria-controls="mainNav">Menu</button>
    <nav class="nav" id="mainNav" aria-label="Menu utama">
        <?= $link('/index.php', 'Beranda') ?>
        <?= $link('/pengumuman.php', 'Pengumuman') ?>
        <?= $link('/tentang.php', 'Tentang Kami') ?>
        <?= $link('/login.php', 'Login') ?>
        <a class="btn sm" href="<?= BASE_URL ?>/register.php">Daftar Akun</a>
    </nav>
</header>
<main class="site-main">
    <?= flash() ?>
    <header class="page-head">
        <h1><?= e($judul) ?></h1>
        <?php if ($deskripsi !== ''): ?><p class="muted"><?= e($deskripsi) ?></p><?php endif; ?>
    </header>
<?php endif;
}

function page_footer(): void
{
    $layout = $GLOBALS['layout_halaman'] ?? 'public';
    if ($layout === 'app') {
        echo "    </main>
</div>
";
    } elseif ($layout === 'auth') {
        $masuk = basename($_SERVER['SCRIPT_NAME'] ?? '') === 'login.php';
        echo '        <a class="btn ghost block" href="' . BASE_URL . ($masuk ? '/register.php">Buat akun calon panitia (Umum)' : '/login.php">Sudah punya akun? Login') . "</a>
";
        echo '        <p class="muted center small">' . ($masuk ? 'Demo: admin@panitia.test / Admin123 &middot; ' : '')
            . '<a href="' . BASE_URL . '/index.php">Kembali ke Beranda</a></p>' . "
    </section>
</div>
";
    } else {
        echo '</main>' . "
" . '<footer class="site-footer">&copy; ' . date('Y')
            . ' Panitia. &middot; Proyek gabungan Pemrograman Web dan Pemrograman Berorientasi Objek</footer>' . "
";
    }
    ?>
<script src="<?= BASE_URL ?>/assets/js/app.js?v=<?= (int)@filemtime(__DIR__ . '/assets/js/app.js') ?>"></script>
</body>
</html>
<?php
}
