<?php
// ==============================================================
// POST Endpoint: Create Serviceable Pincode
// ==============================================================

require_once __DIR__ . '/../../config/db.php';

if (!headers_sent()) {
    header('Content-Type: application/json; charset=utf-8');
}

$input = getJsonInput();
if (empty($input)) {
    $input = $_POST;
}

$pincode = trim($input['pincode'] ?? '');
$areaName = trim($input['area_name'] ?? '');
$status = trim($input['status'] ?? 'active');

if (empty($pincode)) {
    http_response_code(400);
    echo json_encode([
        'success' => false,
        'message' => 'Pincode is required.'
    ]);
    exit();
}

if (!in_array($status, ['active', 'inactive'])) {
    $status = 'active';
}

try {
    // Check if duplicate
    $check = $pdo->prepare("SELECT id FROM serviceable_pincodes WHERE pincode = ?");
    $check->execute([$pincode]);
    if ($check->fetch()) {
        http_response_code(409);
        echo json_encode([
            'success' => false,
            'message' => 'Pincode is already registered.'
        ]);
        exit();
    }

    $stmt = $pdo->prepare("INSERT INTO serviceable_pincodes (pincode, area_name, status) VALUES (?, ?, ?)");
    $stmt->execute([$pincode, $areaName ?: null, $status]);

    echo json_encode([
        'success' => true,
        'message' => 'Pincode added successfully.'
    ]);
} catch (PDOException $e) {
    http_response_code(500);
    echo json_encode([
        'success' => false,
        'message' => 'Failed to add pincode.',
        'error' => $e->getMessage()
    ]);
}
