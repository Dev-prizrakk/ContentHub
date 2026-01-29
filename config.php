<?php
// Конфигурация приложения
session_start();

// Настройки базы данных
define('DB_HOST', 'MySQL-8.0');
define('DB_NAME', 'site.php');
define('DB_USER', 'root');
define('DB_PASS', ''); // Пароль от OpenServer

// Подключение к БД
try {
    $pdo = new PDO(
        "mysql:host=" . DB_HOST . ";dbname=" . DB_NAME . ";charset=utf8mb4",
        DB_USER,
        DB_PASS,
        [
            PDO::ATTR_ERRMODE => PDO::ERRMODE_EXCEPTION,
            PDO::ATTR_DEFAULT_FETCH_MODE => PDO::FETCH_ASSOC
        ]
    );
} catch (PDOException $e) {
    die("Ошибка подключения к БД: " . $e->getMessage());
}

// Базовый URL приложения (измените на ваш реальный домен)
define('BASE_URL', 'https://site.php');

// Простая имитация ML-рекомендаций
function calculateContentScore($userInterests, $contentTags, $contentType)
{
    $score = 0;

    if (empty($userInterests) || empty($contentTags)) {
        return rand(30, 70); // Базовый случайный скоринг
    }

    // Преобразуем теги в массивы
    $userTags = array_map('trim', explode(',', strtolower($userInterests)));
    $contentTagsArray = array_map('trim', explode(',', strtolower($contentTags)));

    // Считаем совпадения тегов
    $matchingTags = array_intersect($userTags, $contentTagsArray);
    $score += count($matchingTags) * 20;

    // Дополнительные факторы
    if (strpos($contentType, 'video') !== false) {
        $score += 10; // Видео более популярны
    }

    // Случайный фактор для разнообразия
    $score += rand(0, 15);

    // Учитываем популярность контента (engagement_score)
    global $pdo;
    static $engagementScores = [];

    if (empty($engagementScores)) {
        $stmt = $pdo->query("SELECT id, engagement_score FROM content");
        $engagementScores = $stmt->fetchAll(PDO::FETCH_KEY_PAIR);
    }

    if (isset($engagementScores[$contentTagsArray[0] ?? ''])) {
        $score += $engagementScores[$contentTagsArray[0]] / 10;
    }

    return min(max($score, 0), 100); // Ограничиваем 0-100 баллами
}

// Функция для безопасного вывода
function safeEcho($text)
{
    echo htmlspecialchars($text, ENT_QUOTES, 'UTF-8');
}
