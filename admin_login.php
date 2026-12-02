<?php
require_once __DIR__ . '/includes/auth.php';

if ($_SERVER['REQUEST_METHOD'] !== 'POST') redirect('../admin_login.html');

$email    = trim($_POST['email'] ?? '');
$password = $_POST['password'] ?? '';

$stmt = $pdo->prepare('SELECT * FROM admins WHERE email = ?');
$stmt->execute([$email]);
$admin = $stmt->fetch();

if (!$admin || !password_verify($password, $admin['password_hash'])) {
    redirect('../admin_login.html?error=' . urlencode('Incorrect email or password.'));
}

session_regenerate_id(true);
$_SESSION['admin_id']   = $admin['admin_id'];
$_SESSION['admin_name'] = $admin['full_name'];

redirect('admin/dashboard.php');
