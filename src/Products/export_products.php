<?php
// backend-api/src/Products/export_products.php
require_once __DIR__ . '/../../config/db.php';

try {
    // Fetch all products, including inactive ones
    $stmt = $pdo->prepare("SELECT * FROM " . PRODUCTS_TABLE . " ORDER BY id ASC");
    $stmt->execute();
    $products = $stmt->fetchAll(PDO::FETCH_ASSOC);

    echo json_encode([
        'success' => true,
        'products' => $products
    ]);
} catch (PDOException $e) {
    http_response_code(500);
    echo json_encode([
        'success' => false,
        'message' => 'Database error occurred during export.',
        'error' => $e->getMessage()
    ]);
}
