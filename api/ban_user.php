<?php
require_once __DIR__.'/../includes/config.php';
require_once __DIR__.'/../includes/auth.php';
requireAdmin();

$data = json_decode(file_get_contents('php://input'), true);
$userId = $data['user_id'] ?? 0;
$action = $data['action'] ?? ''; // 'ban' или 'unban'

if (!in_array($action, ['ban', 'unban'])) {
    echo json_encode(['success' => false, 'message' => 'Неверное действие']);
    exit;
}

$banned = ($action === 'ban') ? 1 : 0;
$pdo = getDB();
$stmt = $pdo->prepare("UPDATE users SET banned = ? WHERE id = ?");
$stmt->execute([$banned, $userId]);
echo json_encode(['success' => true]);