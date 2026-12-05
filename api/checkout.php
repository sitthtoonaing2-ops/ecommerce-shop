<?php
header('Content-Type: application/json');
require_once __DIR__ . '/../config/db.php';

if ($_SERVER['REQUEST_METHOD'] !== 'POST') {
    http_response_code(405);
    echo json_encode(['success' => false, 'error' => 'Method not allowed']);
    exit;
}

$input = json_decode(file_get_contents('php://input'), true);
if (!$input) {
    http_response_code(400);
    echo json_encode(['success' => false, 'error' => 'Invalid JSON payload']);
    exit;
}

$customerName = trim($input['customer_name'] ?? '');
$customerEmail = trim($input['customer_email'] ?? '');
$shippingAddress = trim($input['shipping_address'] ?? '');
$cartItems = $input['items'] ?? [];

if ($customerName === '' || !filter_var($customerEmail, FILTER_VALIDATE_EMAIL) || $shippingAddress === '' || empty($cartItems)) {
    http_response_code(400);
    echo json_encode(['success' => false, 'error' => 'Please complete all checkout fields and add at least one item.']);
    exit;
}

$pdo = getDBConnection();

try {
    $pdo->beginTransaction();

    $subtotal = 0.0;
    $verifiedItems = [];

    // Lock rows and validate stock in real time
    $selectStmt = $pdo->prepare("SELECT id, name, price, stock FROM products WHERE id = :id FOR UPDATE");
    $updateStockStmt = $pdo->prepare("UPDATE products SET stock = stock - :qty WHERE id = :id");

    foreach ($cartItems as $item) {
        $pid = (int)($item['id'] ?? 0);
        $qty = (int)($item['quantity'] ?? 0);

        if ($pid <= 0 || $qty <= 0) {
            throw new Exception('Invalid item quantity.');
        }

        $selectStmt->execute([':id' => $pid]);
        $product = $selectStmt->fetch();

        if (!$product) {
            throw new Exception("Product ID #{$pid} no longer exists.");
        }
        if ((int)$product['stock'] < $qty) {
            throw new Exception("Insufficient stock for {$product['name']}. Only {$product['stock']} left.");
        }

        $unitPrice = (float)$product['price'];
        $lineTotal = round($unitPrice * $qty, 2);
        $subtotal += $lineTotal;

        $updateStockStmt->execute([':qty' => $qty, ':id' => $pid]);

        $verifiedItems[] = [
            'product_id' => $pid,
            'product_name' => $product['name'],
            'quantity' => $qty,
            'unit_price' => $unitPrice,
            'line_total' => $lineTotal
        ];
    }

    $subtotal = round($subtotal, 2);
    $tax = round($subtotal * TAX_RATE, 2);
    $total = round($subtotal + $tax, 2);

    // Insert Order
    $orderStmt = $pdo->prepare("
        INSERT INTO orders (customer_name, customer_email, shipping_address, subtotal, tax, total)
        VALUES (:name, :email, :address, :subtotal, :tax, :total)
        RETURNING id, created_at
    ");
    $orderStmt->execute([
        ':name' => $customerName,
        ':email' => $customerEmail,
        ':address' => $shippingAddress,
        ':subtotal' => $subtotal,
        ':tax' => $tax,
        ':total' => $total
    ]);
    $orderRow = $orderStmt->fetch();
    $orderId = (int)$orderRow['id'];

    // Insert Order Items
    $itemStmt = $pdo->prepare("
        INSERT INTO order_items (order_id, product_id, product_name, quantity, unit_price, line_total)
        VALUES (:order_id, :product_id, :product_name, :quantity, :unit_price, :line_total)
    ");

    foreach ($verifiedItems as $vi) {
        $itemStmt->execute([
            ':order_id' => $orderId,
            ':product_id' => $vi['product_id'],
            ':product_name' => $vi['product_name'],
            ':quantity' => $vi['quantity'],
            ':unit_price' => $vi['unit_price'],
            ':line_total' => $vi['line_total']
        ]);
    }

    $pdo->commit();

    // Optional Backend SendGrid Notification (runs automatically if SENDGRID_API_KEY is set)
    $backendEmailStatus = 'skipped_no_sendgrid_key';
    if (SENDGRID_API_KEY !== '') {
        $linesText = "";
        foreach ($verifiedItems as $vi) {
            $linesText .= sprintf("- %s (x%d) — $%.2f\n", $vi['product_name'], $vi['quantity'], $vi['line_total']);
        }
        $bodyText = "New Order #{$orderId} Received!\n\n"
            . "Customer: {$customerName} ({$customerEmail})\n"
            . "Shipping Address: {$shippingAddress}\n\n"
            . "Items:\n{$linesText}\n"
            . sprintf("Subtotal: $%.2f\nTax: $%.2f\nTotal: $%.2f\n", $subtotal, $tax, $total);

        $sgPayload = [
            'personalizations' => [[
                'to' => [['email' => ADMIN_EMAIL]],
                'subject' => STORE_NAME . " — New Order #{$orderId}"
            ]],
            'from' => ['email' => SENDGRID_FROM_EMAIL, 'name' => STORE_NAME],
            'content' => [['type' => 'text/plain', 'value' => $bodyText]]
        ];

        $ch = curl_init('https://api.sendgrid.com/v3/mail/send');
        curl_setopt_array($ch, [
            CURLOPT_POST => true,
            CURLOPT_RETURNTRANSFER => true,
            CURLOPT_HTTPHEADER => [
                'Authorization: Bearer ' . SENDGRID_API_KEY,
                'Content-Type: application/json'
            ],
            CURLOPT_POSTFIELDS => json_encode($sgPayload),
            CURLOPT_TIMEOUT => 10,
            CURLOPT_SSL_VERIFYPEER => false,
            CURLOPT_SSL_VERIFYHOST => false
        ]);
        curl_exec($ch);
        $httpCode = curl_getinfo($ch, CURLINFO_HTTP_CODE);
        $curlErr = curl_error($ch);
        curl_close($ch);
        $backendEmailStatus = ($httpCode >= 200 && $httpCode < 300) ? 'sent_via_sendgrid' : "sendgrid_error_{$httpCode}" . ($curlErr ? "_{$curlErr}" : '');
    }

    echo json_encode([
        'success' => true,
        'order' => [
            'order_id' => $orderId,
            'created_at' => $orderRow['created_at'],
            'customer_name' => $customerName,
            'customer_email' => $customerEmail,
            'shipping_address' => $shippingAddress,
            'items' => $verifiedItems,
            'subtotal' => $subtotal,
            'tax' => $tax,
            'total' => $total,
            'admin_email' => ADMIN_EMAIL
        ],
        'backend_email_status' => $backendEmailStatus
    ]);
} catch (Exception $e) {
    if ($pdo->inTransaction()) {
        $pdo->rollBack();
    }
    http_response_code(400);
    echo json_encode(['success' => false, 'error' => $e->getMessage()]);
}