<?php
require_once __DIR__ . '/includes/auth.php';
$farmer = require_farmer_login();
if ($_SERVER['REQUEST_METHOD'] !== 'POST') redirect('../blog.html');

$title    = clean($_POST['title'] ?? '');
$category = clean($_POST['category'] ?? '');
$content  = trim($_POST['content'] ?? ''); // stored as-is, escaped on output

if ($title === '' || $content === '') {
    redirect('../dashboard/blog_submit.html?error=' . urlencode('Title and content are required.'));
}

$image_path = null;
if (!empty($_FILES['image']['name']) && $_FILES['image']['error'] === UPLOAD_ERR_OK) {
    $ext = strtolower(pathinfo($_FILES['image']['name'], PATHINFO_EXTENSION));
    if (in_array($ext, ['jpg', 'jpeg', 'png', 'webp'], true)) {
        $dir = __DIR__ . '/uploads/blog';
        if (!is_dir($dir)) mkdir($dir, 0755, true);
        $filename = 'blog_' . time() . '_' . random_int(1000, 9999) . '.' . $ext;
        if (move_uploaded_file($_FILES['image']['tmp_name'], $dir . '/' . $filename)) {
            $image_path = 'uploads/blog/' . $filename;
        }
    }
}

$pdo->prepare(
    "INSERT INTO blogs (farmer_id, title, category, content, image_path, status) VALUES (?, ?, ?, ?, ?, 'Pending')"
)->execute([$farmer['farmer_id'], $title, $category, $content, $image_path]);

redirect('../dashboard/blog_submit.html?submitted=1');
