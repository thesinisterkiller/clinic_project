<?php
require_once 'config.php';

// Проверка авторизации
function isLoggedIn() {
    return isset($_SESSION['user_id']);
}

// Проверка роли администратора
function isAdmin() {
    return isset($_SESSION['user_role']) && $_SESSION['user_role'] === 'admin';
}

// Перенаправление на главную, если не авторизован
function requireAuth() {
    if (!isLoggedIn()) {
        header('Location: index.php');
        exit;
    }
}

// Перенаправление, если не админ
function requireAdmin() {
    if (!isAdmin()) {
        header('Location: index.php');
        exit;
    }
}
?>