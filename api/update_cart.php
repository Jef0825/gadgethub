<?php

header('Content-Type: application/json');

require_once __DIR__ . '/../database/db_connect.php';
require_once __DIR__ . '/../includes/auth.php';

if (!$auth->isLoggedIn()) {
    http_response_code(401);
    echo json_encode(['success' => false, 'message' => 'Not logged in']);
    exit;
}

if ($_SERVER['REQUEST_METHOD'] !== 'POST') {
    http_response_code(405);
    echo json_encode(['success' => false, 'message' => 'Method not allowed']);
    exit;
}

$input = json_decode(file_get_contents('php://input'), true);

$cart_id = intval($input['cart_id'] ?? 0);
$quantity = intval($input['quantity'] ?? 1);
$user_id = $_SESSION['user_id'];

if ($cart_id <= 0 || $quantity < 1) {
    echo json_encode(['success' => false, 'message' => 'Invalid cart or quantity']);
    exit;
}

try {
    $stmt = $db->prepare("SELECT user_id, product_id FROM cart WHERE id = ?");
    $stmt->bind_param('i', $cart_id);
    $db->execute($stmt);
    $cart_item = $db->getResult($stmt)->fetch_assoc();
    $db->closeStatement($stmt);

    if (!$cart_item || $cart_item['user_id'] != $user_id) {
        echo json_encode(['success' => false, 'message' => 'Cart item not found']);
        exit;
    }

    $stmt = $db->prepare("SELECT stock FROM products WHERE id = ?");
    $stmt->bind_param('i', $cart_item['product_id']);
    $db->execute($stmt);
    $product = $db->getResult($stmt)->fetch_assoc();
    $db->closeStatement($stmt);

    if ($product['stock'] < $quantity) {
        echo json_encode(['success' => false, 'message' => 'Not enough stock available']);
        exit;
    }

    $stmt = $db->prepare("UPDATE cart SET quantity = ? WHERE id = ?");
    $stmt->bind_param('ii', $quantity, $cart_id);

    if ($db->execute($stmt)) {
        $db->closeStatement($stmt);
        echo json_encode(['success' => true, 'message' => 'Cart updated']);
    } else {
        $db->closeStatement($stmt);
        echo json_encode(['success' => false, 'message' => 'Failed to update cart']);
    }
} catch (Exception $e) {
    echo json_encode(['success' => false, 'message' => 'Error']);
    $db->logError('Update cart error: ' . $e->getMessage());
}
