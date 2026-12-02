<?php
/**
 * CROP RECOMMENDATION ENGINE
 * --------------------------------------------------------------
 * Implements section 6 of the master specification EXACTLY:
 *
 *   1. Get the selected field (area, soil, irrigation).
 *   2. Get the season chosen by the farmer.
 *   3. Find crop_requirements rows matching season + soil
 *      (and irrigation, when the crop requires it).
 *   4. For every matching crop, read crop_economics for that
 *      crop + season.
 *   5. Calculate:
 *        Estimated Expense  = cost_per_acre * area
 *        Expected Production = yield_per_acre_kg * area
 *        Expected Revenue    = Expected Production * expected_price_per_kg
 *        Expected Profit     = Expected Revenue - Estimated Expense
 *   6. Sort by Expected Profit, descending.
 *   7. The top row is "recommended". Not a universal claim - only
 *      the best calculated option for THIS field and reference data.
 *   8. Save one row in `recommendations`, and one row per compared
 *      crop in `recommendation_results`.
 */
require_once __DIR__ . '/includes/auth.php';
$farmer = require_farmer_login();

if ($_SERVER['REQUEST_METHOD'] !== 'POST') redirect('../dashboard/recommendation.html');

$field_id  = (int) ($_POST['field_id'] ?? 0);
$season    = clean($_POST['season'] ?? '');
$irrigation_choice = ($_POST['irrigation'] ?? '') === 'Available' ? 1 : 0;

// 1. Load the field (must belong to this farmer).
$stmt = $pdo->prepare('SELECT * FROM fields WHERE field_id = ? AND farmer_id = ?');
$stmt->execute([$field_id, $farmer['farmer_id']]);
$field = $stmt->fetch();
if (!$field || $season === '') {
    redirect('../dashboard/recommendation.html?error=' . urlencode('Please choose a valid field and season.'));
}

$area = (float) $field['area_acres'];
$soil = $field['soil_type'];

// 3. Find suitable crops: same season + same soil type, and if the crop
//    requires irrigation, the field must have it available.
$stmt = $pdo->prepare(
    'SELECT DISTINCT cr.crop_id
     FROM crop_requirements cr
     WHERE cr.season = ? AND cr.soil_type = ?
       AND (cr.irrigation_required = 0 OR ? = 1)'
);
$stmt->execute([$season, $soil, $irrigation_choice]);
$suitable_crop_ids = array_column($stmt->fetchAll(), 'crop_id');

if (empty($suitable_crop_ids)) {
    redirect('../dashboard/recommendation.html?error=' . urlencode('No suitable crop was found for this field, season and irrigation combination.'));
}

// 4-5. For each suitable crop, pull its economics for this season and calculate.
$results = [];
foreach ($suitable_crop_ids as $crop_id) {
    $stmt = $pdo->prepare('SELECT * FROM crop_economics WHERE crop_id = ? AND season = ?');
    $stmt->execute([$crop_id, $season]);
    $eco = $stmt->fetch();
    if (!$eco) continue; // no reference economics recorded for this crop/season yet

    $estimated_expense  = round($eco['cost_per_acre'] * $area, 2);
    $expected_production = round($eco['yield_per_acre_kg'] * $area, 2);
    $expected_revenue    = round($expected_production * $eco['expected_price_per_kg'], 2);
    $expected_profit     = round($expected_revenue - $estimated_expense, 2);

    $stmt2 = $pdo->prepare('SELECT crop_name FROM crops WHERE crop_id = ?');
    $stmt2->execute([$crop_id]);
    $crop_name = $stmt2->fetchColumn();

    $results[] = [
        'crop_id'             => $crop_id,
        'crop_name'           => $crop_name,
        'estimated_expense'   => $estimated_expense,
        'expected_production' => $expected_production,
        'expected_revenue'    => $expected_revenue,
        'expected_profit'     => $expected_profit,
    ];
}

if (empty($results)) {
    redirect('../dashboard/recommendation.html?error=' . urlencode('Suitable crops were found, but no cost/yield reference data exists for this season yet. Ask an admin to add it.'));
}

// 6. Sort by expected profit, descending.
usort($results, fn($a, $b) => $b['expected_profit'] <=> $a['expected_profit']);

// 7. Highest profit = recommended.
$recommended_crop_id = $results[0]['crop_id'];

// 8. Persist: one `recommendations` row + one `recommendation_results` row per crop.
$pdo->beginTransaction();
$stmt = $pdo->prepare(
    'INSERT INTO recommendations (farmer_id, field_id, season, recommended_crop_id) VALUES (?, ?, ?, ?)'
);
$stmt->execute([$farmer['farmer_id'], $field_id, $season, $recommended_crop_id]);
$recommendation_id = $pdo->lastInsertId();

$rank = 1;
$insert = $pdo->prepare(
    'INSERT INTO recommendation_results
        (recommendation_id, crop_id, estimated_expense, expected_revenue, expected_profit, rank_no, is_recommended)
     VALUES (?, ?, ?, ?, ?, ?, ?)'
);
foreach ($results as $r) {
    $insert->execute([
        $recommendation_id, $r['crop_id'], $r['estimated_expense'], $r['expected_revenue'],
        $r['expected_profit'], $rank, $rank === 1 ? 1 : 0,
    ]);
    $rank++;
}
$pdo->commit();

redirect('../dashboard/recommendation_result.html?recommendation_id=' . $recommendation_id);
