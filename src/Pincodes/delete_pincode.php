<?php
// ==============================================================
// DELETE Endpoint: Remove Serviceable Pincode
// ==============================================================

require_once __DIR__ . '/../../config/db.php';

if (!headers_sent()) {
    header('Content-Type: application/json; charset=utf-8');
}

$id = isset($_GET['id']) ? intval($_GET['id']) : null;

if (empty($id)) {
    http_response_code(400);
    echo json_encode([
        'success' => false,
        'message' => 'Pincode ID (id) is required.'
    ]);
    exit();
}

try {
    $stmt = $pdo->prepare("DELETE FROM serviceable_pincodes WHERE id = ?");
    $stmt->execute([$id]);

    echo json_encode([
        'success' => true,
        'message' => 'Serviceable pincode removed successfully.'
    ]);
} catch (PDOException $e) {
    http_response_code(500);
    echo json_encode([
        'success' => false,
        'message' => 'Failed to delete serviceable pincode.',
        'error' => $e->getMessage()
    ]);
}
