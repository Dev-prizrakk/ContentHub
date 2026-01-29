// Обработка действий пользователя
document.addEventListener('DOMContentLoaded', function() {
    // Обработка лайков/дизлайков/сохранений
    document.querySelectorAll('.btn-action').forEach(button => {
        button.addEventListener('click', function() {
            const contentId = this.closest('.content-card').dataset.contentId;
            const action = this.dataset.action;
            
            trackInteraction(contentId, action);
            
            // Визуальная обратная связь
            this.style.transform = 'scale(0.95)';
            this.style.opacity = '0.7';
            
            setTimeout(() => {
                this.style.transform = '';
                this.style.opacity = '';
                
                // Показываем подтверждение
                showNotification(`Контент ${getActionText(action)}!`);
                
                // Обновляем индикатор на карточке
                updateInteractionIndicator(contentId, action);
            }, 200);
        });
    });
    
    // Фильтрация контента
    document.querySelectorAll('.filter-group input[type="checkbox"]').forEach(checkbox => {
        checkbox.addEventListener('change', function() {
            filterContent();
        });
    });
});

// Отслеживание взаимодействий
function trackInteraction(contentId, actionType) {
    fetch('api/track_interaction.php', {
        method: 'POST',
        headers: {
            'Content-Type': 'application/json',
        },
        body: JSON.stringify({
            content_id: contentId,
            action: actionType
        })
    })
    .then(response => response.json())
    .then(data => {
        if (!data.success) {
            console.error('Ошибка при сохранении взаимодействия:', data.error);
        }
    })
    .catch(error => {
        console.error('Ошибка:', error);
    });
}

// Фильтрация контента
function filterContent() {
    const checkedTypes = Array.from(
        document.querySelectorAll('.filter-group input[type="checkbox"]:checked')
    ).map(cb => {
        const label = cb.closest('label').textContent.trim();
        return label === 'Статьи' ? 'article' : 
               label === 'Видео' ? 'video' : 'news';
    });
    
    document.querySelectorAll('.content-card').forEach(card => {
        const contentType = card.querySelector('.content-type').classList[1];
        const isVisible = checkedTypes.includes(contentType);
        card.style.display = isVisible ? 'block' : 'none';
    });
}

// Уведомления
function showNotification(message) {
    const notification = document.createElement('div');
    notification.className = 'notification';
    notification.innerHTML = `
        <div style="position: fixed; top: 20px; right: 20px; background: #10b981; color: white; 
                    padding: 12px 20px; border-radius: 8px; z-index: 10000; box-shadow: 0 4px 12px rgba(0,0,0,0.1);">
            ${message}
        </div>
    `;
    
    document.body.appendChild(notification);
    
    setTimeout(() => {
        notification.remove();
    }, 3000);
}

// Вспомогательные функции
function getActionText(action) {
    const actions = {
        'like': 'понравился',
        'dislike': 'не понравился',
        'save': 'сохранен'
    };
    return actions[action] || 'обработан';
}

function updateInteractionIndicator(contentId, action) {
    const card = document.querySelector(`[data-content-id="${contentId}"]`);
    const meta = card.querySelector('.content-meta');
    
    // Удаляем старый индикатор
    const oldIndicator = card.querySelector('.interaction-indicator');
    if (oldIndicator) oldIndicator.remove();
    
    // Добавляем новый
    const indicator = document.createElement('span');
    indicator.className = `interaction-indicator ${action}`;
    
    const icons = {
        'like': '👍',
        'dislike': '👎',
        'save': '💾'
    };
    
    indicator.textContent = icons[action] || '✓';
    indicator.title = action === 'like' ? 'Понравилось' : 
                     action === 'dislike' ? 'Не понравилось' : 'Сохранено';
    
    meta.appendChild(indicator);
}