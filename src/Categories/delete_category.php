<?php
// ==============================================================
// DELETE Endpoint: Delete Product Category (delete_category.php)
// ==============================================================

require_once __DIR__ . '/../../config/db.php';

try {
    $id = isset($_GET['id']) ? intval($_GET['id']) : null;
    
    if (empty($id)) {
        http_response_code(400);
        echo json_encode([
            'success' => false,
            'message' => 'Missing parameter: id is required.'
        ]);
        exit();
    }
    
    // First, verify if products are assigned to this category
    $check = $pdo->prepare("SELECT id FROM " . PRODUCTS_TABLE . " WHERE category_id = ? AND status = 'active' LIMIT 1");
    $check->execute([$id]);
    if ($check->rowCount() > 0) {
        http_response_code(400);
        echo json_encode([
            'success' => false,
            'message' => 'Cannot delete category: Active products are still assigned to this category.'
        ]);
        exit();
    }
    
    // Perform delete
    $query = "DELETE FROM categories WHERE id = ?";
    $stmt = $pdo->prepare($query);
    $stmt->execute([$id]);
    
    echo json_encode([
        'success' => true,
        'message' => 'Category deleted successfully.'
    ]);
    
} catch (PDOException $e) {
    http_response_code(500);
    echo json_encode([
        'success' => false,
        'message' => 'Failed to delete category.',
        'error' => $e->getMessage()
    ]);
}
