<?php
require_once __DIR__ . '/_layout.php';
if ($_SERVER['REQUEST_METHOD'] === 'POST') {
    $st = in_array($_POST['status'] ?? '', ['Read','Replied','Closed'], true) ? $_POST['status'] : 'Read';
    $pdo->prepare('UPDATE contact_messages SET status=? WHERE message_id=?')->execute([$st, (int)$_POST['message_id']]);
    header('Location: contacts.php?ok=' . urlencode('Status updated.')); exit;
}
$rows = $pdo->query('SELECT * FROM contact_messages ORDER BY created_at DESC')->fetchAll();
admin_header('Contact Messages', 'contacts.php'); echo flash();
?>
<div class="page-head"><div><h2>Contact Messages</h2><p>Messages sent from the public contact form.</p></div></div>
<div class="table-wrap"><table><tr><th>From</th><th>Subject</th><th>Message</th><th>Status</th><th>Update</th></tr>
<?php foreach ($rows as $r): ?><tr><td><?= htmlspecialchars($r['name']) ?><br><small><?= htmlspecialchars($r['email']) ?></small></td><td><?= htmlspecialchars($r['subject'] ?? '') ?></td><td><?= nl2br(htmlspecialchars($r['message'])) ?></td><td><span class="status"><?= $r['status'] ?></span></td>
<td><form method="post"><input type="hidden" name="message_id" value="<?= $r['message_id'] ?>"><select name="status" onchange="this.form.submit()"><option>Read</option><option>Replied</option><option>Closed</option></select></form></td></tr><?php endforeach; ?>
</table></div>
<?php admin_footer();
