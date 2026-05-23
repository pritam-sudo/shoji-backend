<?php
// ==============================================================
// POST Endpoint: Authenticate User & Login
// ==============================================================

require_once __DIR__ . '/../../config/db.php';

// CORS support for standalone execution
if (!headers_sent()) {
    header('Content-Type: application/json; charset=utf-8');
}

// Retrieve parsed JSON input, falling back to standard POST
$input = getJsonInput();
if (empty($input)) {
    $input = $_POST;
}

$identifier = trim($input['username_or_email'] ?? $input['username'] ?? $input['email'] ?? '');
$password = $input['password'] ?? '';

// Basic Validation
if (empty($identifier) || empty($password)) {
    http_response_code(400);
    echo json_encode([
        'success' => false,
        'message' => 'Missing credentials: username/email and password are required.'
    ]);
    exit();
}

try {
    // Lookup user by either username or email
    $query = "SELECT id, username, email, password, full_name, avatar_url, role, status, created_at FROM users WHERE username = ? OR email = ?";
    $stmt = $pdo->prepare($query);
    $stmt->execute([$identifier, $identifier]);
    $user = $stmt->fetch(PDO::FETCH_ASSOC);

    if (!$user) {
        http_response_code(401); // Unauthorized
        echo json_encode([
            'success' => false,
            'message' => 'Invalid username/email or password.'
        ]);
        exit();
    }

    // Verify Password
    if (!password_verify($password, $user['password'])) {
        http_response_code(401); // Unauthorized
        echo json_encode([
            'success' => false,
            'message' => 'Invalid username/email or password.'
        ]);
        exit();
    }

    // Check account status
    if ($user['status'] !== 'active') {
        http_response_code(403); // Forbidden
        echo json_encode([
            'success' => false,
            'message' => 'Your account is currently ' . $user['status'] . '. Please contact support.'
        ]);
        exit();
    }

    // Remove password hash before returning user details
    unset($user['password']);

    echo json_encode([
        'success' => true,
        'message' => 'Login successful.',
        'data' => $user
    ]);

} catch (PDOException $e) {
    http_response_code(500);
    echo json_encode([
        'success' => false,
        'message' => 'An error occurred during authentication.',
        'error' => $e->getMessage()
    ]);
}
