<?php
require_once 'db.php';
header('Content-Type: application/json; charset=utf-8');
header('Cache-Control: no-store, no-cache, must-revalidate');
$orderId = filter_input(INPUT_GET, 'id', FILTER_VALIDATE_INT);
if (!$orderId || $orderId <= 0) {
    http_response_code(400);
    echo json_encode(['error' => 'Invalid order ID']);
    exit;
}
$stmt = $pdo->prepare("SELECT id, status, payment_status, payment_method FROM orders WHERE id = ?");
$stmt->execute([$orderId]);
$order = $stmt->fetch(PDO::FETCH_ASSOC);
if (!$order) {
    http_response_code(404);
    echo json_encode(['error' => 'Order not found']);
    exit;
}
echo json_encode([
    'id' => (int)$order['id'],
    'status' => $order['status'],
    'payment_status' => $order['payment_status'] ?: 'Unpaid',
    'payment_method' => $order['payment_method'] ?: 'Not selected'
]);
