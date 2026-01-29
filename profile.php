<?php
require_once 'config.php';

// Проверяем авторизацию
if (!isset($_SESSION['user_id'])) {
    header('Location: auth.php');
    exit();
}

$userId = $_SESSION['user_id'];
$message = '';
$error = '';

// Обработка обновления профиля
if ($_SERVER['REQUEST_METHOD'] === 'POST') {
    $newInterests = $_POST['interests'] ?? '';
    
    try {
        $stmt = $pdo->prepare("UPDATE users SET interests = ? WHERE id = ?");
        $stmt->execute([$newInterests, $userId]);
        
        $_SESSION['interests'] = $newInterests;
        $message = "Интересы успешно обновлены!";
        
        // Обновляем рекомендации после изменения интересов
        $stmt = $pdo->prepare("DELETE FROM recommendations WHERE user_id = ?");
        $stmt->execute([$userId]);
        
    } catch (Exception $e) {
        $error = "Ошибка при обновлении профиля: " . $e->getMessage();
    }
}

// Получаем статистику пользователя
$stats = [];

// Количество просмотренных материалов
$stmt = $pdo->prepare("SELECT COUNT(*) as count FROM user_interactions WHERE user_id = ?");
$stmt->execute([$userId]);
$stats['viewed'] = $stmt->fetch()['count'];

// Количество лайков
$stmt = $pdo->prepare("SELECT COUNT(*) as count FROM user_interactions WHERE user_id = ? AND interaction_type = 'like'");
$stmt->execute([$userId]);
$stats['likes'] = $stmt->fetch()['count'];

// Количество сохранений
$stmt = $pdo->prepare("SELECT COUNT(*) as count FROM user_interactions WHERE user_id = ? AND interaction_type = 'save'");
$stmt->execute([$userId]);
$stats['saved'] = $stmt->fetch()['count'];

// Самые популярные теги пользователя
$stmt = $pdo->prepare("
    SELECT c.tags, COUNT(*) as count 
    FROM user_interactions ui 
    JOIN content c ON ui.content_id = c.id 
    WHERE ui.user_id = ? AND ui.interaction_type IN ('like', 'save')
    GROUP BY c.tags 
    ORDER BY count DESC 
    LIMIT 5
");
$stmt->execute([$userId]);
$popularTags = $stmt->fetchAll();
?>

<!DOCTYPE html>
<html lang="ru">
<head>
    <meta charset="UTF-8">
    <meta name="viewport" content="width=device-width, initial-scale=1.0">
    <title>Профиль | Content Hub</title>
    <link rel="stylesheet" href="css/style.css">
    <style>
        .profile-container {
            max-width: 1200px;
            margin: 0 auto;
            padding: 20px;
        }
        
        .profile-header {
            background: white;
            border-radius: 12px;
            padding: 30px;
            margin-bottom: 20px;
            box-shadow: 0 4px 20px rgba(0, 0, 0, 0.08);
        }
        
        .profile-stats {
            display: grid;
            grid-template-columns: repeat(auto-fit, minmax(200px, 1fr));
            gap: 20px;
            margin: 30px 0;
        }
        
        .stat-card {
            background: white;
            padding: 20px;
            border-radius: 12px;
            text-align: center;
            box-shadow: 0 4px 20px rgba(0, 0, 0, 0.08);
        }
        
        .stat-number {
            font-size: 36px;
            font-weight: bold;
            color: #667eea;
            margin-bottom: 10px;
        }
        
        .stat-label {
            color: #666;
            font-size: 14px;
        }
        
        .profile-form {
            background: white;
            border-radius: 12px;
            padding: 30px;
            box-shadow: 0 4px 20px rgba(0, 0, 0, 0.08);
        }
        
        .popular-tags {
            display: flex;
            flex-wrap: wrap;
            gap: 10px;
            margin-top: 20px;
        }
        
        .popular-tag {
            background: linear-gradient(135deg, #667eea, #764ba2);
            color: white;
            padding: 8px 16px;
            border-radius: 20px;
            font-size: 14px;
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
                <a href="recommendations.php">Рекомендации</a>
                <a href="profile.php" class="active">Профиль</a>
                <a href="logout.php" class="btn-logout">Выйти</a>
            </div>
        </div>
    </nav>

    <div class="profile-container">
        <div class="profile-header">
            <h1>👤 Ваш профиль</h1>
            <p>Управляйте своими интересами и просматривайте статистику</p>
        </div>

        <?php if ($message): ?>
            <div class="alert" style="background: #d4edda; color: #155724; padding: 12px; border-radius: 8px; margin-bottom: 20px;">
                <?php echo htmlspecialchars($message); ?>
            </div>
        <?php endif; ?>

        <?php if ($error): ?>
            <div class="alert error">
                <?php echo htmlspecialchars($error); ?>
            </div>
        <?php endif; ?>

        <div class="profile-stats">
            <div class="stat-card">
                <div class="stat-number"><?php echo $stats['viewed']; ?></div>
                <div class="stat-label">Просмотрено материалов</div>
            </div>
            
            <div class="stat-card">
                <div class="stat-number"><?php echo $stats['likes']; ?></div>
                <div class="stat-label">Понравившихся материалов</div>
            </div>
            
            <div class="stat-card">
                <div class="stat-number"><?php echo $stats['saved']; ?></div>
                <div class="stat-label">Сохраненных материалов</div>
            </div>
            
            <div class="stat-card">
                <div class="stat-number">
                    <?php 
                    $days = isset($_SESSION['user_id']) ? 
                        (time() - strtotime('2024-01-01')) / (60 * 60 * 24) : 0;
                    echo floor($days);
                    ?>
                </div>
                <div class="stat-label">Дней с нами</div>
            </div>
        </div>

        <div class="profile-form">
            <h2>Ваши интересы</h2>
            <p style="color: #666; margin-bottom: 20px;">
                Укажите ключевые слова через запятую. Система будет использовать их для подбора контента.
            </p>
            
            <form method="POST" action="">
                <div class="form-group">
                    <label for="interests">Интересы (через запятую)</label>
                    <textarea id="interests" name="interests" rows="4" 
                              placeholder="машинное обучение, программирование, наука, технологии, искусственный интеллект"
                              style="width: 100%; padding: 12px; border: 2px solid #e5e5e5; border-radius: 8px; font-size: 16px;"><?php 
                        echo htmlspecialchars($_SESSION['interests'] ?? ''); 
                    ?></textarea>
                </div>
                
                <button type="submit" class="btn btn-primary" style="width: auto; padding: 12px 40px;">
                    💾 Сохранить изменения
                </button>
            </form>
            
            <?php if (!empty($popularTags)): ?>
                <h3 style="margin-top: 30px;">Ваши популярные теги:</h3>
                <div class="popular-tags">
                    <?php foreach ($popularTags as $tagRow): 
                        $tags = explode(',', $tagRow['tags']);
                        foreach ($tags as $tag):
                            if (trim($tag)): ?>
                                <span class="popular-tag"><?php echo htmlspecialchars(trim($tag)); ?></span>
                            <?php endif;
                        endforeach;
                    endforeach; ?>
                </div>
            <?php endif; ?>
        </div>
        
        <div style="margin-top: 30px; text-align: center;">
            <a href="dashboard.php" class="btn" style="background: #667eea; color: white; padding: 10px 20px; text-decoration: none; border-radius: 8px;">
                ← Вернуться к ленте
            </a>
        </div>
    </div>
</body>
</html>