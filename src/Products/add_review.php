<?php
// backend-api/src/Products/add_review.php
require_once __DIR__ . '/../../config/db.php';

$input = getJsonInput();

$productId = isset($input['product_id']) ? intval($input['product_id']) : 0;
$userId = isset($input['user_id']) ? intval($input['user_id']) : 0;
$rating = isset($input['rating']) ? intval($input['rating']) : 5;
$comment = isset($input['comment']) ? trim($input['comment']) : '';

if ($productId <= 0 || $userId <= 0) {
    http_response_code(400);
    echo json_encode([
        'success' => false,
        'message' => 'Missing or invalid product_id or user_id'
    ]);
    exit();
}

if ($rating < 1 || $rating > 5) {
    http_response_code(400);
    echo json_encode([
        'success' => false,
        'message' => 'Rating must be between 1 and 5'
    ]);
    exit();
}

try {
    // Check if user exists
    $userCheck = $pdo->prepare("SELECT id FROM users WHERE id = ?");
    $userCheck->execute([$userId]);
    if (!$userCheck->fetch()) {
        http_response_code(404);
        echo json_encode([
            'success' => false,
            'message' => 'User not found'
        ]);
        exit();
    }

    // Check if product exists
    $prodCheck = $pdo->prepare("SELECT id FROM " . PRODUCTS_TABLE . " WHERE id = ?");
    $prodCheck->execute([$productId]);
    if (!$prodCheck->fetch()) {
        http_response_code(404);
        echo json_encode([
            'success' => false,
            'message' => 'Product not found'
        ]);
        exit();
    }

    // Check if the user has already reviewed this product
    $dupCheck = $pdo->prepare("SELECT id FROM product_reviews WHERE product_id = ? AND user_id = ?");
    $dupCheck->execute([$productId, $userId]);
    if ($dupCheck->fetch()) {
        http_response_code(400);
        echo json_encode([
            'success' => false,
            'message' => 'You have already reviewed this product.'
        ]);
        exit();
    }

    // Insert the review
    $stmt = $pdo->prepare("
        INSERT INTO product_reviews (product_id, user_id, rating, comment)
        VALUES (?, ?, ?, ?)
    ");
    $stmt->execute([$productId, $userId, $rating, $comment]);
    
    // Update product rating stats in products table
    $statsStmt = $pdo->prepare("
        SELECT COUNT(*) AS total_reviews, AVG(rating) AS average_rating
        FROM product_reviews
        WHERE product_id = ?
    ");
    $statsStmt->execute([$productId]);
    $stats = $statsStmt->fetch();
    
    if ($stats) {
        $updateStmt = $pdo->prepare("
            UPDATE " . PRODUCTS_TABLE . "
            SET rating = ?, reviews_count = ?
            WHERE id = ?
        ");
        $updateStmt->execute([
            round($stats['average_rating'], 2),
            $stats['total_reviews'],
            $productId
        ]);
    }

    echo json_encode([
        'success' => true,
        'message' => 'Review submitted successfully'
    ]);
} catch (PDOException $e) {
    http_response_code(500);
    echo json_encode([
        'success' => false,
        'message' => 'Failed to add review',
        'error' => $e->getMessage()
    ]);
}
