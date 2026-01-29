<?php
require_once '../config.php';

header('Content-Type: application/json');

// Проверяем авторизацию
if (!isset($_SESSION['user_id'])) {
    echo json_encode(['error' => 'Не авторизован']);
    exit();
}

// Получаем данные из POST запроса
$data = json_decode(file_get_contents('php://input'), true);
$contentId = $data['content_id'] ?? null;
$action = $data['action'] ?? null;

if (!$contentId || !$action) {
    echo json_encode(['error' => 'Неверные данные']);
    exit();
}

$userId = $_SESSION['user_id'];

try {
    // Сохраняем взаимодействие
    $stmt = $pdo->prepare("
        INSERT INTO user_interactions (user_id, content_id, interaction_type) 
        VALUES (?, ?, ?)
    ");
    $stmt->execute([$userId, $contentId, $action]);
    
    // Обновляем engagement_score контента
    $scoreChange = 0;
    switch ($action) {
        case 'like':
            $scoreChange = 10;
            break;
        case 'dislike':
            $scoreChange = -5;
            break;
        case 'save':
            $scoreChange = 15;
            break;
        case 'view':
            $scoreChange = 1;
            break;
    }
    
    if ($scoreChange != 0) {
        $stmt = $pdo->prepare("
            UPDATE content 
            SET engagement_score = GREATEST(0, engagement_score + ?) 
            WHERE id = ?
        ");
        $stmt->execute([$scoreChange, $contentId]);
    }
    
    // Удаляем старые рекомендации для этого контента у пользователя
    $stmt = $pdo->prepare("
        DELETE FROM recommendations 
        WHERE user_id = ? AND content_id = ?
    ");
    $stmt->execute([$userId, $contentId]);
    
    echo json_encode([
        'success' => true,
        'message' => 'Взаимодействие сохранено',
        'action' => $action
    ]);
    
} catch (Exception $e) {
    echo json_encode([
        'error' => 'Ошибка базы данных: ' . $e->getMessage()
    ]);
}
?>