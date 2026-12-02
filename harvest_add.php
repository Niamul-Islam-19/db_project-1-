<?php
require_once __DIR__ . '/includes/auth.php';
$farmer = require_farmer_login();
if ($_SERVER['REQUEST_METHOD'] !== 'POST') redirect('../dashboard/journeys.html');

$journey_id = (int) ($_POST['journey_id'] ?? 0);
if (!verify_journey_owner($pdo, $farmer['farmer_id'], $journey_id)) {
    redirect('../dashboard/journeys.html?error=' . urlencode('Journey not found.'));
}

$date     = $_POST['harvest_date'] ?? '';
$quantity = (float) ($_POST['quantity_kg'] ?? 0);
$grade    = clean($_POST['quality_grade'] ?? '');
$notes    = clean($_POST['notes'] ?? '');

if ($date === '' || $quantity <= 0) {
    redirect('../dashboard/harvest.html?journey_id=' . $journey_id . '&error=' . urlencode('Harvest date and a valid quantity are required.'));
}

$pdo->beginTransaction();
$pdo->prepare('INSERT INTO harvests (journey_id, harvest_date, quantity_kg, quality_grade, notes) VALUES (?, ?, ?, ?, ?)')
    ->execute([$journey_id, $date, $quantity, $grade, $notes]);
$pdo->prepare("UPDATE crop_journeys SET status = 'Harvested' WHERE journey_id = ?")->execute([$journey_id]);
$pdo->commit();

redirect('../dashboard/journey_details.html?journey_id=' . $journey_id . '&added=1');
