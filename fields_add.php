<?php
require_once __DIR__ . '/includes/auth.php';
$farmer = require_farmer_login();

if ($_SERVER['REQUEST_METHOD'] !== 'POST') redirect('../dashboard/fields.html');

$field_name = clean($_POST['field_name'] ?? '');
$area       = (float) ($_POST['area_acres'] ?? 0);
$location   = clean($_POST['location'] ?? '');
$soil       = clean($_POST['soil_type'] ?? '');
$irrigation = ($_POST['irrigation_available'] ?? '0') === '1' ? 1 : 0;

if ($field_name === '' || $area <= 0 || $soil === '') {
    redirect('../dashboard/add_field.html?error=' . urlencode('Please fill in all required fields with a valid area.'));
}

$stmt = $pdo->prepare(
    'INSERT INTO fields (farmer_id, field_name, area_acres, location, soil_type, irrigation_available)
     VALUES (?, ?, ?, ?, ?, ?)'
);
$stmt->execute([$farmer['farmer_id'], $field_name, $area, $location, $soil, $irrigation]);

redirect('../dashboard/fields.html?added=1');
