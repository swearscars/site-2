<?php
require_once 'config.php';
require_once 'functions.php';

// Проверяем авторизацию
if (!isLoggedIn()) {
    if (isset($_POST['action']) && $_POST['action'] === 'remove') {
        header("Location: input/login.php");
        exit;
    }
    echo json_encode(['status' => 'error', 'message' => 'Вы должны быть авторизованы']);
    exit;
}

$user_id = (int)$_SESSION['user_id'];

// 1. УНИВЕРСАЛЬНОЕ ЧТЕНИЕ ДАННЫХ
// Пытаемся получить данные из сырого JSON (если это AJAX с главной страницы)
$data = json_decode(file_get_contents('php://input'), true);

// Берем game_id и action либо из JSON, либо из обычного POST (если это форма из профиля)
$game_id = (int)($data['game_id'] ?? $_POST['game_id'] ?? 0);
$action  = trim($data['action'] ?? $_POST['action'] ?? '');

// Если ID игры не пришел — прерываем работу
if ($game_id <= 0) {
    if ($action === 'remove') {
        header("Location: profile.php");
    } else {
        echo json_encode(['status' => 'error', 'message' => 'Неверный ID игры']);
    }
    exit;
}

// 2. ЖЕСТКОЕ УДАЛЕНИЕ ИЗ ПРОФИЛЯ
if ($action === 'remove') {
    $stmt = $pdo->prepare("DELETE FROM wishlist WHERE user_id = ? AND game_id = ?");
    $stmt->execute([$user_id, $game_id]);
    
    $_SESSION['success_msg'] = "Игра удалена из избранного!";
    header("Location: profile.php");
    exit;
}

// 3. МЯГКИЙ ПЕРЕКЛЮЧАТЕЛЬ ДЛЯ КНОПОК-СЕРДЕЧЕК (AJAX)
$stmt = $pdo->prepare("SELECT COUNT(*) FROM wishlist WHERE user_id = ? AND game_id = ?");
$stmt->execute([$user_id, $game_id]);
$exists = $stmt->fetchColumn() > 0;

if ($exists) {
    // Если игра уже есть — удаляем
    $stmt = $pdo->prepare("DELETE FROM wishlist WHERE user_id = ? AND game_id = ?");
    $stmt->execute([$user_id, $game_id]);
    echo json_encode(['status' => 'removed', 'message' => 'Игра удалена из избранного']);
} else {
    // Если игры нет — добавляем
    $stmt = $pdo->prepare("INSERT INTO wishlist (user_id, game_id) VALUES (?, ?)");
    $stmt->execute([$user_id, $game_id]);
    echo json_encode(['status' => 'added', 'message' => 'Игра добавлена в избранное!']);
}
exit;