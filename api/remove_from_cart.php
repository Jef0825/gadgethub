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
$user_id = $_SESSION['user_id'];

if ($cart_id <= 0) {
    echo json_encode(['success' => false, 'message' => 'Invalid cart']);
    exit;
}

try {
    $stmt = $db->prepare("SELECT user_id FROM cart WHERE id = ?");
    $stmt->bind_param('i', $cart_id);
    $db->execute($stmt);
    $cart_item = $db->getResult($stmt)->fetch_assoc();
    $db->closeStatement($stmt);

    if (!$cart_item || $cart_item['user_id'] != $user_id) {
        echo json_encode(['success' => false, 'message' => 'Cart item not found']);
        exit;
    }

    $stmt = $db->prepare("DELETE FROM cart WHERE id = ?");
    $stmt->bind_param('i', $cart_id);

    if ($db->execute($stmt)) {
        $db->closeStatement($stmt);
        echo json_encode(['success' => true, 'message' => 'Removed from cart']);
    } else {
        $db->closeStatement($stmt);
        echo json_encode(['success' => false, 'message' => 'Failed to remove from cart']);
    }
} catch (Exception $e) {
    echo json_encode(['success' => false, 'message' => 'Error']);
    $db->logError('Remove from cart error: ' . $e->getMessage());
}
