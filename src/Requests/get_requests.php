<?php
// ==============================================================
// GET Endpoint: Fetch Product Requests with Pagination & Filters
// ==============================================================

require_once __DIR__ . '/../../config/db.php';

// CORS support for standalone execution
if (!headers_sent()) {
    header('Content-Type: application/json; charset=utf-8');
}

try {
    // Get query parameters
    $page = isset($_GET['page']) ? intval($_GET['page']) : 1;
    $limit = isset($_GET['limit']) ? intval($_GET['limit']) : 20; // default 20 per page
    if ($page < 1) $page = 1;
    if ($limit < 1) $limit = 20;
    
    $offset = ($page - 1) * $limit;
    
    $search = isset($_GET['search']) ? trim($_GET['search']) : '';
    $status = isset($_GET['status']) ? trim($_GET['status']) : '';
    
    // Build WHERE clauses dynamically
    $conditions = [];
    $params = [];
    
    if (!empty($search)) {
        $conditions[] = "(r.whatsapp_number LIKE ? OR r.product_link LIKE ? OR u.username LIKE ? OR u.full_name LIKE ?)";
        $searchParam = "%" . $search . "%";
        $params[] = $searchParam;
        $params[] = $searchParam;
        $params[] = $searchParam;
        $params[] = $searchParam;
    }
    
    if (!empty($status) && $status !== 'all') {
        $conditions[] = "r.`status` = ?";
        $params[] = $status;
    }
    
    $whereSql = "";
    if (count($conditions) > 0) {
        $whereSql = "WHERE " . implode(" AND ", $conditions);
    }
    
    // 1. Get total record count matching conditions
    $countQuery = "SELECT COUNT(*) FROM product_requests r 
                  LEFT JOIN users u ON r.user_id = u.id " . $whereSql;
    $countStmt = $pdo->prepare($countQuery);
    $countStmt->execute($params);
    $totalRecords = intval($countStmt->fetchColumn());
    
    $totalPages = ceil($totalRecords / $limit);
    if ($totalPages < 1) $totalPages = 1;
    
    // Adjust page if it exceeds maximum pages
    if ($page > $totalPages) {
        $page = $totalPages;
        $offset = ($page - 1) * $limit;
    }
    
    // 2. Fetch paginated records
    $query = "SELECT r.id, r.user_id, r.product_link, r.image_url, r.whatsapp_number, r.status, r.created_at, r.updated_at,
                     u.username, u.email, u.full_name, u.avatar_url
              FROM product_requests r
              LEFT JOIN users u ON r.user_id = u.id
              $whereSql 
              ORDER BY r.id DESC 
              LIMIT " . intval($limit) . " OFFSET " . intval($offset);
              
    $stmt = $pdo->prepare($query);
    $stmt->execute($params);
    $requests = $stmt->fetchAll(PDO::FETCH_ASSOC);

    echo json_encode([
        'success' => true,
        'data' => $requests,
        'pagination' => [
            'page' => $page,
            'limit' => $limit,
            'total_records' => $totalRecords,
            'total_pages' => $totalPages
        ]
    ]);
} catch (PDOException $e) {
    http_response_code(500);
    echo json_encode([
        'success' => false,
        'message' => 'Failed to retrieve product requests list.',
        'error' => $e->getMessage()
    ]);
}
