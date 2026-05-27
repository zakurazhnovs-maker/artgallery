<?php
header('Content-Type: application/json');
require_once __DIR__.'/../includes/config.php';
require_once __DIR__.'/../includes/auth.php';
requireLogin();

$data = json_decode(file_get_contents('php://input'), true);
$artworkId = $data['artwork_id'] ?? 0;
if (!$artworkId) {
    echo json_encode(['success' => false]);
    exit;
}

$pdo = getDB();
$userId = $_SESSION['user_id'];

try {
    $stmt = $pdo->prepare("INSERT IGNORE INTO artwork_views (user_id, artwork_id) VALUES (?, ?)");
    $stmt->execute([$userId, $artworkId]);
    echo json_encode(['success' => true]);
} catch (Exception $e) {
    echo json_encode(['success' => false, 'message' => 'Ошибка']);
}