<?php
require_once __DIR__.'/../includes/config.php';
require_once __DIR__.'/../includes/auth.php';
requireLogin();

if (!isset($_FILES['avatar']) || $_FILES['avatar']['error'] !== UPLOAD_ERR_OK) {
    echo json_encode(['success'=>false,'message'=>'Ошибка загрузки']);
    exit;
}
$ext = strtolower(pathinfo($_FILES['avatar']['name'], PATHINFO_EXTENSION));
if (!in_array($ext, ['jpg','jpeg','png','gif'])) {
    echo json_encode(['success'=>false,'message'=>'Недопустимый формат']);
    exit;
}
$newName = uniqid('ava_').'.'.$ext;
$dest = __DIR__.'/../assets/uploads/avatars/'.$newName;
if (!move_uploaded_file($_FILES['avatar']['tmp_name'], $dest)) {
    echo json_encode(['success'=>false,'message'=>'Ошибка сохранения']);
    exit;
}
$pdo = getDB();
$stmt = $pdo->prepare("UPDATE users SET avatar_path=? WHERE id=?");
$stmt->execute(['assets/uploads/avatars/'.$newName, $_SESSION['user_id']]);
echo json_encode(['success'=>true, 'path'=>'assets/uploads/avatars/'.$newName]);