<?php
// ==============================================================
// POST Endpoint: Create Product Category (create_category.php)
// ==============================================================

require_once __DIR__ . '/../../config/db.php';

try {
    $input = getJsonInput();
    
    $name = isset($input['name']) ? trim($input['name']) : '';
    $icon = isset($input['icon']) ? trim($input['icon']) : 'grid-outline';
    $color = isset($input['color']) ? trim($input['color']) : '#3B82F6';
    
    if (empty($name)) {
        http_response_code(400);
        echo json_encode([
            'success' => false,
            'message' => 'Missing body parameter: name is mandatory.'
        ]);
        exit();
    }
    
    // Generate simple unique slug
    $slug = strtolower(trim(preg_replace('/[^A-Za-z0-9-]+/', '-', $name)));
    
    // Insert category
    $query = "INSERT INTO categories (name, slug, icon, color) VALUES (?, ?, ?, ?)";
    $stmt = $pdo->prepare($query);
    $stmt->execute([$name, $slug, $icon, $color]);
    
    $newId = $pdo->lastInsertId();
    
    echo json_encode([
        'success' => true,
        'message' => 'Category registered successfully.',
        'category_id' => intval($newId)
    ]);
    
} catch (PDOException $e) {
    // Unique key violations
    if ($e->getCode() == 23000) {
        http_response_code(400);
        echo json_encode([
            'success' => false,
            'message' => 'Category name already exists in the system.'
        ]);
    } else {
        http_response_code(500);
        echo json_encode([
            'success' => false,
            'message' => 'Database error occurred.',
            'error' => $e->getMessage()
        ]);
    }
}
