<?php
require_once 'includes/config.php';
require_once 'includes/auth.php';
require_once 'includes/notifications.php';

if (!isLoggedIn()) {
    http_response_code(403);
    exit;
}

clearAllNotifications($_SESSION['user_id']);
echo 'ok';
?>