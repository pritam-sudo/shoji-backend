<?php
// ==============================================================
// GET Endpoint: Fetch Saved Addresses for a Specific User
// ==============================================================

require_once __DIR__ . '/../../config/db.php';

if (!headers_sent()) {
    header('Content-Type: application/json; charset=utf-8');
}

// 1. Get user_id from query params
$userId = isset($_GET['user_id']) ? intval($_GET['user_id']) : 0;

if ($userId <= 0) {
    http_response_code(400);
    echo json_encode([
        'success' => false,
        'message' => 'Missing or invalid user_id parameter.'
    ]);
    exit;
}

try {
    // 2. Self-healing DB setup: create user_addresses table if missing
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

    // 3. Query user addresses
    $query = "SELECT id, type, icon, name, phone, details, city, state, zip, isDefault FROM user_addresses WHERE user_id = :user_id ORDER BY id DESC";
    $stmt = $pdo->prepare($query);
    $stmt->execute([':user_id' => $userId]);
    $addresses = $stmt->fetchAll(PDO::FETCH_ASSOC);

    // Convert SQL TINYINT/INT default flag to proper Boolean for frontend
    foreach ($addresses as &$addr) {
        $addr['id'] = strval($addr['id']); // Keep IDs as strings matching the client-side expectations
        $addr['isDefault'] = (bool)$addr['isDefault'];
    }

    echo json_encode([
        'success' => true,
        'count' => count($addresses),
        'data' => $addresses
    ]);
} catch (PDOException $e) {
    http_response_code(500);
    echo json_encode([
        'success' => false,
        'message' => 'Failed to retrieve addresses.',
        'error' => $e->getMessage()
    ]);
}
