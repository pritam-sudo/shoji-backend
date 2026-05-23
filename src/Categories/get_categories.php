<?php
// ==============================================================
// GET Endpoint: Fetch Product Categories
// ==============================================================

require_once __DIR__ . '/../../config/db.php';

try {
    $query = "SELECT * FROM categories ORDER BY id ASC";
    $stmt = $pdo->query($query);
    $categories = $stmt->fetchAll(PDO::FETCH_ASSOC);

    foreach ($categories as &$cat) {
        $cat['id'] = intval($cat['id']);
    }

    echo json_encode([
        'success' => true,
        'message' => 'Categories fetched successfully.',
        'data' => $categories
    ]);

} catch (PDOException $e) {
    http_response_code(500);
    echo json_encode([
        'success' => false,
        'message' => 'An error occurred while fetching categories.',
        'error' => $e->getMessage()
    ]);
}
