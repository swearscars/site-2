<?php
declare(strict_types=1);
require_once 'config.php';
require_once 'functions.php';

// Проверяем, авторизован ли пользователь и пришел ли POST запрос
if (!isLoggedIn()) {
    redirect('input/login.php');
}

if ($_SERVER['REQUEST_METHOD'] === 'POST') {
    $user_id = (int)$_SESSION['user_id'];
    $amount = (float)($_POST['amount'] ?? 0);
    $method = $_POST['payment_method'] ?? 'Card'; // Метод по умолчанию

    // Проверяем, чтобы сумма была положительной
    if ($amount >= 10) {
        try {
            $pdo->beginTransaction();

            // 1. Обновляем баланс в таблице users
            $updateBalance = $pdo->prepare("UPDATE users SET balance = balance + ? WHERE id = ?");
            $updateBalance->execute([$amount, $user_id]);

            // 2. Записываем транзакцию в историю balance_topups
            // Учитываем твои поля: user_id, amount, payment_method, status
            $insertLog = $pdo->prepare("
                INSERT INTO balance_topups (user_id, amount, payment_method, status) 
                VALUES (?, ?, ?, 'success')
            ");
            $insertLog->execute([$user_id, $amount, $method]);

            $pdo->commit();
            
            // Можно добавить сообщение об успехе в сессию, если захочешь
            $_SESSION['success_msg'] = "Баланс успешно пополнен на " . formatPrice($amount);
            
        } catch (Exception $e) {
            $pdo->rollBack();
            // В случае ошибки записываем статус failed (если транзакция не упала совсем)
            // Но для простоты просто прерываем
            die("Ошибка при пополнении: " . $e->getMessage());
        }
    }
}

// В любом случае возвращаем пользователя в профиль
redirect('profile.php');