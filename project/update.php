<?php
$host = 'localhost';
$user = 'root';
$password = '';
$dbname = 'domanin';   // замените на domain

$connection = new mysqli($host, $user, $password, $dbname);
$connection->set_charset("utf8mb4");

if ($connection->connect_error) {
    die("Ошибка подключения: " . $connection->connect_error);
}

$message = '';
$userData = null;
$userId = isset($_GET['id']) ? (int)$_GET['id'] : 0;

// Если форма отправлена на index.php (обработка обновления)
if ($_SERVER['REQUEST_METHOD'] === 'POST' && isset($_POST['update_user'])) {
    $id = (int)$_POST['id'];
    $name = trim($_POST['name']);
    $login = trim($_POST['login']);
    $birthday = $_POST['birthday'];

    if (!empty($name) && !empty($login) && !empty($birthday)) {
        $stmt = $connection->prepare("UPDATE user SET name = ?, login = ?, birthday = ? WHERE id = ?");
        $stmt->bind_param("sssi", $name, $login, $birthday, $id);
        if ($stmt->execute()) {
            header("Location: index.php");
            exit;
        } else {
            $message = "Ошибка обновления";
        }
        $stmt->close();
    } else {
        $message = "Заполните все поля";
    }
}

// Загрузка данных пользователя для отображения в форме
if ($userId > 0) {
    $stmt = $connection->prepare("SELECT id, name, login, birthday FROM user WHERE id = ?");
    $stmt->bind_param("i", $userId);
    $stmt->execute();
    $result = $stmt->get_result();
    $userData = $result->fetch_assoc();
    $stmt->close();
}

if (!$userData && $userId > 0) {
    $message = "Пользователь не найден";
}
?>

<!DOCTYPE html>
<html lang="ru">
<head>
    <meta charset="UTF-8">
    <title>Редактирование пользователя</title>
    <style>
        body { font-family: Arial; margin: 20px; }
        form input { margin: 5px; padding: 5px; }
        .error { color: red; }
    </style>
</head>
<body>

<h1>Редактирование пользователя</h1>

<?php if ($message): ?>
    <p class="error"><?= htmlspecialchars($message) ?></p>
<?php endif; ?>

<?php if ($userData): ?>
    <form method="post" action="index.php">
        <input type="hidden" name="id" value="<?= $userData['id'] ?>">
        <input type="text" name="name" value="<?= htmlspecialchars($userData['name']) ?>" required><br>
        <input type="text" name="login" value="<?= htmlspecialchars($userData['login']) ?>" required><br>
        <input type="date" name="birthday" value="<?= htmlspecialchars($userData['birthday']) ?>" required><br>
        <button type="submit" name="update_user">Сохранить</button>
        <a href="index.php">Отмена</a>
    </form>
<?php elseif ($userId > 0): ?>
    <p>Пользователь с ID <?= $userId ?> не найден. <a href="index.php">Вернуться</a></p>
<?php else: ?>
    <p>Не указан ID пользователя. <a href="index.php">Вернуться</a></p>
<?php endif; ?>

</body>
</html>

<?php $connection->close(); ?>