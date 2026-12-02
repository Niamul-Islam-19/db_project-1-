<?php
require_once __DIR__ . '/includes/auth.php';
require_once __DIR__ . '/config/notify.php';

$farmer_id = (int) ($_GET['farmer_id'] ?? 0);

if (!$farmer_id) {
    redirect('../farmer_register.html');
}

$stmt = $pdo->prepare('SELECT * FROM farmers WHERE farmer_id = ?');
$stmt->execute([$farmer_id]);
$farmer = $stmt->fetch();
if (!$farmer) {
    redirect('../farmer_register.html');
}

$otp     = generate_otp();
$expires = date('Y-m-d H:i:s', strtotime('+10 minutes'));

$pdo->prepare('UPDATE farmers SET email_otp = ?, email_otp_expires = ? WHERE farmer_id = ?')
    ->execute([$otp, $expires, $farmer_id]);
send_email_otp($farmer['email'], $otp);

redirect('../verify.html?farmer_id=' . $farmer_id . '&msg=' . urlencode('A new code has been sent to your email.'));
