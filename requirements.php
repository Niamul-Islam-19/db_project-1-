<?php
require_once __DIR__ . '/_layout.php';
if ($_SERVER['REQUEST_METHOD'] === 'POST') {
    if (($_POST['action'] ?? '') === 'add') {
        $pdo->prepare('INSERT INTO crop_requirements (crop_id, season, soil_type, irrigation_required) VALUES (?,?,?,?)')
            ->execute([(int)$_POST['crop_id'], trim($_POST['season']), trim($_POST['soil_type']), (int)($_POST['irrigation_required'] ?? 0)]);
        header('Location: requirements.php?ok=' . urlencode('Requirement added.')); exit;
    }
    if (($_POST['action'] ?? '') === 'delete') {
        $pdo->prepare('DELETE FROM crop_requirements WHERE requirement_id = ?')->execute([(int)$_POST['id']]);
        header('Location: requirements.php?ok=' . urlencode('Requirement deleted.')); exit;
    }
}
$crops = $pdo->query('SELECT crop_id, crop_name FROM crops ORDER BY crop_name')->fetchAll();
$rows = $pdo->query('SELECT r.*, c.crop_name FROM crop_requirements r JOIN crops c ON c.crop_id=r.crop_id ORDER BY c.crop_name, r.season')->fetchAll();
admin_header('Crop Requirements', 'requirements.php'); echo flash();
?>
<div class="page-head"><div><h2>Crop Requirements</h2><p>Which season, soil and irrigation each crop needs.</p></div></div>
<div class="form-box" style="margin-bottom:24px"><form method="post"><input type="hidden" name="action" value="add">
<div class="form-grid">
<div><label>Crop</label><select name="crop_id"><?php foreach($crops as $c): ?><option value="<?= $c['crop_id'] ?>"><?= htmlspecialchars($c['crop_name']) ?></option><?php endforeach; ?></select></div>
<div><label>Season</label><select name="season"><option>Rabi</option><option>Kharif</option><option>Summer</option></select></div>
<div><label>Soil type</label><select name="soil_type"><option>Loamy</option><option>Clay</option><option>Sandy</option><option>Silty</option></select></div>
<div><label>Irrigation required</label><select name="irrigation_required"><option value="1">Yes</option><option value="0">No</option></select></div>
</div><div class="form-actions"><button class="btn">Add requirement</button></div></form></div>
<div class="table-wrap"><table><tr><th>Crop</th><th>Season</th><th>Soil</th><th>Irrigation</th><th>Action</th></tr>
<?php foreach ($rows as $r): ?><tr><td><?= htmlspecialchars($r['crop_name']) ?></td><td><?= htmlspecialchars($r['season']) ?></td><td><?= htmlspecialchars($r['soil_type']) ?></td><td><?= $r['irrigation_required']?'Required':'Not required' ?></td>
<td><form method="post"><input type="hidden" name="action" value="delete"><input type="hidden" name="id" value="<?= $r['requirement_id'] ?>"><button class="btn sm outline">Delete</button></form></td></tr><?php endforeach; ?>
</table></div>
<?php admin_footer();
