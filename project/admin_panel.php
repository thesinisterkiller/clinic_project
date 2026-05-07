<?php
require_once 'includes/config.php';
require_once 'includes/auth.php';
require_once 'includes/notifications.php';

requireAdmin();

$message = '';
$error = '';
// Одобрение заявки на регистрацию
if (isset($_GET['approve_request_id'])) {
    $request_id = (int)$_GET['approve_request_id'];
    
    $stmt = $conn->prepare("SELECT * FROM registration_requests WHERE id = ?");
    $stmt->bind_param("i", $request_id);
    $stmt->execute();
    $request = $stmt->get_result()->fetch_assoc();
    
    if ($request) {
        $stmt2 = $conn->prepare("INSERT INTO users (full_name, login, email, phone, password, role) VALUES (?, ?, ?, ?, ?, 'client')");
        $stmt2->bind_param("sssss", $request['full_name'], $request['login'], $request['email'], $request['phone'], $request['password']);
        if ($stmt2->execute()) {
            $conn->query("UPDATE registration_requests SET status = 'approved' WHERE id = $request_id");
            $message = 'Пользователь зарегистрирован';
            
            // Уведомление новому пользователю
            $new_user_id = $stmt2->insert_id;
            require_once 'includes/notifications.php';
            addNotification($new_user_id, 'Регистрация подтверждена', 'Ваша заявка на регистрацию одобрена! Теперь вы можете войти в систему.', 'success', 'login.php');
        }
    }
    header("Location: admin_panel.php");
    exit;
}

// Отклонение заявки на регистрацию
if (isset($_GET['reject_request_id'])) {
    $request_id = (int)$_GET['reject_request_id'];
    $conn->query("UPDATE registration_requests SET status = 'rejected' WHERE id = $request_id");
    $message = 'Заявка отклонена';
    header("Location: admin_panel.php");
    exit;
}
// Удаление пользователя
if (isset($_GET['delete_user_id'])) {
    $delete_id = (int)$_GET['delete_user_id'];
    $conn->query("DELETE FROM users WHERE id = $delete_id AND role != 'admin'");
    $message = 'Пользователь удалён';
    header("Location: admin_panel.php");
    exit;
}

// Обработка изменения статуса заявки
if ($_SERVER['REQUEST_METHOD'] === 'POST' && isset($_POST['change_status'])) {
    $request_id = (int)$_POST['request_id'];
    $new_status = $_POST['new_status'];
    $new_date = $_POST['new_date'] ?? null;
    $new_time = $_POST['new_time'] ?? null;
    
    // Получаем данные заявки и пользователя
    $stmt = $conn->prepare("SELECT r.*, u.full_name, u.login, u.id as user_id FROM requests r JOIN users u ON r.user_id = u.id WHERE r.id = ?");
    $stmt->bind_param("i", $request_id);
    $stmt->execute();
    $request = $stmt->get_result()->fetch_assoc();
    
    if (!$request) {
        $error = 'Заявка не найдена';
    } elseif ($request['status'] === 'На посещение' && $new_status === 'Время забронировано') {
        // Проверка на занятость времени
        $stmt = $conn->prepare("SELECT COUNT(*) as count FROM requests WHERE visit_date = ? AND visit_time = ? AND status NOT IN ('Услуга оказана', 'Посещение перенесено') AND id != ?");
        $stmt->bind_param("ssi", $request['visit_date'], $request['visit_time'], $request_id);
        $stmt->execute();
        $result = $stmt->get_result()->fetch_assoc();
        
        if ($result['count'] > 0) {
            $error = 'Это время уже занято другим клиентом';
        } else {
            $stmt = $conn->prepare("UPDATE requests SET status = ? WHERE id = ?");
            $stmt->bind_param("si", $new_status, $request_id);
            $stmt->execute();
            $message = 'Статус изменён';
            
            // Уведомление клиенту
            addNotification($request['user_id'], 'Статус заявки #' . $request_id . ' изменён', 'Ваша заявка теперь имеет статус "' . $new_status . '"', 'success', 'cabinet.php');
        }
    } elseif ($new_status === 'Посещение перенесено' && $new_date && $new_time) {
        // Проверка на занятость нового времени
        $stmt = $conn->prepare("SELECT COUNT(*) as count FROM requests WHERE visit_date = ? AND visit_time = ? AND status NOT IN ('Услуга оказана', 'Посещение перенесено') AND id != ?");
        $stmt->bind_param("ssi", $new_date, $new_time, $request_id);
        $stmt->execute();
        $result = $stmt->get_result()->fetch_assoc();
        
        if ($result['count'] > 0) {
            $error = 'Выбранное время занято';
        } else {
            $stmt = $conn->prepare("UPDATE requests SET status = ?, visit_date = ?, visit_time = ? WHERE id = ?");
            $stmt->bind_param("sssi", $new_status, $new_date, $new_time, $request_id);
            $stmt->execute();
            $message = 'Посещение перенесено';
            
            // Уведомление клиенту
            addNotification($request['user_id'], 'Заявка #' . $request_id . ' перенесена', 'Ваша заявка перенесена на ' . date('d.m.Y', strtotime($new_date)) . ' в ' . substr($new_time, 0, 5), 'warning', 'cabinet.php');
        }
    } elseif ($new_status === 'Услуга оказана') {
        $stmt = $conn->prepare("UPDATE requests SET status = ? WHERE id = ?");
        $stmt->bind_param("si", $new_status, $request_id);
        $stmt->execute();
        $message = 'Услуга оказана';
        
        // Уведомление клиенту
        addNotification($request['user_id'], 'Заявка #' . $request_id . ' завершена', 'Услуга по вашей заявке оказана. Спасибо, что выбрали нашу клинику!', 'success', 'cabinet.php');
    }
    
    if (!$error) {
        header("Location: admin_panel.php");
        exit;
    }
}

// Фильтрация заявок
$status_filter = $_GET['status'] ?? 'all';
$date_filter = $_GET['date_filter'] ?? 'all';
$sql = "SELECT r.*, u.full_name, u.login, u.phone FROM requests r JOIN users u ON r.user_id = u.id WHERE 1=1";

if ($status_filter !== 'all') {
    $sql .= " AND r.status = '" . $conn->real_escape_string($status_filter) . "'";
}
if ($date_filter === 'today') {
    $sql .= " AND r.visit_date = CURDATE()";
}

$sql .= " ORDER BY r.created_at DESC";
$requests_result = $conn->query($sql);
$requests = $requests_result ? $requests_result->fetch_all(MYSQLI_ASSOC) : [];

// Регистрация нового клиента
if ($_SERVER['REQUEST_METHOD'] === 'POST' && isset($_POST['register_client'])) {
    $full_name = trim($_POST['full_name']);
    $login = trim($_POST['login']);
    $email = trim($_POST['email']);
    $phone = trim($_POST['phone']);
    $password = $_POST['password'];
    
    if (!preg_match('/^[а-яА-ЯёЁ\s-]+$/u', $full_name)) {
        $error = 'ФИО должно содержать только кириллицу';
    } elseif (!preg_match('/^[a-zA-Z0-9]+$/', $login)) {
        $error = 'Логин может содержать только латиницу и цифры';
    } elseif (!filter_var($email, FILTER_VALIDATE_EMAIL)) {
        $error = 'Введите корректный email';
    } elseif (!preg_match('/^\+7\(\d{3}\)-\d{3}-\d{2}-\d{2}$/', $phone)) {
        $error = 'Телефон должен быть в формате +7(XXX)-XXX-XX-XX';
    } elseif (strlen($password) < 6) {
        $error = 'Пароль должен быть не менее 6 символов';
    } else {
        $stmt = $conn->prepare("SELECT id FROM users WHERE login = ?");
        $stmt->bind_param("s", $login);
        $stmt->execute();
        if ($stmt->get_result()->num_rows > 0) {
            $error = 'Логин уже занят';
        } else {
            $hashed_password = password_hash($password, PASSWORD_DEFAULT);
            $stmt = $conn->prepare("INSERT INTO users (full_name, login, email, phone, password, role) VALUES (?, ?, ?, ?, ?, 'client')");
            $stmt->bind_param("sssss", $full_name, $login, $email, $phone, $hashed_password);
            if ($stmt->execute()) {
                $message = 'Клиент зарегистрирован';
            } else {
                $error = 'Ошибка регистрации';
            }
        }
    }
    header("Location: admin_panel.php");
    exit;
}

require_once 'includes/header.php';
?>

<div class="container">
    <?php if ($message): ?>
        <div class="alert alert-success"><?= $message ?></div>
    <?php endif; ?>
    <?php if ($error): ?>
        <div class="alert alert-error"><?= $error ?></div>
    <?php endif; ?>

    <!-- Регистрация клиента -->
    <div class="card">
        <h2>👤 Регистрация нового клиента</h2>
        <form method="post">
            <div class="grid-2" style="gap: 20px;">
                <input type="text" name="full_name" placeholder="ФИО (кириллица)" required>
                <input type="text" name="login" placeholder="Логин" required>
                <input type="email" name="email" placeholder="Email" required>
                <input type="text" name="phone" placeholder="+7(XXX)-XXX-XX-XX" required>
                <input type="password" name="password" placeholder="Пароль (мин. 6 символов)" required>
            </div>
            <button type="submit" name="register_client" style="margin-top: 15px;">➕ Зарегистрировать</button>
        </form>
    </div>

    <!-- Фильтры -->
    <div class="card">
        <h2>📋 Управление заявками</h2>
        <div style="display: flex; gap: 15px; flex-wrap: wrap; margin-bottom: 20px;">
            <a href="?status=all" class="btn <?= $status_filter == 'all' ? 'active' : '' ?>">Все заявки</a>
            <a href="?status=На посещение" class="btn <?= $status_filter == 'На посещение' ? 'active' : '' ?>">На посещение</a>
            <a href="?status=Время забронировано" class="btn <?= $status_filter == 'Время забронировано' ? 'active' : '' ?>">Время забронировано</a>
            <a href="?status=Посещение перенесено" class="btn <?= $status_filter == 'Посещение перенесено' ? 'active' : '' ?>">Посещение перенесено</a>
            <a href="?status=Услуга оказана" class="btn <?= $status_filter == 'Услуга оказана' ? 'active' : '' ?>">Услуга оказана</a>
            <a href="?date_filter=today" class="btn btn-warning <?= $date_filter == 'today' ? 'active' : '' ?>">📅 Только сегодня</a>
            <a href="?date_filter=all" class="btn <?= $date_filter == 'all' ? 'active' : '' ?>">Все даты</a>
        </div>
    </div>
<!-- Заявки на регистрацию -->
<div class="card" style="margin-top: 30px;">
    <h2>📝 Заявки на регистрацию</h2>
    <?php
    $pending_requests = $conn->query("SELECT * FROM registration_requests WHERE status = 'pending' ORDER BY created_at ASC")->fetch_all(MYSQLI_ASSOC);
    ?>
    <?php if (empty($pending_requests)): ?>
        <p>Нет активных заявок на регистрацию</p>
    <?php else: ?>
        <?php foreach ($pending_requests as $req): ?>
            <div style="background: var(--bg-secondary); border-radius: 20px; padding: 20px; margin-bottom: 20px;">
                <p><strong>ФИО:</strong> <?= htmlspecialchars($req['full_name']) ?></p>
                <p><strong>Логин:</strong> <?= htmlspecialchars($req['login']) ?></p>
                <p><strong>Email:</strong> <?= htmlspecialchars($req['email']) ?></p>
                <p><strong>Телефон:</strong> <?= htmlspecialchars($req['phone']) ?></p>
                <p><strong>Дата подачи:</strong> <?= date('d.m.Y H:i', strtotime($req['created_at'])) ?></p>
                <div style="display: flex; gap: 15px; margin-top: 15px;">
                    <a href="?approve_request_id=<?= $req['id'] ?>" class="btn" onclick="return confirm('Подтвердить регистрацию пользователя?')">✅ Одобрить</a>
                    <a href="?reject_request_id=<?= $req['id'] ?>" class="btn btn-danger" onclick="return confirm('Отклонить заявку?')">❌ Отклонить</a>
                </div>
            </div>
        <?php endforeach; ?>
    <?php endif; ?>
</div>
    <!-- Список заявок -->
    <?php if (empty($requests)): ?>
        <div class="card">
            <p style="text-align: center; color: var(--text-secondary);">Нет заявок, соответствующих фильтрам</p>
        </div>
    <?php else: ?>
        <?php foreach ($requests as $request): ?>
            <div class="card">
                <h3>Заявка №<?= $request['id'] ?></h3>
                <p><strong>Клиент:</strong> <?= htmlspecialchars($request['full_name']) ?> (<?= htmlspecialchars($request['login']) ?>)</p>
                <p><strong>Телефон:</strong> <?= htmlspecialchars($request['phone']) ?></p>
                <p><strong>Дата:</strong> <?= date('d.m.Y', strtotime($request['visit_date'])) ?></p>
                <p><strong>Время:</strong> <?= substr($request['visit_time'], 0, 5) ?></p>
                <p><strong>Причина:</strong> <?= htmlspecialchars($request['reason_short']) ?></p>
                <p><strong>Полное описание:</strong> <?= nl2br(htmlspecialchars($request['reason_full'])) ?></p>
                <p><strong>Статус:</strong> 
                    <span class="status status-<?= 
                        $request['status'] === 'На посещение' ? 'pending' :
                        ($request['status'] === 'Время забронировано' ? 'booked' :
                        ($request['status'] === 'Посещение перенесено' ? 'postponed' : 'completed'))
                    ?>"><?= $request['status'] ?></span>
                </p>
                <p><strong>Создано:</strong> <?= date('d.m.Y H:i', strtotime($request['created_at'])) ?></p>
                
                <button type="button" class="btn" onclick="showStatusModal(<?= $request['id'] ?>, '<?= $request['status'] ?>')">✏️ Изменить статус</button>
            </div>
        <?php endforeach; ?>
    <?php endif; ?>

    <!-- Управление пользователями -->
    <div class="card" style="margin-top: 30px;">
        <h2>👥 Управление пользователями</h2>
        <div class="table-wrapper">
            <table>
                <thead>
                    <tr><th>ID</th><th>ФИО</th><th>Логин</th><th>Email</th><th>Роль</th><th>Действие</th></tr>
                </thead>
                <tbody>
                    <?php
                    $all_users = $conn->query("SELECT id, full_name, login, email, role FROM users ORDER BY id DESC");
                    while ($user = $all_users->fetch_assoc()):
                    ?>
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
                                <span style="opacity: 0.5;">Нельзя удалить</span>
                            <?php endif; ?>
                        </td>
                    </tr>
                    <?php endwhile; ?>
                </tbody>
            </table>
        </div>
    </div>
</div>

<!-- Модальное окно -->
<div id="statusModal" class="modal">
    <div class="modal-content">
        <div class="modal-header">
            <h3>✏️ Изменение статуса</h3>
            <button class="close-modal" onclick="closeModal()">&times;</button>
        </div>
        <form method="post">
            <input type="hidden" name="request_id" id="modal_request_id">
            <div class="form-group">
                <label>Новый статус</label>
                <select name="new_status" id="modal_new_status" required></select>
            </div>
            <div id="modal_datetime_group" class="form-group" style="display: none;">
                <label>Новая дата</label>
                <input type="date" name="new_date" min="<?= date('Y-m-d') ?>">
                <label style="margin-top: 10px;">Новое время</label>
                <input type="time" name="new_time" min="09:00" max="20:00">
            </div>
            <div class="modal-footer">
                <button type="button" class="btn-outline" onclick="closeModal()">Отмена</button>
                <button type="submit" name="change_status">Сохранить</button>
            </div>
        </form>
    </div>
</div>

<script>
function showStatusModal(requestId, currentStatus) {
    const modal = document.getElementById('statusModal');
    const requestIdField = document.getElementById('modal_request_id');
    const newStatusSelect = document.getElementById('modal_new_status');
    const datetimeGroup = document.getElementById('modal_datetime_group');
    
    if (!modal || !requestIdField || !newStatusSelect) return;
    
    requestIdField.value = requestId;
    
    newStatusSelect.innerHTML = '<option value="">Выберите новый статус...</option>';
    
    if (currentStatus === 'На посещение') {
        newStatusSelect.innerHTML += '<option value="Время забронировано">Время забронировано</option>';
        newStatusSelect.innerHTML += '<option value="Посещение перенесено">Посещение перенесено</option>';
    }
    if (currentStatus === 'Время забронировано' || currentStatus === 'Посещение перенесено') {
        newStatusSelect.innerHTML += '<option value="Услуга оказана">Услуга оказана</option>';
    }
    
    newStatusSelect.onchange = function() {
        datetimeGroup.style.display = this.value === 'Посещение перенесено' ? 'block' : 'none';
    };
    
    modal.classList.add('show');
}

function closeModal() {
    document.getElementById('statusModal').classList.remove('show');
}

document.addEventListener('DOMContentLoaded', function() {
    const modal = document.getElementById('statusModal');
    if (modal) {
        modal.onclick = function(e) {
            if (e.target === modal) closeModal();
        };
    }
});
</script>

<?php require_once 'includes/footer.php'; ?>