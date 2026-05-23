<?php
// ==============================================================
// GET Endpoint: Fetch Serviceable Pincodes
// ==============================================================

require_once __DIR__ . '/../../config/db.php';

if (!headers_sent()) {
    header('Content-Type: application/json; charset=utf-8');
}

try {
    $stmt = $pdo->prepare("SELECT * FROM serviceable_pincodes ORDER BY pincode ASC");
    $stmt->execute();
    $pincodes = $stmt->fetchAll(PDO::FETCH_ASSOC);

    foreach ($pincodes as &$p) {
        $p['id'] = intval($p['id']);
    }

    echo json_encode([
        'success' => true,
        'data' => $pincodes
    ]);
} catch (PDOException $e) {
    http_response_code(500);
    echo json_encode([
        'success' => false,
        'message' => 'Failed to retrieve serviceable pincodes.',
        'error' => $e->getMessage()
    ]);
}
