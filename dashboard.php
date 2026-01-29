<?php
require_once 'config.php';

// Проверяем авторизацию
if (!isset($_SESSION['user_id'])) {
    header('Location: auth.php');
    exit();
}

// Получаем рекомендации
$userId = $_SESSION['user_id'];
$userInterests = $_SESSION['interests'] ?? '';

// Параметры пагинации
$page = isset($_GET['page']) ? (int)$_GET['page'] : 1;
$limit = 10;
$offset = ($page - 1) * $limit;

// Получаем рекомендованный контент
$stmt = $pdo->prepare("
    SELECT c.*, 
           (SELECT interaction_type FROM user_interactions 
            WHERE user_id = ? AND content_id = c.id 
            ORDER BY created_at DESC LIMIT 1) as user_interaction
    FROM content c
    ORDER BY c.engagement_score DESC, c.published_at DESC
    LIMIT ? OFFSET ?
");

$stmt->bindValue(1, $userId);
$stmt->bindValue(2, $limit, PDO::PARAM_INT);
$stmt->bindValue(3, $offset, PDO::PARAM_INT);
$stmt->execute();
$contentItems = $stmt->fetchAll();

// Для каждого контента вычисляем персональный скоринг
foreach ($contentItems as &$item) {
    $item['personal_score'] = calculateContentScore($userInterests, $item['tags'], $item['content_type']);
    $item['tags_array'] = explode(',', $item['tags']);
}
unset($item);

// Получаем общее количество контента для пагинации
$stmt = $pdo->query("SELECT COUNT(*) as total FROM content");
$totalItems = $stmt->fetch()['total'];
$totalPages = ceil($totalItems / $limit);
?>

<!DOCTYPE html>
<html lang="ru">
<head>
    <meta charset="UTF-8">
    <meta name="viewport" content="width=device-width, initial-scale=1.0">
    <title>Моя лента | Content Hub</title>
    <link rel="stylesheet" href="css/style.css">
</head>
<body>
    <nav class="navbar">
        <div class="nav-container">
            <div class="nav-brand">
                <h2>Content Hub</h2>
            </div>
            <div class="nav-links">
                <a href="dashboard.php" class="active">Лента</a>
                <a href="recommendations.php">Рекомендации</a>
                <a href="profile.php">Профиль</a>
                <a href="logout.php" class="btn-logout">Выйти</a>
            </div>
        </div>
    </nav>

    <div class="container">
        <div class="sidebar">
            <div class="user-info">
                <h3><?php echo htmlspecialchars($_SESSION['username']); ?></h3>
                <p><?php echo htmlspecialchars($_SESSION['email']); ?></p>
                <div class="interests">
                    <strong>Интересы:</strong>
                    <p><?php echo htmlspecialchars($_SESSION['interests']); ?></p>
                </div>
            </div>
            
            <div class="filters">
                <h4>Фильтры</h4>
                <div class="filter-group">
                    <label><input type="checkbox" checked> Статьи</label>
                    <label><input type="checkbox" checked> Видео</label>
                    <label><input type="checkbox" checked> Новости</label>
                </div>
                
                <div class="filter-group">
                    <label>Рекомендации:</label>
                    <select>
                        <option>Персональные</option>
                        <option>Популярные</option>
                        <option>Новые</option>
                    </select>
                </div>
            </div>
        </div>

        <main class="content-feed">
            <div class="feed-header">
                <h1>Ваша персональная лента</h1>
                <p>Подобрано специально для вас на основе ваших интересов</p>
            </div>

            <?php foreach ($contentItems as $item): ?>
            <div class="content-card" data-content-id="<?php echo $item['id']; ?>">
                <div class="content-header">
                    <span class="content-type <?php echo $item['content_type']; ?>">
                        <?php 
                        $typeIcons = [
                            'article' => '📝',
                            'video' => '🎥',
                            'news' => '📰'
                        ];
                        echo $typeIcons[$item['content_type']] . ' ' . $item['content_type'];
                        ?>
                    </span>
                    
                    <div class="content-meta">
                        <span class="score" title="Персональный рейтинг">
                            ⭐ <?php echo $item['personal_score']; ?>%
                        </span>
                        <?php if ($item['user_interaction']): ?>
                            <span class="interaction-indicator <?php echo $item['user_interaction']; ?>">
                                <?php 
                                $interactionIcons = [
                                    'like' => '👍',
                                    'save' => '💾',
                                    'view' => '👁️'
                                ];
                                echo $interactionIcons[$item['user_interaction']] ?? '✓';
                                ?>
                            </span>
                        <?php endif; ?>
                    </div>
                </div>

                <h3 class="content-title">
                    <a href="<?php echo htmlspecialchars($item['url']); ?>" target="_blank">
                        <?php echo htmlspecialchars($item['title']); ?>
                    </a>
                </h3>
                
                <p class="content-desc"><?php echo htmlspecialchars($item['description']); ?></p>
                
                <div class="content-tags">
                    <?php foreach ($item['tags_array'] as $tag): ?>
                        <span class="tag"><?php echo htmlspecialchars(trim($tag)); ?></span>
                    <?php endforeach; ?>
                </div>
                
                <div class="content-footer">
                    <div class="content-actions">
                        <button class="btn-action like" data-action="like">👍 Нравится</button>
                        <button class="btn-action dislike" data-action="dislike">👎 Не интересно</button>
                        <button class="btn-action save" data-action="save">💾 Сохранить</button>
                    </div>
                    
                    <div class="content-source">
                        <small>Источник: <?php echo htmlspecialchars($item['source']); ?></small>
                    </div>
                </div>
            </div>
            <?php endforeach; ?>

            <!-- Пагинация -->
            <?php if ($totalPages > 1): ?>
            <div class="pagination">
                <?php if ($page > 1): ?>
                    <a href="?page=<?php echo $page - 1; ?>">← Назад</a>
                <?php endif; ?>
                
                <?php for ($i = 1; $i <= min($totalPages, 5); $i++): ?>
                    <a href="?page=<?php echo $i; ?>" <?php echo $i === $page ? 'class="active"' : ''; ?>>
                        <?php echo $i; ?>
                    </a>
                <?php endfor; ?>
                
                <?php if ($page < $totalPages): ?>
                    <a href="?page=<?php echo $page + 1; ?>">Вперед →</a>
                <?php endif; ?>
            </div>
            <?php endif; ?>
        </main>
    </div>

    <script src="js/main.js"></script>
</body>
</html>