<?php
require_once __DIR__ . '/_layout.php';

if (($_GET['action'] ?? '') === 'toggle' && !empty($_GET['id'])) {
    $id = (int) $_GET['id'];
    $stmt = $pdo->prepare('SELECT status FROM farmers WHERE farmer_id = ?');
    $stmt->execute([$id]);
    $status = $stmt->fetchColumn();
    $new = $status === 'Suspended' ? 'Active' : 'Suspended';
    $pdo->prepare('UPDATE farmers SET status = ? WHERE farmer_id = ?')->execute([$new, $id]);
    header('Location: farmers.php?ok=' . urlencode("Farmer status updated to $new."));
    exit;
}

// farmers JOIN fields (field count per farmer)
$rows = $pdo->query(
    'SELECT f.farmer_id, f.full_name, f.email, f.phone, f.status, f.email_verified, f.phone_verified,
            COUNT(fl.field_id) AS field_count
     FROM farmers f LEFT JOIN fields fl ON fl.farmer_id = f.farmer_id
     GROUP BY f.farmer_id ORDER BY f.created_at DESC'
)->fetchAll();

admin_header('Farmers', 'farmers.php');
echo flash();
?>
<div class="page-head"><div><h2>Farmer Management</h2><p>All registered farmer accounts.</p></div></div>
<div class="table-wrap">
<table>
<tr><th>Name</th><th>Email</th><th>Phone</th><th>Fields</th><th>Verified</th><th>Status</th><th>Action</th></tr>
<?php foreach ($rows as $r): ?>
<tr>
  <td><?= htmlspecialchars($r['full_name']) ?></td>
  <td><?= htmlspecialchars($r['email']) ?></td>
  <td><?= htmlspecialchars($r['phone']) ?></td>
  <td><?= $r['field_count'] ?></td>
  <td><?= ($r['email_verified'] && $r['phone_verified']) ? '<span class="status">Verified</span>' : '<span class="status planned">Pending</span>' ?></td>
  <td><span class="status <?= $r['status']==='Suspended'?'planned':'' ?>"><?= $r['status'] ?></span></td>
  <td><a class="btn sm outline" href="?action=toggle&id=<?= $r['farmer_id'] ?>">
    <?= $r['status'] === 'Suspended' ? 'Reactivate' : 'Suspend' ?>
  </a></td>
</tr>
<?php endforeach; ?>
</table>
</div>
<?php admin_footer(); ?>
