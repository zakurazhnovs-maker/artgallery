<?php
require_once __DIR__.'/../includes/config.php';
require_once __DIR__.'/../includes/auth.php';

// Публичный профиль (по user_id)
if (isset($_GET['user_id'])) {
    $userId = (int)$_GET['user_id'];
    $pdo = getDB();
    $stmt = $pdo->prepare("SELECT id, username, avatar_path, bio FROM users WHERE id = ?");
    $stmt->execute([$userId]);
    $user = $stmt->fetch();
    if ($user) {
        echo json_encode(['success' => true, 'user' => $user]);
    } else {
        echo json_encode(['success' => false, 'message' => 'Пользователь не найден']);
    }
    exit;
}

// Личный профиль (авторизованный)
requireLogin();
$pdo = getDB();
$stmt = $pdo->prepare("SELECT id, username, email, avatar_path, bio, role FROM users WHERE id = ?");
$stmt->execute([$_SESSION['user_id']]);
$user = $stmt->fetch();
echo json_encode(['success' => true, 'user' => $user]);