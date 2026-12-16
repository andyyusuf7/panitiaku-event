<?php
require_once __DIR__ . '/../config.php';
header('Content-Type: application/json; charset=utf-8');
$u = pengguna();
if (!$u || !in_array($u->get_role(), ['admin', 'koor', 'panitia'], true)) {
    http_response_code(403);
    echo json_encode(['error' => 'akses ditolak']);
    exit;
}
$divisiId = isset($_GET['divisi_id']) && $_GET['divisi_id'] !== '' ? (int)$_GET['divisi_id'] : null;
$kategori = $_GET['kategori'] ?? '';
$tahun = isset($_GET['tahun']) && ctype_digit((string)$_GET['tahun']) ? (int)$_GET['tahun'] : null;
$urut = $_GET['urut'] ?? 'divisi';
$data = array_map(fn($p) => [
    'nama' => $p['nama'],
    'no_identitas' => $p['no_identitas'],
    'jabatan' => $p['jabatan'],
    'nama_divisi' => $p['nama_divisi'],
    'kategori' => $p['kategori'] ?? '-',
    'asal' => $p['asal'] ?? '-',
    'bergabung' => $p['bergabung'],
], Panitia::daftar(trim($_GET['q'] ?? ''), $divisiId, $kategori !== '' ? $kategori : null, $tahun, $urut));
echo json_encode(['data' => $data]);
