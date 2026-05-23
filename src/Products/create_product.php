<?php
// ==============================================================
// POST Endpoint: Create Product with Image Uploads (create_product.php)
// ==============================================================

require_once __DIR__ . '/../../config/db.php';

// Helper to save base64 image and return public URL
function saveBase64Image($base64Str) {
    if (empty($base64Str)) return null;
    
    // Check if it is a base64 string
    if (preg_match('/^data:image\/(\w+);base64,/', $base64Str, $type)) {
        $data = substr($base64Str, strpos($base64Str, ',') + 1);
        $type = strtolower($type[1]); // jpg, png, gif, etc.
        
        if (!in_array($type, ['jpg', 'jpeg', 'gif', 'png', 'webp'])) {
            return null; // Invalid extension
        }
        
        $data = base64_decode($data);
        if ($data === false) {
            return null;
        }
    } else {
        // Not a base64 image, assume it's already a URL
        return $base64Str;
    }
    
    $uploadDir = __DIR__ . '/../../uploads/';
    if (!file_exists($uploadDir)) {
        mkdir($uploadDir, 0777, true);
    }
    
    $fileName = uniqid() . '.' . $type;
    $filePath = $uploadDir . $fileName;
    
    if (file_put_contents($filePath, $data)) {
        // Return public relative path or localhost URL
        return '/app/backend-api/uploads/' . $fileName;
    }
    
    return null;
}

try {
    $input = getJsonInput();
    
    $name = isset($input['name']) ? trim($input['name']) : '';
    $sku = isset($input['sku']) && trim($input['sku']) !== '' ? trim($input['sku']) : null;
    $description = isset($input['description']) ? trim($input['description']) : '';
    $affiliate_link = isset($input['affiliate_link']) && trim($input['affiliate_link']) !== '' ? trim($input['affiliate_link']) : null;
    $price = isset($input['price']) ? floatval($input['price']) : 0.00;
    $old_price = isset($input['old_price']) && $input['old_price'] !== '' ? floatval($input['old_price']) : null;
    $category_id = isset($input['category_id']) ? intval($input['category_id']) : 0;
    $vendor_id = isset($input['vendor_id']) ? intval($input['vendor_id']) : 1; // default fallback system admin
    $stock_quantity = isset($input['stock_quantity']) ? intval($input['stock_quantity']) : 10;
    $sizes = isset($input['sizes']) && trim($input['sizes']) !== '' ? trim($input['sizes']) : null;
    $variants = isset($input['variants']) && trim($input['variants']) !== '' ? trim($input['variants']) : null;
    
    // Main image
    $main_image_input = isset($input['image_url']) ? trim($input['image_url']) : '';
    $image_url = saveBase64Image($main_image_input) ?: 'https://images.unsplash.com/photo-1542282088-fe8426682b8f?w=400';
    
    // 5 gallery images
    $gallery_1 = saveBase64Image(isset($input['gallery_image_url_1']) ? trim($input['gallery_image_url_1']) : null);
    $gallery_2 = saveBase64Image(isset($input['gallery_image_url_2']) ? trim($input['gallery_image_url_2']) : null);
    $gallery_3 = saveBase64Image(isset($input['gallery_image_url_3']) ? trim($input['gallery_image_url_3']) : null);
    $gallery_4 = saveBase64Image(isset($input['gallery_image_url_4']) ? trim($input['gallery_image_url_4']) : null);
    $gallery_5 = saveBase64Image(isset($input['gallery_image_url_5']) ? trim($input['gallery_image_url_5']) : null);
    
    if (empty($name) || empty($category_id) || $price <= 0) {
        http_response_code(400);
        echo json_encode([
            'success' => false,
            'message' => 'Mandatory fields: name, category_id, and valid price are required.'
        ]);
        exit();
    }
    
    // Generate simple slug
    $slug = strtolower(trim(preg_replace('/[^A-Za-z0-9-]+/', '-', $name)));
    
    // Make unique slug by appending random digits if needed
    $slug_check = $pdo->prepare("SELECT id FROM " . PRODUCTS_TABLE . " WHERE slug = ?");
    $slug_check->execute([$slug]);
    if ($slug_check->rowCount() > 0) {
        $slug = $slug . '-' . rand(100, 999);
    }
    
    $query = "INSERT INTO " . PRODUCTS_TABLE . " (
                name, slug, sku, description, affiliate_link, price, old_price, category_id, vendor_id, 
                stock_quantity, sizes, variants, image_url, gallery_image_url_1, gallery_image_url_2, 
                gallery_image_url_3, gallery_image_url_4, gallery_image_url_5, status
              ) VALUES (?, ?, ?, ?, ?, ?, ?, ?, ?, ?, ?, ?, ?, ?, ?, ?, ?, ?, 'active')";
              
    $stmt = $pdo->prepare($query);
    $stmt->execute([
        $name, $slug, $sku, $description, $affiliate_link, $price, $old_price, $category_id, $vendor_id, 
        $stock_quantity, $sizes, $variants, $image_url, $gallery_1, $gallery_2, $gallery_3, $gallery_4, $gallery_5
    ]);
    
    $newId = $pdo->lastInsertId();
    
    echo json_encode([
        'success' => true,
        'message' => 'Product catalog item created successfully.',
        'product_id' => intval($newId),
        'image_url' => $image_url
    ]);
    
} catch (PDOException $e) {
    http_response_code(500);
    echo json_encode([
        'success' => false,
        'message' => 'Database error occurred while adding the product.',
        'error' => $e->getMessage()
    ]);
}
