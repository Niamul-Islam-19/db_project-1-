<?php
require_once __DIR__ . '/includes/auth.php';
$farmer = require_farmer_login();
if ($_SERVER['REQUEST_METHOD'] !== 'POST') redirect('../dashboard/journeys.html');

$journey_id = (int) ($_POST['journey_id'] ?? 0);
if (!verify_journey_owner($pdo, $farmer['farmer_id'], $journey_id)) {
    redirect('../dashboard/journeys.html?error=' . urlencode('Journey not found.'));
}

$name     = clean($_POST['fertilizer_name'] ?? '');
$date     = $_POST['application_date'] ?? '';
$quantity = (float) ($_POST['quantity'] ?? 0);
$unit     = clean($_POST['unit'] ?? '');
$cost     = (float) ($_POST['cost'] ?? 0);
$notes    = clean($_POST['notes'] ?? '');

if ($name === '' || $date === '') {
    redirect('../dashboard/fertilizer.html?journey_id=' . $journey_id . '&error=' . urlencode('Fertilizer name and date are required.'));
}

$pdo->prepare(
    'INSERT INTO fertilizer_records (journey_id, fertilizer_name, application_date, quantity, unit, cost, notes)
     VALUES (?, ?, ?, ?, ?, ?, ?)'
)->execute([$journey_id, $name, $date, $quantity, $unit, $cost, $notes]);

redirect('../dashboard/journey_details.html?journey_id=' . $journey_id . '&added=1');
