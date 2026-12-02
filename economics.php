<?php
require_once __DIR__ . '/_layout.php';
if ($_SERVER['REQUEST_METHOD'] === 'POST') {
    if (($_POST['action'] ?? '') === 'add') {
        $pdo->prepare('INSERT INTO crop_economics (crop_id, season, cost_per_acre, yield_per_acre_kg, expected_price_per_kg) VALUES (?,?,?,?,?)')
            ->execute([(int)$_POST['crop_id'], trim($_POST['season']), (float)$_POST['cost_per_acre'], (float)$_POST['yield_per_acre_kg'], (float)$_POST['expected_price_per_kg']]);
        header('Location: economics.php?ok=' . urlencode('Economics row added.')); exit;
    }
    if (($_POST['action'] ?? '') === 'delete') {
        $pdo->prepare('DELETE FROM crop_economics WHERE economics_id = ?')->execute([(int)$_POST['id']]);
        header('Location: economics.php?ok=' . urlencode('Deleted.')); exit;
    }
}
$crops = $pdo->query('SELECT crop_id, crop_name FROM crops ORDER BY crop_name')->fetchAll();
$rows = $pdo->query('SELECT e.*, c.crop_name FROM crop_economics e JOIN crops c ON c.crop_id=e.crop_id ORDER BY c.crop_name, e.season')->fetchAll();
admin_header('Crop Economics', 'economics.php'); echo flash();
?>
<div class="page-head"><div><h2>Crop Economics</h2><p>Reference cost, yield and price used by the recommendation engine.</p></div></div>
<div class="form-box" style="margin-bottom:24px"><form method="post"><input type="hidden" name="action" value="add">
<div class="form-grid">
<div><label>Crop</label><select name="crop_id"><?php foreach($crops as $c): ?><option value="<?= $c['crop_id'] ?>"><?= htmlspecialchars($c['crop_name']) ?></option><?php endforeach; ?></select></div>
<div><label>Season</label><select name="season"><option>Rabi</option><option>Kharif</option><option>Summer</option></select></div>
<div><label>Cost per acre (৳)</label><input type="number" step="0.01" name="cost_per_acre" required></div>
<div><label>Yield per acre (kg)</label><input type="number" step="0.01" name="yield_per_acre_kg" required></div>
<div><label>Expected price per kg (৳)</label><input type="number" step="0.01" name="expected_price_per_kg" required></div>
</div><div class="form-actions"><button class="btn">Add economics</button></div></form></div>
<div class="table-wrap"><table><tr><th>Crop</th><th>Season</th><th>Cost/acre</th><th>Yield/acre (kg)</th><th>Price/kg</th><th>Action</th></tr>
<?php foreach ($rows as $r): ?><tr><td><?= htmlspecialchars($r['crop_name']) ?></td><td><?= htmlspecialchars($r['season']) ?></td><td>৳<?= number_format($r['cost_per_acre']) ?></td><td><?= number_format($r['yield_per_acre_kg']) ?></td><td>৳<?= $r['expected_price_per_kg'] ?></td>
<td><form method="post"><input type="hidden" name="action" value="delete"><input type="hidden" name="id" value="<?= $r['economics_id'] ?>"><button class="btn sm outline">Delete</button></form></td></tr><?php endforeach; ?>
</table></div>
<?php admin_footer();
