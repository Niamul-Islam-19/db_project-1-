<?php
require_once __DIR__ . '/includes/auth.php';
$farmer = require_farmer_login();
if ($_SERVER['REQUEST_METHOD'] !== 'POST') redirect('../dashboard/journeys.html');

$journey_id = (int) ($_POST['journey_id'] ?? 0);
if (!verify_journey_owner($pdo, $farmer['farmer_id'], $journey_id)) {
    redirect('../dashboard/journeys.html?error=' . urlencode('Journey not found.'));
}

$date     = $_POST['expense_date'] ?? '';
$category = clean($_POST['category'] ?? '');
$desc     = clean($_POST['description'] ?? '');
$amount   = (float) ($_POST['amount'] ?? 0);

if ($date === '' || $category === '' || $amount <= 0) {
    redirect('../dashboard/expenses.html?journey_id=' . $journey_id . '&error=' . urlencode('Date, category and a valid amount are required.'));
}

$pdo->prepare(
    'INSERT INTO expenses (journey_id, expense_date, category, description, amount) VALUES (?, ?, ?, ?, ?)'
)->execute([$journey_id, $date, $category, $desc, $amount]);

redirect('../dashboard/expenses.html?journey_id=' . $journey_id . '&added=1');
