<?php
// ==============================================================
// DELETE Endpoint: Suspend Product Listing (delete_product.php)
// ==============================================================

require_once __DIR__ . '/../../config/db.php';

try {
    $input = getJsonInput();
    
    // Retrieve product_id from query params or JSON body safely
    $product_id = isset($input['product_id']) ? intval($input['product_id']) : (isset($_GET['id']) ? intval($_GET['id']) : null);

    if (empty($product_id)) {
        http_response_code(400);
        echo json_encode([
            'success' => false,
            'message' => 'Missing parameter: id is required.'
        ]);
        exit();
    }

    // Perform a hard delete from the products table
    $query = "DELETE FROM " . PRODUCTS_TABLE . " WHERE id = ?";
    $stmt = $pdo->prepare($query);
    $stmt->execute([$product_id]);

    echo json_encode([
        'success' => true,
        'message' => 'Product audited and suspended from catalog successfully.'
    ]);

} catch (PDOException $e) {
    http_response_code(500);
    echo json_encode([
        'success' => false,
        'message' => 'Failed to suspend product.',
        'error' => $e->getMessage()
    ]);
}
