<?php
require_once __DIR__ . '/includes/auth.php';
$farmer = require_farmer_login();
header('Content-Type: application/json');

// JOIN: crop_journeys JOIN fields JOIN crops
$stmt = $pdo->prepare(
    'SELECT cj.journey_id, cj.field_id, cj.start_date, cj.expected_harvest_date, cj.status,
            f.field_name, f.area_acres, c.crop_name
     FROM crop_journeys cj
     JOIN fields f ON f.field_id = cj.field_id
     JOIN crops c ON c.crop_id = cj.crop_id
     WHERE f.farmer_id = ?
     ORDER BY cj.start_date DESC'
);
$stmt->execute([$farmer['farmer_id']]);
echo json_encode($stmt->fetchAll());
