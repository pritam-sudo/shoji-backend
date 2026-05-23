<?php
// ==============================================================
// PUT Endpoint: Update Product Request Status (update_request_status.php)
// ==============================================================

require_once __DIR__ . '/../../config/db.php';

try {
    $input = getJsonInput();
    
    $request_id = isset($input['request_id']) ? intval($input['request_id']) : null;
    $status = isset($input['status']) ? trim($input['status']) : null;

    if (empty($request_id)) {
        http_response_code(400);
        echo json_encode([
            'success' => false,
            'message' => 'Missing required body field: request_id is mandatory.'
        ]);
        exit();
    }

    if ($status === null || $status === '') {
        http_response_code(400);
        echo json_encode([
            'success' => false,
            'message' => 'Missing required body field: status is mandatory.'
        ]);
        exit();
    }

    // Validate ENUM status
    $allowedStatuses = ['pending', 'processed', 'cancelled'];
    if (!in_array($status, $allowedStatuses)) {
        http_response_code(400);
        echo json_encode([
            'success' => false,
            'message' => 'Invalid status stage. Allowed values: ' . implode(', ', $allowedStatuses)
        ]);
        exit();
    }

    $pdo->beginTransaction();

    // Verify request exists
    $checkQuery = "SELECT id FROM product_requests WHERE id = ? FOR UPDATE";
    $checkStmt = $pdo->prepare($checkQuery);
    $checkStmt->execute([$request_id]);
    if (!$checkStmt->fetch()) {
        $pdo->rollBack();
        http_response_code(404);
        echo json_encode([
            'success' => false,
            'message' => 'Product request not found.'
        ]);
        exit();
    }

    // Perform status update
    $query = "UPDATE product_requests SET status = ? WHERE id = ?";
    $stmt = $pdo->prepare($query);
    $stmt->execute([$status, $request_id]);

    $pdo->commit();

    echo json_encode([
        'success' => true,
        'message' => 'Product request status updated successfully!',
        'updated_id' => $request_id,
        'updated_status' => $status
    ]);

} catch (PDOException $e) {
    if ($pdo->inTransaction()) {
        $pdo->rollBack();
    }
    http_response_code(500);
    echo json_encode([
        'success' => false,
        'message' => 'Failed to update product request stage.',
        'error' => $e->getMessage()
    ]);
}
