<?php
// ==============================================================
// POST Endpoint: Save New Address for User
// ==============================================================

require_once __DIR__ . '/../../config/db.php';

if (!headers_sent()) {
    header('Content-Type: application/json; charset=utf-8');
}

$data = getJsonInput();

$userId = isset($data['user_id']) ? intval($data['user_id']) : 0;
$type = isset($data['type']) ? trim($data['type']) : 'Home';
$icon = isset($data['icon']) ? trim($data['icon']) : 'home-outline';
$name = isset($data['name']) ? trim($data['name']) : '';
$phone = isset($data['phone']) ? trim($data['phone']) : '';
$details = isset($data['details']) ? trim($data['details']) : '';
$city = isset($data['city']) ? trim($data['city']) : '';
$state = isset($data['state']) ? trim($data['state']) : '';
$zip = isset($data['zip']) ? trim($data['zip']) : '';
$isDefault = isset($data['isDefault']) ? (bool)$data['isDefault'] : false;

if ($userId <= 0 || empty($name) || empty($phone) || empty($details) || empty($city) || empty($state) || empty($zip)) {
    http_response_code(400);
    echo json_encode([
        'success' => false,
        'message' => 'All shipping details are required.'
    ]);
    exit;
}

try {
    // 1. Self-healing DB setup: create user_addresses table if missing
    $createTableQuery = "
        CREATE TABLE IF NOT EXISTS `user_addresses` (
          `id` INT AUTO_INCREMENT PRIMARY KEY,
          `user_id` INT NOT NULL,
          `type` VARCHAR(50) NOT NULL,
          `icon` VARCHAR(50) NOT NULL,
          `name` VARCHAR(150) NOT NULL,
          `phone` VARCHAR(50) NOT NULL,
          `details` TEXT NOT NULL,
          `city` VARCHAR(100) NOT NULL,
          `state` VARCHAR(100) NOT NULL,
          `zip` VARCHAR(20) NOT NULL,
          `isDefault` TINYINT(1) DEFAULT 0,
          `created_at` TIMESTAMP DEFAULT CURRENT_TIMESTAMP,
          `updated_at` TIMESTAMP DEFAULT CURRENT_TIMESTAMP ON UPDATE CURRENT_TIMESTAMP,
          INDEX `idx_address_user` (`user_id`)
        ) ENGINE=InnoDB DEFAULT CHARSET=utf8mb4 COLLATE=utf8mb4_unicode_ci;
    ";
    $pdo->exec($createTableQuery);

    // 2. Check if this is the user's first address. If so, make it the default!
    $countQuery = "SELECT COUNT(*) as total FROM user_addresses WHERE user_id = :user_id";
    $countStmt = $pdo->prepare($countQuery);
    $countStmt->execute([':user_id' => $userId]);
    $totalCount = intval($countStmt->fetch(PDO::FETCH_ASSOC)['total']);

    if ($totalCount === 0) {
        $isDefault = true;
    }

    // 3. If this address is set as default, reset all other addresses for this user
    if ($isDefault) {
        $resetQuery = "UPDATE user_addresses SET isDefault = 0 WHERE user_id = :user_id";
        $resetStmt = $pdo->prepare($resetQuery);
        $resetStmt->execute([':user_id' => $userId]);
    }

    // 4. Insert address
    $insertQuery = "
        INSERT INTO user_addresses (user_id, type, icon, name, phone, details, city, state, zip, isDefault)
        VALUES (:user_id, :type, :icon, :name, :phone, :details, :city, :state, :zip, :isDefault)
    ";
    $insertStmt = $pdo->prepare($insertQuery);
    $insertStmt->execute([
        ':user_id' => $userId,
        ':type' => $type,
        ':icon' => $icon,
        ':name' => $name,
        ':phone' => $phone,
        ':details' => $details,
        ':city' => $city,
        ':state' => $state,
        ':zip' => $zip,
        ':isDefault' => $isDefault ? 1 : 0
    ]);

    $newId = strval($pdo->lastInsertId());

    echo json_encode([
        'success' => true,
        'message' => 'Shipping address successfully saved.',
        'data' => [
            'id' => $newId,
            'type' => $type,
            'icon' => $icon,
            'name' => $name,
            'phone' => $phone,
            'details' => $details,
            'city' => $city,
            'state' => $state,
            'zip' => $zip,
            'isDefault' => $isDefault
        ]
    ]);
} catch (PDOException $e) {
    http_response_code(500);
    echo json_encode([
        'success' => false,
        'message' => 'Failed to save address.',
        'error' => $e->getMessage()
    ]);
}
