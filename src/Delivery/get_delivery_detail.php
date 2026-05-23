<?php
// ==============================================================
// GET Endpoint: Fetch Single Delivery Agent Profile & Stats
// ==============================================================

require_once __DIR__ . '/../../config/db.php';

if (!headers_sent()) {
    header('Content-Type: application/json; charset=utf-8');
}

$id = isset($_GET['id']) ? intval($_GET['id']) : null;

if (empty($id)) {
    http_response_code(400);
    echo json_encode([
        'success' => false,
        'message' => 'Delivery agent ID (id) parameter is required.'
    ]);
    exit();
}

try {
    // 1. Fetch profile details
    $query = "SELECT u.id, u.username, u.email, u.full_name, u.avatar_url, u.status, u.created_at,
                     dp.phone_number, dp.per_delivery_cost, dp.pincode, dp.total_earnings, dp.pending_payment
              FROM users u
              LEFT JOIN delivery_profiles dp ON u.id = dp.user_id
              WHERE u.id = ? AND u.role = 'delivery'";
    $stmt = $pdo->prepare($query);
    $stmt->execute([$id]);
    $deliveryBoy = $stmt->fetch(PDO::FETCH_ASSOC);

    if (!$deliveryBoy) {
        http_response_code(404);
        echo json_encode([
            'success' => false,
            'message' => 'Delivery agent not found.'
        ]);
        exit();
    }

    // Convert fields
    $deliveryBoy['id'] = intval($deliveryBoy['id']);
    $deliveryBoy['per_delivery_cost'] = floatval($deliveryBoy['per_delivery_cost'] ?? 0.00);
    $deliveryBoy['total_earnings'] = floatval($deliveryBoy['total_earnings'] ?? 0.00);
    $deliveryBoy['pending_payment'] = floatval($deliveryBoy['pending_payment'] ?? 0.00);

    // 2. Query statistics
    // Total assigned orders
    $stmtOrders = $pdo->prepare("SELECT COUNT(*) FROM " . ORDERS_TABLE . " WHERE delivery_boy_id = ?");
    $stmtOrders->execute([$id]);
    $totalAssigned = intval($stmtOrders->fetchColumn());

    // Delivered orders
    $stmtDelivered = $pdo->prepare("SELECT COUNT(*) FROM " . ORDERS_TABLE . " WHERE delivery_boy_id = ? AND order_status = 'delivered'");
    $stmtDelivered->execute([$id]);
    $delivered = intval($stmtDelivered->fetchColumn());

    // Pending/Active orders (neither delivered nor cancelled/returned)
    $stmtActive = $pdo->prepare("SELECT COUNT(*) FROM " . ORDERS_TABLE . " WHERE delivery_boy_id = ? AND order_status NOT IN ('delivered', 'cancelled', 'returned')");
    $stmtActive->execute([$id]);
    $active = intval($stmtActive->fetchColumn());

    // 3. Query 10 most recent orders
    $stmtRecent = $pdo->prepare("
        SELECT o.id, o.total_amount, o.order_status, o.created_at, u.full_name as customer_name
        FROM " . ORDERS_TABLE . " o
        JOIN users u ON o.user_id = u.id
        WHERE o.delivery_boy_id = ?
        ORDER BY o.id DESC
        LIMIT 10
    ");
    $stmtRecent->execute([$id]);
    $recentOrders = $stmtRecent->fetchAll(PDO::FETCH_ASSOC);

    // Format orders
    foreach ($recentOrders as &$ro) {
        $ro['id'] = intval($ro['id']);
        $ro['total_amount'] = floatval($ro['total_amount']);
    }

    echo json_encode([
        'success' => true,
        'data' => [
            'profile' => $deliveryBoy,
            'stats' => [
                'total_orders' => $totalAssigned,
                'delivered_orders' => $delivered,
                'active_orders' => $active
            ],
            'recent_orders' => $recentOrders
        ]
    ]);

} catch (PDOException $e) {
    http_response_code(500);
    echo json_encode([
        'success' => false,
        'message' => 'Failed to retrieve delivery boy profile details.',
        'error' => $e->getMessage()
    ]);
}
