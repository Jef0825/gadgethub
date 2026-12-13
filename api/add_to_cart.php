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

$product_id = intval($input['product_id'] ?? 0);
$quantity = intval($input['quantity'] ?? 1);
$user_id = $_SESSION['user_id'];

if ($product_id <= 0 || $quantity <= 0) {
    echo json_encode(['success' => false, 'message' => 'Invalid product or quantity']);
    exit;
}

try {
    $stmt = $db->prepare("SELECT stock FROM products WHERE id = ?");
    $stmt->bind_param('i', $product_id);
    $db->execute($stmt);
    $product = $db->getResult($stmt)->fetch_assoc();
    $db->closeStatement($stmt);

    if (!$product) {
        echo json_encode(['success' => false, 'message' => 'Product not found']);
        exit;
    }

    if ($product['stock'] < $quantity) {
        echo json_encode(['success' => false, 'message' => 'Not enough stock available']);
        exit;
    }

    $stmt = $db->prepare("SELECT id, quantity FROM cart WHERE user_id = ? AND product_id = ?");
    $stmt->bind_param('ii', $user_id, $product_id);
    $db->execute($stmt);
    $cart_item = $db->getResult($stmt)->fetch_assoc();
    $db->closeStatement($stmt);

    if ($cart_item) {
        $new_quantity = $cart_item['quantity'] + $quantity;
        $stmt = $db->prepare("UPDATE cart SET quantity = ? WHERE id = ?");
        $stmt->bind_param('ii', $new_quantity, $cart_item['id']);
    } else {
        $stmt = $db->prepare("INSERT INTO cart (user_id, product_id, quantity) VALUES (?, ?, ?)");
        $stmt->bind_param('iii', $user_id, $product_id, $quantity);
    }

    if ($db->execute($stmt)) {
        $db->closeStatement($stmt);
        echo json_encode(['success' => true, 'message' => 'Added to cart']);
    } else {
        $db->closeStatement($stmt);
        echo json_encode(['success' => false, 'message' => 'Failed to add to cart']);
    }
} catch (Exception $e) {
    echo json_encode(['success' => false, 'message' => 'Error: ' . $e->getMessage()]);
    $db->logError('Add to cart error: ' . $e->getMessage());
}
