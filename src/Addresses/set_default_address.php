<?php
// ==============================================================
// PUT Endpoint: Set Selected Address as Default
// ==============================================================

require_once __DIR__ . '/../../config/db.php';

if (!headers_sent()) {
    header('Content-Type: application/json; charset=utf-8');
}

$data = getJsonInput();

$addressId = isset($data['id']) ? intval($data['id']) : 0;
$userId = isset($data['user_id']) ? intval($data['user_id']) : 0;

if ($addressId <= 0 || $userId <= 0) {
    http_response_code(400);
    echo json_encode([
        'success' => false,
        'message' => 'Missing or invalid parameters.'
    ]);
    exit;
}

try {
    // 1. Reset all addresses for this user
    $resetQuery = "UPDATE user_addresses SET isDefault = 0 WHERE user_id = :user_id";
    $resetStmt = $pdo->prepare($resetQuery);
    $resetStmt->execute([':user_id' => $userId]);

    // 2. Set the selected address as default
    $updateQuery = "UPDATE user_addresses SET isDefault = 1 WHERE id = :id AND user_id = :user_id";
    $updateStmt = $pdo->prepare($updateQuery);
    $updateStmt->execute([':id' => $addressId, ':user_id' => $userId]);

    echo json_encode([
        'success' => true,
        'message' => 'Default shipping address successfully updated.'
    ]);
} catch (PDOException $e) {
    http_response_code(500);
    echo json_encode([
        'success' => false,
        'message' => 'Failed to update default address.',
        'error' => $e->getMessage()
    ]);
}
