<?php
// ==============================================================
// PHP API Front Controller & Router (index.php)
// ==============================================================

// --------------------------------------------------------------
// Global CORS (Cross-Origin Resource Sharing) Handlers
// --------------------------------------------------------------
// Allowing Cross-Origin requests is mandatory for local mobile development (Expo CLI)
if (isset($_SERVER['HTTP_ORIGIN'])) {
    header("Access-Control-Allow-Origin: {$_SERVER['HTTP_ORIGIN']}");
    header('Access-Control-Allow-Credentials: true');
    header('Access-Control-Max-Age: 86400');    // Cache pre-flight response for 1 day
}

// Respond to OPTIONS pre-flight requests immediately
if ($_SERVER['REQUEST_METHOD'] == 'OPTIONS') {
    if (isset($_SERVER['HTTP_ACCESS_CONTROL_REQUEST_METHOD'])) {
        header("Access-Control-Allow-Methods: GET, POST, OPTIONS, PUT, DELETE");
    }
    if (isset($_SERVER['HTTP_ACCESS_CONTROL_REQUEST_HEADERS'])) {
        header("Access-Control-Allow-Headers: {$_SERVER['HTTP_ACCESS_CONTROL_REQUEST_HEADERS']}");
    }
    exit(0);
}

// Enforce modern application/json content type globally
header('Content-Type: application/json; charset=utf-8');

// --------------------------------------------------------------
// Parse Request Route
// --------------------------------------------------------------
// Check if route is passed as a query parameter (fallback for servers without URL rewrite)
if (isset($_GET['route'])) {
    $route = trim($_GET['route'], '/');
} else {
    $requestUri = parse_url($_SERVER['REQUEST_URI'], PHP_URL_PATH);
    $scriptName = dirname($_SERVER['SCRIPT_NAME']);
    $route = str_replace($scriptName, '', $requestUri);
    $route = trim($route, '/');
}

// --------------------------------------------------------------
// Parse Incoming JSON Body
// --------------------------------------------------------------
$inputData = [];
$rawBody = file_get_contents('php://input');
if (!empty($rawBody)) {
    $inputData = json_decode($rawBody, true) ?: [];
}

// Make the parsed JSON globally accessible via helper variable
$GLOBALS['JSON_BODY'] = $inputData;

// Helper to retrieve JSON post data safely
function getJsonInput() {
    return $GLOBALS['JSON_BODY'] ?? [];
}

// --------------------------------------------------------------
// Endpoint Routing & Matching
// --------------------------------------------------------------
switch ($route) {
    case 'api/users':
        if ($_SERVER['REQUEST_METHOD'] === 'GET') {
            require_once __DIR__ . '/src/Users/get_users.php';
        } elseif ($_SERVER['REQUEST_METHOD'] === 'POST') {
            require_once __DIR__ . '/src/Users/create_user.php';
        } elseif ($_SERVER['REQUEST_METHOD'] === 'PUT') {
            require_once __DIR__ . '/src/Users/update_user_status.php';
        } elseif ($_SERVER['REQUEST_METHOD'] === 'DELETE') {
            require_once __DIR__ . '/src/Users/delete_user.php';
        } else {
            http_response_code(405);
            echo json_encode(['success' => false, 'message' => 'Method Not Allowed']);
        }
        break;

    case 'api/users/change-password':
        if ($_SERVER['REQUEST_METHOD'] === 'POST') {
            require_once __DIR__ . '/src/Users/change_password.php';
        } else {
            http_response_code(405);
            echo json_encode(['success' => false, 'message' => 'Method Not Allowed']);
        }
        break;

    case 'api/auth/login':
        if ($_SERVER['REQUEST_METHOD'] === 'POST') {
            require_once __DIR__ . '/src/Auth/login.php';
        } else {
            http_response_code(405);
            echo json_encode(['success' => false, 'message' => 'Method Not Allowed']);
        }
        break;

    case 'api/auth/signup':
        if ($_SERVER['REQUEST_METHOD'] === 'POST') {
            require_once __DIR__ . '/src/Auth/signup.php';
        } else {
            http_response_code(405);
            echo json_encode(['success' => false, 'message' => 'Method Not Allowed']);
        }
        break;

    case 'api/products':
        if ($_SERVER['REQUEST_METHOD'] === 'GET') {
            require_once __DIR__ . '/src/Products/get_products.php';
        } elseif ($_SERVER['REQUEST_METHOD'] === 'POST') {
            require_once __DIR__ . '/src/Products/create_product.php';
        } elseif ($_SERVER['REQUEST_METHOD'] === 'PUT') {
            require_once __DIR__ . '/src/Products/update_product.php';
        } elseif ($_SERVER['REQUEST_METHOD'] === 'DELETE') {
            require_once __DIR__ . '/src/Products/delete_product.php';
        } else {
            http_response_code(405);
            echo json_encode(['success' => false, 'message' => 'Method Not Allowed']);
        }
        break;

    case 'api/products/export':
        if ($_SERVER['REQUEST_METHOD'] === 'GET') {
            require_once __DIR__ . '/src/Products/export_products.php';
        } else {
            http_response_code(405);
            echo json_encode(['success' => false, 'message' => 'Method Not Allowed']);
        }
        break;

    case 'api/products/check-sku':
        if ($_SERVER['REQUEST_METHOD'] === 'GET') {
            require_once __DIR__ . '/src/Products/check_sku.php';
        } else {
            http_response_code(405);
            echo json_encode(['success' => false, 'message' => 'Method Not Allowed']);
        }
        break;

    case 'api/products/reviews':
        if ($_SERVER['REQUEST_METHOD'] === 'GET') {
            require_once __DIR__ . '/src/Products/get_reviews.php';
        } elseif ($_SERVER['REQUEST_METHOD'] === 'POST') {
            require_once __DIR__ . '/src/Products/add_review.php';
        } elseif ($_SERVER['REQUEST_METHOD'] === 'DELETE') {
            require_once __DIR__ . '/src/Products/delete_review.php';
        } else {
            http_response_code(405);
            echo json_encode(['success' => false, 'message' => 'Method Not Allowed']);
        }
        break;

    case 'api/categories':
        if ($_SERVER['REQUEST_METHOD'] === 'GET') {
            require_once __DIR__ . '/src/Categories/get_categories.php';
        } elseif ($_SERVER['REQUEST_METHOD'] === 'POST') {
            require_once __DIR__ . '/src/Categories/create_category.php';
        } elseif ($_SERVER['REQUEST_METHOD'] === 'DELETE') {
            require_once __DIR__ . '/src/Categories/delete_category.php';
        } else {
            http_response_code(405);
            echo json_encode(['success' => false, 'message' => 'Method Not Allowed']);
        }
        break;

    case 'api/orders':
        if ($_SERVER['REQUEST_METHOD'] === 'POST') {
            require_once __DIR__ . '/src/Orders/create_order.php';
        } elseif ($_SERVER['REQUEST_METHOD'] === 'GET') {
            require_once __DIR__ . '/src/Orders/get_orders.php';
        } elseif ($_SERVER['REQUEST_METHOD'] === 'PUT') {
            require_once __DIR__ . '/src/Orders/update_order_status.php';
        } else {
            http_response_code(405);
            echo json_encode(['success' => false, 'message' => 'Method Not Allowed']);
        }
        break;

    case 'api/orders/cancel-requests':
        if ($_SERVER['REQUEST_METHOD'] === 'POST') {
            require_once __DIR__ . '/src/Orders/create_cancel_request.php';
        } elseif ($_SERVER['REQUEST_METHOD'] === 'GET') {
            require_once __DIR__ . '/src/Orders/get_cancel_requests.php';
        } elseif ($_SERVER['REQUEST_METHOD'] === 'PUT') {
            require_once __DIR__ . '/src/Orders/update_cancel_request.php';
        } else {
            http_response_code(405);
            echo json_encode(['success' => false, 'message' => 'Method Not Allowed']);
        }
        break;

    case 'api/requests':
        if ($_SERVER['REQUEST_METHOD'] === 'GET') {
            require_once __DIR__ . '/src/Requests/get_requests.php';
        } elseif ($_SERVER['REQUEST_METHOD'] === 'POST') {
            require_once __DIR__ . '/src/Requests/create_request.php';
        } elseif ($_SERVER['REQUEST_METHOD'] === 'PUT') {
            require_once __DIR__ . '/src/Requests/update_request_status.php';
        } else {
            http_response_code(405);
            echo json_encode(['success' => false, 'message' => 'Method Not Allowed']);
        }
        break;

    case 'api/addresses':
        if ($_SERVER['REQUEST_METHOD'] === 'GET') {
            require_once __DIR__ . '/src/Addresses/get_addresses.php';
        } elseif ($_SERVER['REQUEST_METHOD'] === 'POST') {
            require_once __DIR__ . '/src/Addresses/create_address.php';
        } elseif ($_SERVER['REQUEST_METHOD'] === 'DELETE') {
            require_once __DIR__ . '/src/Addresses/delete_address.php';
        } elseif ($_SERVER['REQUEST_METHOD'] === 'PUT') {
            require_once __DIR__ . '/src/Addresses/set_default_address.php';
        } else {
            http_response_code(405);
            echo json_encode(['success' => false, 'message' => 'Method Not Allowed']);
        }
        break;

    case 'api/delivery':
        if ($_SERVER['REQUEST_METHOD'] === 'GET') {
            require_once __DIR__ . '/src/Delivery/get_delivery.php';
        } elseif ($_SERVER['REQUEST_METHOD'] === 'POST') {
            require_once __DIR__ . '/src/Delivery/create_delivery.php';
        } elseif ($_SERVER['REQUEST_METHOD'] === 'PUT') {
            require_once __DIR__ . '/src/Delivery/update_delivery.php';
        } elseif ($_SERVER['REQUEST_METHOD'] === 'DELETE') {
            require_once __DIR__ . '/src/Delivery/delete_delivery.php';
        } else {
            http_response_code(405);
            echo json_encode(['success' => false, 'message' => 'Method Not Allowed']);
        }
        break;

    case 'api/delivery/detail':
        if ($_SERVER['REQUEST_METHOD'] === 'GET') {
            require_once __DIR__ . '/src/Delivery/get_delivery_detail.php';
        } else {
            http_response_code(405);
            echo json_encode(['success' => false, 'message' => 'Method Not Allowed']);
        }
        break;

    case 'api/settings':
        if ($_SERVER['REQUEST_METHOD'] === 'GET') {
            require_once __DIR__ . '/src/Settings/get_settings.php';
        } elseif ($_SERVER['REQUEST_METHOD'] === 'POST') {
            require_once __DIR__ . '/src/Settings/update_settings.php';
        } else {
            http_response_code(405);
            echo json_encode(['success' => false, 'message' => 'Method Not Allowed']);
        }
        break;

    case 'api/pincodes':
        if ($_SERVER['REQUEST_METHOD'] === 'GET') {
            require_once __DIR__ . '/src/Pincodes/get_pincodes.php';
        } elseif ($_SERVER['REQUEST_METHOD'] === 'POST') {
            require_once __DIR__ . '/src/Pincodes/create_pincode.php';
        } elseif ($_SERVER['REQUEST_METHOD'] === 'PUT') {
            require_once __DIR__ . '/src/Pincodes/update_pincode.php';
        } elseif ($_SERVER['REQUEST_METHOD'] === 'DELETE') {
            require_once __DIR__ . '/src/Pincodes/delete_pincode.php';
        } else {
            http_response_code(405);
            echo json_encode(['success' => false, 'message' => 'Method Not Allowed']);
        }
        break;

    case '':
    case 'api':
        // Default API home / diagnostics
        echo json_encode([
            'success' => true,
            'message' => 'Welcome to the React Native + PHP Backend API!',
            'version' => '1.0.0',
            'endpoints' => [
                'GET  api/users' => 'Fetch all registered users',
                'POST api/users' => 'Register/add a new user',
                'POST api/auth/login' => 'Authenticate user credentials',
                'POST api/auth/signup' => 'Sign up a new user account'
            ],
            'server_time' => date('Y-m-d H:i:s')
        ]);
        break;

    default:
        http_response_code(404);
        echo json_encode([
            'success' => false,
            'message' => 'Endpoint not found: ' . $route
        ]);
        break;
}
