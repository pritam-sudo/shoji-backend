<?php
// ==============================================================
// GET Endpoint: Fetch All Order Cancellation Requests (Admin)
// ==============================================================

require_once __DIR__ . '/../../config/db.php';

try {
    $page = isset($_GET['page']) ? max(1, intval($_GET['page'])) : 1;
    $limit = isset($_GET['limit']) ? max(1, intval($_GET['limit'])) : 20;
    $offset = ($page - 1) * $limit;

    // Fetch total count for pagination calculations
    $countQuery = "SELECT COUNT(*) FROM " . CANCEL_REQUESTS_TABLE;
    $totalCount = intval($pdo->query($countQuery)->fetchColumn());

    $query = "SELECT cr.*, o.total_amount, o.order_status, u.username, u.email 
              FROM " . CANCEL_REQUESTS_TABLE . " cr
              JOIN " . ORDERS_TABLE . " o ON cr.order_id = o.id
              JOIN users u ON cr.user_id = u.id
              ORDER BY cr.created_at DESC
              LIMIT :limit OFFSET :offset";
              
    $stmt = $pdo->prepare($query);
    $stmt->bindValue(':limit', $limit, PDO::PARAM_INT);
    $stmt->bindValue(':offset', $offset, PDO::PARAM_INT);
    $stmt->execute();
    $requests = $stmt->fetchAll(PDO::FETCH_ASSOC);

    echo json_encode([
        'success' => true,
        'data' => $requests,
        'pagination' => [
            'total' => $totalCount,
            'page' => $page,
            'limit' => $limit,
            'pages' => ceil($totalCount / $limit)
        ]
    ]);

} catch (PDOException $e) {
    http_response_code(500);
    echo json_encode([
        'success' => false,
        'message' => 'An error occurred while fetching cancellation requests.',
        'error' => $e->getMessage()
    ]);
}
