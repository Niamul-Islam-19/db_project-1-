<?php
require_once __DIR__ . '/_layout.php';
if ($_SERVER['REQUEST_METHOD'] === 'POST') {
    $status = ($_POST['action'] ?? '') === 'approve' ? 'Approved' : 'Rejected';
    $pdo->prepare('UPDATE blogs SET status=?, admin_id=?, reviewed_at=NOW() WHERE blog_id=?')
        ->execute([$status, $admin['admin_id'], (int)$_POST['blog_id']]);
    header('Location: blogs.php?ok=' . urlencode("Post $status.")); exit;
}
$rows = $pdo->query("SELECT b.*, f.full_name FROM blogs b LEFT JOIN farmers f ON f.farmer_id=b.farmer_id ORDER BY FIELD(b.status,'Pending','Approved','Rejected'), b.created_at DESC")->fetchAll();
admin_header('Blog Moderation', 'blogs.php'); echo flash();
?>
<div class="page-head"><div><h2>Blog Moderation</h2><p>Approve or reject farmer-submitted posts before they go public.</p></div></div>
<?php foreach ($rows as $r): ?>
<div class="card" style="margin-bottom:16px">
  <div class="page-head" style="margin-bottom:6px"><h3><?= htmlspecialchars($r['title']) ?></h3><span class="status <?= $r['status']==='Pending'?'planned':($r['status']==='Rejected'?'done':'') ?>"><?= $r['status'] ?></span></div>
  <p>By <?= htmlspecialchars($r['full_name'] ?? 'Unknown') ?> &bull; <?= htmlspecialchars($r['category'] ?? '') ?> &bull; <?= $r['created_at'] ?></p>
  <p style="color:var(--ink);margin-top:10px"><?= nl2br(htmlspecialchars($r['content'])) ?></p>
  <?php if ($r['status']==='Pending'): ?>
  <form method="post" class="form-actions"><input type="hidden" name="blog_id" value="<?= $r['blog_id'] ?>">
    <button class="btn sm" name="action" value="approve">Approve</button><button class="btn sm outline" name="action" value="reject">Reject</button></form>
  <?php endif; ?>
</div>
<?php endforeach; if (!$rows) echo '<div class="empty-state">No blog submissions yet.</div>'; admin_footer();
