<?php
// backend-api/src/Products/get_reviews.php
require_once __DIR__ . '/../../config/db.php';

$productId = isset($_GET['product_id']) ? intval($_GET['product_id']) : 0;
$search = isset($_GET['search']) ? trim($_GET['search']) : '';
$limit = isset($_GET['limit']) ? intval($_GET['limit']) : 20;

try {
    if ($productId > 0) {
        // Original client-side behavior: fetch reviews for a single product
        $stmt = $pdo->prepare("
            SELECT r.*, COALESCE(u.full_name, u.username) AS name
            FROM product_reviews r
            JOIN users u ON r.user_id = u.id
            WHERE r.product_id = ?
            ORDER BY r.created_at DESC
        ");
        $stmt->execute([$productId]);
        $reviews = $stmt->fetchAll();
    } else {
        // Admin behavior: fetch recent reviews or search by product name/sku
        if (!empty($search)) {
            $stmt = $pdo->prepare("
                SELECT r.*, COALESCE(u.full_name, u.username) AS name, p.name AS product_name, p.sku AS product_sku
                FROM product_reviews r
                JOIN users u ON r.user_id = u.id
                JOIN " . PRODUCTS_TABLE . " p ON r.product_id = p.id
                WHERE p.name LIKE ? OR p.sku LIKE ?
                ORDER BY r.created_at DESC
            ");
            $likeSearch = '%' . $search . '%';
            $stmt->execute([$likeSearch, $likeSearch]);
            $reviews = $stmt->fetchAll();
        } else {
            $stmt = $pdo->prepare("
                SELECT r.*, COALESCE(u.full_name, u.username) AS name, p.name AS product_name, p.sku AS product_sku
                FROM product_reviews r
                JOIN users u ON r.user_id = u.id
                JOIN " . PRODUCTS_TABLE . " p ON r.product_id = p.id
                ORDER BY r.created_at DESC
                LIMIT ?
            ");
            $stmt->bindValue(1, $limit, PDO::PARAM_INT);
            $stmt->execute();
            $reviews = $stmt->fetchAll();
        }
    }

    echo json_encode([
        'success' => true,
        'reviews' => $reviews
    ]);
} catch (PDOException $e) {
    http_response_code(500);
    echo json_encode([
        'success' => false,
        'message' => 'Failed to fetch reviews',
        'error' => $e->getMessage()
    ]);
}
