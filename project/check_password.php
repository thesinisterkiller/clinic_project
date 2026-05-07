<?php
require_once 'includes/config.php';

// Проверяем пароли в БД
$result = $conn->query("SELECT id, login, password, role FROM users");

echo "<h1>Диагностика паролей</h1>";

while ($row = $result->fetch_assoc()) {
    echo "<hr>";
    echo "<p><strong>Логин:</strong> " . $row['login'] . "</p>";
    echo "<p><strong>Хеш в БД:</strong> " . $row['password'] . "</p>";
    echo "<p><strong>Длина хеша:</strong> " . strlen($row['password']) . " символов</p>";
    
    // Проверяем разные варианты паролей
    $passwords_to_test = ['manager123', '123456', 'password', 'admin123'];
    
    foreach ($passwords_to_test as $test_pass) {
        if (password_verify($test_pass, $row['password'])) {
            echo "<p style='color:green'>✅ ПАРОЛЬ НАЙДЕН! Подходит: <strong>$test_pass</strong></p>";
        }
    }
    
    // Проверяем, может пароль не захеширован?
    if (strlen($row['password']) < 20) {
        echo "<p style='color:orange'>⚠️ Пароль слишком короткий для хеша. Возможно, сохранён в открытом виде: " . $row['password'] . "</p>";
    }
}
?>