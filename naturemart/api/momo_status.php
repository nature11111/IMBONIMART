<?php
/**
 * MTN MoMo payment status poller (called by JS on order-success page)
 * GET ?ref=UUID&order=ORDER_NUMBER
 * Returns JSON: { "status": "PENDING"|"SUCCESSFUL"|"FAILED" }
 */
require_once __DIR__ . '/../includes/functions.php';
require_once __DIR__ . '/../includes/MomoPay.php';

header('Content-Type: application/json');
header('Cache-Control: no-store');

$ref   = trim($_GET['ref']   ?? '');
$order = trim($_GET['order'] ?? '');

if (!$ref || !$order) {
    echo json_encode(['status' => 'PENDING']);
    exit;
}

$db      = Database::getInstance();
$payment = $db->fetch(
    "SELECT p.* FROM payments p
     JOIN orders o ON o.id = p.order_id
     WHERE p.transaction_id=? AND o.order_number=?",
    [$ref, $order]
);

if (!$payment) {
    echo json_encode(['status' => 'PENDING']);
    exit;
}

// Already resolved — no need to re-query the API
if ($payment['status'] === 'success') {
    echo json_encode(['status' => 'SUCCESSFUL']);
    exit;
}
if ($payment['status'] === 'failed') {
    echo json_encode(['status' => 'FAILED']);
    exit;
}

// Query MTN MoMo API
$momo   = new MomoPay();
$status = $momo->checkStatus($ref); // PENDING | SUCCESSFUL | FAILED

if ($status === 'SUCCESSFUL') {
    $db->update('payments', ['status' => 'success'], 'transaction_id=?', [$ref]);
    $db->update('orders',   ['payment_status' => 'paid'], 'order_number=?', [$order]);
} elseif ($status === 'FAILED') {
    $db->update('payments', ['status' => 'failed'], 'transaction_id=?', [$ref]);
}

echo json_encode(['status' => $status]);
