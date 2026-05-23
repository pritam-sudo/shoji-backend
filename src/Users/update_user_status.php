<?php
// ==============================================================
// PUT Endpoint: Update User Details & Status (update_user_status.php)
// ==============================================================

require_once __DIR__ . '/../../config/db.php';

try {
    $input = getJsonInput();

    $user_id = isset($input['user_id']) ? intval($input['user_id']) : null;
    $status = isset($input['status']) ? trim($input['status']) : '';
    $role = isset($input['role']) ? trim($input['role']) : '';
    $username = isset($input['username']) ? trim($input['username']) : '';
    $email = isset($input['email']) ? trim($input['email']) : '';
    $password = isset($input['password']) ? $input['password'] : '';
    $fullName = isset($input['full_name']) ? trim($input['full_name']) : '';

    if (empty($user_id)) {
        http_response_code(400);
        echo json_encode([
            'success' => false,
            'message' => 'Missing parameter: user_id is required.'
        ]);
        exit();
    }

    $fields = [];
    $params = [];

    // Validate status value if provided
    if (!empty($status)) {
        $allowedStatus = ['active', 'inactive', 'suspended'];
        if (!in_array($status, $allowedStatus)) {
            http_response_code(400);
            echo json_encode([
                'success' => false,
                'message' => 'Invalid user status stage. Allowed: active, inactive, suspended.'
            ]);
            exit();
        }
        $fields[] = "`status` = ?";
        $params[] = $status;
    }

    // Validate role value if provided
    if (!empty($role)) {
        $allowedRoles = ['admin', 'user', 'vendor', 'delivery'];
        if (!in_array($role, $allowedRoles)) {
            http_response_code(400);
            echo json_encode([
                'success' => false,
                'message' => 'Invalid user role. Allowed: admin, user, vendor, delivery.'
            ]);
            exit();
        }
        $fields[] = "`role` = ?";
        $params[] = $role;
    }

    // Username uniqueness check
    if (!empty($username)) {
        $check = $pdo->prepare("SELECT id FROM users WHERE username = ? AND id != ?");
        $check->execute([$username, $user_id]);
        if ($check->fetch()) {
            http_response_code(409);
            echo json_encode([
                'success' => false,
                'message' => 'Username is already taken.'
            ]);
            exit();
        }
        $fields[] = "`username` = ?";
        $params[] = $username;
    }

    // Email format and uniqueness check
    if (!empty($email)) {
        if (!filter_var($email, FILTER_VALIDATE_EMAIL)) {
            http_response_code(400);
            echo json_encode([
                'success' => false,
                'message' => 'Invalid email address format.'
            ]);
            exit();
        }
        $check = $pdo->prepare("SELECT id FROM users WHERE email = ? AND id != ?");
        $check->execute([$email, $user_id]);
        if ($check->fetch()) {
            http_response_code(409);
            echo json_encode([
                'success' => false,
                'message' => 'Email address is already registered.'
            ]);
            exit();
        }
        $fields[] = "`email` = ?";
        $params[] = $email;
    }

    // Password length validation & hashing
    if (!empty($password)) {
        if (strlen($password) < 6) {
            http_response_code(400);
            echo json_encode([
                'success' => false,
                'message' => 'Password must be at least 6 characters long.'
            ]);
            exit();
        }
        $hashed = password_hash($password, PASSWORD_BCRYPT);
        $fields[] = "`password` = ?";
        $params[] = $hashed;
    }

    // Full name update
    if ($fullName !== '') {
        $fields[] = "`full_name` = ?";
        $params[] = $fullName;
    }

    if (empty($fields)) {
        http_response_code(400);
        echo json_encode([
            'success' => false,
            'message' => 'No field modifications were provided.'
        ]);
        exit();
    }

    // Add user_id to query params
    $params[] = $user_id;

    // Run UPDATE statement
    $query = "UPDATE users SET " . implode(", ", $fields) . " WHERE id = ?";
    $stmt = $pdo->prepare($query);
    $stmt->execute($params);

    echo json_encode([
        'success' => true,
        'message' => 'User profile updated successfully.',
        'user_id' => $user_id
    ]);

} catch (PDOException $e) {
    http_response_code(500);
    echo json_encode([
        'success' => false,
        'message' => 'Failed to write updates to database.',
        'error' => $e->getMessage()
    ]);
}
