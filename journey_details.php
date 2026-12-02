<?php
require_once __DIR__ . '/includes/auth.php';
$farmer = require_farmer_login();
header('Content-Type: application/json');

$journey_id = (int) ($_GET['journey_id'] ?? 0);

// Ownership + header info: crop_journeys JOIN fields JOIN crops
$stmt = $pdo->prepare(
    'SELECT cj.*, f.field_name, f.area_acres, f.soil_type, f.farmer_id, c.crop_name
     FROM crop_journeys cj
     JOIN fields f ON f.field_id = cj.field_id
     JOIN crops c ON c.crop_id = cj.crop_id
     WHERE cj.journey_id = ?'
);
$stmt->execute([$journey_id]);
$journey = $stmt->fetch();

if (!$journey || (int) $journey['farmer_id'] !== (int) $farmer['farmer_id']) {
    http_response_code(404);
    echo json_encode(['error' => 'Not found']);
    exit;
}

// Reference economics for expected figures (best match for the crop, any season on record for this crop).
$stmt = $pdo->prepare('SELECT * FROM crop_economics WHERE crop_id = ? LIMIT 1');
$stmt->execute([$journey['crop_id']]);
$eco = $stmt->fetch();
$expected_expense = $eco ? round($eco['cost_per_acre'] * $journey['area_acres'], 2) : null;
$expected_revenue = $eco ? round($eco['yield_per_acre_kg'] * $journey['area_acres'] * $eco['expected_price_per_kg'], 2) : null;
$expected_profit  = ($expected_expense !== null) ? round($expected_revenue - $expected_expense, 2) : null;

function fetch_all($pdo, $sql, $params) {
    $s = $pdo->prepare($sql);
    $s->execute($params);
    return $s->fetchAll();
}

$activities  = fetch_all($pdo, 'SELECT * FROM activities WHERE journey_id = ? ORDER BY activity_date DESC', [$journey_id]);
$irrigation  = fetch_all($pdo, 'SELECT * FROM irrigation_records WHERE journey_id = ? ORDER BY irrigation_date DESC', [$journey_id]);
$fertilizer  = fetch_all($pdo, 'SELECT * FROM fertilizer_records WHERE journey_id = ? ORDER BY application_date DESC', [$journey_id]);
$health      = fetch_all($pdo, 'SELECT * FROM crop_health WHERE journey_id = ? ORDER BY observation_date DESC', [$journey_id]);
$expenses    = fetch_all($pdo, 'SELECT * FROM expenses WHERE journey_id = ? ORDER BY expense_date DESC', [$journey_id]);
$harvests    = fetch_all($pdo, 'SELECT * FROM harvests WHERE journey_id = ? ORDER BY harvest_date DESC', [$journey_id]);

// sales JOIN harvests JOIN crop_journeys
$sales = fetch_all($pdo,
    'SELECT s.* FROM sales s JOIN harvests h ON h.harvest_id = s.harvest_id WHERE h.journey_id = ? ORDER BY s.sale_date DESC',
    [$journey_id]
);

$actual_expense = array_sum(array_column($expenses, 'amount'));
$actual_sales    = array_sum(array_column($sales, 'total_amount'));
$actual_profit   = $actual_sales - $actual_expense;

echo json_encode([
    'journey'          => $journey,
    'expected_expense' => $expected_expense,
    'expected_revenue' => $expected_revenue,
    'expected_profit'  => $expected_profit,
    'actual_expense'   => $actual_expense,
    'actual_sales'     => $actual_sales,
    'actual_profit'    => $actual_profit,
    'activities'       => $activities,
    'irrigation'       => $irrigation,
    'fertilizer'       => $fertilizer,
    'health'           => $health,
    'expenses'         => $expenses,
    'harvests'         => $harvests,
    'sales'            => $sales,
]);
