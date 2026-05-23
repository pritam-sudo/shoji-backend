<?php
// ==============================================================
// POST Endpoint: Update System Settings
// ==============================================================

require_once __DIR__ . '/../../config/db.php';

if (!headers_sent()) {
    header('Content-Type: application/json; charset=utf-8');
}

$input = getJsonInput();
if (empty($input)) {
    $input = $_POST;
}

$deliveryCharges = isset($input['delivery_charges']) ? floatval($input['delivery_charges']) : 0.00;
$handlingFees = isset($input['handling_fees']) ? floatval($input['handling_fees']) : 0.00;
$safeDeliveryFee = isset($input['safe_delivery_fee']) ? floatval($input['safe_delivery_fee']) : 0.00;
$codFees = isset($input['cod_fees']) ? floatval($input['cod_fees']) : 0.00;
$codStatus = trim($input['cod_status'] ?? 'on');
$deliveryDays = isset($input['delivery_days']) ? intval($input['delivery_days']) : 15;
$couponStatus = trim($input['coupon_status'] ?? 'on');
$orderingStatus = trim($input['ordering_status'] ?? 'on');

// Validate enum values
if (!in_array($codStatus, ['on', 'off'])) {
    $codStatus = 'on';
}
if (!in_array($couponStatus, ['on', 'off'])) {
    $couponStatus = 'on';
}
if (!in_array($orderingStatus, ['on', 'off'])) {
    $orderingStatus = 'on';
}

try {
    $query = "UPDATE system_settings 
              SET delivery_charges = ?, 
                  handling_fees = ?, 
                  safe_delivery_fee = ?, 
                  cod_fees = ?, 
                  cod_status = ?, 
                  delivery_days = ?, 
                  coupon_status = ?, 
                  ordering_status = ? 
              WHERE id = 1";
    $stmt = $pdo->prepare($query);
    $stmt->execute([
        $deliveryCharges,
        $handlingFees,
        $safeDeliveryFee,
        $codFees,
        $codStatus,
        $deliveryDays,
        $couponStatus,
        $orderingStatus
    ]);

    echo json_encode([
        'success' => true,
        'message' => 'System settings updated successfully.'
    ]);
} catch (PDOException $e) {
    http_response_code(500);
    echo json_encode([
        'success' => false,
        'message' => 'Failed to save system settings.',
        'error' => $e->getMessage()
    ]);
}
