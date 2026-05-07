<?php
require_once 'includes/config.php';
require_once 'includes/auth.php';  // Сначала подключаем auth.php
require_once 'includes/notifications.php';  // Потом notifications.php

$error = '';
$success = '';

// Удаление отзыва администратором
if (isset($_GET['delete_feedback_id']) && isAdmin()) {
    $delete_id = (int)$_GET['delete_feedback_id'];
    $stmt = $conn->prepare("SELECT photo FROM feedback WHERE id = ?");
    $stmt->bind_param("i", $delete_id);
    $stmt->execute();
    $fb = $stmt->get_result()->fetch_assoc();
    
    if ($fb && $fb['photo']) {
        $photo_path = 'uploads/' . $fb['photo'];
        if (file_exists($photo_path)) unlink($photo_path);
    }
    
    $conn->query("DELETE FROM feedback WHERE id = $delete_id");
    header("Location: feedback.php");
    exit;
}

// Удаление пользователя администратором
if (isset($_GET['delete_user_id']) && isAdmin()) {
    $delete_id = (int)$_GET['delete_user_id'];
    if ($delete_id != $_SESSION['user_id']) {
        $conn->query("DELETE FROM users WHERE id = $delete_id AND role != 'admin'");
    }
    header("Location: feedback.php");
    exit;
}

// Получаем данные пользователя для формы
$user_data = null;
if (isLoggedIn()) {
    $stmt = $conn->prepare("SELECT full_name, phone FROM users WHERE id = ?");
    $stmt->bind_param("i", $_SESSION['user_id']);
    $stmt->execute();
    $user_data = $stmt->get_result()->fetch_assoc();
}

// Обработка отправки отзыва (только для авторизованных)
if ($_SERVER['REQUEST_METHOD'] === 'POST' && isset($_POST['submit_feedback']) && isLoggedIn()) {
    // Берем ФИО из сессии или из формы (если пользователь хочет изменить)
    $full_name = !empty($_POST['full_name']) ? trim($_POST['full_name']) : $user_data['full_name'];
    $phone = !empty($_POST['phone']) ? trim($_POST['phone']) : null;
    $review = trim($_POST['review']);
    $rating = (int)$_POST['rating'];
    $is_anonymous = isset($_POST['is_anonymous']) ? 1 : 0;
    $agreement = isset($_POST['agreement']);
    
    if (strlen($review) < 20) {
        $error = 'Отзыв должен содержать не менее 20 символов';
    } elseif ($rating < 1 || $rating > 5) {
        $error = 'Выберите оценку от 1 до 5 звёзд';
    } elseif (!$agreement) {
        $error = 'Необходимо согласие на обработку персональных данных';
    } else {
        // Валидация телефона (если указан)
        if ($phone && !preg_match('/^\+7\(\d{3}\)-\d{3}-\d{2}-\d{2}$/', $phone)) {
            $error = 'Телефон должен быть в формате +7(XXX)-XXX-XX-XX';
        }
    }
    
    $photo_name = null;
    if (!$error && isset($_FILES['photo']) && $_FILES['photo']['error'] === UPLOAD_ERR_OK) {
        $allowed = ['jpg', 'jpeg', 'png'];
        $file_ext = strtolower(pathinfo($_FILES['photo']['name'], PATHINFO_EXTENSION));
        
        if (in_array($file_ext, $allowed)) {
            $photo_name = time() . '_' . uniqid() . '.' . $file_ext;
            $upload_path = 'uploads/' . $photo_name;
            if (!is_dir('uploads')) mkdir('uploads', 0777, true);
            move_uploaded_file($_FILES['photo']['tmp_name'], $upload_path);
        } else {
            $error = 'Фото должно быть в формате JPG, JPEG или PNG';
        }
    }
    
    if (!$error) {
        $user_id = $_SESSION['user_id'];
        $display_name = $is_anonymous ? 'Анонимно' : $full_name;
        
        // Телефон может быть NULL
        $stmt = $conn->prepare("INSERT INTO feedback (full_name, phone, review, rating, is_anonymous, photo, status, user_id) VALUES (?, ?, ?, ?, ?, ?, 'pending', ?)");
        $stmt->bind_param("sssiiss", $display_name, $phone, $review, $rating, $is_anonymous, $photo_name, $user_id);
        
        if ($stmt->execute()) {
            $success = 'Отзыв отправлен на модерацию';
            
            // Уведомление администраторам
            $stmt2 = $conn->prepare("SELECT id FROM users WHERE role = 'admin'");
            $stmt2->execute();
            $admins = $stmt2->get_result()->fetch_all(MYSQLI_ASSOC);
            
            foreach ($admins as $admin) {
                addNotification($admin['id'], 'Новый отзыв на модерацию', 'Пользователь ' . $display_name . ' оставил отзыв. Требуется модерация.', 'info', 'feedback.php');
            }
            
            $_POST = [];
        } else {
            $error = 'Ошибка отправки отзыва: ' . $conn->error;
        }
        $stmt->close();
    }
}

// Получение одобренных отзывов
$approved_feedback = $conn->query("SELECT * FROM feedback WHERE status = 'approved' ORDER BY rating DESC, created_at DESC")->fetch_all(MYSQLI_ASSOC);

// Для администратора
$moderate_feedback = [];
$all_users = [];
$pending_requests = [];

if (isAdmin()) {
    $moderate_feedback = $conn->query("SELECT * FROM feedback WHERE status = 'pending' ORDER BY created_at ASC")->fetch_all(MYSQLI_ASSOC);
    $all_users = $conn->query("SELECT id, full_name, login, email, phone, role, created_at FROM users ORDER BY id DESC")->fetch_all(MYSQLI_ASSOC);
    $pending_requests = $conn->query("SELECT * FROM registration_requests WHERE status = 'pending' ORDER BY created_at ASC")->fetch_all(MYSQLI_ASSOC);
}

require_once 'includes/header.php';
?>

<div class="container">
    <div class="grid-2">
        <!-- Форма отправки отзыва (только для авторизованных) -->
        <?php if (isLoggedIn()): ?>
            <div class="glass-card" style="padding: 30px;">
                <h2 style="margin-bottom: 20px;">✍️ Оставить отзыв</h2>
                
                <?php if ($error): ?>
                    <div class="alert alert-error"><?= htmlspecialchars($error) ?></div>
                <?php endif; ?>
                <?php if ($success): ?>
                    <div class="alert alert-success"><?= htmlspecialchars($success) ?></div>
                <?php endif; ?>
                
                <form method="post" enctype="multipart/form-data">
                    <div class="form-group">
                        <label>👤 Ваше ФИО</label>
                        <input type="text" name="full_name" value="<?= htmlspecialchars($user_data['full_name'] ?? '') ?>" placeholder="Оставьте пустым, чтобы использовать ФИО из профиля">
                        <small style="color: var(--text-secondary); font-size: 12px;">Если не менять, будет использовано ФИО из вашего профиля</small>
                    </div>
                    <div class="form-group">
                        <label>📞 Телефон (необязательно)</label>
                        <input type="text" name="phone" placeholder="+7(999)-123-45-67" value="<?= htmlspecialchars($_POST['phone'] ?? $user_data['phone'] ?? '') ?>">
                        <small style="color: var(--text-secondary); font-size: 12px;">Формат: +7(XXX)-XXX-XX-XX</small>
                    </div>
                    <div class="form-group">
                        <label>⭐ Ваша оценка</label>
                        <div class="rating">
                            <input type="radio" name="rating" value="5" id="star5" <?= (isset($_POST['rating']) && $_POST['rating'] == 5) ? 'checked' : '' ?>><label for="star5">★</label>
                            <input type="radio" name="rating" value="4" id="star4" <?= (isset($_POST['rating']) && $_POST['rating'] == 4) ? 'checked' : '' ?>><label for="star4">★</label>
                            <input type="radio" name="rating" value="3" id="star3" <?= (isset($_POST['rating']) && $_POST['rating'] == 3) ? 'checked' : '' ?>><label for="star3">★</label>
                            <input type="radio" name="rating" value="2" id="star2" <?= (isset($_POST['rating']) && $_POST['rating'] == 2) ? 'checked' : '' ?>><label for="star2">★</label>
                            <input type="radio" name="rating" value="1" id="star1" <?= (isset($_POST['rating']) && $_POST['rating'] == 1) ? 'checked' : '' ?>><label for="star1">★</label>
                        </div>
                    </div>
                    <div class="form-group">
                        <label>📝 Ваш отзыв (минимум 20 символов)</label>
                        <textarea name="review" rows="4" required placeholder="Расскажите о вашем опыте..."><?= htmlspecialchars($_POST['review'] ?? '') ?></textarea>
                    </div>
                    <div class="form-group">
                        <label class="checkbox-label">
                            <input type="checkbox" name="is_anonymous" <?= isset($_POST['is_anonymous']) ? 'checked' : '' ?>>
                            <span>🙈 Оставить анонимно (имя не будет отображаться)</span>
                        </label>
                    </div>
                    <div class="form-group">
                        <label>🖼️ Фото (необязательно, JPG, JPEG, PNG)</label>
                        <input type="file" name="photo" accept="image/jpeg,image/jpg,image/png">
                    </div>
                    <div class="form-group">
                        <label class="checkbox-label">
                            <input type="checkbox" name="agreement" required <?= isset($_POST['agreement']) ? 'checked' : '' ?>>
                            <span>Я согласен на обработку персональных данных</span>
                        </label>
                    </div>
                    <button type="submit" name="submit_feedback">📨 Отправить отзыв</button>
                </form>
            </div>
        <?php else: ?>
            <div class="glass-card" style="padding: 30px; text-align: center;">
                <div style="font-size: 48px; margin-bottom: 16px;">🔒</div>
                <h3 style="margin-bottom: 16px;">Оставлять отзывы могут только авторизованные пользователи</h3>
                <p style="margin-bottom: 24px; color: var(--text-secondary);">Пожалуйста, войдите или зарегистрируйтесь, чтобы поделиться своим опытом</p>
                <div style="display: flex; gap: 16px; justify-content: center;">
                    <a href="login.php" class="btn">🔐 Войти</a>
                    <a href="registration_request.php" class="btn btn-outline">📝 Подать заявку на регистрацию</a>
                </div>
            </div>
        <?php endif; ?>
        
        <!-- Отзывы -->
        <div class="glass-card" style="padding: 30px; max-height: 600px; overflow-y: auto;">
            <h2>⭐ Отзывы пациентов</h2>
            <p style="margin-bottom: 20px; color: var(--text-secondary);"><?= count($approved_feedback) ?> отзывов</p>
            
            <?php if (empty($approved_feedback)): ?>
                <p>Пока нет отзывов. Будьте первым!</p>
            <?php else: ?>
                <?php foreach ($approved_feedback as $fb): ?>
                    <div class="feedback-card fade-up" style="background: var(--bg-secondary); border-radius: 20px; padding: 20px; margin-bottom: 20px;">
                        <div class="flex-between">
                            <strong style="font-size: 18px;"><?= $fb['is_anonymous'] ? '🙈 Анонимно' : htmlspecialchars($fb['full_name']) ?></strong>
                            <?php if (isAdmin()): ?>
                                <a href="?delete_feedback_id=<?= $fb['id'] ?>" class="btn btn-danger" style="padding: 6px 12px; font-size: 12px;" onclick="return confirm('Удалить отзыв?')">🗑️ Удалить</a>
                            <?php endif; ?>
                        </div>
                        <div class="stars-display">
                            <?php for ($i = 1; $i <= 5; $i++): ?>
                                <?php if ($i <= $fb['rating']): ?>
                                    <span class="star-filled">★</span>
                                <?php else: ?>
                                    <span class="star-empty">★</span>
                                <?php endif; ?>
                            <?php endfor; ?>
                        </div>
                        <p style="margin: 10px 0;"><?= nl2br(htmlspecialchars($fb['review'])) ?></p>
                        <?php if ($fb['photo']): ?>
                            <img src="uploads/<?= htmlspecialchars($fb['photo']) ?>" style="max-width: 150px; border-radius: 16px; margin-top: 10px;">
                        <?php endif; ?>
                        <small style="color: var(--text-secondary);"><?= date('d.m.Y H:i', strtotime($fb['created_at'])) ?></small>
                    </div>
                <?php endforeach; ?>
            <?php endif; ?>
        </div>
    </div>

    <!-- Модерация отзывов для администратора -->
    <?php if (isAdmin() && !empty($moderate_feedback)): ?>
        <div class="glass-card" style="margin-top: 30px; padding: 30px;">
            <h2>🔒 Модерация отзывов (на проверке: <span class="moderation-count"><?= count($moderate_feedback) ?></span>)</h2>
            <?php foreach ($moderate_feedback as $fb): ?>
                <div class="feedback-item-<?= $fb['id'] ?> feedback-card" style="background: rgba(245, 158, 11, 0.1); border-radius: 20px; padding: 20px; margin-bottom: 20px;">
                    <p><strong><?= $fb['is_anonymous'] ? '🙈 Анонимно' : htmlspecialchars($fb['full_name']) ?></strong> <?= $fb['phone'] ? '(тел: ' . htmlspecialchars($fb['phone']) . ')' : '' ?></p>
                    <div class="stars-display">
                        <?php for ($i = 1; $i <= 5; $i++): ?>
                            <?php if ($i <= $fb['rating']): ?>
                                <span class="star-filled">★</span>
                            <?php else: ?>
                                <span class="star-empty">★</span>
                            <?php endif; ?>
                        <?php endfor; ?>
                    </div>
                    <p><?= nl2br(htmlspecialchars($fb['review'])) ?></p>
                    <?php if ($fb['photo']): ?>
                        <img src="uploads/<?= htmlspecialchars($fb['photo']) ?>" style="max-width: 150px; border-radius: 16px;">
                    <?php endif; ?>
                    <div class="flex gap-2" style="margin-top: 15px;">
                        <button onclick="moderateFeedback(<?= $fb['id'] ?>, 'approve')" class="btn">✅ Одобрить</button>
                        <button onclick="moderateFeedback(<?= $fb['id'] ?>, 'reject')" class="btn btn-danger">❌ Отклонить</button>
                    </div>
                </div>
            <?php endforeach; ?>
        </div>
    <?php endif; ?>
    
    <!-- Заявки на регистрацию для администратора -->
    <?php if (isAdmin() && !empty($pending_requests)): ?>
        <div class="glass-card" style="margin-top: 30px; padding: 30px;">
            <h2>📝 Заявки на регистрацию (ожидают: <span class="requests-count"><?= count($pending_requests) ?></span>)</h2>
            <?php foreach ($pending_requests as $req): ?>
                <div class="request-item-<?= $req['id'] ?> feedback-card" style="background: rgba(59, 130, 246, 0.1); border-radius: 20px; padding: 20px; margin-bottom: 20px;">
                    <p><strong>ФИО:</strong> <?= htmlspecialchars($req['full_name']) ?></p>
                    <p><strong>Логин:</strong> <?= htmlspecialchars($req['login']) ?></p>
                    <p><strong>Email:</strong> <?= htmlspecialchars($req['email']) ?></p>
                    <p><strong>Телефон:</strong> <?= htmlspecialchars($req['phone']) ?></p>
                    <p><strong>Дата подачи:</strong> <?= date('d.m.Y H:i', strtotime($req['created_at'])) ?></p>
                    <div class="flex gap-2" style="margin-top: 15px;">
                        <button onclick="moderateRequest(<?= $req['id'] ?>, 'approve')" class="btn">✅ Одобрить регистрацию</button>
                        <button onclick="moderateRequest(<?= $req['id'] ?>, 'reject')" class="btn btn-danger">❌ Отклонить</button>
                    </div>
                </div>
            <?php endforeach; ?>
        </div>
    <?php endif; ?>

    <!-- Управление пользователями (только админ) -->
    <?php if (isAdmin() && !empty($all_users)): ?>
        <div class="glass-card" style="margin-top: 30px; padding: 30px; overflow-x: auto;">
            <h2>👥 Управление пользователями</h2>
            <div class="table-wrapper">
                <table style="width: 100%;">
                    <thead>
                        <tr><th>ID</th><th>ФИО</th><th>Логин</th><th>Email</th><th>Роль</th><th>Действие</th>
                    </thead>
                    <tbody>
                        <?php foreach ($all_users as $user): ?>
                            <tr>
                                <td><?= $user['id'] ?></td>
                                <td><?= htmlspecialchars($user['full_name']) ?></td>
                                <td><?= htmlspecialchars($user['login']) ?></td>
                                <td><?= htmlspecialchars($user['email']) ?></td>
                                <td><?= $user['role'] === 'admin' ? '👑 Админ' : '👤 Клиент' ?></td>
                                <td>
                                    <?php if ($user['role'] !== 'admin'): ?>
                                        <a href="?delete_user_id=<?= $user['id'] ?>" class="btn btn-danger" style="padding: 6px 12px; font-size: 12px;" onclick="return confirm('Удалить пользователя?')">🗑️ Удалить</a>
                                    <?php else: ?>
                                        <span style="opacity: 0.5;">—</span>
                                    <?php endif; ?>
                                </td>
                            </tr>
                        <?php endforeach; ?>
                    </tbody>
                </table>
            </div>
        </div>
    <?php endif; ?>
</div>

<?php require_once 'includes/footer.php'; ?>