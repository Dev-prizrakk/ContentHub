<?php
require_once '../config.php';

header('Content-Type: application/json');

// Проверяем авторизацию
if (!isset($_SESSION['user_id'])) {
    echo json_encode(['error' => 'Не авторизован']);
    exit();
}

$userId = $_SESSION['user_id'];
$limit = isset($_GET['limit']) ? (int)$_GET['limit'] : 5;

// Получаем интересы пользователя
$stmt = $pdo->prepare("SELECT interests FROM users WHERE id = ?");
$stmt->execute([$userId]);
$user = $stmt->fetch();
$userInterests = $user['interests'] ?? '';

// Получаем контент, который пользователь еще не просматривал
$stmt = $pdo->prepare("
    SELECT c.* FROM content c
    WHERE c.id NOT IN (
        SELECT content_id FROM user_interactions 
        WHERE user_id = ? AND interaction_type IN ('like', 'dislike', 'view')
    )
    ORDER BY RAND() 
    LIMIT ?
");

$stmt->bindValue(1, $userId);
$stmt->bindValue(2, $limit, PDO::PARAM_INT);
$stmt->execute();
$contentItems = $stmt->fetchAll();

// Считаем скоринг для каждого элемента
foreach ($contentItems as &$item) {
    $item['personal_score'] = calculateContentScore($userInterests, $item['tags'], $item['content_type']);
    $item['match_reason'] = 'По вашим интересам';
    
    // Генерируем "объяснение" рекомендации (имитация ML)
    $tags = explode(',', $item['tags']);
    $userTags = explode(',', $userInterests);
    $commonTags = array_intersect($tags, $userTags);
    
    if (!empty($commonTags)) {
        $item['match_reason'] = 'Рекомендуем, потому что вы интересуетесь: ' . implode(', ', $commonTags);
    }
}

// Сортируем по скорингу
usort($contentItems, function($a, $b) {
    return $b['personal_score'] <=> $a['personal_score'];
});

echo json_encode([
    'success' => true,
    'recommendations' => $contentItems,
    'generated_at' => date('Y-m-d H:i:s')
]);
?>