<?php
require_once __DIR__.'/../includes/config.php';
require_once __DIR__.'/../includes/auth.php';
requireLogin();

$data = json_decode(file_get_contents('php://input'), true);
$bio = trim($data['bio'] ?? '');
$pdo = getDB();
$stmt = $pdo->prepare("UPDATE users SET bio=? WHERE id=?");
$stmt->execute([$bio, $_SESSION['user_id']]);
echo json_encode(['success' => true]);