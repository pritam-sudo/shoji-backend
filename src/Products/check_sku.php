<?php
// backend-api/src/Products/check_sku.php
require_once __DIR__ . '/../../config/db.php';

$sku = isset($_GET['sku']) ? trim($_GET['sku']) : '';

if (empty($sku)) {
    echo json_encode([
        'success' => true,
        'exists' => false
    ]);
    exit();
}

try {
    $stmt = $pdo->prepare("SELECT id, name FROM " . PRODUCTS_TABLE . " WHERE sku = ?");
    $stmt->execute([$sku]);
    $product = $stmt->fetch(PDO::FETCH_ASSOC);
    
    echo json_encode([
        'success' => true,
        'exists' => $product ? true : false,
        'product' => $product ?: null
    ]);
} catch (PDOException $e) {
    http_response_code(500);
    echo json_encode([
        'success' => false,
        'message' => 'Database error during SKU check.',
        'error' => $e->getMessage()
    ]);
}
