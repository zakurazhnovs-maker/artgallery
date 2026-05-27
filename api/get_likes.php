<?php
header('Content-Type: application/json');
require_once __DIR__.'/../includes/config.php';
require_once __DIR__.'/../includes/auth.php'; // сессия нужна, но необязательно авторизован

$artworkId = $_GET['artwork_id'] ?? 0;
if (!$artworkId) {
    echo json_encode(['success' => false]);
    exit;
}

$pdo = getDB();
$stmt = $pdo->prepare("SELECT COUNT(*) AS count FROM likes WHERE artwork_id = ?");
$stmt->execute([$artworkId]);
$count = $stmt->fetch()['count'];

$isLiked = false;
if (isLoggedIn()) {
    $stmt = $pdo->prepare("SELECT id FROM likes WHERE user_id = ? AND artwork_id = ?");
    $stmt->execute([$_SESSION['user_id'], $artworkId]);
    $isLiked = (bool) $stmt->fetch();
}

echo json_encode(['success' => true, 'likes' => (int)$count, 'isLiked' => $isLiked]);