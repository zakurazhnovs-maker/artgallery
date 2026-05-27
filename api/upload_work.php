<?php
require_once __DIR__.'/../includes/config.php';
require_once __DIR__.'/../includes/auth.php';
requireLogin();

$title = mb_substr(trim($_POST['title'] ?? ''), 0, 100);
$desc = mb_substr(trim($_POST['description'] ?? ''), 0, 250);
$type = $_POST['type'] ?? '';

if (!in_array($type, ['3d_model','painting'])) {
    echo json_encode(['success'=>false,'message'=>'Неверный тип']);
    exit;
}

$modelPath = null;
$texturePath = null;

if ($type === '3d_model') {
    $file = $_FILES['model'] ?? null;
    if (!$file || $file['error'] !== UPLOAD_ERR_OK) {
        echo json_encode(['success'=>false,'message'=>'Файл модели обязателен']);
        exit;
    }
    $ext = strtolower(pathinfo($file['name'], PATHINFO_EXTENSION));
    if (!in_array($ext, ['glb','gltf'])) {
        echo json_encode(['success'=>false,'message'=>'Допустимы только .glb/.gltf']);
        exit;
    }
    $newName = uniqid('model_').'.'.$ext;
    $dest = __DIR__.'/../assets/uploads/models/'.$newName;
    move_uploaded_file($file['tmp_name'], $dest);
    $modelPath = 'assets/uploads/models/'.$newName;
} else {
    $file = $_FILES['texture'] ?? null;
    if (!$file || $file['error'] !== UPLOAD_ERR_OK) {
        echo json_encode(['success'=>false,'message'=>'Изображение обязательно']);
        exit;
    }
    $ext = strtolower(pathinfo($file['name'], PATHINFO_EXTENSION));
    if (!in_array($ext, ['jpg','jpeg','png'])) {
        echo json_encode(['success'=>false,'message'=>'Допустимы JPG/PNG']);
        exit;
    }
    $newName = uniqid('painting_').'.'.$ext;
    $dest = __DIR__.'/../assets/uploads/textures/'.$newName;
    move_uploaded_file($file['tmp_name'], $dest);
    $texturePath = 'assets/uploads/textures/'.$newName;
}

$pdo = getDB();
$stmt = $pdo->prepare("INSERT INTO artworks (user_id, title, description, model_path, texture_path, type, status) VALUES (?,?,?,?,?,?,'pending')");
$stmt->execute([$_SESSION['user_id'], $title, $desc, $modelPath, $texturePath, $type]);

echo json_encode(['success'=>true,'message'=>'Работа отправлена на модерацию']);