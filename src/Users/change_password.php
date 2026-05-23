<?php
// ==============================================================
// POST Endpoint: Change Password for Authenticated User
// ==============================================================

require_once __DIR__ . '/../../config/db.php';

if (!headers_sent()) {
    header('Content-Type: application/json; charset=utf-8');
}

$input = getJsonInput();
if (empty($input)) {
    $input = $_POST;
}

$userId = isset($input['user_id']) ? intval($input['user_id']) : 0;
$currentPassword = $input['current_password'] ?? '';
$newPassword = $input['new_password'] ?? '';

if ($userId <= 0 || empty($currentPassword) || empty($newPassword)) {
    http_response_code(400);
    echo json_encode([
        'success' => false,
        'message' => 'Missing required fields: user_id, current_password, and new_password.'
    ]);
    exit();
}

if (strlen($newPassword) < 6) {
    http_response_code(400);
    echo json_encode([
        'success' => false,
        'message' => 'New password must contain at least 6 characters.'
    ]);
    exit();
}

try {
    // 1. Fetch user's stored password hash
    $query = "SELECT password FROM users WHERE id = ?";
    $stmt = $pdo->prepare($query);
    $stmt->execute([$userId]);
    $user = $stmt->fetch(PDO::FETCH_ASSOC);

    if (!$user) {
        http_response_code(404);
        echo json_encode([
            'success' => false,
            'message' => 'User account not found.'
        ]);
        exit();
    }

    // 2. Verify current password
    if (!password_verify($currentPassword, $user['password'])) {
        http_response_code(401); // Unauthorized
        echo json_encode([
            'success' => false,
            'message' => 'Incorrect current password.'
        ]);
        exit();
    }

    // 3. Hash new password and update
    $newHash = password_hash($newPassword, PASSWORD_DEFAULT);
    $updateQuery = "UPDATE users SET password = ? WHERE id = ?";
    $updateStmt = $pdo->prepare($updateQuery);
    $updateStmt->execute([$newHash, $userId]);

    echo json_encode([
        'success' => true,
        'message' => 'Password updated successfully.'
    ]);

} catch (PDOException $e) {
    http_response_code(500);
    echo json_encode([
        'success' => false,
        'message' => 'A database error occurred during password update.',
        'error' => $e->getMessage()
    ]);
}
