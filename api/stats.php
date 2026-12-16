<?php
require_once __DIR__ . '/../config.php';
header('Content-Type: application/json; charset=utf-8');
$r = (new Laporan())->rekap_pendaftar();
echo json_encode([
    'pendaftar' => $r['total'],
    'diterima' => $r['diterima'],
    'ditolak' => $r['ditolak'],
    'divisi' => count(Divisi::semua()),
    'panitia' => count(Panitia::daftar()),
    'status_label' => label_status(Pendaftaran::status()),
]);
