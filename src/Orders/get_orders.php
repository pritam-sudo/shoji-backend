<?php
// ==============================================================
// GET Endpoint: Fetch User's Order History
// ==============================================================

require_once __DIR__ . '/../../config/db.php';

try {
    $user_id = isset($_GET['user_id']) ? intval($_GET['user_id']) : null;
    $role = isset($_GET['role']) ? $_GET['role'] : '';

    if (empty($user_id) && $role !== 'admin') {
        http_response_code(400);
        echo json_encode([
            'success' => false,
            'message' => 'Missing parameter: user_id is required.'
        ]);
        exit();
    }

    // Pagination parameters
    $page = isset($_GET['page']) ? max(1, intval($_GET['page'])) : 1;
    $limit = isset($_GET['limit']) ? max(1, intval($_GET['limit'])) : null;

    // Fetch orders of the specific user (or all if admin)
    if ($role === 'admin') {
        $query = "SELECT * FROM " . ORDERS_TABLE . " ORDER BY id DESC";
        if ($limit) {
            $offset = ($page - 1) * $limit;
            $query .= " LIMIT " . intval($limit) . " OFFSET " . intval($offset);
        }
        $stmt = $pdo->prepare($query);
        $stmt->execute();
    } else {
        $query = "SELECT * FROM " . ORDERS_TABLE . " WHERE user_id = ? ORDER BY id DESC";
        if ($limit) {
            $offset = ($page - 1) * $limit;
            $query .= " LIMIT " . intval($limit) . " OFFSET " . intval($offset);
        }
        $stmt = $pdo->prepare($query);
        $stmt->execute([$user_id]);
    }
    $orders = $stmt->fetchAll(PDO::FETCH_ASSOC);

    // Fetch order items and product info for each order
    foreach ($orders as &$order) {
        $order['id'] = intval($order['id']);
        $order['user_id'] = intval($order['user_id']);
        $order['total_amount'] = floatval($order['total_amount']);
        
        $itemsQuery = "SELECT oi.*, p.name as product_name, p.image_url, p.description, p.sku, p.affiliate_link 
                       FROM " . ORDER_ITEMS_TABLE . " oi
                       JOIN " . PRODUCTS_TABLE . " p ON oi.product_id = p.id
                       WHERE oi.order_id = ?";
        $itemsStmt = $pdo->prepare($itemsQuery);
        $itemsStmt->execute([$order['id']]);
        $items = $itemsStmt->fetchAll(PDO::FETCH_ASSOC);

        foreach ($items as &$item) {
            $item['id'] = intval($item['id']);
            $item['order_id'] = intval($item['order_id']);
            $item['product_id'] = intval($item['product_id']);
            $item['quantity'] = intval($item['quantity']);
            $item['price'] = floatval($item['price']);
        }
        
        $order['items'] = $items;

        $cancelQuery = "SELECT status, reason FROM " . CANCEL_REQUESTS_TABLE . " WHERE order_id = ? ORDER BY id DESC LIMIT 1";
        $cancelStmt = $pdo->prepare($cancelQuery);
        $cancelStmt->execute([$order['id']]);
        $cancelReq = $cancelStmt->fetch(PDO::FETCH_ASSOC);
        $order['cancel_request'] = $cancelReq ? $cancelReq : null;
    }

    echo json_encode([
        'success' => true,
        'message' => 'Order history fetched successfully.',
        'data' => $orders
    ]);

} catch (PDOException $e) {
    http_response_code(500);
    echo json_encode([
        'success' => false,
        'message' => 'An error occurred while fetching your order history.',
        'error' => $e->getMessage()
    ]);
}
