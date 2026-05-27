<?php
header('Content-Type: application/json');
require_once __DIR__.'/../includes/config.php';
require_once __DIR__.'/../includes/auth.php';
requireLogin();

$data = json_decode(file_get_contents('php://input'), true);
$artworkId = $data['artwork_id'] ?? 0;
if (!$artworkId) {
    echo json_encode(['success' => false, 'message' => 'Не указан ID работы']);
    exit;
}

$pdo = getDB();
$userId = $_SESSION['user_id'];

// Проверим, существует ли работа
$stmt = $pdo->prepare("SELECT id FROM artworks WHERE id = ?");
$stmt->execute([$artworkId]);
if (!$stmt->fetch()) {
    echo json_encode(['success' => false, 'message' => 'Работа не найдена']);
    exit;
}

try {
    $stmt = $pdo->prepare("INSERT INTO likes (user_id, artwork_id) VALUES (?, ?)");
    $stmt->execute([$userId, $artworkId]);
    echo json_encode(['success' => true, 'liked' => true]);
} catch (PDOException $e) {
    // Если уже лайкал – удаляем лайк (toggle)
    if ($e->getCode() == 23000) {
        $stmt = $pdo->prepare("DELETE FROM likes WHERE user_id = ? AND artwork_id = ?");
        $stmt->execute([$userId, $artworkId]);
        echo json_encode(['success' => true, 'liked' => false]);
    } else {
        echo json_encode(['success' => false, 'message' => 'Ошибка сервера']);
    }
}