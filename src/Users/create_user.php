<?php
// ==============================================================
// POST Endpoint: Create New User in MySQL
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

$username = trim($input['username'] ?? '');
$email = trim($input['email'] ?? '');
$password = $input['password'] ?? '';
$fullName = trim($input['full_name'] ?? '');
$role = trim($input['role'] ?? 'user');

// Basic Validation
if (empty($username) || empty($email) || empty($password)) {
    http_response_code(400);
    echo json_encode([
        'success' => false,
        'message' => 'Missing required fields: username, email, and password are required.'
    ]);
    exit();
}

// Email format validation
if (!filter_var($email, FILTER_VALIDATE_EMAIL)) {
    http_response_code(400);
    echo json_encode([
        'success' => false,
        'message' => 'Invalid email address format.'
    ]);
    exit();
}

// Password length validation
if (strlen($password) < 6) {
    http_response_code(400);
    echo json_encode([
        'success' => false,
        'message' => 'Password must be at least 6 characters long.'
    ]);
    exit();
}

// Enforce permitted role options
$allowedRoles = ['admin', 'user', 'vendor', 'delivery'];
if (!in_array($role, $allowedRoles)) {
    $role = 'user';
}

try {
    // Check if username is already taken
    $stmt = $pdo->prepare("SELECT id FROM users WHERE username = ?");
    $stmt->execute([$username]);
    if ($stmt->fetch()) {
        http_response_code(409); // Conflict
        echo json_encode([
            'success' => false,
            'message' => 'Username is already taken.'
        ]);
        exit();
    }

    // Check if email is already registered
    $stmt = $pdo->prepare("SELECT id FROM users WHERE email = ?");
    $stmt->execute([$email]);
    if ($stmt->fetch()) {
        http_response_code(409); // Conflict
        echo json_encode([
            'success' => false,
            'message' => 'Email address is already registered.'
        ]);
        exit();
    }

    // Securely hash password using modern standard password_hash
    $hashedPassword = password_hash($password, PASSWORD_BCRYPT);

    // Auto-generate a beautiful avatar SVG URL using Dicebear
    $avatarUrl = "https://api.dicebear.com/7.x/adventurer/svg?seed=" . urlencode($username);

    // Insert user into database
    $insertQuery = "INSERT INTO users (username, email, password, full_name, avatar_url, role, status) VALUES (?, ?, ?, ?, ?, ?, 'active')";
    $insertStmt = $pdo->prepare($insertQuery);
    $insertStmt->execute([$username, $email, $hashedPassword, $fullName ?: null, $avatarUrl, $role]);

    $newUserId = $pdo->lastInsertId();

    // Fetch the newly created user record to return (without password hash)
    $fetchStmt = $pdo->prepare("SELECT id, username, email, full_name, avatar_url, role, status, created_at FROM users WHERE id = ?");
    $fetchStmt->execute([$newUserId]);
    $createdUser = $fetchStmt->fetch(PDO::FETCH_ASSOC);

    http_response_code(201); // Created
    echo json_encode([
        'success' => true,
        'message' => 'User created successfully.',
        'data' => $createdUser
    ]);

} catch (PDOException $e) {
    http_response_code(500);
    echo json_encode([
        'success' => false,
        'message' => 'Failed to create user in database.',
        'error' => $e->getMessage()
    ]);
}
