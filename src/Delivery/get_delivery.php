<?php
// ==============================================================
// GET Endpoint: Fetch All Delivery Agents
// ==============================================================

require_once __DIR__ . '/../../config/db.php';

if (!headers_sent()) {
    header('Content-Type: application/json; charset=utf-8');
}

try {
    $query = "SELECT u.id, u.username, u.email, u.full_name, u.avatar_url, u.status,
                     dp.phone_number, dp.per_delivery_cost, dp.pincode, dp.total_earnings, dp.pending_payment
              FROM users u
              LEFT JOIN delivery_profiles dp ON u.id = dp.user_id
              WHERE u.role = 'delivery'
              ORDER BY u.id DESC";
    $stmt = $pdo->prepare($query);
    $stmt->execute();
    $deliveryBoys = $stmt->fetchAll(PDO::FETCH_ASSOC);

    // Ensure values are typed correctly
    foreach ($deliveryBoys as &$db) {
        $db['id'] = intval($db['id']);
        $db['per_delivery_cost'] = floatval($db['per_delivery_cost'] ?? 0.00);
        $db['total_earnings'] = floatval($db['total_earnings'] ?? 0.00);
        $db['pending_payment'] = floatval($db['pending_payment'] ?? 0.00);
    }

    echo json_encode([
        'success' => true,
        'data' => $deliveryBoys
    ]);
} catch (PDOException $e) {
    http_response_code(500);
    echo json_encode([
        'success' => false,
        'message' => 'Failed to retrieve delivery agents.',
        'error' => $e->getMessage()
    ]);
}
