<?php
// backend-api/src/Products/delete_review.php
require_once __DIR__ . '/../../config/db.php';

$reviewId = isset($_GET['id']) ? intval($_GET['id']) : 0;

if ($reviewId <= 0) {
    http_response_code(400);
    echo json_encode([
        'success' => false,
        'message' => 'Missing or invalid review id'
    ]);
    exit();
}

try {
    // 1. Get the product_id of the review first to update product statistics
    $stmt = $pdo->prepare("SELECT product_id FROM product_reviews WHERE id = ?");
    $stmt->execute([$reviewId]);
    $review = $stmt->fetch();

    if (!$review) {
        http_response_code(404);
        echo json_encode([
            'success' => false,
            'message' => 'Review not found'
        ]);
        exit();
    }

    $productId = $review['product_id'];

    // 2. Delete the review
    $deleteStmt = $pdo->prepare("DELETE FROM product_reviews WHERE id = ?");
    $deleteStmt->execute([$reviewId]);

    // 3. Re-calculate the stats for the product
    $statsStmt = $pdo->prepare("
        SELECT COUNT(*) AS total_reviews, AVG(rating) AS average_rating
        FROM product_reviews
        WHERE product_id = ?
    ");
    $statsStmt->execute([$productId]);
    $stats = $statsStmt->fetch();

    $newRating = 5.00;
    $newCount = 0;
    if ($stats && $stats['total_reviews'] > 0) {
        $newRating = round($stats['average_rating'], 2);
        $newCount = $stats['total_reviews'];
    }

    $updateStmt = $pdo->prepare("
        UPDATE " . PRODUCTS_TABLE . "
        SET rating = ?, reviews_count = ?
        WHERE id = ?
    ");
    $updateStmt->execute([$newRating, $newCount, $productId]);

    echo json_encode([
        'success' => true,
        'message' => 'Review deleted successfully'
    ]);
} catch (PDOException $e) {
    http_response_code(500);
    echo json_encode([
        'success' => false,
        'message' => 'Failed to delete review',
        'error' => $e->getMessage()
    ]);
}
