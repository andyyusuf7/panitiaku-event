<?php
require_once __DIR__ . '/config.php';
page_header('Tentang Kami', 'Proyek gabungan mata kuliah Pemrograman Web dan Pemrograman Berorientasi Objek.');
?>
<section class="grid">
    <article class="card reveal">
        <h3>Konsep Terbuka (Umum)</h3>
        <p>Rekrutmen panitia tidak terbatas pada satu fakultas/kampus saja, melainkan terbuka bagi masyarakat umum, pelajar, mahasiswa lintas kampus, komunitas, hingga pekerja.</p>
    </article>
    <article class="card reveal">
        <h3>Teknologi</h3>
        <p>HTML semantik, CSS responsif, dan JavaScript interaktif di sisi antarmuka; PHP berorientasi objek (OOP) dan MySQL di sisi server.</p>
    </article>
    <article class="card reveal">
        <h3>8 Divisi &amp; 4 Peran</h3>
        <p>Mencakup Acara, Humas, Pubdok, Perlengkapan, Konsumsi, Keamanan, Sponsorship, dan Kesekretariatan dengan hak akses RBAC (Admin, Koor, Panitia, Calon).</p>
    </article>
</section>

<h2 class="section-title">Pertanyaan yang Sering Diajukan</h2>
<div class="faq">
    <div class="faq-item"><button type="button" class="faq-q" aria-expanded="false">Siapa saja yang boleh mendaftar?</button>
        <div class="faq-a"><p>Siapa saja (Umum, Pelajar, Mahasiswa, Komunitas, atau Pekerja/Profesional) yang telah membuat akun dan melengkapi formulir saat periode pendaftaran dibuka.</p></div></div>
    <div class="faq-item"><button type="button" class="faq-q" aria-expanded="false">Identitas apa yang dipakai saat mengisi formulir?</button>
        <div class="faq-a"><p>Anda dapat menggunakan NIK/KTP, NIM, NIS, atau nomor identitas resmi lainnya (6 sampai 25 karakter).</p></div></div>
    <div class="faq-item"><button type="button" class="faq-q" aria-expanded="false">Kapan pengumuman diterima dan ditolak ditampilkan?</button>
        <div class="faq-a"><p>Setelah seluruh koordinator 8 divisi selesai menyeleksi, Admin mengesahkan hasil, lalu mempublikasikannya melalui menu Pengumuman dan Hasil Saya.</p></div></div>
    <div class="faq-item"><button type="button" class="faq-q" aria-expanded="false">Apa yang terjadi jika saya diterima?</button>
        <div class="faq-a"><p>Saat Anda membuka halaman Hasil Saya setelah pengumuman, akun Anda otomatis berubah menjadi Panitia dan langsung masuk ke divisi pilihan.</p></div></div>
</div>
<?php page_footer();
