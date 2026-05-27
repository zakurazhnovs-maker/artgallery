<?php
header('Content-Type: application/json');
require_once __DIR__.'/../includes/config.php';
require_once __DIR__.'/../includes/auth.php';
requireAdmin();

$pdo = getDB();
$stmt = $pdo->query("SELECT a.*, u.username FROM artworks a JOIN users u ON a.user_id=u.id ORDER BY a.created_at DESC");
echo json_encode(['success'=>true, 'works'=>$stmt->fetchAll()]);