<?php
require_once __DIR__ . '/config/db.php';

if ($_SERVER['REQUEST_METHOD'] !== 'POST') {
    header('Location: ../contact.html');
    exit;
}

function clean_local(string $s): string {
    return htmlspecialchars(trim($s), ENT_QUOTES, 'UTF-8');
}

$name    = clean_local($_POST['name'] ?? '');
$email   = trim($_POST['email'] ?? '');
$subject = clean_local($_POST['subject'] ?? '');
$message = trim($_POST['message'] ?? '');

if ($name === '' || !filter_var($email, FILTER_VALIDATE_EMAIL) || $message === '') {
    header('Location: ../contact.html?error=' . urlencode('Please fill in your name, a valid email and a message.'));
    exit;
}

$pdo->prepare(
    "INSERT INTO contact_messages (name, email, subject, message, status) VALUES (?, ?, ?, ?, 'New')"
)->execute([$name, $email, $subject, $message]);

header('Location: ../contact.html?sent=1');
