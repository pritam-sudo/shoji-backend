<?php
// ==============================================================
// PUT Endpoint: Update Product with Image Uploads (update_product.php)
// ==============================================================

require_once __DIR__ . '/../../config/db.php';

// Helper to save base64 image and return public URL (similar to create)
function saveBase64ImageUpdate($base64Str) {
    if (empty($base64Str)) return null;
    
    // Check if it is a base64 string
    if (preg_match('/^data:image\/(\w+);base64,/', $base64Str, $type)) {
        $data = substr($base64Str, strpos($base64Str, ',') + 1);
        $type = strtolower($type[1]);
        
        if (!in_array($type, ['jpg', 'jpeg', 'gif', 'png', 'webp'])) {
            return null;
        }
        
        $data = base64_decode($data);
        if ($data === false) {
            return null;
        }
    } else {
        return $base64Str; // Already URL
    }
    
    $uploadDir = __DIR__ . '/../../uploads/';
    if (!file_exists($uploadDir)) {
        mkdir($uploadDir, 0777, true);
    }
    
    $fileName = uniqid() . '.' . $type;
    $filePath = $uploadDir . $fileName;
    
    if (file_put_contents($filePath, $data)) {
        return '/app/backend-api/uploads/' . $fileName;
    }
    
    return null;
}

try {
    $input = getJsonInput();
    
    $id = isset($input['id']) ? intval($input['id']) : 0;
    $name = isset($input['name']) ? trim($input['name']) : '';
    $sku = isset($input['sku']) && trim($input['sku']) !== '' ? trim($input['sku']) : null;
    $description = isset($input['description']) ? trim($input['description']) : '';
    $affiliate_link = isset($input['affiliate_link']) && trim($input['affiliate_link']) !== '' ? trim($input['affiliate_link']) : null;
    $price = isset($input['price']) ? floatval($input['price']) : 0.00;
    $old_price = isset($input['old_price']) && $input['old_price'] !== '' ? floatval($input['old_price']) : null;
    $category_id = isset($input['category_id']) ? intval($input['category_id']) : 0;
    $stock_quantity = isset($input['stock_quantity']) ? intval($input['stock_quantity']) : 10;
    $sizes = isset($input['sizes']) && trim($input['sizes']) !== '' ? trim($input['sizes']) : null;
    $variants = isset($input['variants']) && trim($input['variants']) !== '' ? trim($input['variants']) : null;
    
    if (empty($id) || empty($name) || empty($category_id) || $price <= 0) {
        http_response_code(400);
        echo json_encode([
            'success' => false,
            'message' => 'Mandatory fields: id, name, category_id, and price are required.'
        ]);
        exit();
    }
    
    // Check if product exists
    $check = $pdo->prepare("SELECT * FROM " . PRODUCTS_TABLE . " WHERE id = ?");
    $check->execute([$id]);
    $existing = $check->fetch(PDO::FETCH_ASSOC);
    
    if (!$existing) {
        http_response_code(404);
        echo json_encode(['success' => false, 'message' => 'Product not found.']);
        exit();
    }
    
    // Handle main image
    $image_url = $existing['image_url'];
    if (isset($input['image_url']) && !empty($input['image_url'])) {
        $saved = saveBase64ImageUpdate($input['image_url']);
        if ($saved) $image_url = $saved;
    }
    
    // Handle gallery images
    $gallery_1 = isset($input['gallery_image_url_1']) ? saveBase64ImageUpdate($input['gallery_image_url_1']) : $existing['gallery_image_url_1'];
    $gallery_2 = isset($input['gallery_image_url_2']) ? saveBase64ImageUpdate($input['gallery_image_url_2']) : $existing['gallery_image_url_2'];
    $gallery_3 = isset($input['gallery_image_url_3']) ? saveBase64ImageUpdate($input['gallery_image_url_3']) : $existing['gallery_image_url_3'];
    $gallery_4 = isset($input['gallery_image_url_4']) ? saveBase64ImageUpdate($input['gallery_image_url_4']) : $existing['gallery_image_url_4'];
    $gallery_5 = isset($input['gallery_image_url_5']) ? saveBase64ImageUpdate($input['gallery_image_url_5']) : $existing['gallery_image_url_5'];
    
    $query = "UPDATE " . PRODUCTS_TABLE . " SET 
                name = ?, description = ?, sku = ?, affiliate_link = ?, price = ?, old_price = ?, category_id = ?, 
                stock_quantity = ?, sizes = ?, variants = ?, image_url = ?, gallery_image_url_1 = ?, gallery_image_url_2 = ?, 
                gallery_image_url_3 = ?, gallery_image_url_4 = ?, gallery_image_url_5 = ?
              WHERE id = ?";
              
    $stmt = $pdo->prepare($query);
    $stmt->execute([
        $name, $description, $sku, $affiliate_link, $price, $old_price, $category_id, 
        $stock_quantity, $sizes, $variants, $image_url, $gallery_1, $gallery_2, $gallery_3, $gallery_4, $gallery_5, $id
    ]);
    
    echo json_encode([
        'success' => true,
        'message' => 'Product updated successfully.',
        'image_url' => $image_url
    ]);
    
} catch (PDOException $e) {
    http_response_code(500);
    echo json_encode([
        'success' => false,
        'message' => 'Database error occurred while updating the product.',
        'error' => $e->getMessage()
    ]);
}
