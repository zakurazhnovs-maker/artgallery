<?php
header('Content-Type: application/json');
require_once __DIR__.'/../includes/config.php';
require_once __DIR__.'/../includes/auth.php';

$data = json_decode(file_get_contents('php://input'), true);
$username = trim($data['username'] ?? '');
$password = $data['password'] ?? '';

if (empty($username) || empty($password)) {
    echo json_encode(['success' => false, 'errors' => ['Введите логин и пароль']]);
    exit;
}

$pdo = getDB();
$stmt = $pdo->prepare("SELECT id, username, password_hash, role, banned FROM users WHERE username = ?");
$stmt->execute([$username]);
$user = $stmt->fetch();

if (!$user) {
    echo json_encode(['success' => false, 'errors' => ['Пользователь не найден']]);
    exit;
}

if ($user['banned']) {
    echo json_encode(['success' => false, 'errors' => ['Ваш аккаунт заблокирован']]);
    exit;
}

if (!password_verify($password, $user['password_hash'])) {
    echo json_encode(['success' => false, 'errors' => ['Неверный пароль']]);
    exit;
}

$_SESSION['user_id'] = $user['id'];
$_SESSION['username'] = $user['username'];
$_SESSION['role'] = $user['role'];
echo json_encode(['success' => true]);