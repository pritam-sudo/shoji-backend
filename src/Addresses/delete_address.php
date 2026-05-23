<?php
// ==============================================================
// DELETE Endpoint: Delete Specific Shipping Address
// ==============================================================

require_once __DIR__ . '/../../config/db.php';

if (!headers_sent()) {
    header('Content-Type: application/json; charset=utf-8');
}

// Support DELETE params from request query parameters
$addressId = isset($_GET['id']) ? intval($_GET['id']) : 0;
$userId = isset($_GET['user_id']) ? intval($_GET['user_id']) : 0;

if ($addressId <= 0 || $userId <= 0) {
    http_response_code(400);
    echo json_encode([
        'success' => false,
        'message' => 'Missing or invalid parameters.'
    ]);
    exit;
}

try {
    // 1. Fetch address to see if it was default
    $checkQuery = "SELECT isDefault FROM user_addresses WHERE id = :id AND user_id = :user_id";
    $checkStmt = $pdo->prepare($checkQuery);
    $checkStmt->execute([':id' => $addressId, ':user_id' => $userId]);
    $address = $checkStmt->fetch(PDO::FETCH_ASSOC);

    if (!$address) {
        http_response_code(404);
        echo json_encode([
            'success' => false,
            'message' => 'Address not found or unauthorized.'
        ]);
        exit;
    }

    $wasDefault = (bool)$address['isDefault'];

    // 2. Delete the address
    $deleteQuery = "DELETE FROM user_addresses WHERE id = :id AND user_id = :user_id";
    $deleteStmt = $pdo->prepare($deleteQuery);
    $deleteStmt->execute([':id' => $addressId, ':user_id' => $userId]);

    // 3. If deleted address was default, make the most recent address default
    if ($wasDefault) {
        $findNextQuery = "SELECT id FROM user_addresses WHERE user_id = :user_id ORDER BY id DESC LIMIT 1";
        $findNextStmt = $pdo->prepare($findNextQuery);
        $findNextStmt->execute([':user_id' => $userId]);
        $next = $findNextStmt->fetch(PDO::FETCH_ASSOC);

        if ($next) {
            $updateQuery = "UPDATE user_addresses SET isDefault = 1 WHERE id = :id";
            $updateStmt = $pdo->prepare($updateQuery);
            $updateStmt->execute([':id' => $next['id']]);
        }
    }

    echo json_encode([
        'success' => true,
        'message' => 'Address deleted successfully.'
    ]);
} catch (PDOException $e) {
    http_response_code(500);
    echo json_encode([
        'success' => false,
        'message' => 'Failed to delete address.',
        'error' => $e->getMessage()
    ]);
}
