<?php
// ==============================================================
// DELETE Endpoint: Delete User Account (delete_user.php)
// ==============================================================

require_once __DIR__ . '/../../config/db.php';

try {
    $user_id = null;
    
    // Check query parameter first, then JSON body
    if (isset($_GET['id'])) {
        $user_id = intval($_GET['id']);
    } else {
        $input = getJsonInput();
        $user_id = isset($input['user_id']) ? intval($input['user_id']) : null;
    }

    if (empty($user_id)) {
        http_response_code(400);
        echo json_encode([
            'success' => false,
            'message' => 'Missing parameter: user_id is required.'
        ]);
        exit();
    }

    // Run DELETE statement
    $query = "DELETE FROM users WHERE id = ?";
    $stmt = $pdo->prepare($query);
    $stmt->execute([$user_id]);

    if ($stmt->rowCount() === 0) {
        http_response_code(404);
        echo json_encode([
            'success' => false,
            'message' => 'User not found or already deleted.'
        ]);
        exit();
    }

    echo json_encode([
        'success' => true,
        'message' => 'User deleted successfully from the system.'
    ]);

} catch (PDOException $e) {
    http_response_code(500);
    echo json_encode([
        'success' => false,
        'message' => 'Failed to delete user from database.',
        'error' => $e->getMessage()
    ]);
}
