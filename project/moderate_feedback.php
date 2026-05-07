<?php
require_once 'includes/config.php';
require_once 'includes/auth.php';
require_once 'includes/notifications.php';

header('Content-Type: application/json');

if (!isAdmin()) {
    echo json_encode(['success' => false, 'message' => 'Доступ запрещен']);
    exit;
}

$id = (int)$_POST['id'];
$action = $_POST['action'];

if ($action === 'approve') {
    // Получаем user_id перед обновлением
    $stmt = $conn->prepare("SELECT user_id FROM feedback WHERE id = ?");
    $stmt->bind_param("i", $id);
    $stmt->execute();
    $fb = $stmt->get_result()->fetch_assoc();
    
    $conn->query("UPDATE feedback SET status = 'approved' WHERE id = $id");
    
    if ($fb && $fb['user_id']) {
        addNotification($fb['user_id'], 'Ваш отзыв одобрен', 'Ваш отзыв прошел модерацию и опубликован на сайте.', 'success', 'feedback.php#review-' . $id);
    }
    
    echo json_encode(['success' => true, 'message' => 'Отзыв одобрен']);
} elseif ($action === 'reject') {
    $stmt = $conn->prepare("SELECT user_id FROM feedback WHERE id = ?");
    $stmt->bind_param("i", $id);
    $stmt->execute();
    $fb = $stmt->get_result()->fetch_assoc();
    
    $conn->query("UPDATE feedback SET status = 'rejected' WHERE id = $id");
    
    if ($fb && $fb['user_id']) {
        addNotification($fb['user_id'], 'Ваш отзыв отклонен', 'Ваш отзыв не прошел модерацию. Пожалуйста, ознакомьтесь с правилами публикации.', 'error', 'feedback.php');
    }
    
    echo json_encode(['success' => true, 'message' => 'Отзыв отклонен']);
} else {
    echo json_encode(['success' => false, 'message' => 'Неверное действие']);
}
?>