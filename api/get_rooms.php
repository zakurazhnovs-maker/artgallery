<?php
header('Content-Type: application/json');
require_once __DIR__.'/../includes/config.php';

$pdo = getDB();
$stmt = $pdo->query("SELECT * FROM rooms ORDER BY id");
$rooms = $stmt->fetchAll();
echo json_encode(['success' => true, 'rooms' => $rooms]);