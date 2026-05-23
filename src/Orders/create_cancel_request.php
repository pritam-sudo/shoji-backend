<?php
// ==============================================================
// POST Endpoint: Request Order Cancellation
// ==============================================================

require_once __DIR__ . '/../../config/db.php';

$input = getJsonInput();

$order_id = isset($input['order_id']) ? intval($input['order_id']) : null;
$user_id = isset($input['user_id']) ? intval($input['user_id']) : null;
$reason = isset($input['reason']) ? trim($input['reason']) : 'User requested cancellation';

if (empty($order_id) || empty($user_id)) {
    http_response_code(400);
    echo json_encode([
        'success' => false,
        'message' => 'Missing required fields: order_id and user_id are required.'
    ]);
    exit();
}

try {
    // Check if order exists and belongs to the user
    $orderQuery = "SELECT order_status FROM " . ORDERS_TABLE . " WHERE id = ? AND user_id = ?";
    $orderStmt = $pdo->prepare($orderQuery);
    $orderStmt->execute([$order_id, $user_id]);
    $order = $orderStmt->fetch(PDO::FETCH_ASSOC);

    if (!$order) {
        http_response_code(404);
        echo json_encode([
            'success' => false,
            'message' => 'Order not found.'
        ]);
        exit();
    }

    $status = strtolower($order['order_status']);
    
    // Check if order status allows cancellation
    $allowed_stages = ['pending', 'accepted', 'processing'];
    if (!in_array($status, $allowed_stages)) {
        http_response_code(400);
        echo json_encode([
            'success' => false,
            'message' => 'Orders in stage "' . $status . '" cannot be cancelled.'
        ]);
        exit();
    }

    // Check if a pending cancel request already exists
    $checkQuery = "SELECT id FROM " . CANCEL_REQUESTS_TABLE . " WHERE order_id = ? AND status = 'pending'";
    $checkStmt = $pdo->prepare($checkQuery);
    $checkStmt->execute([$order_id]);
    if ($checkStmt->fetch()) {
        http_response_code(400);
        echo json_encode([
            'success' => false,
            'message' => 'A pending cancel request already exists for this order.'
        ]);
        exit();
    }

    // Insert cancel request
    $query = "INSERT INTO " . CANCEL_REQUESTS_TABLE . " (order_id, user_id, reason, status) VALUES (?, ?, ?, 'pending')";
    $stmt = $pdo->prepare($query);
    $stmt->execute([$order_id, $user_id, $reason]);

    echo json_encode([
        'success' => true,
        'message' => 'Cancellation request submitted successfully.'
    ]);

} catch (PDOException $e) {
    http_response_code(500);
    echo json_encode([
        'success' => false,
        'message' => 'An error occurred while submitting cancellation request.',
        'error' => $e->getMessage()
    ]);
}
