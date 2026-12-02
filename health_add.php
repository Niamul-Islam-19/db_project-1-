<?php
require_once __DIR__ . '/includes/auth.php';
$farmer = require_farmer_login();
if ($_SERVER['REQUEST_METHOD'] !== 'POST') redirect('../dashboard/journeys.html');

$journey_id = (int) ($_POST['journey_id'] ?? 0);
if (!verify_journey_owner($pdo, $farmer['farmer_id'], $journey_id)) {
    redirect('../dashboard/journeys.html?error=' . urlencode('Journey not found.'));
}

$date   = $_POST['observation_date'] ?? '';
$status = clean($_POST['health_status'] ?? '');
$issue  = clean($_POST['issue'] ?? '');
$action = clean($_POST['action_taken'] ?? '');
$notes  = clean($_POST['notes'] ?? '');

if ($date === '' || $status === '') {
    redirect('../dashboard/health.html?journey_id=' . $journey_id . '&error=' . urlencode('Observation date and health status are required.'));
}

$pdo->prepare(
    'INSERT INTO crop_health (journey_id, observation_date, health_status, issue, action_taken, notes)
     VALUES (?, ?, ?, ?, ?, ?)'
)->execute([$journey_id, $date, $status, $issue, $action, $notes]);

redirect('../dashboard/journey_details.html?journey_id=' . $journey_id . '&added=1');
