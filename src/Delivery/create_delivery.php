<?php
// ==============================================================
// POST Endpoint: Create New Delivery Agent
// ==============================================================

require_once __DIR__ . '/../../config/db.php';

if (!headers_sent()) {
    header('Content-Type: application/json; charset=utf-8');
}

$input = getJsonInput();
if (empty($input)) {
    $input = $_POST;
}

$username = trim($input['username'] ?? '');
$email = trim($input['email'] ?? '');
$password = $input['password'] ?? '';
$fullName = trim($input['full_name'] ?? '');
$phoneNumber = trim($input['phone_number'] ?? '');
$perDeliveryCost = floatval($input['per_delivery_cost'] ?? 0.00);
$pincode = trim($input['pincode'] ?? '');

if (empty($username) || empty($email) || empty($password)) {
    http_response_code(400);
    echo json_encode([
        'success' => false,
        'message' => 'Username, Email, and Password are required.'
    ]);
    exit();
}

try {
    $pdo->beginTransaction();

    // Check if username is taken
    $stmt = $pdo->prepare("SELECT id FROM users WHERE username = ?");
    $stmt->execute([$username]);
    if ($stmt->fetch()) {
        http_response_code(409);
        echo json_encode(['success' => false, 'message' => 'Username is already taken.']);
        $pdo->rollBack();
        exit();
    }

    // Check if email is taken
    $stmt = $pdo->prepare("SELECT id FROM users WHERE email = ?");
    $stmt->execute([$email]);
    if ($stmt->fetch()) {
        http_response_code(409);
        echo json_encode(['success' => false, 'message' => 'Email address is already registered.']);
        $pdo->rollBack();
        exit();
    }

    $hashedPassword = password_hash($password, PASSWORD_BCRYPT);
    $avatarUrl = "https://api.dicebear.com/7.x/adventurer/svg?seed=" . urlencode($username);

    // Insert user
    $insertUser = "INSERT INTO users (username, email, password, full_name, avatar_url, role, status) VALUES (?, ?, ?, ?, ?, 'delivery', 'active')";
    $userStmt = $pdo->prepare($insertUser);
    $userStmt->execute([$username, $email, $hashedPassword, $fullName ?: null, $avatarUrl]);
    
    $newUserId = $pdo->lastInsertId();

    // Insert delivery profile
    $insertProfile = "INSERT INTO delivery_profiles (user_id, phone_number, per_delivery_cost, pincode) VALUES (?, ?, ?, ?)";
    $profileStmt = $pdo->prepare($insertProfile);
    $profileStmt->execute([$newUserId, $phoneNumber ?: null, $perDeliveryCost, $pincode ?: null]);

    $pdo->commit();

    http_response_code(201);
    echo json_encode([
        'success' => true,
        'message' => 'Delivery agent created successfully.',
        'data' => [
            'id' => $newUserId,
            'username' => $username,
            'email' => $email,
            'full_name' => $fullName,
            'phone_number' => $phoneNumber,
            'per_delivery_cost' => $perDeliveryCost,
            'pincode' => $pincode
        ]
    ]);

} catch (PDOException $e) {
    if ($pdo->inTransaction()) {
        $pdo->rollBack();
    }
    http_response_code(500);
    echo json_encode([
        'success' => false,
        'message' => 'Failed to create delivery agent.',
        'error' => $e->getMessage()
    ]);
}
