<?php
require_once __DIR__ . '/includes/auth.php';
$farmer = require_farmer_login();
header('Content-Type: application/json');

$field_id = (int) ($_GET['field_id'] ?? 0);
$stmt = $pdo->prepare('SELECT * FROM fields WHERE field_id = ? AND farmer_id = ?');
$stmt->execute([$field_id, $farmer['farmer_id']]);
$field = $stmt->fetch();

if (!$field) {
    http_response_code(404);
    echo json_encode(['error' => 'Not found']);
    exit;
}
echo json_encode($field);
