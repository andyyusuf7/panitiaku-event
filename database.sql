-- PanitiaKu v3: Sistem Rekrutmen & Manajemen Panitia Event (Konsep Umum & 8 Divisi)
-- Jalankan di phpMyAdmin > tab SQL (script ini membuat ulang database dari nol)
DROP DATABASE IF EXISTS panitia_event;
CREATE DATABASE panitia_event CHARACTER SET utf8mb4 COLLATE utf8mb4_unicode_ci;
USE panitia_event;

CREATE TABLE users (
    id INT AUTO_INCREMENT PRIMARY KEY,
    nama VARCHAR(100) NOT NULL,
    email VARCHAR(100) NOT NULL UNIQUE,
    password VARCHAR(255) NOT NULL,
    role ENUM('admin','calon','panitia','koor') NOT NULL DEFAULT 'calon',
    foto VARCHAR(255) NULL,
    created_at TIMESTAMP DEFAULT CURRENT_TIMESTAMP
);

CREATE TABLE divisi (
    id INT AUTO_INCREMENT PRIMARY KEY,
    nama_divisi VARCHAR(100) NOT NULL UNIQUE,
    deskripsi VARCHAR(255) NULL,
    kuota INT NOT NULL DEFAULT 5,
    koor_id INT NULL,
    FOREIGN KEY (koor_id) REFERENCES users(id) ON DELETE SET NULL
);

-- Satu periode pendaftaran untuk semua divisi (id selalu 1)
CREATE TABLE pendaftaran (
    id TINYINT PRIMARY KEY,
    status ENUM('belum','dibuka','ditutup','disahkan','diumumkan') NOT NULL DEFAULT 'belum',
    tgl_pengumuman DATE NULL
);
INSERT INTO pendaftaran (id, status) VALUES (1, 'belum');

-- Formulir pendaftar dikonsep UMUM (terbuka untuk masyarakat umum, mahasiswa, pelajar, komunitas, pekerja)
-- hasil seleksi dipisah dari tahap pendaftaran (tahap ada di tabel pendaftaran)
CREATE TABLE calon_panitia (
    id INT AUTO_INCREMENT PRIMARY KEY,
    user_id INT NOT NULL UNIQUE,
    no_identitas VARCHAR(25) NOT NULL UNIQUE,
    no_hp VARCHAR(20) NOT NULL,
    kategori_pendaftar ENUM('Umum','Mahasiswa','Pelajar','Komunitas','Pekerja/Profesional') NOT NULL DEFAULT 'Umum',
    instansi_asal VARCHAR(120) NOT NULL,
    domisili VARCHAR(100) NOT NULL,
    tahun_lahir YEAR NOT NULL,
    pilihan_divisi_id INT NOT NULL,
    motivasi TEXT NOT NULL,
    hasil ENUM('pending','diterima','ditolak') NOT NULL DEFAULT 'pending',
    catatan_seleksi VARCHAR(255) NULL,
    created_at TIMESTAMP DEFAULT CURRENT_TIMESTAMP,
    FOREIGN KEY (user_id) REFERENCES users(id) ON DELETE CASCADE,
    FOREIGN KEY (pilihan_divisi_id) REFERENCES divisi(id)
);

CREATE TABLE panitia (
    id INT AUTO_INCREMENT PRIMARY KEY,
    user_id INT NOT NULL UNIQUE,
    no_identitas VARCHAR(25) NOT NULL,
    jabatan VARCHAR(50) NOT NULL DEFAULT 'Anggota',
    divisi_id INT NOT NULL,
    created_at TIMESTAMP DEFAULT CURRENT_TIMESTAMP,
    FOREIGN KEY (user_id) REFERENCES users(id) ON DELETE CASCADE,
    FOREIGN KEY (divisi_id) REFERENCES divisi(id)
);

CREATE TABLE rundown (
    id TINYINT PRIMARY KEY,
    nama_event VARCHAR(150) NOT NULL,
    tanggal DATE NOT NULL,
    pamflet VARCHAR(255) NULL
);

CREATE TABLE agenda (
    id INT AUTO_INCREMENT PRIMARY KEY,
    rundown_id TINYINT NOT NULL DEFAULT 1,
    nama_agenda VARCHAR(150) NOT NULL,
    waktu_mulai TIME NOT NULL,
    waktu_selesai TIME NOT NULL,
    penanggung_jawab VARCHAR(100) NOT NULL,
    lokasi VARCHAR(100) NOT NULL,
    urutan INT NOT NULL DEFAULT 1,
    FOREIGN KEY (rundown_id) REFERENCES rundown(id) ON DELETE CASCADE
);

-- Audit trail: siapa melakukan apa dan kapan (pendaftaran, seleksi, divisi, panitia, profil, rundown)
CREATE TABLE audit_log (
    id INT AUTO_INCREMENT PRIMARY KEY,
    user_id INT NULL,
    nama_user VARCHAR(100) NOT NULL,
    aksi VARCHAR(60) NOT NULL,
    detail VARCHAR(255) NOT NULL DEFAULT '',
    created_at TIMESTAMP DEFAULT CURRENT_TIMESTAMP,
    INDEX idx_audit_aksi (aksi),
    FOREIGN KEY (user_id) REFERENCES users(id) ON DELETE SET NULL
);

-- 8 Divisi Kepanitiaan (kuota = batas total anggota divisi: anggota aktif + calon diterima)
INSERT INTO divisi (nama_divisi, deskripsi, kuota) VALUES
('Acara', 'Menyusun konsep, rundown, dan menjalankan seluruh rangkaian kegiatan acara.', 3),
('Humas', 'Mengelola komunikasi eksternal, publikasi mitra media, dan undangan resmi.', 4),
('Publikasi dan Dokumentasi', 'Mengelola desain, media promosi, serta dokumentasi foto dan video kegiatan.', 4),
('Perlengkapan', 'Menyediakan, menata, dan memastikan kesiapan seluruh sarana serta alat teknis acara.', 4),
('Konsumsi', 'Merencanakan, menyediakan, dan mendistribusikan konsumsi bagi peserta, tamu, dan panitia.', 2),
('Keamanan', 'Menjaga ketertiban, alur keluar-masuk, parkir, dan keselamatan selama acara berlangsung.', 4),
('Sponsorship', 'Menyusun proposal pendanaan serta menjalin kerja sama dengan pihak sponsor dan donatur.', 3),
('Kesekretariatan', 'Mengelola administrasi, persuratan, presensi, registrasi peserta, dan sertifikat.', 3);

INSERT INTO rundown (id, nama_event, tanggal) VALUES
(1, 'Festival & Seminar Teknologi Nasional 2027', '2027-01-23');

INSERT INTO agenda (nama_agenda, waktu_mulai, waktu_selesai, penanggung_jawab, lokasi, urutan) VALUES
('Persiapan ruangan dan pengecekan alat', '07:00', '08:00', 'Divisi Perlengkapan & Keamanan', 'Aula Utama', 1),
('Registrasi peserta dan pembagian kit', '08:00', '09:00', 'Divisi Kesekretariatan', 'Lobi Gedung', 2),
('Pembukaan dan sambutan sponsor', '09:00', '09:30', 'Divisi Acara & Sponsorship', 'Aula Utama', 3),
('Sesi materi utama dan diskusi panel', '09:30', '11:30', 'Divisi Acara', 'Aula Utama', 4),
('Pembagian konsumsi dan ramah tamah', '11:30', '12:00', 'Divisi Konsumsi', 'Selasar Aula', 5),
('Penutupan dan dokumentasi bersama', '12:00', '12:30', 'Divisi Publikasi dan Dokumentasi', 'Aula Utama', 6);
