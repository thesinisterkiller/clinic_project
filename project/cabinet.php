<?php
require_once 'includes/config.php';
require_once 'includes/auth.php';

requireAuth();

$user_id = $_SESSION['user_id'];
$message = '';
$error = '';

// Получение данных пользователя
$stmt = $conn->prepare("SELECT full_name, login, email, phone FROM users WHERE id = ?");
$stmt->bind_param("i", $user_id);
$stmt->execute();
$user = $stmt->get_result()->fetch_assoc();

// Смена пароля
if ($_SERVER['REQUEST_METHOD'] === 'POST' && isset($_POST['change_password'])) {
    $current_password = $_POST['current_password'];
    $new_password = $_POST['new_password'];
    $confirm_password = $_POST['confirm_password'];
    
    // Проверка текущего пароля
    $stmt = $conn->prepare("SELECT password FROM users WHERE id = ?");
    $stmt->bind_param("i", $user_id);
    $stmt->execute();
    $user_data = $stmt->get_result()->fetch_assoc();
    
    if (!password_verify($current_password, $user_data['password'])) {
        $error = 'Текущий пароль неверен';
    } elseif (strlen($new_password) < 6) {
        $error = 'Новый пароль должен быть не менее 6 символов';
    } elseif (!preg_match('/^[a-zA-Z0-9]+$/', $new_password)) {
        $error = 'Пароль может содержать только латиницу и цифры';
    } elseif ($new_password !== $confirm_password) {
        $error = 'Новые пароли не совпадают';
    } else {
        $hashed_password = password_hash($new_password, PASSWORD_DEFAULT);
        $stmt = $conn->prepare("UPDATE users SET password = ? WHERE id = ?");
        $stmt->bind_param("si", $hashed_password, $user_id);
        if ($stmt->execute()) {
            $message = 'Пароль успешно изменён';
        } else {
            $error = 'Ошибка изменения пароля';
        }
    }
}

// Получение заявок клиента
$requests = [];
$status_filter = $_GET['status'] ?? 'all';
$sql = "SELECT * FROM requests WHERE user_id = ?";
if ($status_filter !== 'all') {
    $sql .= " AND status = ?";
    $stmt = $conn->prepare($sql . " ORDER BY created_at DESC");
    $stmt->bind_param("is", $user_id, $status_filter);
} else {
    $stmt = $conn->prepare($sql . " ORDER BY created_at DESC");
    $stmt->bind_param("i", $user_id);
}
$stmt->execute();
$requests = $stmt->get_result()->fetch_all(MYSQLI_ASSOC);

// Удаление заявки
if (isset($_GET['delete_id'])) {
    $delete_id = (int)$_GET['delete_id'];
    $stmt = $conn->prepare("SELECT status FROM requests WHERE id = ? AND user_id = ?");
    $stmt->bind_param("ii", $delete_id, $user_id);
    $stmt->execute();
    $request = $stmt->get_result()->fetch_assoc();
    
    if ($request && $request['status'] === 'На посещение') {
        $stmt = $conn->prepare("DELETE FROM requests WHERE id = ?");
        $stmt->bind_param("i", $delete_id);
        $stmt->execute();
        $message = 'Заявка удалена';
    } else {
        $error = 'Можно удалять только заявки со статусом "На посещение"';
    }
    header("Location: cabinet.php");
    exit;
}

require_once 'includes/header.php';
?>

<div class="grid-2">
    <!-- Профиль -->
    <div class="card">
        <h2>👤 Профиль</h2>
        <p><strong>ФИО:</strong> <?= htmlspecialchars($user['full_name']) ?></p>
        <p><strong>Логин:</strong> <?= htmlspecialchars($user['login']) ?></p>
        <p><strong>Email:</strong> <?= htmlspecialchars($user['email']) ?></p>
        <p><strong>Телефон:</strong> <?= htmlspecialchars($user['phone']) ?></p>
    </div>
    
    <!-- Смена пароля -->
    <div class="card">
        <h2>🔑 Смена пароля</h2>
        <?php if ($message): ?>
            <div class="alert alert-success"><?= $message ?></div>
        <?php endif; ?>
        <?php if ($error): ?>
            <div class="alert alert-error"><?= $error ?></div>
        <?php endif; ?>
        <form method="post">
            <div class="form-group">
                <label>Текущий пароль</label>
                <input type="password" name="current_password" required>
            </div>
            <div class="form-group">
                <label>Новый пароль (мин. 6 символов)</label>
                <input type="password" name="new_password" required>
            </div>
            <div class="form-group">
                <label>Подтверждение нового пароля</label>
                <input type="password" name="confirm_password" required>
            </div>
            <button type="submit" name="change_password">Сменить пароль</button>
        </form>
    </div>
</div>

<!-- Мои заявки -->
<div class="card">
    <h2>📋 Мои заявки</h2>
    
    <div style="margin-bottom: 20px;">
        <label>Фильтр по статусу:</label>
        <select onchange="window.location.href='?status='+this.value">
            <option value="all" <?= $status_filter === 'all' ? 'selected' : '' ?>>Все</option>
            <option value="На посещение" <?= $status_filter === 'На посещение' ? 'selected' : '' ?>>На посещение</option>
            <option value="Время забронировано" <?= $status_filter === 'Время забронировано' ? 'selected' : '' ?>>Время забронировано</option>
            <option value="Посещение перенесено" <?= $status_filter === 'Посещение перенесено' ? 'selected' : '' ?>>Посещение перенесено</option>
            <option value="Услуга оказана" <?= $status_filter === 'Услуга оказана' ? 'selected' : '' ?>>Услуга оказана</option>
        </select>
    </div>
    
    <?php if (empty($requests)): ?>
        <p>У вас пока нет заявок. <a href="create_request.php">Создать заявку</a></p>
    <?php else: ?>
        <?php foreach ($requests as $request): ?>
            <div class="card" style="background: var(--bg-secondary);">
                <p><strong>Дата:</strong> <?= date('d.m.Y', strtotime($request['visit_date'])) ?></p>
                <p><strong>Время:</strong> <?= substr($request['visit_time'], 0, 5) ?></p>
                <p><strong>Причина:</strong> <?= htmlspecialchars($request['reason_short']) ?></p>
                <p><strong>Статус:</strong> 
                    <span class="status status-<?= 
                        $request['status'] === 'На посещение' ? 'pending' :
                        ($request['status'] === 'Время забронировано' ? 'booked' :
                        ($request['status'] === 'Посещение перенесено' ? 'postponed' : 'completed'))
                    ?>"><?= $request['status'] ?></span>
                </p>
                <p><strong>Создано:</strong> <?= date('d.m.Y H:i', strtotime($request['created_at'])) ?></p>
                <?php if ($request['status'] === 'На посещение'): ?>
                    <a href="?delete_id=<?= $request['id'] ?>" class="btn btn-danger" onclick="return confirm('Удалить заявку?')">🗑️ Удалить</a>
                <?php endif; ?>
            </div>
        <?php endforeach; ?>
    <?php endif; ?>
</div>

<?php require_once 'includes/footer.php'; ?>