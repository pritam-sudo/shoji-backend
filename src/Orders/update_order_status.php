<?php
// ==============================================================
// PUT Endpoint: Update Order Status & Tracking (update_order_status.php)
// ==============================================================

require_once __DIR__ . '/../../config/db.php';

try {
    $input = getJsonInput();
    
    $order_id = isset($input['order_id']) ? intval($input['order_id']) : null;
    $status = isset($input['status']) ? trim($input['status']) : null;
    $tracking_number = isset($input['tracking_number']) ? trim($input['tracking_number']) : null;
    $tracking_company = isset($input['tracking_company']) ? trim($input['tracking_company']) : null;

    if (empty($order_id)) {
        http_response_code(400);
        echo json_encode([
            'success' => false,
            'message' => 'Missing required body field: order_id is mandatory.'
        ]);
        exit();
    }

    $pdo->beginTransaction();

    // Fetch current status
    $statusCheckQuery = "SELECT order_status FROM " . ORDERS_TABLE . " WHERE id = ? FOR UPDATE";
    $statusCheckStmt = $pdo->prepare($statusCheckQuery);
    $statusCheckStmt->execute([$order_id]);
    $currentStatus = $statusCheckStmt->fetchColumn();

    if (!$currentStatus) {
        $pdo->rollBack();
        http_response_code(404);
        echo json_encode([
            'success' => false,
            'message' => 'Order not found.'
        ]);
        exit();
    }

    $updates = [];
    $params = [];
    $deliveryOtp = null;

    if ($status !== null && $status !== '') {
        // Validate ENUM values
        $allowedStatuses = ['pending', 'accepted', 'processing', 'shipped', 'out_for_delivery', 'delivered', 'return_requested', 'returned', 'refunded', 'cancelled'];
        if (!in_array($status, $allowedStatuses)) {
            $pdo->rollBack();
            http_response_code(400);
            echo json_encode([
                'success' => false,
                'message' => 'Invalid status stage. Allowed values: ' . implode(', ', $allowedStatuses)
            ]);
            exit();
        }
        $updates[] = "order_status = ?";
        $params[] = $status;

        if ($status === 'refunded') {
            $updates[] = "payment_status = 'refunded'";
        } elseif ($status === 'out_for_delivery') {
            $deliveryOtp = strval(rand(100000, 999999));
            $updates[] = "delivery_otp = ?";
            $params[] = $deliveryOtp;
        }

        // Auto restock if cancelling and not cancelled already
        if ($status === 'cancelled' && $currentStatus !== 'cancelled') {
            $itemsQuery = "SELECT product_id, quantity FROM " . ORDER_ITEMS_TABLE . " WHERE order_id = ?";
            $itemsStmt = $pdo->prepare($itemsQuery);
            $itemsStmt->execute([$order_id]);
            $items = $itemsStmt->fetchAll(PDO::FETCH_ASSOC);

            $restockQuery = "UPDATE " . PRODUCTS_TABLE . " SET stock_quantity = stock_quantity + ? WHERE id = ?";
            $restockStmt = $pdo->prepare($restockQuery);
            foreach ($items as $item) {
                $restockStmt->execute([$item['quantity'], $item['product_id']]);
            }
        }
    }

    if ($tracking_number !== null) {
        $updates[] = "tracking_number = ?";
        $params[] = $tracking_number;
    }

    if ($tracking_company !== null) {
        $updates[] = "tracking_company = ?";
        $params[] = $tracking_company;
    }

    if (count($updates) > 0) {
        $params[] = $order_id;
        $query = "UPDATE " . ORDERS_TABLE . " SET " . implode(", ", $updates) . " WHERE id = ?";
        $stmt = $pdo->prepare($query);
        $stmt->execute($params);
    }

    $pdo->commit();

    echo json_encode([
        'success' => true,
        'message' => 'Order updated successfully.',
        'updated_status' => $status,
        'delivery_otp' => $deliveryOtp,
        'tracking_number' => $tracking_number,
        'tracking_company' => $tracking_company
    ]);

} catch (PDOException $e) {
    if ($pdo->inTransaction()) {
        $pdo->rollBack();
    }
    http_response_code(500);
    echo json_encode([
        'success' => false,
        'message' => 'Failed to update order details.',
        'error' => $e->getMessage()
    ]);
}
