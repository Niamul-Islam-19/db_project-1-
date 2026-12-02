<?php
require_once __DIR__ . '/includes/auth.php';
$farmer = require_farmer_login();
header('Content-Type: application/json');

$journey_id = (int) ($_GET['journey_id'] ?? 0);
if (!verify_journey_owner($pdo, $farmer['farmer_id'], $journey_id)) {
    http_response_code(404);
    echo json_encode(['error' => 'Not found']);
    exit;
}

$stmt = $pdo->prepare('SELECT category, SUM(amount) AS total FROM expenses WHERE journey_id = ? GROUP BY category');
$stmt->execute([$journey_id]);
$by_category = $stmt->fetchAll();

$stmt = $pdo->prepare('SELECT COALESCE(SUM(amount),0) AS total FROM expenses WHERE journey_id = ?');
$stmt->execute([$journey_id]);
$total = $stmt->fetchColumn();

$stmt = $pdo->prepare('SELECT * FROM expenses WHERE journey_id = ? ORDER BY expense_date DESC');
$stmt->execute([$journey_id]);

echo json_encode(['total' => $total, 'by_category' => $by_category, 'rows' => $stmt->fetchAll()]);
