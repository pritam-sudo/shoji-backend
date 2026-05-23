<?php
// ==============================================================
// POST Endpoint: Place a New Order
// ==============================================================

require_once __DIR__ . '/../../config/db.php';

$input = getJsonInput();

$user_id = isset($input['user_id']) ? intval($input['user_id']) : null;
$total_amount = isset($input['total_amount']) ? floatval($input['total_amount']) : 0.00;
$shipping_address = isset($input['shipping_address']) ? trim($input['shipping_address']) : '';
$items = isset($input['items']) ? $input['items'] : []; // Array of {product_id, quantity, price}

if (empty($user_id) || empty($shipping_address) || empty($items)) {
    http_response_code(400);
    echo json_encode([
        'success' => false,
        'message' => 'Missing order parameters: user_id, shipping_address, and items are required.'
    ]);
    exit();
}

try {
    $pdo->beginTransaction();

    // Insert order record
    $query = "INSERT INTO " . ORDERS_TABLE . " (user_id, total_amount, shipping_address, order_status, payment_status, tracking_number) 
              VALUES (?, ?, ?, 'pending', 'paid', NULL)";
    $stmt = $pdo->prepare($query);
    $stmt->execute([$user_id, $total_amount, $shipping_address]);
    $order_id = $pdo->lastInsertId();

    // Insert order items
    $itemQuery = "INSERT INTO " . ORDER_ITEMS_TABLE . " (order_id, product_id, quantity, price) VALUES (?, ?, ?, ?)";
    $itemStmt = $pdo->prepare($itemQuery);

    foreach ($items as $item) {
        $product_id = intval($item['product_id']);
        $quantity = intval($item['quantity']);
        $price = floatval($item['price']);

        $itemStmt->execute([$order_id, $product_id, $quantity, $price]);

        // Reduce product stock quantity
        $stockQuery = "UPDATE " . PRODUCTS_TABLE . " SET stock_quantity = GREATEST(0, stock_quantity - ?) WHERE id = ?";
        $stockStmt = $pdo->prepare($stockQuery);
        $stockStmt->execute([$quantity, $product_id]);
    }

    $pdo->commit();

    echo json_encode([
        'success' => true,
        'message' => 'Order placed successfully.',
        'data' => [
            'order_id' => intval($order_id),
            'tracking_number' => null,
            'total_amount' => $total_amount,
            'status' => 'pending'
        ]
    ]);

} catch (PDOException $e) {
    $pdo->rollBack();
    http_response_code(500);
    echo json_encode([
        'success' => false,
        'message' => 'An error occurred while placing your order.',
        'error' => $e->getMessage()
    ]);
}
