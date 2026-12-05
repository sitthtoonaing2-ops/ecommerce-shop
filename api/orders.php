<?php
header('Content-Type: application/json');
require_once __DIR__ . '/../config/db.php';

$passcode = $_SERVER['HTTP_X_ADMIN_PASSCODE'] ?? '';
if ($passcode !== ADMIN_PASSCODE) {
    http_response_code(401);
    echo json_encode(['success' => false, 'error' => 'Unauthorized']);
    exit;
}

$pdo = getDBConnection();

try {
    $ordersStmt = $pdo->query("SELECT * FROM orders ORDER BY created_at DESC LIMIT 25");
    $orders = $ordersStmt->fetchAll();

    $itemsStmt = $pdo->prepare("SELECT product_name, quantity, unit_price, line_total FROM order_items WHERE order_id = :oid");
    foreach ($orders as &$order) {
        $itemsStmt->execute([':oid' => $order['id']]);
        $order['items'] = $itemsStmt->fetchAll();
    }

    echo json_encode(['success' => true, 'orders' => $orders]);
} catch (PDOException $e) {
    http_response_code(500);
    echo json_encode(['success' => false, 'error' => $e->getMessage()]);
}
