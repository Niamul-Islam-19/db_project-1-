<?php
require_once __DIR__ . '/includes/auth.php';
$farmer = require_farmer_login();
if ($_SERVER['REQUEST_METHOD'] !== 'POST') redirect('../dashboard/journeys.html');

$journey_id = (int) ($_POST['journey_id'] ?? 0);
if (!verify_journey_owner($pdo, $farmer['farmer_id'], $journey_id)) {
    redirect('../dashboard/journeys.html?error=' . urlencode('Journey not found.'));
}

$type = clean($_POST['activity_type'] ?? '');
$date = $_POST['activity_date'] ?? '';
$desc = clean($_POST['description'] ?? '');

if ($type === '' || $date === '') {
    redirect('../dashboard/activities.html?journey_id=' . $journey_id . '&error=' . urlencode('Activity type and date are required.'));
}

$pdo->prepare('INSERT INTO activities (journey_id, activity_type, activity_date, description) VALUES (?, ?, ?, ?)')
    ->execute([$journey_id, $type, $date, $desc]);

redirect('../dashboard/journey_details.html?journey_id=' . $journey_id . '&added=1');
