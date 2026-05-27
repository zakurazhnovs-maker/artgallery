<?php
header('Content-Type: application/json');
require_once __DIR__.'/../includes/config.php';

$userId = $_GET['user_id'] ?? 0;
$status = $_GET['status'] ?? null;

if (!$userId) {
    echo json_encode(['success' => false, 'message' => 'Не указан ID']);
    exit;
}

$pdo = getDB();
$sql = "SELECT a.*, u.username FROM artworks a JOIN users u ON a.user_id = u.id WHERE a.user_id = ?";
$params = [$userId];

if ($status === 'approved') {
    $sql .= " AND a.status = 'approved'";
}

$stmt = $pdo->prepare($sql);
$stmt->execute($params);
$works = $stmt->fetchAll();

echo json_encode(['success' => true, 'works' => $works]);