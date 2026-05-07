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
    // Получаем данные заявки
    $stmt = $conn->prepare("SELECT * FROM registration_requests WHERE id = ?");
    $stmt->bind_param("i", $id);
    $stmt->execute();
    $request = $stmt->get_result()->fetch_assoc();
    
    if ($request) {
        // Создаем пользователя
        $stmt2 = $conn->prepare("INSERT INTO users (full_name, login, email, phone, password, role) VALUES (?, ?, ?, ?, ?, 'client')");
        $stmt2->bind_param("sssss", $request['full_name'], $request['login'], $request['email'], $request['phone'], $request['password']);
        
        if ($stmt2->execute()) {
            $conn->query("UPDATE registration_requests SET status = 'approved' WHERE id = $id");
            $new_user_id = $stmt2->insert_id;
            addNotification($new_user_id, 'Регистрация подтверждена', 'Ваша заявка на регистрацию одобрена! Теперь вы можете войти в систему.', 'success', 'login.php');
            echo json_encode(['success' => true, 'message' => 'Пользователь зарегистрирован']);
        } else {
            echo json_encode(['success' => false, 'message' => 'Ошибка регистрации']);
        }
    } else {
        echo json_encode(['success' => false, 'message' => 'Заявка не найдена']);
    }
} elseif ($action === 'reject') {
    $conn->query("UPDATE registration_requests SET status = 'rejected' WHERE id = $id");
    echo json_encode(['success' => true, 'message' => 'Заявка отклонена']);
} else {
    echo json_encode(['success' => false, 'message' => 'Неверное действие']);
}
?>