<?php
require_once __DIR__ . '/_layout.php';

$farmers  = $pdo->query('SELECT COUNT(*) FROM farmers')->fetchColumn();
$fields   = $pdo->query('SELECT COUNT(*) FROM fields')->fetchColumn();
$journeys = $pdo->query('SELECT COUNT(*) FROM crop_journeys')->fetchColumn();
$pending_blogs = $pdo->query("SELECT COUNT(*) FROM blogs WHERE status = 'Pending'")->fetchColumn();
$new_messages  = $pdo->query("SELECT COUNT(*) FROM contact_messages WHERE status = 'New'")->fetchColumn();

admin_header('Dashboard', 'dashboard.php');
?>
<div class="page-head"><div><h2>Admin overview</h2><p>System-wide numbers across all farmers.</p></div></div>
<div class="stat-grid">
  <div class="stat"><div class="stat-ico g"><svg class="ico" width="22" height="22"><use href="#i-pin"/></svg></div><div><span>Registered Farmers</span><strong><?= $farmers ?></strong></div></div>
  <div class="stat"><div class="stat-ico blue"><svg class="ico" width="22" height="22"><use href="#i-clipboard"/></svg></div><div><span>Fields Registered</span><strong><?= $fields ?></strong></div></div>
  <div class="stat"><div class="stat-ico gold"><svg class="ico" width="22" height="22"><use href="#i-sprout"/></svg></div><div><span>Crop Journeys</span><strong><?= $journeys ?></strong></div></div>
  <div class="stat"><div class="stat-ico red"><svg class="ico" width="22" height="22"><use href="#i-heart"/></svg></div><div><span>Pending Blog Reviews</span><strong><?= $pending_blogs ?></strong></div></div>
</div>
<div class="card">
  <h3>Quick actions</h3>
  <div class="form-actions">
    <a class="btn outline sm" href="blogs.php">Review blog submissions (<?= $pending_blogs ?>)</a>
    <a class="btn outline sm" href="contacts.php">New contact messages (<?= $new_messages ?>)</a>
    <a class="btn sm" href="crops.php">Manage crop data</a>
  </div>
</div>
<?php admin_footer(); ?>
