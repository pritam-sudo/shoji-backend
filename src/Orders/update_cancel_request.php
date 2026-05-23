<?php
// ==============================================================
// PUT Endpoint: Update Order Cancellation Request Status (Admin)
// ==============================================================

require_once __DIR__ . '/../../config/db.php';

$input = getJsonInput();

$request_id = isset($input['request_id']) ? intval($input['request_id']) : null;
$action = isset($input['action']) ? trim($input['action']) : ''; // 'approve' or 'reject'

if (empty($request_id) || !in_array($action, ['approve', 'reject'])) {
    http_response_code(400);
    echo json_encode([
        'success' => false,
        'message' => 'Missing or invalid parameters. Action must be "approve" or "reject".'
    ]);
    exit();
}

try {
    $pdo->beginTransaction();

    // Fetch the cancel request details
    $reqQuery = "SELECT * FROM " . CANCEL_REQUESTS_TABLE . " WHERE id = ? FOR UPDATE";
    $reqStmt = $pdo->prepare($reqQuery);
    $reqStmt->execute([$request_id]);
    $request = $reqStmt->fetch(PDO::FETCH_ASSOC);

    if (!$request) {
        $pdo->rollBack();
        http_response_code(404);
        echo json_encode([
            'success' => false,
            'message' => 'Cancellation request not found.'
        ]);
        exit();
    }

    if ($request['status'] !== 'pending') {
        $pdo->rollBack();
        http_response_code(400);
        echo json_encode([
            'success' => false,
            'message' => 'This request has already been processed.'
        ]);
        exit();
    }

    $order_id = $request['order_id'];

    if ($action === 'approve') {
        // Approve request and cancel the order
        $updateReq = "UPDATE " . CANCEL_REQUESTS_TABLE . " SET status = 'approved' WHERE id = ?";
        $updateReqStmt = $pdo->prepare($updateReq);
        $updateReqStmt->execute([$request_id]);

        $updateOrder = "UPDATE " . ORDERS_TABLE . " SET order_status = 'cancelled' WHERE id = ?";
        $updateOrderStmt = $pdo->prepare($updateOrder);
        $updateOrderStmt->execute([$order_id]);

        // Restock order items
        $itemsQuery = "SELECT product_id, quantity FROM " . ORDER_ITEMS_TABLE . " WHERE order_id = ?";
        $itemsStmt = $pdo->prepare($itemsQuery);
        $itemsStmt->execute([$order_id]);
        $items = $itemsStmt->fetchAll(PDO::FETCH_ASSOC);

        $restockQuery = "UPDATE " . PRODUCTS_TABLE . " SET stock_quantity = stock_quantity + ? WHERE id = ?";
        $restockStmt = $pdo->prepare($restockQuery);
        foreach ($items as $item) {
            $restockStmt->execute([$item['quantity'], $item['product_id']]);
        }

        $pdo->commit();
        echo json_encode([
            'success' => true,
            'message' => 'Cancellation request approved. Order status updated to Cancelled.'
        ]);
    } else {
        // Reject request, order status remains the same
        $updateReq = "UPDATE " . CANCEL_REQUESTS_TABLE . " SET status = 'rejected' WHERE id = ?";
        $updateReqStmt = $pdo->prepare($updateReq);
        $updateReqStmt->execute([$request_id]);

        $pdo->commit();
        echo json_encode([
            'success' => true,
            'message' => 'Cancellation request rejected. Order remains active.'
        ]);
    }

} catch (PDOException $e) {
    if ($pdo->inTransaction()) {
        $pdo->rollBack();
    }
    http_response_code(500);
    echo json_encode([
        'success' => false,
        'message' => 'An error occurred while updating cancel request.',
        'error' => $e->getMessage()
    ]);
}
