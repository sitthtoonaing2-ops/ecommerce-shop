<?php
header('Content-Type: application/json');
require_once __DIR__ . '/../config/db.php';

$method = $_SERVER['REQUEST_METHOD'];
$input = json_decode(file_get_contents('php://input'), true) ?? [];

// Verify admin passcode header
$passcode = $_SERVER['HTTP_X_ADMIN_PASSCODE'] ?? ($input['passcode'] ?? '');
if ($passcode !== ADMIN_PASSCODE) {
    http_response_code(401);
    echo json_encode(['success' => false, 'error' => 'Unauthorized: Invalid admin passcode.']);
    exit;
}

$pdo = getDBConnection();

try {
    if ($method === 'POST') {
        $name = trim($input['name'] ?? '');
        $category = trim($input['category'] ?? 'General');
        $description = trim($input['description'] ?? '');
        $price = (float)($input['price'] ?? -1);
        $stock = (int)($input['stock'] ?? -1);
        $imageUrl = trim($input['image_url'] ?? '') ?: 'assets/images/keyboard.svg';

        if ($name === '' || $description === '' || $price < 0 || $stock < 0) {
            http_response_code(400);
            echo json_encode(['success' => false, 'error' => 'Valid name, description, price, and stock are required.']);
            exit;
        }

        $stmt = $pdo->prepare("
            INSERT INTO products (name, category, description, price, stock, image_url)
            VALUES (:name, :category, :description, :price, :stock, :image_url)
            RETURNING id, name, category, description, price, stock, image_url
        ");
        $stmt->execute([
            ':name' => $name,
            ':category' => $category,
            ':description' => $description,
            ':price' => $price,
            ':stock' => $stock,
            ':image_url' => $imageUrl
        ]);

        echo json_encode(['success' => true, 'product' => $stmt->fetch()]);
    } elseif ($method === 'PUT') {
        $id = (int)($input['id'] ?? 0);
        $price = (float)($input['price'] ?? -1);
        $stock = (int)($input['stock'] ?? -1);

        if ($id <= 0 || $price < 0 || $stock < 0) {
            http_response_code(400);
            echo json_encode(['success' => false, 'error' => 'Valid product ID, price, and stock are required.']);
            exit;
        }

        $stmt = $pdo->prepare("UPDATE products SET price = :price, stock = :stock WHERE id = :id");
        $stmt->execute([':price' => $price, ':stock' => $stock, ':id' => $id]);

        echo json_encode(['success' => true, 'message' => 'Product updated.']);
    } elseif ($method === 'DELETE') {
        $id = (int)($_GET['id'] ?? ($input['id'] ?? 0));
        if ($id <= 0) {
            http_response_code(400);
            echo json_encode(['success' => false, 'error' => 'Valid product ID required.']);
            exit;
        }

        $stmt = $pdo->prepare("DELETE FROM products WHERE id = :id");
        $stmt->execute([':id' => $id]);

        echo json_encode(['success' => true, 'message' => 'Product deleted.']);
    } else {
        http_response_code(405);
        echo json_encode(['success' => false, 'error' => 'Method not allowed.']);
    }
} catch (PDOException $e) {
    http_response_code(400);
    $msg = str_contains($e->getMessage(), 'foreign key')
        ? 'Cannot delete a product that already exists in past orders. Set its stock to 0 instead.'
        : $e->getMessage();
    echo json_encode(['success' => false, 'error' => $msg]);
}
