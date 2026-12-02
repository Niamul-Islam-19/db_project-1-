<?php
require_once __DIR__ . '/includes/auth.php';

if ($_SERVER['REQUEST_METHOD'] !== 'POST') {
    redirect('../farmer_login.html');
}

$email    = trim($_POST['email'] ?? '');
$password = $_POST['password'] ?? '';

if ($email === '' || $password === '') {
    redirect('../farmer_login.html?error=' . urlencode('Email and password are required.'));
}

$stmt = $pdo->prepare('SELECT * FROM farmers WHERE email = ?');
$stmt->execute([$email]);
$farmer = $stmt->fetch();

if (!$farmer || !password_verify($password, $farmer['password_hash'])) {
    redirect('../farmer_login.html?error=' . urlencode('Incorrect email or password.'));
}

if (!$farmer['email_verified']) {
    redirect('../verify.html?farmer_id=' . $farmer['farmer_id'] . '&error=' . urlencode('Please verify your email before logging in.'));
}

if ($farmer['status'] === 'Suspended') {
    redirect('../farmer_login.html?error=' . urlencode('This account has been suspended. Contact support.'));
}

// Regenerate session id on privilege change to prevent session fixation.
session_regenerate_id(true);
$_SESSION['farmer_id']    = $farmer['farmer_id'];
$_SESSION['farmer_name']  = $farmer['full_name'];
$_SESSION['farmer_email'] = $farmer['email'];

redirect('../dashboard/dashboard.html');
