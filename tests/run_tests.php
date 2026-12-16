<?php
/**
 * Uji otomatis ringan (tanpa PHPUnit) untuk konsep OOP & aturan bisnis PanitiaKu.
 * Jalankan dari terminal (database sudah di-import dan seed.php sudah dijalankan):
 *     php tests/run_tests.php
 * Uji bersifat hanya-baca terhadap data; satu-satunya tulisan adalah catatan login_gagal
 * untuk email uji yang dibersihkan lagi di akhir.
 */
require_once __DIR__ . '/../config.php';

$lulus = 0; $gagal = 0;
function uji(string $nama, callable $fn): void {
    global $lulus, $gagal;
    try { $ok = $fn(); } catch (Throwable $e) { $ok = false; $nama .= ' [' . $e->getMessage() . ']'; }
    if ($ok === true) { $lulus++; echo "  [LULUS] $nama\n"; } else { $gagal++; echo "  [GAGAL] $nama\n"; }
}
function visibilitas(string $kelas, string $prop): string {
    $p = new ReflectionProperty($kelas, $prop);
    return $p->isPrivate() ? 'private' : ($p->isProtected() ? 'protected' : 'public');
}

echo "== Encapsulation ==\n";
uji('User::$nama private',                fn() => visibilitas('User', 'nama') === 'private');
uji('User::$email protected',             fn() => visibilitas('User', 'email') === 'protected');
uji('Admin::$alasan private (getter alasan_gagal)', fn() => visibilitas('Admin', 'alasan') === 'private' && method_exists('Admin', 'alasan_gagal'));
uji('KoorDivisi::$alasan private',        fn() => visibilitas('KoorDivisi', 'alasan') === 'private');
uji('Pendaftaran::ubah() private',        fn() => (new ReflectionMethod('Pendaftaran', 'ubah'))->isPrivate());
uji('Akses langsung $nama dari luar ditolak', function () {
    $u = User::login('admin@panitia.test', 'Admin123');
    return !isset($u->nama) && $u->get_nama() !== '';   // hanya bisa lewat getter
});

echo "== Inheritance ==\n";
uji('User abstract',                      fn() => (new ReflectionClass('User'))->isAbstract());
uji('Admin, CalonPanitia, Panitia extends User', fn() => is_subclass_of('Admin', 'User') && is_subclass_of('CalonPanitia', 'User') && is_subclass_of('Panitia', 'User'));
uji('KoorDivisi extends Panitia (pewarisan bertingkat)', fn() => get_parent_class('KoorDivisi') === 'Panitia');
uji('KoorDivisi mewarisi lihat_panitia() dari Panitia', fn() => (new ReflectionMethod('KoorDivisi', 'lihat_panitia'))->class === 'Panitia');
uji('KoorDivisi meng-override lihat_rundown() milik Panitia', fn() => (new ReflectionMethod('KoorDivisi', 'lihat_rundown'))->class === 'KoorDivisi');

echo "== Polymorphism ==\n";
$akun = [['admin@panitia.test','Admin123','Admin'],['koor.acara@panitia.test','Koor123','KoorDivisi'],['panitia@panitia.test','Panitia123','Panitia'],['calon1@panitia.test','Calon123','CalonPanitia']];
foreach ($akun as [$em, $pw, $kls]) {
    uji("login($em) menghasilkan objek $kls", fn() => get_class(User::login($em, $pw)) === $kls);
    uji("$kls::get_dashboard() mengembalikan array tidak kosong", fn() => is_array(User::login($em, $pw)->get_dashboard()) && count(User::login($em, $pw)->get_dashboard()) > 0);
}
uji('Dashboard berbeda per kelas (override)', function () use ($akun) {
    $k = [];   // label kartu dashboard tiap peran harus berbeda (perilaku polimorfik)
    foreach ($akun as [$em, $pw]) { $k[] = implode(',', array_column(User::login($em, $pw)->get_dashboard()['kartu'], 0)); }
    return count(array_unique($k)) === 4;
});
uji('Login password salah -> null',       fn() => User::login('admin@panitia.test', 'salah') === null);

echo "== Overloading (via __call) ==\n";
$koor = User::login('koor.acara@panitia.test', 'Koor123');
uji('cari(string)',                       fn() => is_array($koor->cari('a')));
uji('cari(int) = anggota satu divisi',    fn() => is_array($koor->cari(1)));
uji('cari(string,int)',                   fn() => is_array($koor->cari('a', 1)));
uji('cari(tipe salah) melempar exception', function () use ($koor) { try { $koor->cari([], []); return false; } catch (InvalidArgumentException $e) { return true; } });
uji('method tak dikenal melempar exception', function () use ($koor) { try { $koor->tidakAda(); return false; } catch (BadMethodCallException $e) { return true; } });

echo "== Abstract & Interface ==\n";
uji('new User() ditolak (abstract class tidak bisa diinstansiasi)', function () { try { new User([]); return false; } catch (Error $e) { return true; } });
uji('get_dashboard() adalah abstract method di User', fn() => (new ReflectionMethod('User', 'get_dashboard'))->isAbstract());
uji('Meringkas adalah interface', fn() => interface_exists('Meringkas'));
uji('KoorDivisi, Laporan, Rundown mengimplementasikan Meringkas', fn() => in_array('Meringkas', class_implements('KoorDivisi')) && in_array('Meringkas', class_implements('Laporan')) && in_array('Meringkas', class_implements('Rundown')));
uji('Polymorphism via interface: fungsi hanya menerima tipe Meringkas', function () use ($koor) {
    $pakai = fn(Meringkas $x): array => $x->ringkasan();
    return is_array($pakai($koor)) && is_array($pakai(new Laporan())) && is_array($pakai(new Rundown()));
});

echo "== Overriding dengan parameter tambahan (pola overloading materi kuliah) ==\n";
uji('Panitia::lihat_rundown() tanpa parameter', fn() => is_array((new Panitia(['id'=>0,'nama'=>'x','email'=>'x','role'=>'panitia','foto'=>null]))->lihat_rundown()));
uji('KoorDivisi::lihat_rundown() tanpa argumen = perilaku induk', fn() => $koor->lihat_rundown() === (new Rundown())->lihat_agenda());
uji('KoorDivisi::lihat_rundown("nama") memfilter lebih sempit atau sama', fn() => count($koor->lihat_rundown('zzzz-tidak-ada')) === 0 && count($koor->lihat_rundown()) >= count($koor->lihat_rundown('a')));

echo "== Exception handling ==\n";
uji('KuotaPenuhException turunan RuntimeException', fn() => is_subclass_of('KuotaPenuhException', 'RuntimeException'));
uji('Divisi penuh melempar KuotaPenuhException', function () {
    foreach (Divisi::semua() as $d) {
        if (Divisi::terisi((int)$d['id']) >= (int)$d['kuota']) {
            try { Divisi::pastikan_kuota((int)$d['id']); return false; }
            catch (KuotaPenuhException $e) { return $e->get_kuota() === (int)$d['kuota'] && $e->get_terisi() >= $e->get_kuota(); }
        }
    }
    return true;   // tidak ada divisi penuh pada data saat ini
});
uji('Divisi tidak ada melempar InvalidArgumentException', function () { try { Divisi::pastikan_kuota(999999); return false; } catch (InvalidArgumentException $e) { return true; } });
uji('finally selalu dijalankan', function () { $log = []; try { try { throw new Exception('x'); } catch (Exception $e) { $log[] = 'catch'; } finally { $log[] = 'finally'; } } catch (Throwable $t) {} return $log === ['catch', 'finally']; });

echo "== Aturan bisnis ==\n";
uji('Database::pdo() singleton',          fn() => Database::pdo() === Database::pdo());
uji('Status pendaftaran valid',           fn() => in_array(Pendaftaran::status(), ['belum','dibuka','ditutup','disahkan','diumumkan'], true));
uji('Pengesahan ditolak bila tahap bukan "ditutup"', function () {
    if (Pendaftaran::status() === 'ditutup') { return true; }
    return User::login('admin@panitia.test', 'Admin123')->validasi_hasil_seleksi() === false;
});
uji('Kuota terisi tidak melebihi kuota di semua divisi', function () {
    foreach (Divisi::semua() as $d) { if (Divisi::terisi((int)$d['id']) > (int)$d['kuota']) { return false; } }
    return true;
});
uji('validasi_data menolak formulir kosong', fn() => count((new Pendaftaran())->validasi_data([])) >= 6);
uji('validasi_data menerima formulir benar', fn() => (new Pendaftaran())->validasi_data([
    'no_identitas'=>'ABC12345','no_hp'=>'081234567890','kategori_pendaftar'=>Pendaftaran::KATEGORI_UMUM[0],
    'instansi_asal'=>'Unesa','domisili'=>'Surabaya','tahun_lahir'=>'2003',
    'motivasi'=>'Saya ingin belajar bekerja dalam tim kepanitiaan.','pilihan_divisi'=>(string)Divisi::semua()[0]['id']]) === []);
uji('Rundown::bentrok() mengembalikan array', fn() => is_array(Rundown::bentrok()));

echo "== LoginGuard ==\n";
$em = 'uji.lock.' . bin2hex(random_bytes(3)) . '@panitia.test';
uji('Terkunci setelah 5 kali gagal', function () use ($em) {
    for ($i = 0; $i < 5; $i++) { LoginGuard::gagal($em); }
    return LoginGuard::sisa_detik($em) > 0;
});
LoginGuard::reset($em);
uji('Reset membuka kunci',                fn() => LoginGuard::sisa_detik($em) === 0);

echo "\nTotal: " . ($lulus + $gagal) . " uji, $lulus lulus, $gagal gagal\n";
exit($gagal ? 1 : 0);
