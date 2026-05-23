<?php
// ==============================================================
// GET Endpoint: Fetch E-commerce Products
// ==============================================================

require_once __DIR__ . '/../../config/db.php';

try {
    $id = isset($_GET['id']) ? intval($_GET['id']) : null;

    if ($id) {
        // Fetch a single product by ID (for DetailScreen page)
        $query = "SELECT p.*, c.name as category_name, u.full_name as vendor_name 
                  FROM " . PRODUCTS_TABLE . " p
                  JOIN categories c ON p.category_id = c.id
                  JOIN users u ON p.vendor_id = u.id
                  WHERE p.id = ?";
        $stmt = $pdo->prepare($query);
        $stmt->execute([$id]);
        $prod = $stmt->fetch(PDO::FETCH_ASSOC);

        if ($prod) {
            $prod['id'] = intval($prod['id']);
            $prod['price'] = floatval($prod['price']);
            $prod['old_price'] = $prod['old_price'] ? floatval($prod['old_price']) : null;
            $prod['rating'] = floatval($prod['rating']);
            $prod['reviews_count'] = intval($prod['reviews_count']);
            $prod['stock_quantity'] = intval($prod['stock_quantity']);
            $prod['category_id'] = intval($prod['category_id']);
            $prod['vendor_id'] = intval($prod['vendor_id']);

            echo json_encode([
                'success' => true,
                'message' => 'Product details fetched successfully.',
                'data' => $prod
            ]);
        } else {
            http_response_code(404);
            echo json_encode([
                'success' => false,
                'message' => 'Product not found.'
            ]);
        }
        exit;
    }

    $category_id = isset($_GET['category_id']) ? intval($_GET['category_id']) : null;
    $vendor_id = isset($_GET['vendor_id']) ? intval($_GET['vendor_id']) : null;
    $search = isset($_GET['q']) ? trim($_GET['q']) : '';
    
    // Pagination parameters
    $page = isset($_GET['page']) ? max(1, intval($_GET['page'])) : 1;
    $limit = isset($_GET['limit']) ? max(1, intval($_GET['limit'])) : null;

    $all = isset($_GET['all']) ? intval($_GET['all']) : 0;

    // Base query joining categories and vendors (users with role='vendor')
    $query = "SELECT p.*, c.name as category_name, u.full_name as vendor_name 
              FROM " . PRODUCTS_TABLE . " p
              JOIN categories c ON p.category_id = c.id
              JOIN users u ON p.vendor_id = u.id
              WHERE 1=1";
    if (!$all) {
        $query .= " AND p.status = 'active'";
    }
    
    $params = [];

    if ($category_id) {
        $query .= " AND p.category_id = ?";
        $params[] = $category_id;
    }

    if ($vendor_id) {
        $query .= " AND p.vendor_id = ?";
        $params[] = $vendor_id;
    }

    if (!empty($search)) {
        $query .= " AND (p.name LIKE ? OR p.description LIKE ?)";
        $params[] = '%' . $search . '%';
        $params[] = '%' . $search . '%';
    }

    // Fetch total count matching active filters for pagination
    $countQuery = "SELECT COUNT(*) 
                   FROM " . PRODUCTS_TABLE . " p
                   JOIN categories c ON p.category_id = c.id
                   JOIN users u ON p.vendor_id = u.id
                   WHERE 1=1";
    if (!$all) {
        $countQuery .= " AND p.status = 'active'";
    }
    if ($category_id) {
        $countQuery .= " AND p.category_id = ?";
    }
    if ($vendor_id) {
        $countQuery .= " AND p.vendor_id = ?";
    }
    if (!empty($search)) {
        $countQuery .= " AND (p.name LIKE ? OR p.description LIKE ?)";
    }
    $countStmt = $pdo->prepare($countQuery);
    $countStmt->execute($params);
    $totalCount = intval($countStmt->fetchColumn());

    $query .= " ORDER BY p.id DESC";

    if ($limit) {
        $offset = ($page - 1) * $limit;
        $query .= " LIMIT " . intval($limit) . " OFFSET " . intval($offset);
    }

    $stmt = $pdo->prepare($query);
    $stmt->execute($params);
    $products = $stmt->fetchAll(PDO::FETCH_ASSOC);

    // Format fields (price/rating) to floats/decimals correctly for JSON serialization
    foreach ($products as &$prod) {
        $prod['id'] = intval($prod['id']);
        $prod['price'] = floatval($prod['price']);
        $prod['old_price'] = $prod['old_price'] ? floatval($prod['old_price']) : null;
        $prod['rating'] = floatval($prod['rating']);
        $prod['reviews_count'] = intval($prod['reviews_count']);
        $prod['stock_quantity'] = intval($prod['stock_quantity']);
        $prod['category_id'] = intval($prod['category_id']);
        $prod['vendor_id'] = intval($prod['vendor_id']);
    }

    echo json_encode([
        'success' => true,
        'message' => 'Products fetched successfully.',
        'data' => $products,
        'pagination' => [
            'total' => $totalCount,
            'page' => $page,
            'limit' => $limit ? intval($limit) : $totalCount,
            'total_pages' => $limit ? ceil($totalCount / $limit) : 1
        ]
    ]);

} catch (PDOException $e) {
    http_response_code(500);
    echo json_encode([
        'success' => false,
        'message' => 'An error occurred while fetching products.',
        'error' => $e->getMessage()
    ]);
}
