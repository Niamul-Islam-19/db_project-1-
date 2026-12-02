<?php
/**
 * Start a crop journey. Works two ways:
 *   1. From a recommendation result (crop chosen from the comparison)
 *   2. Directly from a field, with no recommendation (start_journey.html)
 */
require_once __DIR__ . '/includes/auth.php';
$farmer = require_farmer_login();

if ($_SERVER['REQUEST_METHOD'] !== 'POST') redirect('../dashboard/journeys.html');

$field_id   = (int) ($_POST['field_id'] ?? 0);
$crop_id    = (int) ($_POST['crop_id'] ?? 0);
$start_date = $_POST['start_date'] ?? date('Y-m-d');
$expected_harvest_date = $_POST['expected_harvest_date'] ?? '';
$notes      = clean($_POST['notes'] ?? '');

function back_err(string $msg, int $field_id) {
    redirect('../dashboard/start_journey.html?field_id=' . $field_id . '&error=' . urlencode($msg));
}

// Ownership check: the field must belong to the logged-in farmer.
$stmt = $pdo->prepare('SELECT field_id FROM fields WHERE field_id = ? AND farmer_id = ?');
$stmt->execute([$field_id, $farmer['farmer_id']]);
if (!$stmt->fetch()) back_err('Please choose one of your fields.', 0);

// The farmer may type their own crop when it is not in the list ("Other").
$custom = trim(preg_replace('/\s+/', ' ', $_POST['custom_crop'] ?? ''));
if ($crop_id === 0 && $custom !== '') {
    if (!preg_match('/^[\p{L}\p{N} \-\.\(\)]{2,60}$/u', $custom)) {
        back_err('Crop name can use letters, numbers, spaces and - . ( ) only (2-60 characters).', $field_id);
    }
    $custom = mb_convert_case($custom, MB_CASE_TITLE, 'UTF-8');
    $name   = htmlspecialchars($custom, ENT_QUOTES, 'UTF-8');
    $stmt = $pdo->prepare('SELECT crop_id FROM crops WHERE LOWER(crop_name) = LOWER(?)');
    $stmt->execute([$name]);
    $crop_id = (int) $stmt->fetchColumn();
    if (!$crop_id) {
        try {
            $pdo->prepare('INSERT INTO crops (crop_name, description) VALUES (?, ?)')
                ->execute([$name, 'Added by a farmer']);
            $crop_id = (int) $pdo->lastInsertId();
        } catch (PDOException $e) {
            $stmt->execute([$name]);               // someone added it at the same moment
            $crop_id = (int) $stmt->fetchColumn();
        }
    }
}

$stmt = $pdo->prepare('SELECT crop_id FROM crops WHERE crop_id = ?');
$stmt->execute([$crop_id]);
if (!$stmt->fetch()) back_err('Please choose a crop or type your own.', $field_id);

if (!preg_match('/^\d{4}-\d{2}-\d{2}$/', $start_date)) back_err('Please enter a valid start date.', $field_id);
if ($expected_harvest_date !== '' && $expected_harvest_date < $start_date) {
    back_err('Expected harvest date cannot be before the start date.', $field_id);
}

// Started today or earlier -> Growing, otherwise Planned.
$status = ($start_date <= date('Y-m-d')) ? 'Growing' : 'Planned';

$stmt = $pdo->prepare(
    'INSERT INTO crop_journeys (field_id, crop_id, start_date, expected_harvest_date, status, notes)
     VALUES (?, ?, ?, ?, ?, ?)'
);
$stmt->execute([$field_id, $crop_id, $start_date, $expected_harvest_date ?: null, $status, $notes]);

redirect('../dashboard/journey_details.html?journey_id=' . $pdo->lastInsertId());
