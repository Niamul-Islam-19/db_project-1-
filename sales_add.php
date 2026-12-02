<?php
require_once __DIR__ . '/includes/auth.php';
$farmer = require_farmer_login();
if ($_SERVER['REQUEST_METHOD'] !== 'POST') redirect('../dashboard/journeys.html');

$journey_id = (int) ($_POST['journey_id'] ?? 0);
if (!verify_journey_owner($pdo, $farmer['farmer_id'], $journey_id)) {
    redirect('../dashboard/journeys.html?error=' . urlencode('Journey not found.'));
}

// A sale is linked to a harvest, not directly to the journey (see schema).
// For this university-project workflow we sell against the journey's most
// recent recorded harvest.
$stmt = $pdo->prepare('SELECT harvest_id FROM harvests WHERE journey_id = ? ORDER BY harvest_date DESC LIMIT 1');
$stmt->execute([$journey_id]);
$harvest_id = $stmt->fetchColumn();

if (!$harvest_id) {
    redirect('../dashboard/harvest.html?journey_id=' . $journey_id . '&error=' . urlencode('Record a harvest before adding a sale.'));
}

$buyer    = clean($_POST['buyer_name'] ?? '');
$quantity = (float) ($_POST['quantity_kg'] ?? 0);
$price    = (float) ($_POST['price_per_kg'] ?? 0);
$date     = $_POST['sale_date'] ?? '';

if ($quantity <= 0 || $price <= 0 || $date === '') {
    redirect('../dashboard/sales.html?journey_id=' . $journey_id . '&error=' . urlencode('Valid quantity, price and date are required.'));
}

// total_amount is a MySQL GENERATED column (quantity_kg * price_per_kg) - no need to supply it.
$pdo->prepare(
    'INSERT INTO sales (harvest_id, sale_date, buyer_name, quantity_kg, price_per_kg) VALUES (?, ?, ?, ?, ?)'
)->execute([$harvest_id, $date, $buyer, $quantity, $price]);

$pdo->prepare("UPDATE crop_journeys SET status = 'Closed' WHERE journey_id = ?")->execute([$journey_id]);

redirect('../dashboard/reports.html?journey_id=' . $journey_id . '&added=1');
