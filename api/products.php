<?php
header('Content-Type: application/json');
require_once __DIR__ . '/../config/db.php';

$pdo = getDBConnection();

$search = trim($_GET['search'] ?? '');
$category = trim($_GET['category'] ?? '');
$inStockOnly = ($_GET['in_stock'] ?? '') === '1';
$sort = $_GET['sort'] ?? 'newest';

$conditions = [];
$params = [];

if ($search !== '') {
    $conditions[] = "(LOWER(name) LIKE :search OR LOWER(description) LIKE :search)";
    $params[':search'] = '%' . strtolower($search) . '%';
}

if ($category !== '' && $category !== 'All') {
    $conditions[] = "category = :category";
    $params[':category'] = $category;
}

if ($inStockOnly) {
    $conditions[] = "stock > 0";
}

$whereSql = count($conditions) > 0 ? 'WHERE ' . implode(' AND ', $conditions) : '';

$orderMap = [
    'newest' => 'id DESC',
    'price_asc' => 'price ASC',
    'price_desc' => 'price DESC',
    'name_asc' => 'name ASC',
    'stock_desc' => 'stock DESC',
];
$orderBy = $orderMap[$sort] ?? 'id ASC';

try {
    $stmt = $pdo->prepare("SELECT id, name, category, description, price, stock, image_url FROM products $whereSql ORDER BY $orderBy");
    $stmt->execute($params);
    $products = $stmt->fetchAll();

    // Fetch distinct categories for the filter dropdown
    $catStmt = $pdo->query("SELECT DISTINCT category FROM products ORDER BY category ASC");
    $categories = $catStmt->fetchAll(PDO::FETCH_COLUMN);

    echo json_encode([
        'success' => true,
        'products' => $products,
        'categories' => $categories,
        'tax_rate' => TAX_RATE
    ]);
} catch (PDOException $e) {
    http_response_code(500);
    echo json_encode(['success' => false, 'error' => $e->getMessage()]);
}
