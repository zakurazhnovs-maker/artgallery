<?php
header('Content-Type: application/json');
require_once __DIR__.'/../includes/config.php';

$type = $_GET['type'] ?? null;
$pdo = getDB();
$sql = "SELECT a.*, u.username FROM artworks a JOIN users u ON a.user_id = u.id WHERE a.status = 'approved'";
$params = [];

if ($type && in_array($type, ['painting', '3d_model'])) {
    $sql .= " AND a.type = ?";
    $params[] = $type;
}
$sql .= " ORDER BY a.created_at DESC";

$stmt = $pdo->prepare($sql);
$stmt->execute($params);
echo json_encode(['success' => true, 'works' => $stmt->fetchAll()]);