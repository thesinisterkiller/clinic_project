<?php
require_once 'includes/config.php';
require_once 'includes/auth.php';

if (isset($_SESSION['user_id'])) {
    header('Location: index.php');
    exit;
}

$error = '';
$success = '';

if ($_SERVER['REQUEST_METHOD'] === 'POST') {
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
        // Проверка уникальности логина
        $stmt = $conn->prepare("SELECT id FROM users WHERE login = ?");
        $stmt->bind_param("s", $login);
        $stmt->execute();
        $result = $stmt->get_result();
        
        if ($result->num_rows > 0) {
            $error = 'Этот логин уже занят';
        } else {
            $hashed_password = password_hash($password, PASSWORD_DEFAULT);
            $stmt = $conn->prepare("INSERT INTO users (full_name, login, email, phone, password, role) VALUES (?, ?, ?, ?, ?, 'client')");
            $stmt->bind_param("sssss", $full_name, $login, $email, $phone, $hashed_password);
            
            if ($stmt->execute()) {
                $success = 'Регистрация успешна! Теперь вы можете войти.';
            } else {
                $error = 'Ошибка регистрации';
            }
            $stmt->close();
        }
    }
}

require_once 'includes/header.php';
?>

<div class="card" style="max-width: 600px; margin: 0 auto;">
    <h2 style="margin-bottom: 30px; text-align: center;">📝 Регистрация клиента</h2>
    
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
            <button type="submit" style="width: 100%;">Зарегистрироваться</button>
        </form>
        
        <p style="text-align: center; margin-top: 20px;">
            Уже есть аккаунт? <a href="login.php">Войти</a>
        </p>
    <?php endif; ?>
</div>

<?php require_once 'includes/footer.php'; ?>