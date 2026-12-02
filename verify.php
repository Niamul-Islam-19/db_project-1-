<?php
require_once __DIR__ . '/includes/auth.php';

/**
 * Handles email OTP verification posted from verify.html.
 * Farmer becomes status='Active' once the email is verified.
 * (Phone verification is not required in this version.)
 */

$farmer_id = (int) ($_POST['farmer_id'] ?? $_GET['farmer_id'] ?? 0);

if (!$farmer_id) {
    redirect('../farmer_register.html');
}

if ($_SERVER['REQUEST_METHOD'] === 'POST') {
    $stmt = $pdo->prepare('SELECT * FROM farmers WHERE farmer_id = ?');
    $stmt->execute([$farmer_id]);
    $farmer = $stmt->fetch();

    if (!$farmer) {
        redirect('../farmer_register.html?error=' . urlencode('Account not found.'));
    }

    $code = trim($_POST['email_otp'] ?? '');
    if ($farmer['email_verified']) {
        redirect('../farmer_login.html?verified=1');
    }
    // Two different problems, two different messages.
    if ($code === '' || $farmer['email_otp'] === null || $code !== $farmer['email_otp']) {
        redirect('../verify.html?farmer_id=' . $farmer_id . '&error=' . urlencode('Incorrect code. Only the NEWEST code works - every resend replaces the older one.'));
    }
    if (strtotime($farmer['email_otp_expires']) < time()) {
        redirect('../verify.html?farmer_id=' . $farmer_id . '&error=' . urlencode('This code has expired (codes last 10 minutes). Click "Resend code" to get a new one.'));
    }

    $pdo->prepare("UPDATE farmers SET email_verified = 1, email_otp = NULL, status = 'Active' WHERE farmer_id = ?")
        ->execute([$farmer_id]);

    redirect('../farmer_login.html?verified=1');
}

redirect('../verify.html?farmer_id=' . $farmer_id);
