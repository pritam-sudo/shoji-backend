<?php
// ==============================================================
// GET Endpoint: Fetch System Settings
// ==============================================================

require_once __DIR__ . '/../../config/db.php';

if (!headers_sent()) {
    header('Content-Type: application/json; charset=utf-8');
}

try {
    $stmt = $pdo->query("SELECT * FROM system_settings WHERE id = 1");
    $settings = $stmt->fetch(PDO::FETCH_ASSOC);

    if (!$settings) {
        // Fallback insertion in case row was deleted
        $pdo->query("INSERT INTO system_settings (id) VALUES (1)");
        $stmt = $pdo->query("SELECT * FROM system_settings WHERE id = 1");
        $settings = $stmt->fetch(PDO::FETCH_ASSOC);
    }

    // Format fields
    $settings['delivery_charges'] = floatval($settings['delivery_charges']);
    $settings['handling_fees'] = floatval($settings['handling_fees']);
    $settings['safe_delivery_fee'] = floatval($settings['safe_delivery_fee']);
    $settings['cod_fees'] = floatval($settings['cod_fees']);
    $settings['delivery_days'] = intval($settings['delivery_days']);

    echo json_encode([
        'success' => true,
        'data' => $settings
    ]);
} catch (PDOException $e) {
    http_response_code(500);
    echo json_encode([
        'success' => false,
        'message' => 'Failed to retrieve system settings.',
        'error' => $e->getMessage()
    ]);
}
