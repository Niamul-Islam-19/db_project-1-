<?php
require_once __DIR__ . '/includes/auth.php';
$farmer = require_farmer_login();
if ($_SERVER['REQUEST_METHOD'] !== 'POST') redirect('../dashboard/journeys.html');

$journey_id = (int) ($_POST['journey_id'] ?? 0);
if (!verify_journey_owner($pdo, $farmer['farmer_id'], $journey_id)) {
    redirect('../dashboard/journeys.html?error=' . urlencode('Journey not found.'));
}

$date   = $_POST['irrigation_date'] ?? '';
$amount = (float) ($_POST['water_amount'] ?? 0);
$unit   = clean($_POST['unit'] ?? '');
$method = clean($_POST['method'] ?? '');
$cost   = (float) ($_POST['cost'] ?? 0);
$notes  = clean($_POST['notes'] ?? '');

if ($date === '') {
    redirect('../dashboard/irrigation.html?journey_id=' . $journey_id . '&error=' . urlencode('Irrigation date is required.'));
}

$pdo->prepare(
    'INSERT INTO irrigation_records (journey_id, irrigation_date, water_amount, unit, method, cost, notes)
     VALUES (?, ?, ?, ?, ?, ?, ?)'
)->execute([$journey_id, $date, $amount, $unit, $method, $cost, $notes]);

redirect('../dashboard/journey_details.html?journey_id=' . $journey_id . '&added=1');
