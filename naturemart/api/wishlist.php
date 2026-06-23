<?php
require_once __DIR__ . '/../includes/functions.php';
require_once __DIR__ . '/../includes/auth.php';

header('Content-Type: application/json');

if (!is_logged_in()) {
    echo json_encode(['success' => false, 'message' => 'Login to use wishlist']);
    exit;
}

$body = json_decode(file_get_contents('php://input'), true) ?? [];
$pid  = (int)($body['product_id'] ?? 0);

if (!$pid) {
    echo json_encode(['success' => false, 'message' => 'Invalid product']);
    exit;
}

$db  = Database::getInstance();
$uid = $_SESSION['user_id'];

$existing = $db->fetch("SELECT id FROM wishlist WHERE user_id=? AND product_id=?", [$uid, $pid]);
if ($existing) {
    $db->delete('wishlist', 'user_id=? AND product_id=?', [$uid, $pid]);
    echo json_encode(['success' => true, 'action' => 'removed']);
} else {
    $db->insert('wishlist', ['user_id' => $uid, 'product_id' => $pid]);
    echo json_encode(['success' => true, 'action' => 'added']);
}
