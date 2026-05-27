<?php
require_once __DIR__.'/../includes/config.php';
require_once __DIR__.'/../includes/auth.php';
requireAdmin();

$data = json_decode(file_get_contents('php://input'), true);
$workId = $data['work_id'] ?? 0;
$action = $data['action'] ?? '';

if (!in_array($action, ['approve', 'reject'])) {
    echo json_encode(['success' => false, 'message' => 'Неверное действие']);
    exit;
}

$pdo = getDB();
$newStatus = $action === 'approve' ? 'approved' : 'rejected';
$stmt = $pdo->prepare("UPDATE artworks SET status = ? WHERE id = ?");
$stmt->execute([$newStatus, $workId]);
echo json_encode(['success' => true]);