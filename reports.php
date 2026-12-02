<?php
/**
 * REPORTS — calculated on the fly, no reports table (per spec section 15).
 *   Expected Profit = Expected Revenue - Estimated Expense   (from crop_economics)
 *   Actual Profit   = Actual Sales   - Actual Expenses       (from expenses + sales)
 */
require_once __DIR__ . '/includes/auth.php';
$farmer = require_farmer_login();
header('Content-Type: application/json');

$journey_id = (int) ($_GET['journey_id'] ?? 0);
$journey = verify_journey_owner($pdo, $farmer['farmer_id'], $journey_id);
if (!$journey) {
    http_response_code(404);
    echo json_encode(['error' => 'Not found']);
    exit;
}

// crop_journeys JOIN fields JOIN crops
$stmt = $pdo->prepare(
    'SELECT cj.*, f.field_name, f.area_acres, c.crop_name
     FROM crop_journeys cj JOIN fields f ON f.field_id = cj.field_id JOIN crops c ON c.crop_id = cj.crop_id
     WHERE cj.journey_id = ?'
);
$stmt->execute([$journey_id]);
$info = $stmt->fetch();

$stmt = $pdo->prepare('SELECT * FROM crop_economics WHERE crop_id = ? LIMIT 1');
$stmt->execute([$info['crop_id']]);
$eco = $stmt->fetch();
$estimated_expense = $eco ? round($eco['cost_per_acre'] * $info['area_acres'], 2) : null;
$expected_revenue   = $eco ? round($eco['yield_per_acre_kg'] * $info['area_acres'] * $eco['expected_price_per_kg'], 2) : null;
$expected_profit    = $eco ? round($expected_revenue - $estimated_expense, 2) : null;

// expenses JOIN crop_journeys (breakdown by category)
$stmt = $pdo->prepare('SELECT category, SUM(amount) AS total FROM expenses WHERE journey_id = ? GROUP BY category');
$stmt->execute([$journey_id]);
$expense_breakdown = $stmt->fetchAll();
$actual_expense = array_sum(array_column($expense_breakdown, 'total'));

// harvests JOIN sales JOIN crop_journeys
$stmt = $pdo->prepare(
    'SELECT s.* FROM sales s JOIN harvests h ON h.harvest_id = s.harvest_id WHERE h.journey_id = ? ORDER BY s.sale_date'
);
$stmt->execute([$journey_id]);
$sales_breakdown = $stmt->fetchAll();
$actual_sales = array_sum(array_column($sales_breakdown, 'total_amount'));

$stmt = $pdo->prepare('SELECT COALESCE(SUM(quantity_kg),0) FROM harvests WHERE journey_id = ?');
$stmt->execute([$journey_id]);
$harvest_quantity = (float) $stmt->fetchColumn();

$actual_profit = round($actual_sales - $actual_expense, 2);

echo json_encode([
    'field_name'         => $info['field_name'],
    'crop_name'          => $info['crop_name'],
    'estimated_expense'  => $estimated_expense,
    'actual_expense'     => $actual_expense,
    'expected_revenue'   => $expected_revenue,
    'actual_sales'       => $actual_sales,
    'expected_profit'    => $expected_profit,
    'actual_profit'      => $actual_profit,
    'harvest_quantity_kg'=> $harvest_quantity,
    'expense_breakdown'  => $expense_breakdown,
    'sales_breakdown'    => $sales_breakdown,
]);
