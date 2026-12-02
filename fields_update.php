<?php
require_once __DIR__ . '/includes/auth.php';
$farmer = require_farmer_login();

if ($_SERVER['REQUEST_METHOD'] !== 'POST') redirect('../dashboard/fields.html');

$field_id   = (int) ($_POST['field_id'] ?? 0);
$field_name = clean($_POST['field_name'] ?? '');
$area       = (float) ($_POST['area_acres'] ?? 0);
$location   = clean($_POST['location'] ?? '');
$soil       = clean($_POST['soil_type'] ?? '');
$irrigation = ($_POST['irrigation_available'] ?? '0') === '1' ? 1 : 0;

if ($field_name === '' || $area <= 0 || $soil === '') {
    redirect('../dashboard/edit_field.html?field_id=' . $field_id . '&error=' . urlencode('Please fill in all required fields with a valid area.'));
}

// Ownership check baked into the WHERE clause - a farmer can only edit their own field.
$stmt = $pdo->prepare(
    'UPDATE fields SET field_name = ?, area_acres = ?, location = ?, soil_type = ?, irrigation_available = ?
     WHERE field_id = ? AND farmer_id = ?'
);
$stmt->execute([$field_name, $area, $location, $soil, $irrigation, $field_id, $farmer['farmer_id']]);

redirect('../dashboard/fields.html?updated=1');
