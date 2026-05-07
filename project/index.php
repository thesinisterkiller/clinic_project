<?php
require_once 'includes/config.php';
require_once 'includes/auth.php';
require_once 'includes/header.php';
?>

<!-- Герой секция -->
<div style="text-align: center; padding: 80px 20px; background: var(--bg-card); border-radius: 40px; margin-bottom: 40px; border: 1px solid var(--border);">
    <h1 style="font-size: 52px; margin-bottom: 20px; background: var(--gradient); -webkit-background-clip: text; background-clip: text; -webkit-text-fill-color: transparent;">Верните зрение</h1>
    <p style="font-size: 20px; color: var(--text-secondary);">Современная диагностика и лечение глаз</p>
    <?php if (!isLoggedIn()): ?>
        <div style="margin-top: 32px;">
            <a href="register.php" class="btn" style="text-decoration: none;">Записаться на приём →</a>
        </div>
    <?php else: ?>
        <div style="margin-top: 32px;">
            <a href="create_request.php" class="btn" style="text-decoration: none;">Записаться на приём →</a>
        </div>
    <?php endif; ?>
</div>

<div class="grid-2">
    <div class="glass-card" style="text-align: center;">
        <div style="font-size: 48px; margin-bottom: 16px;">🕐</div>
        <h3>Режим работы</h3>
        <p>Пн-Вс: 9:00 - 20:00</p>
    </div>
    <div class="glass-card" style="text-align: center;">
        <div style="font-size: 48px; margin-bottom: 16px;">📍</div>
        <h3>Адрес</h3>
        <p>г. Москва, ул. Медицинская, 15</p>
    </div>
    <div class="glass-card" style="text-align: center;">
        <div style="font-size: 48px; margin-bottom: 16px;">📞</div>
        <h3>Контакты</h3>
        <p>+7 (495) 123-45-67</p>
    </div>
    <div class="glass-card" style="text-align: center;">
        <div style="font-size: 48px; margin-bottom: 16px;">👁️</div>
        <h3>Специалисты</h3>
        <p>Офтальмологи высшей категории</p>
    </div>
</div>

<?php require_once 'includes/footer.php'; ?>