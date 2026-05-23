<?php
// ==============================================================
// PUT Endpoint: Update Serviceable Pincode
// ==============================================================

require_once __DIR__ . '/../../config/db.php';

if (!headers_sent()) {
    header('Content-Type: application/json; charset=utf-8');
}

$input = getJsonInput();

$id = isset($input['id']) ? intval($input['id']) : null;
$pincode = trim($input['pincode'] ?? '');
$areaName = trim($input['area_name'] ?? '');
$status = trim($input['status'] ?? '');

if (empty($id)) {
    http_response_code(400);
    echo json_encode([
        'success' => false,
        'message' => 'Pincode ID is required.'
    ]);
    exit();
}

try {
    $fields = [];
    $params = [];

    if (!empty($pincode)) {
        // Check uniqueness
        $check = $pdo->prepare("SELECT id FROM serviceable_pincodes WHERE pincode = ? AND id != ?");
        $check->execute([$pincode, $id]);
        if ($check->fetch()) {
            http_response_code(409);
            echo json_encode(['success' => false, 'message' => 'Pincode is already in use.']);
            exit();
        }
        $fields[] = "`pincode` = ?";
        $params[] = $pincode;
    }

    if ($areaName !== '') {
        $fields[] = "`area_name` = ?";
        $params[] = $areaName;
    }

    if (!empty($status)) {
        if (!in_array($status, ['active', 'inactive'])) {
            $status = 'active';
        }
        $fields[] = "`status` = ?";
        $params[] = $status;
    }

    if (!empty($fields)) {
        $params[] = $id;
        $stmt = $pdo->prepare("UPDATE serviceable_pincodes SET " . implode(", ", $fields) . " WHERE id = ?");
        $stmt->execute($params);
    }

    echo json_encode([
        'success' => true,
        'message' => 'Pincode details updated successfully.'
    ]);
} catch (PDOException $e) {
    http_response_code(500);
    echo json_encode([
        'success' => false,
        'message' => 'Failed to update pincode.',
        'error' => $e->getMessage()
    ]);
}
