<?php
require_once __DIR__ . '/../config.php';
header('Content-Type: application/json; charset=utf-8');
$u = pengguna();
if (!$u) { http_response_code(401); echo json_encode(['error' => 'login']); exit; }

$noid = trim($_GET['no_identitas'] ?? ($_GET['nim'] ?? ''));
if (!preg_match('/^[A-Za-z0-9-]{6,25}$/', $noid)) { echo json_encode(['tersedia' => false]); exit; }

$s = Database::pdo()->prepare(
    'SELECT (SELECT COUNT(*) FROM calon_panitia WHERE no_identitas = ? AND user_id <> ?)
          + (SELECT COUNT(*) FROM panitia WHERE no_identitas = ? AND user_id <> ?)'
);
$s->execute([$noid, $u->get_id(), $noid, $u->get_id()]);
echo json_encode(['tersedia' => (int)$s->fetchColumn() === 0]);
