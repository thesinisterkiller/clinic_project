// Модальное окно для смены статуса
function showStatusModal(requestId, currentStatus) {
    const modal = document.getElementById('statusModal');
    const requestIdField = document.getElementById('modal_request_id');
    const newStatusSelect = document.getElementById('modal_new_status');
    const datetimeGroup = document.getElementById('modal_datetime_group');
    
    if (!modal || !requestIdField || !newStatusSelect) return;
    
    requestIdField.value = requestId;
    
    // Настраиваем опции в зависимости от текущего статуса
    newStatusSelect.innerHTML = '<option value="">Выберите новый статус...</option>';
    
    if (currentStatus === 'На посещение') {
        newStatusSelect.innerHTML += '<option value="Время забронировано">Время забронировано</option>';
        newStatusSelect.innerHTML += '<option value="Посещение перенесено">Посещение перенесено</option>';
    }
    if (currentStatus === 'Время забронировано' || currentStatus === 'Посещение перенесено') {
        newStatusSelect.innerHTML += '<option value="Услуга оказана">Услуга оказана</option>';
    }
    
    newStatusSelect.onchange = function() {
        if (datetimeGroup) {
            datetimeGroup.style.display = this.value === 'Посещение перенесено' ? 'block' : 'none';
        }
    };
    
    modal.classList.add('show');
}

function closeModal() {
    const modal = document.getElementById('statusModal');
    if (modal) {
        modal.classList.remove('show');
    }
}

// Показ уведомлений
function showAlert(message, type) {
    const alertDiv = document.createElement('div');
    alertDiv.className = `alert alert-${type}`;
    alertDiv.textContent = message;
    const container = document.querySelector('.container');
    if (container && container.firstChild) {
        container.insertBefore(alertDiv, container.firstChild);
    } else if (container) {
        container.appendChild(alertDiv);
    }
    setTimeout(() => alertDiv.remove(), 5000);
}

// Закрытие модалки по клику вне
document.addEventListener('DOMContentLoaded', function() {
    const modal = document.getElementById('statusModal');
    if (modal) {
        modal.onclick = function(e) {
            if (e.target === modal) closeModal();
        };
    }
});