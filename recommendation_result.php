<?php
require_once __DIR__ . '/includes/auth.php';
$farmer = require_farmer_login();
header('Content-Type: application/json');

$recommendation_id = (int) ($_GET['recommendation_id'] ?? 0);

// JOIN: recommendations JOIN fields JOIN crops (header info)
$stmt = $pdo->prepare(
    'SELECT r.recommendation_id, r.field_id, r.season, r.recommendation_date,
            f.field_name, f.area_acres, f.soil_type, f.irrigation_available,
            c.crop_name AS recommended_crop_name, r.recommended_crop_id
     FROM recommendations r
     JOIN fields f ON f.field_id = r.field_id
     LEFT JOIN crops c ON c.crop_id = r.recommended_crop_id
     WHERE r.recommendation_id = ? AND r.farmer_id = ?'
);
$stmt->execute([$recommendation_id, $farmer['farmer_id']]);
$header = $stmt->fetch();

if (!$header) {
    http_response_code(404);
    echo json_encode(['error' => 'Not found']);
    exit;
}

// JOIN: recommendation_results JOIN crops (comparison table), ordered by rank
$stmt = $pdo->prepare(
    'SELECT rr.crop_id, c.crop_name, rr.estimated_expense, rr.expected_revenue, rr.expected_profit,
            rr.rank_no, rr.is_recommended
     FROM recommendation_results rr
     JOIN crops c ON c.crop_id = rr.crop_id
     WHERE rr.recommendation_id = ?
     ORDER BY rr.rank_no ASC'
);
$stmt->execute([$recommendation_id]);
$rows = $stmt->fetchAll();

echo json_encode(['header' => $header, 'results' => $rows]);
