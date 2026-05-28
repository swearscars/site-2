<?php
require_once 'config.php';
require_once 'functions.php';

if (!isLoggedIn()) {
    redirect('input/login.php');
}

if ($_SERVER['REQUEST_METHOD'] === 'POST') {
    $game_id = (int)$_POST['game_id'];
    $user_id = (int)$_SESSION['user_id'];
    $rating = (int)$_POST['rating'];
    $comment = trim($_POST['comment'] ?? '');

    // Валидация
    if ($rating >= 1 && $rating <= 5 && $game_id > 0) {
        try {
            $stmt = $pdo->prepare("INSERT INTO reviews (user_id, game_id, rating, comment) VALUES (?, ?, ?, ?)");
            $stmt->execute([$user_id, $game_id, $rating, $comment]);
            
            $_SESSION['success_msg'] = "Отзыв успешно опубликован!";
        } catch (Exception $e) {
            $_SESSION['error_msg'] = "Ошибка при сохранении отзыва.";
        }
    }
}

// Возвращаемся обратно на страницу игры
header("Location: " . $_SERVER['HTTP_REFERER']);
exit;