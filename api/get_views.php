<?php
header('Content-Type: application/json');
require_once __DIR__.'/../includes/config.php';

$artworkId = $_GET['artwork_id'] ?? 0;
if (!$artworkId) {
    echo json_encode(['success' => false, 'message' => 'Не указан ID работы']);
    exit;
}

$pdo = getDB();
$stmt = $pdo->prepare("SELECT COUNT(*) AS count FROM artwork_views WHERE artwork_id = ?");
$stmt->execute([$artworkId]);
$count = $stmt->fetch()['count'];

echo json_encode(['success' => true, 'views' => (int)$count]);