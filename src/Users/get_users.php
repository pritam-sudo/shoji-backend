<?php
// ==============================================================
// GET Endpoint: Fetch Users with Server-Side Pagination & Filters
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
    $role = isset($_GET['role']) ? trim($_GET['role']) : '';
    $status = isset($_GET['status']) ? trim($_GET['status']) : '';
    
    // Build WHERE clauses dynamically
    $conditions = [];
    $params = [];
    
    if (!empty($search)) {
        $conditions[] = "(username LIKE ? OR email LIKE ? OR full_name LIKE ?)";
        $searchParam = "%" . $search . "%";
        $params[] = $searchParam;
        $params[] = $searchParam;
        $params[] = $searchParam;
    }
    
    if (!empty($role) && $role !== 'all') {
        $conditions[] = "`role` = ?";
        $params[] = $role;
    }
    
    if (!empty($status) && $status !== 'all') {
        $conditions[] = "`status` = ?";
        $params[] = $status;
    }
    
    $whereSql = "";
    if (count($conditions) > 0) {
        $whereSql = "WHERE " . implode(" AND ", $conditions);
    }
    
    // 1. Get total record count matching conditions
    $countQuery = "SELECT COUNT(*) FROM users " . $whereSql;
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
    $query = "SELECT id, username, email, full_name, avatar_url, role, status, created_at 
              FROM users 
              $whereSql 
              ORDER BY id DESC 
              LIMIT " . intval($limit) . " OFFSET " . intval($offset);
              
    $stmt = $pdo->prepare($query);
    $stmt->execute($params);
    $users = $stmt->fetchAll(PDO::FETCH_ASSOC);

    echo json_encode([
        'success' => true,
        'data' => $users,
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
        'message' => 'Failed to retrieve users list.',
        'error' => $e->getMessage()
    ]);
}
