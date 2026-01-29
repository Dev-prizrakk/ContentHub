<?php
require_once 'config.php';

// Проверяем авторизацию
if (!isset($_SESSION['user_id'])) {
    header('Location: auth.php');
    exit();
}

$userId = $_SESSION['user_id'];
?>

<!DOCTYPE html>
<html lang="ru">
<head>
    <meta charset="UTF-8">
    <meta name="viewport" content="width=device-width, initial-scale=1.0">
    <title>Персональные рекомендации | Content Hub</title>
    <link rel="stylesheet" href="css/style.css">
    <style>
        .recommendations-container {
            max-width: 1200px;
            margin: 0 auto;
            padding: 20px;
        }
        
        .recommendations-header {
            text-align: center;
            margin-bottom: 40px;
        }
        
        .recommendations-grid {
            display: grid;
            grid-template-columns: repeat(auto-fill, minmax(350px, 1fr));
            gap: 20px;
        }
        
        .recommendation-card {
            background: white;
            border-radius: 12px;
            padding: 24px;
            box-shadow: 0 4px 20px rgba(0, 0, 0, 0.08);
            transition: all 0.3s ease;
        }
        
        .recommendation-card:hover {
            transform: translateY(-4px);
            box-shadow: 0 8px 30px rgba(0, 0, 0, 0.12);
        }
        
        .match-reason {
            background: #e3f2fd;
            padding: 10px;
            border-radius: 8px;
            margin: 15px 0;
            font-size: 14px;
            color: #1976d2;
        }
        
        .confidence {
            display: inline-block;
            padding: 4px 12px;
            background: linear-gradient(90deg, #4CAF50, #8BC34A);
            color: white;
            border-radius: 20px;
            font-size: 14px;
            font-weight: bold;
        }
        
        .loading {
            text-align: center;
            padding: 40px;
            color: #666;
        }
        
        .refresh-btn {
            background: #667eea;
            color: white;
            border: none;
            padding: 10px 20px;
            border-radius: 8px;
            cursor: pointer;
            font-size: 16px;
            margin-bottom: 20px;
        }
    </style>
</head>
<body>
    <nav class="navbar">
        <div class="nav-container">
            <div class="nav-brand">
                <h2>Content Hub</h2>
            </div>
            <div class="nav-links">
                <a href="dashboard.php">Лента</a>
                <a href="recommendations.php" class="active">Рекомендации</a>
                <a href="profile.php">Профиль</a>
                <a href="logout.php" class="btn-logout">Выйти</a>
            </div>
        </div>
    </nav>

    <div class="recommendations-container">
        <div class="recommendations-header">
            <h1>🤖 Ваши персональные рекомендации</h1>
            <p>Алгоритмы машинного обучения подобрали контент специально для вас</p>
            <button class="refresh-btn" onclick="loadRecommendations()">🔄 Обновить рекомендации</button>
        </div>

        <div id="recommendations-list" class="loading">
            Загрузка рекомендаций...
        </div>
    </div>

    <script>
        function loadRecommendations() {
            const container = document.getElementById('recommendations-list');
            container.innerHTML = '<div class="loading">Загрузка рекомендаций...</div>';
            
            fetch('api/get_recommendations.php?limit=6')
                .then(response => response.json())
                .then(data => {
                    if (data.success && data.recommendations.length > 0) {
                        renderRecommendations(data.recommendations);
                    } else {
                        container.innerHTML = '<div class="loading">Пока нет рекомендаций. Просматривайте больше контента!</div>';
                    }
                })
                .catch(error => {
                    container.innerHTML = '<div class="loading">Ошибка загрузки рекомендаций. Попробуйте позже.</div>';
                    console.error('Error:', error);
                });
        }

        function renderRecommendations(recommendations) {
            const container = document.getElementById('recommendations-list');
            container.className = 'recommendations-grid';
            
            container.innerHTML = recommendations.map(item => `
                <div class="recommendation-card">
                    <div class="content-header">
                        <span class="content-type ${item.content_type}">
                            ${getTypeIcon(item.content_type)} ${item.content_type}
                        </span>
                        <span class="confidence">${item.personal_score}% релевантности</span>
                    </div>
                    
                    <h3 class="content-title">
                        <a href="${item.url}" target="_blank">${escapeHtml(item.title)}</a>
                    </h3>
                    
                    <p class="content-desc">${escapeHtml(item.description)}</p>
                    
                    <div class="match-reason">
                        📊 ${escapeHtml(item.match_reason)}
                    </div>
                    
                    <div class="content-tags">
                        ${item.tags.split(',').map(tag => 
                            `<span class="tag">${escapeHtml(tag.trim())}</span>`
                        ).join('')}
                    </div>
                    
                    <div class="content-footer">
                        <div class="content-actions">
                            <button class="btn-action like" onclick="trackInteraction(${item.id}, 'like', this)">👍 Нравится</button>
                            <button class="btn-action dislike" onclick="trackInteraction(${item.id}, 'dislike', this)">👎 Не интересно</button>
                            <button class="btn-action save" onclick="trackInteraction(${item.id}, 'save', this)">💾 Сохранить</button>
                        </div>
                    </div>
                </div>
            `).join('');
        }

        function getTypeIcon(type) {
            const icons = {
                'article': '📝',
                'video': '🎥',
                'news': '📰'
            };
            return icons[type] || '📄';
        }

        function escapeHtml(text) {
            const div = document.createElement('div');
            div.textContent = text;
            return div.innerHTML;
        }

        function trackInteraction(contentId, action, button) {
            fetch('api/track_interaction.php', {
                method: 'POST',
                headers: {
                    'Content-Type': 'application/json',
                },
                body: JSON.stringify({
                    content_id: contentId,
                    action: action
                })
            })
            .then(response => response.json())
            .then(data => {
                if (data.success) {
                    showNotification(`Контент ${getActionText(action)}!`);
                    button.disabled = true;
                    button.innerHTML += ' ✓';
                }
            })
            .catch(error => {
                console.error('Error:', error);
            });
        }

        function getActionText(action) {
            const actions = {
                'like': 'понравился',
                'dislike': 'не понравился',
                'save': 'сохранен'
            };
            return actions[action] || 'обработан';
        }

        function showNotification(message) {
            const notification = document.createElement('div');
            notification.innerHTML = `
                <div style="position: fixed; top: 20px; right: 20px; background: #10b981; color: white; 
                            padding: 12px 20px; border-radius: 8px; z-index: 10000; box-shadow: 0 4px 12px rgba(0,0,0,0.1);">
                    ${message}
                </div>
            `;
            document.body.appendChild(notification);
            setTimeout(() => notification.remove(), 3000);
        }

        // Загружаем рекомендации при загрузке страницы
        document.addEventListener('DOMContentLoaded', loadRecommendations);
    </script>
</body>
</html>