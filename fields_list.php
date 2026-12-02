<?php
require_once __DIR__ . '/includes/auth.php';
$farmer = require_farmer_login();
header('Content-Type: application/json');

// GET /backend/fields_list.php  -> JSON list of this farmer's fields
$stmt = $pdo->prepare(
    'SELECT field_id, field_name, area_acres, location, soil_type, irrigation_available, created_at
     FROM fields WHERE farmer_id = ? ORDER BY created_at DESC'
);
$stmt->execute([$farmer['farmer_id']]);
echo json_encode($stmt->fetchAll());
