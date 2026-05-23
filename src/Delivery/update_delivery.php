<?php
// ==============================================================
// PUT Endpoint: Update Delivery Agent Details
// ==============================================================

require_once __DIR__ . '/../../config/db.php';

if (!headers_sent()) {
    header('Content-Type: application/json; charset=utf-8');
}

$input = getJsonInput();

$userId = isset($input['user_id']) ? intval($input['user_id']) : null;
$username = trim($input['username'] ?? '');
$email = trim($input['email'] ?? '');
$password = $input['password'] ?? '';
$fullName = trim($input['full_name'] ?? '');
$phoneNumber = trim($input['phone_number'] ?? '');
$perDeliveryCost = isset($input['per_delivery_cost']) ? floatval($input['per_delivery_cost']) : null;
$pincode = trim($input['pincode'] ?? '');
$status = trim($input['status'] ?? '');
$totalEarnings = isset($input['total_earnings']) ? floatval($input['total_earnings']) : null;
$pendingPayment = isset($input['pending_payment']) ? floatval($input['pending_payment']) : null;

if (empty($userId)) {
    http_response_code(400);
    echo json_encode([
        'success' => false,
        'message' => 'User ID is required.'
    ]);
    exit();
}

try {
    $pdo->beginTransaction();

    // 1. Update users table fields
    $userFields = [];
    $userParams = [];

    if (!empty($username)) {
        $check = $pdo->prepare("SELECT id FROM users WHERE username = ? AND id != ?");
        $check->execute([$username, $userId]);
        if ($check->fetch()) {
            http_response_code(409);
            echo json_encode(['success' => false, 'message' => 'Username is already taken.']);
            $pdo->rollBack();
            exit();
        }
        $userFields[] = "`username` = ?";
        $userParams[] = $username;
    }

    if (!empty($email)) {
        if (!filter_var($email, FILTER_VALIDATE_EMAIL)) {
            http_response_code(400);
            echo json_encode(['success' => false, 'message' => 'Invalid email format.']);
            $pdo->rollBack();
            exit();
        }
        $check = $pdo->prepare("SELECT id FROM users WHERE email = ? AND id != ?");
        $check->execute([$email, $userId]);
        if ($check->fetch()) {
            http_response_code(409);
            echo json_encode(['success' => false, 'message' => 'Email address is already registered.']);
            $pdo->rollBack();
            exit();
        }
        $userFields[] = "`email` = ?";
        $userParams[] = $email;
    }

    if (!empty($password)) {
        if (strlen($password) < 6) {
            http_response_code(400);
            echo json_encode(['success' => false, 'message' => 'Password must be at least 6 characters.']);
            $pdo->rollBack();
            exit();
        }
        $userFields[] = "`password` = ?";
        $userParams[] = password_hash($password, PASSWORD_BCRYPT);
    }

    if ($fullName !== '') {
        $userFields[] = "`full_name` = ?";
        $userParams[] = $fullName;
    }

    if (!empty($status)) {
        $userFields[] = "`status` = ?";
        $userParams[] = $status;
    }

    if (!empty($userFields)) {
        $userParams[] = $userId;
        $userQuery = "UPDATE users SET " . implode(", ", $userFields) . " WHERE id = ?";
        $stmt = $pdo->prepare($userQuery);
        $stmt->execute($userParams);
    }

    // 2. Update/Insert delivery_profiles table fields
    // First, check if a profile exists
    $checkProfile = $pdo->prepare("SELECT id FROM delivery_profiles WHERE user_id = ?");
    $checkProfile->execute([$userId]);
    if (!$checkProfile->fetch()) {
        // Create profile if it didn't exist
        $ins = $pdo->prepare("INSERT INTO delivery_profiles (user_id, phone_number, per_delivery_cost, pincode, total_earnings, pending_payment) VALUES (?, ?, ?, ?, ?, ?)");
        $ins->execute([
            $userId, 
            $phoneNumber ?: null, 
            $perDeliveryCost !== null ? $perDeliveryCost : 0.00,
            $pincode ?: null,
            $totalEarnings !== null ? $totalEarnings : 0.00,
            $pendingPayment !== null ? $pendingPayment : 0.00
        ]);
    } else {
        $profileFields = [];
        $profileParams = [];

        if ($phoneNumber !== '') {
            $profileFields[] = "`phone_number` = ?";
            $profileParams[] = $phoneNumber;
        }
        if ($perDeliveryCost !== null) {
            $profileFields[] = "`per_delivery_cost` = ?";
            $profileParams[] = $perDeliveryCost;
        }
        if ($pincode !== '') {
            $profileFields[] = "`pincode` = ?";
            $profileParams[] = $pincode;
        }
        if ($totalEarnings !== null) {
            $profileFields[] = "`total_earnings` = ?";
            $profileParams[] = $totalEarnings;
        }
        if ($pendingPayment !== null) {
            $profileFields[] = "`pending_payment` = ?";
            $profileParams[] = $pendingPayment;
        }

        if (!empty($profileFields)) {
            $profileParams[] = $userId;
            $profileQuery = "UPDATE delivery_profiles SET " . implode(", ", $profileFields) . " WHERE user_id = ?";
            $stmt = $pdo->prepare($profileQuery);
            $stmt->execute($profileParams);
        }
    }

    $pdo->commit();

    echo json_encode([
        'success' => true,
        'message' => 'Delivery agent credentials and profile updated successfully.'
    ]);

} catch (PDOException $e) {
    if ($pdo->inTransaction()) {
        $pdo->rollBack();
    }
    http_response_code(500);
    echo json_encode([
        'success' => false,
        'message' => 'Failed to update delivery agent.',
        'error' => $e->getMessage()
    ]);
}
