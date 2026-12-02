<?php
require_once __DIR__ . '/includes/auth.php';
require_once __DIR__ . '/config/notify.php';

function fail(string $msg) {
    redirect('../farmer_register.html?error=' . urlencode($msg));
}

if ($_SERVER['REQUEST_METHOD'] !== 'POST') {
    redirect('../farmer_register.html');
}

$full_name = clean($_POST['full_name'] ?? '');
$email     = trim($_POST['email'] ?? '');
$phone     = trim($_POST['phone'] ?? '');
$address   = clean($_POST['address'] ?? '');
$password  = $_POST['password'] ?? '';
$confirm   = $_POST['confirm_password'] ?? '';

// ---- Server-side validation (never trust the client) ----
if ($full_name === '' || $email === '' || $phone === '' || $password === '') {
    fail('All required fields must be filled in.');
}
if (!filter_var($email, FILTER_VALIDATE_EMAIL)) {
    fail('Please enter a valid email address.');
}
if (!validate_bd_phone($phone)) {
    fail('Please enter a valid 11-digit phone number, e.g. 01XXXXXXXXX.');
}
$pw_errors = validate_password_strength($password);
if (!empty($pw_errors)) {
    fail('Password must contain: ' . implode(', ', $pw_errors) . '.');
}
if ($password !== $confirm) {
    fail('Password and confirm password do not match.');
}

// ---- Uniqueness checks ----
$stmt = $pdo->prepare('SELECT farmer_id FROM farmers WHERE email = ? OR phone = ?');
$stmt->execute([$email, $phone]);
if ($stmt->fetch()) {
    fail('An account with this email or phone number already exists.');
}

// ---- Create the account (Pending until email is verified) ----
// Phone is stored for contact purposes but is NOT verified by OTP in this version.
$hash = password_hash($password, PASSWORD_DEFAULT);

$email_otp = generate_otp();
$expires   = date('Y-m-d H:i:s', strtotime('+10 minutes'));

$stmt = $pdo->prepare(
    'INSERT INTO farmers (full_name, email, phone, password_hash, address, status,
        email_otp, email_otp_expires, phone_verified)
     VALUES (?, ?, ?, ?, ?, "Pending", ?, ?, 1)'
);
// phone_verified is set to 1 (not required) since only email verification is used now.
$stmt->execute([$full_name, $email, $phone, $hash, $address, $email_otp, $expires]);
$farmer_id = $pdo->lastInsertId();

send_email_otp($email, $email_otp);

$_SESSION['pending_farmer_id'] = $farmer_id;

redirect('../verify.html?farmer_id=' . $farmer_id);
