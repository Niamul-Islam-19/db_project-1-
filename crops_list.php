<?php
require_once __DIR__ . '/includes/auth.php';
require_farmer_login();
header('Content-Type: application/json');
echo json_encode($pdo->query('SELECT crop_id, crop_name FROM crops ORDER BY crop_name')->fetchAll());
