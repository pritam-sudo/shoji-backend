<?php
// ==============================================================
// POST Endpoint: Create Product Request
// ==============================================================

require_once __DIR__ . '/../../config/db.php';

$input = getJsonInput();

$user_id = isset($input['user_id']) ? intval($input['user_id']) : null;
$product_link = isset($input['product_link']) ? trim($input['product_link']) : null;
$whatsapp_number = isset($input['whatsapp_number']) ? trim($input['whatsapp_number']) : '';
$image_base64 = isset($input['image_base64']) ? trim($input['image_base64']) : null;

if (empty($whatsapp_number)) {
    http_response_code(400);
    echo json_encode([
        'success' => false,
        'message' => 'WhatsApp number is required to receive product updates.'
    ]);
    exit();
}

$image_url = null;

// Handle base64 screenshot upload if provided
if (!empty($image_base64)) {
    try {
        // Clean up base64 prefix if exists (e.g. data:image/png;base64,)
        if (preg_match('/^data:image\/(\w+);base64,/', $image_base64, $type)) {
            $image_base64 = substr($image_base64, strpos($image_base64, ',') + 1);
            $ext = strtolower($type[1]); // png, jpeg, etc.
        } else {
            $ext = 'png';
        }

        $imageData = base64_decode($image_base64);
        if ($imageData === false) {
            throw new Exception('Invalid base64 encoding.');
        }

        // Ensure upload directory exists inside backend-api
        $uploadDir = __DIR__ . '/../../uploads';
        if (!file_exists($uploadDir)) {
            mkdir($uploadDir, 0777, true);
        }

        $fileName = 'req_' . uniqid() . '.' . $ext;
        $filePath = $uploadDir . '/' . $fileName;

        if (file_put_contents($filePath, $imageData)) {
            // Determine host dynamically for localhost / LAN IP
            $protocol = isset($_SERVER['HTTPS']) && $_SERVER['HTTPS'] === 'on' ? 'https' : 'http';
            $host = $_SERVER['HTTP_HOST'];
            $image_url = $protocol . '://' . $host . '/app/backend-api/uploads/' . $fileName;
        }
    } catch (Exception $e) {
        // Log error and fall back
        $image_url = null;
    }
}

try {
    $query = "INSERT INTO product_requests (user_id, product_link, image_url, whatsapp_number, status) 
              VALUES (?, ?, ?, ?, 'pending')";
    $stmt = $pdo->prepare($query);
    $stmt->execute([$user_id, $product_link, $image_url, $whatsapp_number]);
    $requestId = $pdo->lastInsertId();

    echo json_encode([
        'success' => true,
        'message' => 'Product request submitted successfully!',
        'data' => [
            'request_id' => intval($requestId),
            'whatsapp_number' => $whatsapp_number,
            'image_url' => $image_url,
            'status' => 'pending'
        ]
    ]);

} catch (PDOException $e) {
    http_response_code(500);
    echo json_encode([
        'success' => false,
        'message' => 'An error occurred while saving your product request.',
        'error' => $e->getMessage()
    ]);
}
