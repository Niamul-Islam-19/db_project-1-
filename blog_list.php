<?php
require_once __DIR__ . '/config/db.php';
header('Content-Type: application/json');

// blogs JOIN farmers - only approved posts are public.
$stmt = $pdo->prepare(
    "SELECT b.blog_id, b.title, b.category, b.content, b.image_path, b.created_at,
            f.full_name AS author_name
     FROM blogs b
     LEFT JOIN farmers f ON f.farmer_id = b.farmer_id
     WHERE b.status = 'Approved'
     ORDER BY b.created_at DESC"
);
$stmt->execute();
echo json_encode($stmt->fetchAll());
