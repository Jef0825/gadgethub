<?php

header('Content-Type: application/json');

require_once __DIR__ . '/../database/db_connect.php';
require_once __DIR__ . '/../includes/auth.php';

if (!$auth->isLoggedIn()) {
    echo json_encode(['count' => 0]);
    exit;
}

$user_id = $_SESSION['user_id'];

try {
    $stmt = $db->prepare("SELECT COUNT(*) as count FROM cart WHERE user_id = ?");
    $stmt->bind_param('i', $user_id);
    $db->execute($stmt);
    $result = $db->getResult($stmt)->fetch_assoc();
    $db->closeStatement($stmt);

    echo json_encode(['count' => $result['count'] ?? 0]);
} catch (Exception $e) {
    echo json_encode(['count' => 0]);
}
