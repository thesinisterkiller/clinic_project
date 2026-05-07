<?php
// Подключаем конфиг и авторизацию, если ещё не подключены
if (!isset($conn)) {
    require_once __DIR__ . '/config.php';
}
if (session_status() === PHP_SESSION_NONE) {
    session_start();
}

// Подключаем auth.php с функциями
if (!function_exists('isLoggedIn')) {
    require_once __DIR__ . '/auth.php';
}
require_once __DIR__ . '/notifications.php';

// Получаем уведомления для текущего пользователя
$unread_count = 0;
$notifications = [];
if (isLoggedIn()) {
    $unread_notifications = getUnreadNotifications($_SESSION['user_id']);
    $unread_count = count($unread_notifications);
    $notifications = getAllNotifications($_SESSION['user_id'], 20);
}

// Получаем текущую страницу
$current_page = basename($_SERVER['PHP_SELF']);
?>
<!DOCTYPE html>
<html lang="ru">
<head>
    <meta charset="UTF-8">
    <meta name="viewport" content="width=device-width, initial-scale=1.0">
    <title>Окулюс | Глазная клиника</title>
    <link rel="stylesheet" href="style.css">
    <link href="https://fonts.googleapis.com/css2?family=Inter:wght@300;400;500;600;700;800&display=swap" rel="stylesheet">
    <script>
        // Переключение темы - должно быть доступно сразу
        function initTheme() {
            const savedTheme = localStorage.getItem('theme') || 'dark';
            document.documentElement.setAttribute('data-theme', savedTheme);
            const checkbox = document.getElementById('theme-toggle-checkbox');
            if (checkbox) {
                checkbox.checked = savedTheme === 'light';
            }
        }

        function setTheme(theme) {
            document.documentElement.setAttribute('data-theme', theme);
            localStorage.setItem('theme', theme);
            const checkbox = document.getElementById('theme-toggle-checkbox');
            if (checkbox) {
                checkbox.checked = theme === 'light';
            }
        }

        // Уведомления
        function toggleNotifications(event) {
            if (event) event.stopPropagation();
            const dropdown = document.getElementById('notificationsDropdown');
            if (dropdown) {
                dropdown.classList.toggle('show');
            }
        }

        function markNotificationRead(id) {
            fetch('mark_notification_read.php', {
                method: 'POST',
                headers: { 'Content-Type': 'application/x-www-form-urlencoded' },
                body: 'id=' + id
            }).then(() => {
                location.reload();
            });
        }

        function markAllRead() {
            fetch('mark_all_read.php', { method: 'POST' }).then(() => {
                location.reload();
            });
        }

        function deleteNotification(id) {
            if (confirm('Удалить уведомление?')) {
                fetch('delete_notification.php', {
                    method: 'POST',
                    headers: { 'Content-Type': 'application/x-www-form-urlencoded' },
                    body: 'id=' + id
                }).then(() => {
                    location.reload();
                });
            }
        }

        function clearAllNotifications() {
            if (confirm('Очистить все уведомления? Это действие нельзя отменить.')) {
                fetch('clear_notifications.php', { method: 'POST' }).then(() => {
                    location.reload();
                });
            }
        }

        function goToLink(id, link) {
            // Сначала отмечаем как прочитанное
            fetch('mark_notification_read.php', {
                method: 'POST',
                headers: { 'Content-Type': 'application/x-www-form-urlencoded' },
                body: 'id=' + id
            }).then(() => {
                // Затем переходим по ссылке
                window.location.href = link;
            });
        }

        // AJAX для одобрения/отклонения отзыва без перезагрузки
        function moderateFeedback(id, action) {
            if (!confirm('Вы уверены?')) return;
            
            fetch('moderate_feedback.php', {
                method: 'POST',
                headers: { 'Content-Type': 'application/x-www-form-urlencoded' },
                body: 'id=' + id + '&action=' + action
            }).then(response => response.json()).then(data => {
                if (data.success) {
                    const element = document.querySelector(`.feedback-item-${id}`);
                    if (element) {
                        element.remove();
                    }
                    showAlert(data.message, 'success');
                    const countElement = document.querySelector('.moderation-count');
                    if (countElement) {
                        let count = parseInt(countElement.textContent);
                        count--;
                        countElement.textContent = count;
                        if (count === 0) {
                            location.reload();
                        }
                    }
                } else {
                    showAlert(data.message, 'error');
                }
            });
        }

        function moderateRequest(id, action) {
            if (!confirm('Вы уверены?')) return;
            
            fetch('moderate_request.php', {
                method: 'POST',
                headers: { 'Content-Type': 'application/x-www-form-urlencoded' },
                body: 'id=' + id + '&action=' + action
            }).then(response => response.json()).then(data => {
                if (data.success) {
                    const element = document.querySelector(`.request-item-${id}`);
                    if (element) {
                        element.remove();
                    }
                    showAlert(data.message, 'success');
                    const countElement = document.querySelector('.requests-count');
                    if (countElement) {
                        let count = parseInt(countElement.textContent);
                        count--;
                        countElement.textContent = count;
                        if (count === 0) {
                            location.reload();
                        }
                    }
                } else {
                    showAlert(data.message, 'error');
                }
            });
        }

        function showAlert(message, type) {
            const alertDiv = document.createElement('div');
            alertDiv.className = `alert alert-${type}`;
            alertDiv.textContent = message;
            const container = document.querySelector('.container');
            if (container) {
                container.insertBefore(alertDiv, container.firstChild);
            }
            setTimeout(() => alertDiv.remove(), 3000);
        }

        // Выполняем после загрузки DOM
        document.addEventListener('DOMContentLoaded', function() {
            initTheme();
            
            const themeToggle = document.getElementById('theme-toggle-checkbox');
            if (themeToggle) {
                themeToggle.addEventListener('change', function() {
                    setTheme(this.checked ? 'light' : 'dark');
                });
            }
            
            // Закрытие dropdown при клике вне
            document.addEventListener('click', function(e) {
                const dropdown = document.getElementById('notificationsDropdown');
                const bell = document.querySelector('.notification-bell');
                if (dropdown && !dropdown.contains(e.target) && !bell?.contains(e.target)) {
                    dropdown.classList.remove('show');
                }
            });
            
            // Предотвращаем всплытие клика по колокольчику
            const bell = document.querySelector('.notification-bell');
            if (bell) {
                bell.addEventListener('click', function(e) {
                    e.stopPropagation();
                });
            }
        });
    </script>
</head>
<body>
    <div class="container">
        <div class="header">
            <div class="logo">
                <span class="logo-icon">👁️</span>
                <span>ОКУЛЮС</span>
                <span class="logo-dot">●</span>
            </div>
            
            <div class="nav">
                <a href="index.php" class="<?= $current_page == 'index.php' ? 'active' : '' ?>">🏠 Главная</a>
                <a href="feedback.php" class="<?= $current_page == 'feedback.php' ? 'active' : '' ?>">⭐ Отзывы</a>
                <?php if (isLoggedIn()): ?>
                    <?php if (isAdmin()): ?>
                        <a href="admin_panel.php" class="<?= $current_page == 'admin_panel.php' ? 'active' : '' ?>">👑 Админ-панель</a>
                    <?php else: ?>
                        <a href="cabinet.php" class="<?= $current_page == 'cabinet.php' ? 'active' : '' ?>">👤 Личный кабинет</a>
                    <?php endif; ?>
                    <a href="logout.php">🚪 Выход</a>
                <?php else: ?>
                    <a href="login.php" class="<?= $current_page == 'login.php' ? 'active' : '' ?>">🔐 Вход</a>
                    <a href="registration_request.php" class="<?= $current_page == 'registration_request.php' ? 'active' : '' ?>">📝 Заявка на регистрацию</a>
                <?php endif; ?>
            </div>
            
            <div style="display: flex; align-items: center; gap: 15px;">
                <!-- Колокольчик уведомлений -->
                <?php if (isLoggedIn()): ?>
                    <div class="notification-bell-wrapper">
                        <div class="notification-bell" onclick="toggleNotifications(event)">
                            <span class="bell-icon">🔔</span>
                            <?php if ($unread_count > 0): ?>
                                <span class="notification-badge"><?= $unread_count > 9 ? '9+' : $unread_count ?></span>
                            <?php endif; ?>
                        </div>
                        
                        <!-- Выпадающее меню уведомлений -->
                        <div class="notifications-dropdown" id="notificationsDropdown">
                            <div class="notifications-header">
                                <span>📬 Уведомления</span>
                                <div class="notifications-actions">
                                    <?php if ($unread_count > 0): ?>
                                        <button onclick="markAllRead()" class="notif-action-btn">✅ Все прочитаны</button>
                                    <?php endif; ?>
                                    <button onclick="clearAllNotifications()" class="notif-action-btn danger">🗑️ Очистить все</button>
                                </div>
                            </div>
                            <div class="notifications-list" id="notificationsList">
                                <?php if (empty($notifications)): ?>
                                    <div class="notification-empty">
                                        <span class="empty-icon">📭</span>
                                        <span>Нет уведомлений</span>
                                    </div>
                                <?php else: ?>
                                    <?php foreach ($notifications as $notif): ?>
                                        <div class="notification-item <?= $notif['is_read'] ? 'read' : 'unread' ?>" data-id="<?= $notif['id'] ?>">
                                            <div class="notification-icon">
                                                <?php if ($notif['type'] == 'success'): ?>✅
                                                <?php elseif ($notif['type'] == 'error'): ?>❌
                                                <?php elseif ($notif['type'] == 'warning'): ?>⚠️
                                                <?php else: ?>ℹ️
                                                <?php endif; ?>
                                            </div>
                                            <div class="notification-content">
                                                <div class="notification-title"><?= htmlspecialchars($notif['title']) ?></div>
                                                <div class="notification-message"><?= htmlspecialchars($notif['message']) ?></div>
                                                <div class="notification-time"><?= date('d.m.Y H:i', strtotime($notif['created_at'])) ?></div>
                                            </div>
                                            <div class="notification-actions">
                                                <?php if (!$notif['is_read']): ?>
                                                    <button onclick="markNotificationRead(<?= $notif['id'] ?>)" class="notif-btn" title="Отметить прочитанным">📖</button>
                                                <?php endif; ?>
                                                <button onclick="deleteNotification(<?= $notif['id'] ?>)" class="notif-btn delete" title="Удалить">✗</button>
                                                <?php if ($notif['link']): ?>
                                                    <button onclick="goToLink(<?= $notif['id'] ?>, '<?= $notif['link'] ?>')" class="notif-btn" title="Перейти">→</button>
                                                <?php endif; ?>
                                            </div>
                                        </div>
                                    <?php endforeach; ?>
                                <?php endif; ?>
                            </div>
                        </div>
                    </div>
                <?php endif; ?>
                
                <!-- Тумблер темы -->
                <div class="theme-switch-wrapper">
                    <span class="theme-icon">🌙</span>
                    <label class="theme-switch">
                        <input type="checkbox" id="theme-toggle-checkbox">
                        <span class="slider"></span>
                    </label>
                    <span class="theme-icon">☀️</span>
                </div>
            </div>
        </div>