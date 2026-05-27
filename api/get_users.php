<?php
header('Content-Type: application/json');
require_once __DIR__.'/../includes/config.php';
require_once __DIR__.'/../includes/auth.php';
requireAdmin();

$pdo = getDB();
$stmt = $pdo->query("SELECT id, username, email, role, banned, created_at FROM users ORDER BY id");
echo json_encode(['success' => true, 'users' => $stmt->fetchAll()]);