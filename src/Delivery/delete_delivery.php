<?php
// ==============================================================
// DELETE Endpoint: Remove Delivery Agent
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
        'message' => 'Delivery agent ID (id) parameter is required.'
    ]);
    exit();
}

try {
    $stmt = $pdo->prepare("DELETE FROM users WHERE id = ? AND role = 'delivery'");
    $stmt->execute([$id]);

    echo json_encode([
        'success' => true,
        'message' => 'Delivery agent deleted successfully.'
    ]);
} catch (PDOException $e) {
    http_response_code(500);
    echo json_encode([
        'success' => false,
        'message' => 'Failed to delete delivery agent.',
        'error' => $e->getMessage()
    ]);
}
