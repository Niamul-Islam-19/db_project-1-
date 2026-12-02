<?php
require_once __DIR__ . '/includes/auth.php';
$farmer = require_farmer_login();

$field_id = (int) ($_GET['field_id'] ?? $_POST['field_id'] ?? 0);
if ($field_id) {
    // Ownership check baked into the WHERE clause - a farmer can only delete their own field.
    $stmt = $pdo->prepare('DELETE FROM fields WHERE field_id = ? AND farmer_id = ?');
    $stmt->execute([$field_id, $farmer['farmer_id']]);
}
redirect('../dashboard/fields.html');
