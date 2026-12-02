<?php
require_once __DIR__ . '/includes/auth.php';
header('Content-Type: application/json');
$f = current_farmer();
if (!$f) { http_response_code(401); echo json_encode(['error' => 'auth']); exit; }
echo json_encode($f);
