<?php
require_once 'includes/config.php';
require_once 'includes/auth.php';
require_once 'includes/notifications.php';

requireAuth();

if ($_SESSION['user_role'] !== 'client') {
    header('Location: index.php');
    exit;
}

$error = '';
$success = '';

if ($_SERVER['REQUEST_METHOD'] === 'POST') {
    $visit_date = $_POST['visit_date'];
    $visit_time = $_POST['visit_time'];
    $reason_short = trim($_POST['reason_short']);
    $reason_full = trim($_POST['reason_full']);
    $user_id = $_SESSION['user_id'];
    
    $today = date('Y-m-d');
    $visit_datetime = $visit_date . ' ' . $visit_time;
    $min_time = '09:00:00';
    $max_time = '20:00:00';
    
    // Валидация
    if (empty($visit_date) || empty($visit_time) || empty($reason_short) || empty($reason_full)) {
        $error = 'Все поля обязательны для заполнения';
    } elseif ($visit_date < $today) {
        $error = 'Дата не может быть раньше текущей';
    } elseif ($visit_time < $min_time || $visit_time > $max_time) {
        $error = 'Время посещения должно быть в диапазоне 09:00 - 20:00';
    } elseif (strlen($reason_short) > 200) {
        $error = 'Краткое описание не должно превышать 200 символов';
    } elseif (strlen($reason_full) < 10) {
        $error = 'Полное описание должно содержать не менее 10 символов';
    } else {
        // Получаем данные пользователя
        $stmt = $conn->prepare("SELECT full_name, login FROM users WHERE id = ?");
        $stmt->bind_param("i", $user_id);
        $stmt->execute();
        $user = $stmt->get_result()->fetch_assoc();
        
        $stmt = $conn->prepare("INSERT INTO requests (user_id, visit_date, visit_time, reason_short, reason_full, status, created_at) VALUES (?, ?, ?, ?, ?, 'На посещение', NOW())");
        $stmt->bind_param("issss", $user_id, $visit_date, $visit_time, $reason_short, $reason_full);
        
        if ($stmt->execute()) {
            $request_id = $stmt->insert_id;
            $success = 'Заявка успешно создана! Статус: На посещение';
            
            // Уведомление администраторам
            $admin_title = 'Новая заявка #' . $request_id;
            $admin_message = 'Клиент ' . $user['full_name'] . ' (' . $user['login'] . ') создал заявку на ' . date('d.m.Y', strtotime($visit_date)) . ' в ' . substr($visit_time, 0, 5);
            
            // Отправляем уведомление всем администраторам
            $stmt = $conn->prepare("SELECT id FROM users WHERE role = 'admin'");
            $stmt->execute();
            $admins = $stmt->get_result()->fetch_all(MYSQLI_ASSOC);
            
            foreach ($admins as $admin) {
                addNotification($admin['id'], $admin_title, $admin_message, 'info', 'admin_panel.php');
            }
            
            // Уведомление самому пользователю
            addNotification($user_id, 'Заявка создана', 'Ваша заявка #' . $request_id . ' успешно создана и ожидает обработки', 'success', 'cabinet.php');
            
        } else {
            $error = 'Ошибка создания заявки: ' . $conn->error;
        }
        $stmt->close();
    }
}
?>
<!DOCTYPE html>
<html lang="ru">
<head>
    <meta charset="UTF-8">
    <meta name="viewport" content="width=device-width, initial-scale=1.0">
    <title>Создание заявки</title>
    <link rel="stylesheet" href="style.css">
</head>
<body>
    <?php require_once 'includes/header.php'; ?>
    
    <div class="container">
        <div class="card" style="max-width: 700px; margin: 0 auto;">
            <h2 style="margin-bottom: 30px; text-align: center;">📝 Создание новой заявки</h2>
            
            <?php if ($error): ?>
                <div class="alert alert-error"><?= htmlspecialchars($error) ?></div>
            <?php endif; ?>
            
            <?php if ($success): ?>
                <div class="alert alert-success"><?= htmlspecialchars($success) ?></div>
                <p style="text-align: center; margin-top: 20px;">
                    <a href="cabinet.php">← Вернуться в личный кабинет</a>
                </p>
            <?php else: ?>
                <form method="post">
                    <div class="form-group">
                        <label>Дата посещения (не ранее текущей)</label>
                        <input type="date" name="visit_date" min="<?= date('Y-m-d') ?>" required>
                    </div>
                    <div class="form-group">
                        <label>Время посещения (09:00 - 20:00)</label>
                        <input type="time" name="visit_time" min="09:00" max="20:00" required>
                    </div>
                    <div class="form-group">
                        <label>Краткое описание причины (до 200 символов)</label>
                        <input type="text" name="reason_short" maxlength="200" required placeholder="Например: Консультация терапевта">
                    </div>
                    <div class="form-group">
                        <label>Полное описание причины (минимум 10 символов)</label>
                        <textarea name="reason_full" rows="5" required placeholder="Опишите подробно причину визита, симптомы и т.д."></textarea>
                    </div>
                    <button type="submit" style="width: 100%;">✅ Отправить заявку</button>
                </form>
                
                <p style="text-align: center; margin-top: 20px;">
                    <a href="cabinet.php">← Вернуться в личный кабинет</a>
                </p>
            <?php endif; ?>
        </div>
    </div>
    
    <?php require_once 'includes/footer.php'; ?>
</body>
</html>