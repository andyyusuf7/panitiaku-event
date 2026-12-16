# PanitiaKu v3: Sistem Rekrutmen dan Manajemen Panitia Event

PHP native + MySQL (XAMPP). Konsep umum: terbuka untuk masyarakat umum, pelajar, mahasiswa, komunitas, dan profesional. 8 divisi, 4 peran (Admin, Koordinator Divisi, Panitia, Calon Panitia).

## Cara menjalankan (XAMPP)

1. Nyalakan **Apache** dan **MySQL** di XAMPP Control Panel.
2. Hapus folder lama `C:\xampp\htdocs\panitia_event`, lalu salin isi folder `panitia_event` dari zip ke situ (jangan menimpa sebagian).
3. Buka phpMyAdmin, tab **SQL**, tempel seluruh isi `database.sql`, lalu **Kirim**. Skrip ini membuat ulang database `panitia_event` dari nol.
4. Buka `http://localhost/panitia_event/seed.php` **sekali** untuk mengisi akun dan data contoh, lalu **hapus `seed.php`**.
5. Buka `http://localhost/panitia_event/` dan login.

Bila memakai Laragon atau folder berbeda, sesuaikan `BASE_URL` dan kredensial database di `config.php`.

## Akun contoh

| Peran | Email | Password |
| --- | --- | --- |
| Admin | `admin@panitia.test` | `Admin123` |
| Koordinator (8 akun) | `koor.acara@`, `koor.humas@`, `koor.pubdok@`, `koor.perlengkapan@`, `koor.konsumsi@`, `koor.keamanan@`, `koor.sponsorship@`, `koor.kesekretariatan@` + `panitia.test` | `Koor123` |
| Panitia (2 akun) | `panitia@panitia.test`, `panitia2@panitia.test` | `Panitia123` |
| Calon (30 akun) | `calon1@panitia.test` s/d `calon30@panitia.test` | `Calon123` |

### Daftar 30 akun calon panitia (umum)

Calon 1-20 sudah mengisi formulir dan sudah diseleksi (14 diterima, 6 ditolak) untuk demo Pengumuman, Draft Laporan, dan Kuota. Calon 21-30 belum mengisi formulir, siap dipakai menguji pendaftaran. Pendaftar baru juga bisa membuat akun sendiri lewat halaman **Daftar Akun Umum**.

| No | Email | Nama | Kategori | Domisili | Divisi pilihan | Hasil seleksi |
| --- | --- | --- | --- | --- | --- | --- |
| 1 | calon1@panitia.test | Alya Putri Rahma | Mahasiswa | Surabaya | Acara | diterima |
| 2 | calon2@panitia.test | Dimas Pratama | Umum | Surabaya | Humas | diterima |
| 3 | calon3@panitia.test | Nadia Kusuma | Mahasiswa | Sidoarjo | Publikasi dan Dokumentasi | diterima |
| 4 | calon4@panitia.test | Fajar Nugroho | Pekerja/Profesional | Surabaya | Perlengkapan | diterima |
| 5 | calon5@panitia.test | Siti Rahmawati | Umum | Sidoarjo | Konsumsi | diterima |
| 6 | calon6@panitia.test | Bagas Mahendra | Komunitas | Gresik | Keamanan | diterima |
| 7 | calon7@panitia.test | Clara Angelina | Pekerja/Profesional | Surabaya | Sponsorship | diterima |
| 8 | calon8@panitia.test | Reza Firmansyah | Mahasiswa | Surabaya | Kesekretariatan | diterima |
| 9 | calon9@panitia.test | Kevin Wijaya | Pelajar | Surabaya | Acara | ditolak |
| 10 | calon10@panitia.test | Tari Melati | Umum | Sidoarjo | Sponsorship | ditolak |
| 11 | calon11@panitia.test | Hendra Setiawan | Komunitas | Gresik | Perlengkapan | ditolak |
| 12 | calon12@panitia.test | Putri Amanda | Pelajar | Surabaya | Konsumsi | ditolak |
| 13 | calon13@panitia.test | Maya Safitri | Mahasiswa | Malang | Humas | diterima |
| 14 | calon14@panitia.test | Rizky Ramadhan | Komunitas | Surabaya | Keamanan | diterima |
| 15 | calon15@panitia.test | Intan Permatasari | Pelajar | Sidoarjo | Publikasi dan Dokumentasi | diterima |
| 16 | calon16@panitia.test | Yoga Pratama | Pekerja/Profesional | Surabaya | Perlengkapan | diterima |
| 17 | calon17@panitia.test | Sinta Dewi | Umum | Gresik | Sponsorship | diterima |
| 18 | calon18@panitia.test | Aldo Prasetyo | Mahasiswa | Malang | Acara | ditolak |
| 19 | calon19@panitia.test | Wulan Anggraini | Umum | Surabaya | Kesekretariatan | diterima |
| 20 | calon20@panitia.test | Bima Saputra | Pelajar | Sidoarjo | Konsumsi | ditolak |
| 21 | calon21@panitia.test | Arif Hidayat | - | - | belum isi formulir | - |
| 22 | calon22@panitia.test | Dewi Kartika | - | - | belum isi formulir | - |
| 23 | calon23@panitia.test | Gilang Ramadhan | - | - | belum isi formulir | - |
| 24 | calon24@panitia.test | Larasati Permata | - | - | belum isi formulir | - |
| 25 | calon25@panitia.test | Hasan Basri | - | - | belum isi formulir | - |
| 26 | calon26@panitia.test | Mega Lestari | - | - | belum isi formulir | - |
| 27 | calon27@panitia.test | Fikri Aulia | - | - | belum isi formulir | - |
| 28 | calon28@panitia.test | Anisa Fitri | - | - | belum isi formulir | - |
| 29 | calon29@panitia.test | Rendi Kurniawan | - | - | belum isi formulir | - |
| 30 | calon30@panitia.test | Zahra Nabila | - | - | belum isi formulir | - |

## Fitur

**Sudah ada sejak v2:** registrasi umum, login berbasis peran, formulir pendaftaran umum (NIK/NIM/NIS, kategori, instansi, domisili), seleksi koordinator, pengesahan dan publikasi pengumuman diterima/ditolak, Draft Laporan (PDF dan CSV), rundown, validasi JS dan AJAX.

**Baru di v3:**

| Fitur | Lokasi |
| --- | --- |
| Admin kelola divisi (tambah, ubah, hapus) dan tetapkan koordinator | Admin > Divisi & Kuota |
| Kuota per divisi (diatur Admin; koordinator tidak bisa menerima bila penuh) | Admin > Divisi & Kuota, Koordinator > Seleksi |
| Admin tambah, ubah, pindah divisi, hapus panitia | Admin > Kelola Panitia |
| Daftar semua akun (email = username), buat akun koordinator, reset password | Admin > Akun Pengguna |
| Buat divisi baru sekaligus akun koordinatornya | Admin > Divisi & Kuota > Tambah Divisi |
| Tombol mata (lihat/sembunyikan) di semua kolom password | Semua form |
| Ganti nama, foto profil, dan password (semua peran) | Profil Saya |
| Timeline pendaftaran, rangkaian acara, dan pamflet event di dashboard calon | Dashboard Calon |
| Pamflet otomatis, atau unggah poster sendiri | Admin > Event & Pamflet |
| Grafik pendaftar per divisi dan kuota (JavaScript murni) | Dashboard Admin, Dashboard Koordinator |
| Audit trail (pendaftaran, seleksi, divisi, panitia, profil, rundown, event, ekspor) | Admin > Audit Log |
| Deteksi agenda bentrok (waktu beririsan dan lokasi atau penanggung jawab sama) | Banner di halaman Rundown |
| Daftar panitia: filter divisi, kategori, tahun bergabung, urutan, dan ekspor CSV | Daftar Panitia |
| Dashboard koordinator dengan ringkasan visual | Dashboard Koordinator |
| Kartu ID panitia otomatis (cetak atau simpan PDF) | Kartu Panitia |

## Akun: di mana dibuat dan dilihat

- **Username login = email.** Password disimpan sebagai hash sehingga tidak bisa dilihat siapa pun; lupa password diselesaikan lewat **Admin > Akun Pengguna > Reset**.
- **Koordinator baru:** Admin > Akun Pengguna > Buat Akun Koordinator, atau isi bagian "Akun koordinator" saat Tambah Divisi.
- **Panitia biasa:** lewat seleksi calon (otomatis menjadi panitia setelah diumumkan) atau Admin > Kelola Panitia.

## Skenario uji cepat

1. **Kuota:** login `admin@panitia.test`, buka Divisi & Kuota. Divisi Acara, Konsumsi, Perlengkapan, Sponsorship, dan Kesekretariatan sudah penuh (ada lencana "Kuota penuh"). Menurunkan kuota di bawah jumlah terisi ditolak.
2. **Seleksi dengan kuota:** Admin buka pendaftaran, daftarkan `calon21` ke divisi Acara, Admin tutup pendaftaran, login `koor.acara@panitia.test`. Tombol Terima nonaktif karena kuota penuh; menaikkan kuota di Admin membuatnya aktif lagi.
3. **Alur penuh:** Admin buka, tutup, sahkan, publikasi. Login calon yang diterima (mis. `calon1`) untuk melihat hasil; ia otomatis menjadi panitia dan bisa mencetak kartu.
4. **Bentrok:** login koordinator, buka Kelola Rundown, ubah satu agenda menjadi waktu dan lokasi yang sama dengan agenda lain. Banner kuning muncul.
5. **Audit:** setiap langkah di atas muncul di Admin > Audit Log.

## Perubahan v3.1 dan v3.2 (perbaikan)

| Perbaikan | Berkas |
| --- | --- |
| Saat Admin menekan Publikasi, semua calon diterima langsung menjadi panitia (tidak menunggu mereka membuka halaman Hasil); ucapan selamat tampil di dashboard | `classes/Pendaftaran.php`, `dashboard.php`, `calon/hasil.php`, `classes/CalonPanitia.php` |
| Ekspor CSV dinetralkan dari formula injection | `config.php` (`csv_aman`), `panitia/daftar.php`, `admin/laporan.php` |
| Koordinator tidak bisa dihapus lewat Kelola Panitia | `classes/Admin.php`, `admin/panitia.php` |
| Batas percobaan login (5 kali gagal, tunggu 10 menit); tabel `login_gagal` dibuat otomatis | `classes/LoginGuard.php`, `login.php` |
| Zona waktu WIB untuk PHP dan MySQL | `config.php`, `classes/Database.php` |
| (v3.2) Admin bisa menghapus akun calon atau panitia di Akun Pengguna; Admin dan Koordinator dilindungi | `classes/Admin.php`, `admin/akun.php`, `admin/panitia.php` |
| (v3.2) Pengumuman: animasi berbeda untuk diterima (hijau, masuk bergeser, lencana membal) dan ditolak (abu-abu, muncul pelan) | `pengumuman.php`, `assets/css/style.css` |
| (v3.2) Tema antarmuka diganti ke biru | `assets/css/style.css`, `dashboard.php`, `docs/style.css` |
| SRS diperbarui ke versi 3.2 | `docs/SRS.md` |

Uji cepat: login Admin, jalankan alur buka, tutup, sahkan, publikasi. Setelah publikasi, buka **Kelola Panitia** (calon yang diterima langsung muncul) tanpa perlu login sebagai calon. Coba login dengan password salah 5 kali untuk melihat pembatasan.

## Catatan

- Foto dan pamflet tersimpan di folder `uploads/`; folder itu dikunci agar tidak menjalankan skrip. Pastikan Apache boleh menulis ke folder tersebut.
- Panitia hasil seed tidak punya data kategori atau asal (kolom tampil `-`); panitia yang berasal dari calon memilikinya.
- Folder `docs/` adalah demo statis dan tidak ikut diubah di v3.

## Tautan Penilaian (UTS Pemrograman Web)

- Repositori: `https://github.com/<username>/panitia_event` (isi dengan URL repo Anda)
- Demo statis (GitHub Pages): `https://<username>.github.io/panitia_event/` — aktifkan di **Settings > Pages**, sumber branch `main`, folder `/docs`.
- Versi dinamis penuh (PHP + MySQL) hanya berjalan lokal via XAMPP karena GitHub Pages tidak menjalankan PHP.

## Struktur HTML

- Dokumen HTML5 dengan `lang="id"`, `meta viewport`, dan `meta description`.
- Elemen semantik: `header` (judul + deskripsi), `nav` (menu Beranda, Divisi, Pengumuman, Tentang Kami), `main`, `aside` (sidebar), `section`, `article` (kartu divisi), `footer`.
- Formulir memakai `label for`, `required`, `pattern`, `minlength`, `maxlength`, dan `type` yang sesuai; tabel memakai `thead`/`tbody`.
- Aksesibilitas: `aria-label`, `aria-expanded`, `aria-controls`, `role="status"`.
- Atribut `data-*` (`data-validate`, `data-pesan`, `data-chart`, `data-stat`) menghubungkan HTML dengan JavaScript.

## Desain CSS (`assets/css/style.css`, `docs/style.css`)

- Warna dan bayangan disimpan sebagai CSS custom properties di `:root` (satu blok, mudah diganti tema).
- Layout: CSS Grid (kartu statistik/divisi), Flexbox (navigasi, tombol, baris grafik), layout aplikasi dua kolom (sidebar + konten).
- Responsif: media query `max-width: 820px` (sidebar menjadi menu, grid menjadi satu kolom).
- Cetak: media query `print` untuk laporan dan kartu panitia; `prefers-reduced-motion` mematikan animasi.
- Animasi: `transition`, `@keyframes` (denyut indikator, animasi pengumuman diterima/ditolak), efek `.reveal` saat gulir.

## Interaksi JavaScript (`assets/js/app.js`, `docs/app.js`)

| Jenis | Implementasi |
| --- | --- |
| Event Handling | `addEventListener` untuk click, blur, submit, input, change (menu, FAQ, toggle password, konfirmasi aksi) |
| DOM Manipulation | `classList`, `createElement`, penyusunan baris tabel dan grafik dari JSON |
| Style & Animation | angka statistik berhitung (`requestAnimationFrame`), `IntersectionObserver` untuk efek muncul, batang grafik beranimasi |
| Form Validation | `checkValidity()` per kolom dan saat submit, pesan khusus `data-pesan`, server mengulang validasi |
| AJAX | `fetch` ke `api/stats.php`, `api/cek_identitas.php`, `api/cari_panitia.php` |

## Konsep OOP (UAS Pemrograman Berorientasi Objek)

- **Encapsulation**: `User::$nama` private (getter/setter); `Admin::$alasan` dan `KoorDivisi::$alasan` private dengan getter `alasan_gagal()`; `Pendaftaran::ubah()` private.
- **Inheritance**: `User` (abstract) -> `Admin`, `CalonPanitia`, `Panitia` -> `KoorDivisi`; `parent::` dipakai di `KoorDivisi::lihat_rundown()`.
- **Polymorphism**: override `get_dashboard()` di tiap subclass; factory `User::dari_baris()`; padanan overloading lewat `Panitia::__call()` (`cari(string)`, `cari(int)`, `cari(string, int)`).
- **Abstract & Interface**: `abstract class User`; `interface Meringkas` dipenuhi `KoorDivisi`, `Laporan`, `Rundown`.
- **Exception handling**: `KuotaPenuhException` (turunan `RuntimeException`) dilempar `Divisi::pastikan_kuota()`; `try/catch` + `rollBack()` pada transaksi.
- **Override + parameter opsional**: `KoorDivisi::lihat_rundown(?string $penanggungJawab = null)`.
- Diagram: lihat `docs/img/cls_a.png`, `docs/img/cls_b.png`, dan `docs/img/erd.png`.

## Pengujian otomatis

```
php tests/run_tests.php
```

47 uji (encapsulation, inheritance, polymorphism, overloading, abstract dan interface, exception, aturan bisnis, LoginGuard). Jalankan setelah import `database.sql` dan `seed.php`.

## Catatan keamanan

Logout memakai POST + token CSRF. Hapus `seed.php` sebelum deploy; ganti kredensial database `root` tanpa password pada server sungguhan.
