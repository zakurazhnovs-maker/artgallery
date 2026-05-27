<?php
session_start();
header('Content-Type: application/json');
require_once __DIR__.'/../includes/config.php';

$data = json_decode(file_get_contents('php://input'), true);
$username = trim($data['username'] ?? '');
$email = trim($data['email'] ?? '');
$password = $data['password'] ?? '';

$errors = [];

if (strlen($username) < 3) {
    $errors[] = 'Логин должен содержать минимум 3 символа';
}
if (!filter_var($email, FILTER_VALIDATE_EMAIL)) {
    $errors[] = 'Некорректный email';
}
if (strlen($password) < 6) {
    $errors[] = 'Пароль должен быть не менее 6 символов';
}

if (!empty($errors)) {
    echo json_encode(['success' => false, 'errors' => $errors]);
    exit;
}

$pdo = getDB();

// Проверка на существование
$stmt = $pdo->prepare("SELECT id FROM users WHERE username = ? OR email = ?");
$stmt->execute([$username, $email]);
if ($stmt->fetch()) {
    echo json_encode(['success' => false, 'errors' => ['Пользователь с таким логином или email уже существует']]);
    exit;
}

$hash = password_hash($password, PASSWORD_DEFAULT);
$stmt = $pdo->prepare("INSERT INTO users (username, email, password_hash) VALUES (?, ?, ?)");
$stmt->execute([$username, $email, $hash]);

$userId = $pdo->lastInsertId();

// Автоматически входим
$_SESSION['user_id'] = $userId;
$_SESSION['username'] = $username;
$_SESSION['role'] = 'user';

echo json_encode(['success' => true]);