# Software Requirements Specification (SRS) — Versi 3.2
**Proyek:** PanitiaKu, Sistem Rekrutmen dan Manajemen Panitia Event (konsep umum, 8 divisi)

## 1. Pendahuluan
**1.1 Tujuan.** Mendefinisikan kebutuhan sistem rekrutmen panitia event yang terbuka untuk umum: pendaftaran, seleksi per divisi dengan kuota, pengesahan, pengumuman resmi (diterima dan ditolak), manajemen panitia, divisi, akun, rundown, event, kartu panitia, audit, serta draft hingga laporan final.
**1.2 Lingkup.** Aplikasi web PHP berorientasi objek dan MySQL untuk satu event per periode dengan 8 divisi awal: Acara, Humas, Publikasi dan Dokumentasi, Perlengkapan, Konsumsi, Keamanan, Sponsorship, dan Kesekretariatan. Admin dapat menambah, mengubah, dan menghapus divisi.
**1.3 Definisi.** Calon = pendaftar umum (Umum, Mahasiswa, Pelajar, Komunitas, Pekerja/Profesional). Panitia = anggota resmi. Koor = koordinator divisi. Kuota = batas total anggota divisi (anggota aktif ditambah calon diterima yang belum dipindahkan menjadi panitia).

## 2. Deskripsi Umum
**2.1 Pengguna dan hak akses**
| Aktor | Hak akses |
|---|---|
| Admin | Membuka, menutup, mengesahkan, dan mempublikasikan hasil serta memulai periode baru; mengelola divisi, kuota, dan penetapan koordinator; menambah, mengubah, memindahkan, dan menghapus panitia (kecuali koordinator); mengelola akun dan mereset password; mengatur event dan pamflet; membuat laporan (cetak/PDF dan CSV); melihat audit log. |
| Calon Panitia | Membuat akun, mengisi formulir umum saat pendaftaran dibuka, melihat timeline dan hasil pribadi, serta pengumuman resmi. |
| Panitia | Melihat dan memfilter daftar panitia, rundown, pengumuman, mencetak kartu panitia, dan mengelola profil sendiri. |
| Koor Divisi | Seperti Panitia, ditambah menyeleksi calon divisinya (terima atau tolak dengan catatan, dibatasi kuota), mengelola anggota dan profil divisinya, serta mengelola rundown. |

**2.2 Batasan.** PHP 8.x dan MySQL/MariaDB (XAMPP). Berkas unggahan (foto profil dan pamflet) berformat JPG, PNG, atau WebP, maksimal 2 MB. Folder `docs/index.html` adalah demo statis untuk GitHub Pages dan tidak memuat fitur dinamis.

## 3. Kebutuhan Fungsional
| ID | Kebutuhan |
|---|---|
| FR-01 | Registrasi akun calon dan login dengan password ter-hash; username login adalah email. |
| FR-02 | Admin membuka, menutup, dan memulai ulang periode pendaftaran untuk seluruh divisi. |
| FR-03 | Calon mengisi atau memperbarui formulir umum (no. identitas, no. HP, kategori, instansi/asal, domisili, tahun lahir, divisi, motivasi) hanya saat pendaftaran dibuka. |
| FR-04 | Validasi data formulir di sisi klien (JavaScript) dan server (`Pendaftaran::validasi_data`), termasuk cek no. identitas unik lewat AJAX. |
| FR-05 | Koor menyeleksi calon divisinya (diterima atau ditolak, dengan catatan) hanya saat pendaftaran ditutup; penerimaan ditolak bila kuota divisi penuh. |
| FR-06 | Admin mengesahkan hasil seleksi hanya bila seluruh pendaftar sudah diseleksi (tidak ada yang berstatus pending). |
| FR-07 | Admin mempublikasikan pengumuman resmi setelah disahkan. Pada saat publikasi, semua calon yang diterima otomatis menjadi panitia di divisinya dalam satu transaksi database. |
| FR-08 | Calon melihat hasil pribadi; calon yang ditolak melihat catatan koordinator; calon yang diterima melihat ucapan selamat di dashboard panitia. |
| FR-09 | Admin mengelola divisi (tambah, ubah, hapus), mengatur kuota (tidak boleh di bawah jumlah terisi), dan menetapkan koordinator; koordinator lama turun menjadi anggota. |
| FR-10 | Admin menambah, mengubah, memindahkan divisi, dan menghapus panitia. Koordinator tidak dapat dihapus sebelum digantikan. |
| FR-11 | Admin melihat seluruh akun, membuat akun koordinator, mereset password (password acak ditampilkan satu kali), dan menghapus akun calon atau panitia beserta datanya. Akun sendiri, Admin, dan Koordinator tidak dapat dihapus. |
| FR-12 | Semua peran dapat mengganti nama, foto profil, dan password sendiri. |
| FR-13 | Daftar panitia dapat dicari, difilter (divisi, kategori, tahun bergabung), diurutkan, dan diekspor ke CSV; sel CSV yang diawali `=`, `+`, `-`, atau `@` dinetralkan agar tidak dieksekusi sebagai rumus. |
| FR-14 | Koor mengelola rundown (tambah, ubah, hapus, urutkan); sistem memberi peringatan bila ada agenda bentrok (waktu beririsan dan lokasi atau penanggung jawab sama). |
| FR-15 | Admin mengatur nama event, tanggal, dan pamflet (otomatis atau unggahan sendiri); pamflet tampil di dashboard calon. |
| FR-16 | Admin melihat draft hingga laporan final (rekap pendaftar, divisi, keputusan seleksi, rundown, status persiapan) dengan ekspor cetak/PDF dan CSV. |
| FR-17 | Panitia mencetak kartu ID panitia otomatis. |
| FR-18 | Dashboard berbeda per peran melalui polimorfisme `User::get_dashboard()`, termasuk grafik pendaftar dan kuota per divisi untuk Admin dan Koordinator. |
| FR-19 | Audit log mencatat aksi penting (tahap pendaftaran, seleksi, divisi, panitia, akun, profil, rundown, event, ekspor, dan login gagal) beserta pelaku dan waktunya. |
| FR-20 | Login dibatasi: setelah 5 kali gagal untuk kombinasi email dan alamat IP, login ditolak selama 10 menit. |
| FR-21 | Halaman pengumuman membedakan tampilan: daftar diterima memakai animasi masuk bernuansa hijau, daftar ditolak memakai animasi muncul pelan bernuansa abu-abu. |

**Alur status pendaftaran:** `belum -> dibuka -> ditutup -> disahkan -> diumumkan`.

## 4. Kebutuhan Non-Fungsional
| ID | Kebutuhan |
|---|---|
| NFR-01 | Keamanan: prepared statement PDO, escaping output, token CSRF pada semua form POST, otorisasi peran di server pada setiap halaman, pembatasan percobaan login, ekspor CSV aman dari formula injection. |
| NFR-02 | Keamanan unggahan: tipe MIME diperiksa dari isi berkas, nama berkas acak, folder `uploads/` tidak dapat menjalankan skrip. |
| NFR-03 | Kegunaan dan aksesibilitas: antarmuka responsif, label form terhubung, pesan validasi per kolom. |
| NFR-04 | Integritas data: foreign key, email dan no. identitas unik, transaksi PDO saat perpindahan peran dan publikasi hasil. |
| NFR-05 | Waktu: PHP dan sesi MySQL memakai zona waktu WIB (Asia/Jakarta) agar jam laporan dan audit konsisten. |

## 5. Model Data
`users` 1—0..1 `calon_panitia`; `users` 1—0..1 `panitia`; `divisi` 1—* `panitia`; `divisi` 1—* `calon_panitia`; `users` (koordinator) 1—1 `divisi`; `rundown` 1—* `agenda`; `pendaftaran` (satu baris status periode); `audit_log` mencatat aksi per pengguna; `login_gagal` (dibuat otomatis) mencatat percobaan login gagal.

## Lampiran Diagram

### Use case per peran
![Use case](img/usecase.png)

### Alur status periode pendaftaran
![Status pendaftaran](img/status.png)

### Entity Relationship Diagram
![ERD](img/erd.png)

### Class diagram
![Hierarki pewarisan](img/cls_a.png)
![Hubungan antar kelas](img/cls_b.png)

### Tangkapan layar
![Beranda](img/screenshot/01_beranda.png)
![Dashboard Admin](img/screenshot/10_admin_dashboard.png)
![Pengumuman](img/screenshot/43_pengumuman.png)
![Tampilan mobile](img/screenshot/50_mobile_beranda.png)
