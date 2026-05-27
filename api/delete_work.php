<?php
require_once __DIR__.'/../includes/config.php';
require_once __DIR__.'/../includes/auth.php';
requireLogin();

$data = json_decode(file_get_contents('php://input'), true);
$workId = $data['work_id'] ?? 0;
if (!$workId) {
    echo json_encode(['success' => false, 'message' => 'ID не указан']);
    exit;
}

$pdo = getDB();
$stmt = $pdo->prepare("SELECT * FROM artworks WHERE id = ?");
$stmt->execute([$workId]);
$work = $stmt->fetch();

if (!$work) {
    echo json_encode(['success' => false, 'message' => 'Работа не найдена']);
    exit;
}

// Право на удаление: автор или админ
if ($work['user_id'] != $_SESSION['user_id'] && !isAdmin()) {
    echo json_encode(['success' => false, 'message' => 'Нет прав']);
    exit;
}

// Удаляем файлы
if ($work['texture_path'] && file_exists(__DIR__.'/../'.$work['texture_path'])) {
    unlink(__DIR__.'/../'.$work['texture_path']);
}
if ($work['model_path'] && file_exists(__DIR__.'/../'.$work['model_path'])) {
    unlink(__DIR__.'/../'.$work['model_path']);
}

$stmt = $pdo->prepare("DELETE FROM artworks WHERE id = ?");
$stmt->execute([$workId]);
echo json_encode(['success' => true]);