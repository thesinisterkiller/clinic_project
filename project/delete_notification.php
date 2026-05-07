<?php
require_once 'includes/config.php';
require_once 'includes/auth.php';
require_once 'includes/notifications.php';

if (!isLoggedIn()) {
    http_response_code(403);
    exit;
}

$id = (int)$_POST['id'];
deleteNotification($id, $_SESSION['user_id']);
echo 'ok';
?>