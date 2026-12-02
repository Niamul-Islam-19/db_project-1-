<?php
require_once __DIR__ . '/_layout.php';
if ($_SERVER['REQUEST_METHOD'] === 'POST') {
    $act = $_POST['action'] ?? '';
    if ($act === 'add' && trim($_POST['crop_name'] ?? '') !== '') {
        try {
            $pdo->prepare('INSERT INTO crops (crop_name, description) VALUES (?, ?)')
                ->execute([trim($_POST['crop_name']), trim($_POST['description'] ?? '')]);
            header('Location: crops.php?ok=' . urlencode('Crop added.')); exit;
        } catch (PDOException $e) { header('Location: crops.php?error=' . urlencode('That crop already exists.')); exit; }
    }
    if ($act === 'delete') {
        $pdo->prepare('DELETE FROM crops WHERE crop_id = ?')->execute([(int) $_POST['crop_id']]);
        header('Location: crops.php?ok=' . urlencode('Crop deleted.')); exit;
    }
}
$rows = $pdo->query('SELECT * FROM crops ORDER BY crop_name')->fetchAll();
admin_header('Crops', 'crops.php'); echo flash();
?>
<div class="page-head"><div><h2>Crops</h2><p>Master list of crops the system can recommend.</p></div></div>
<div class="form-box" style="margin-bottom:24px"><form method="post">
  <input type="hidden" name="action" value="add">
  <div class="form-grid"><div><label>Crop name</label><input name="crop_name" required></div>
  <div><label>Description</label><input name="description"></div></div>
  <div class="form-actions"><button class="btn" type="submit">Add crop</button></div>
</form></div>
<div class="table-wrap"><table><tr><th>Crop</th><th>Description</th><th>Action</th></tr>
<?php foreach ($rows as $r): ?><tr><td><?= htmlspecialchars($r['crop_name']) ?></td><td><?= htmlspecialchars($r['description'] ?? '') ?></td>
<td><form method="post" onsubmit="return confirm('Delete this crop?')"><input type="hidden" name="action" value="delete"><input type="hidden" name="crop_id" value="<?= $r['crop_id'] ?>"><button class="btn sm outline">Delete</button></form></td></tr><?php endforeach; ?>
</table></div>
<?php admin_footer();
