<?php
require_once 'includes/config.php';
require_once 'includes/auth.php';

$error = '';
$success = '';

// Если пользователь уже авторизован, перенаправляем
if (isLoggedIn()) {
    header('Location: index.php');
    exit;
}

if ($_SERVER['REQUEST_METHOD'] === 'POST' && isset($_POST['submit_request'])) {
    $full_name = trim($_POST['full_name']);
    $login = trim($_POST['login']);
    $email = trim($_POST['email']);
    $phone = trim($_POST['phone']);
    $password = $_POST['password'];
    $password_confirm = $_POST['password_confirm'];
    
    // Валидация
    if (!preg_match('/^[а-яА-ЯёЁ\s-]+$/u', $full_name)) {
        $error = 'ФИО должно содержать только кириллицу, пробелы и дефис';
    } elseif (!preg_match('/^[a-zA-Z0-9]+$/', $login)) {
        $error = 'Логин может содержать только латиницу и цифры';
    } elseif (!filter_var($email, FILTER_VALIDATE_EMAIL)) {
        $error = 'Введите корректный email';
    } elseif (!preg_match('/^\+7\(\d{3}\)-\d{3}-\d{2}-\d{2}$/', $phone)) {
        $error = 'Телефон должен быть в формате +7(XXX)-XXX-XX-XX';
    } elseif (strlen($password) < 6) {
        $error = 'Пароль должен быть не менее 6 символов';
    } elseif (!preg_match('/^[a-zA-Z0-9]+$/', $password)) {
        $error = 'Пароль может содержать только латиницу и цифры';
    } elseif ($password !== $password_confirm) {
        $error = 'Пароли не совпадают';
    } else {
        // Проверка на существование логина, email или телефона в таблице users
        $stmt = $conn->prepare("SELECT id FROM users WHERE login = ? OR email = ? OR phone = ?");
        $stmt->bind_param("sss", $login, $email, $phone);
        $stmt->execute();
        $result = $stmt->get_result();
        
        if ($result->num_rows > 0) {
            $error = 'Пользователь с таким логином, email или телефоном уже существует';
        } else {
            // Проверка на существование заявки в registration_requests
            $stmt = $conn->prepare("SELECT id FROM registration_requests WHERE login = ? OR email = ? OR phone = ? AND status = 'pending'");
            $stmt->bind_param("sss", $login, $email, $phone);
            $stmt->execute();
            $result = $stmt->get_result();
            
            if ($result->num_rows > 0) {
                $error = 'Заявка на регистрацию с такими данными уже отправлена. Ожидайте подтверждения.';
            } else {
                $hashed_password = password_hash($password, PASSWORD_DEFAULT);
                $stmt = $conn->prepare("INSERT INTO registration_requests (full_name, login, email, phone, password, status, created_at) VALUES (?, ?, ?, ?, ?, 'pending', NOW())");
                $stmt->bind_param("sssss", $full_name, $login, $email, $phone, $hashed_password);
                
                if ($stmt->execute()) {
                    $success = 'Заявка на регистрацию отправлена администратору. Ожидайте подтверждения.';
                    
                    // Уведомление администраторам о новой заявке на регистрацию
                    $stmt = $conn->prepare("SELECT id FROM users WHERE role = 'admin'");
                    $stmt->execute();
                    $admins = $stmt->get_result()->fetch_all(MYSQLI_ASSOC);
                    
                    require_once 'includes/notifications.php';
                    foreach ($admins as $admin) {
                        addNotification($admin['id'], 'Новая заявка на регистрацию', 'Пользователь ' . $full_name . ' (' . $login . ') подал заявку на регистрацию', 'info', 'admin_panel.php?tab=requests');
                    }
                } else {
                    $error = 'Ошибка отправки заявки: ' . $conn->error;
                }
                $stmt->close();
            }
        }
    }
}

require_once 'includes/header.php';
?>

<div class="card" style="max-width: 600px; margin: 0 auto;">
    <h2 style="margin-bottom: 30px; text-align: center;">📝 Заявка на регистрацию</h2>
    
    <?php if ($error): ?>
        <div class="alert alert-error"><?= htmlspecialchars($error) ?></div>
    <?php endif; ?>
    
    <?php if ($success): ?>
        <div class="alert alert-success"><?= htmlspecialchars($success) ?></div>
        <p style="text-align: center; margin-top: 20px;">
            <a href="login.php">Перейти к входу →</a>
        </p>
    <?php else: ?>
        <form method="post">
            <div class="form-group">
                <label>ФИО (кириллица, пробелы, дефис)</label>
                <input type="text" name="full_name" required value="<?= htmlspecialchars($_POST['full_name'] ?? '') ?>">
            </div>
            <div class="form-group">
                <label>Логин (латиница, цифры)</label>
                <input type="text" name="login" required value="<?= htmlspecialchars($_POST['login'] ?? '') ?>">
            </div>
            <div class="form-group">
                <label>Email</label>
                <input type="email" name="email" required value="<?= htmlspecialchars($_POST['email'] ?? '') ?>">
            </div>
            <div class="form-group">
                <label>Телефон (формат: +7(XXX)-XXX-XX-XX)</label>
                <input type="text" name="phone" required placeholder="+7(999)-123-45-67" value="<?= htmlspecialchars($_POST['phone'] ?? '') ?>">
            </div>
            <div class="form-group">
                <label>Пароль (мин. 6 символов, латиница, цифры)</label>
                <input type="password" name="password" required>
            </div>
            <div class="form-group">
                <label>Подтверждение пароля</label>
                <input type="password" name="password_confirm" required>
            </div>
            <button type="submit" name="submit_request" style="width: 100%;">Отправить заявку</button>
        </form>
        
        <p style="text-align: center; margin-top: 20px;">
            Уже есть аккаунт? <a href="login.php">Войти</a>
        </p>
    <?php endif; ?>
</div>

<?php require_once 'includes/footer.php'; ?>