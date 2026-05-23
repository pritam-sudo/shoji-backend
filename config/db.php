<?php
// ==============================================================
// Database Connection Configuration (PDO-based)
// For Flipkart-like React Native Expo + PHP Backend
// ==============================================================

define('DB_HOST', 'sql113.infinityfree.com');
define('DB_USER', 'if0_41994306');
define('DB_PASS', 'tjNO1XY4I5qtVZ');

// Main Database Configurations
define('DB_NAME', 'if0_41994306_main');

// Products Database Configurations
define('DB_PRODUCTS_NAME', 'if0_41994306_products_db');
define('PRODUCTS_TABLE', '`if0_41994306_products_db`.`products`');

// Orders Database Configurations
define('DB_ORDERS_NAME', 'if0_41994306_orders_db');
define('ORDERS_TABLE', '`if0_41994306_orders_db`.`orders`');
define('ORDER_ITEMS_TABLE', '`if0_41994306_orders_db`.`order_items`');
define('CANCEL_REQUESTS_TABLE', '`if0_41994306_orders_db`.`cancel_requests`');

try {
    $pdo = new PDO(
        "mysql:host=" . DB_HOST . ";dbname=" . DB_NAME . ";charset=utf8mb4",
        DB_USER,
        DB_PASS,
        [
            PDO::ATTR_ERRMODE => PDO::ERRMODE_EXCEPTION,
            PDO::ATTR_DEFAULT_FETCH_MODE => PDO::FETCH_ASSOC,
            PDO::ATTR_EMULATE_PREPARES => false,
        ]
    );
} catch (PDOException $e) {
    // Return a structured JSON response instead of default HTML warnings
    header('Content-Type: application/json; charset=utf-8');
    http_response_code(500);
    echo json_encode([
        'success' => false,
        'message' => 'Database connection failed. Please ensure the MySQL server is running and the database exists.',
        'error' => $e->getMessage()
    ]);
    exit();
}