<?php
error_reporting(E_ALL);
ini_set('display_errors', 1);

echo "<h1>Тест</h1>";
echo "PHP работает!<br>";

require_once 'includes/config.php';
echo "config.php загружен<br>";

require_once 'includes/auth.php';
echo "auth.php загружен<br>";

require_once 'includes/notifications.php';
echo "notifications.php загружен<br>";

require_once 'includes/header.php';
echo "header.php загружен<br>";
?>