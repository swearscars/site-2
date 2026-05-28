<?php
declare(strict_types=1);
session_start();
date_default_timezone_set('Europe/Moscow');

// Константы базы данных
define('DB_HOST', 'localhost');
define('DB_NAME', 'game_mart');
define('DB_USER', 'root'); // Замени на свои данные
define('DB_PASS', '');     // Замени на свои данные

try {
    $pdo = new PDO(
        "mysql:host=" . DB_HOST . ";dbname=" . DB_NAME . ";charset=utf8mb4",
        DB_USER,
        DB_PASS,
        [
            PDO::ATTR_ERRMODE            => PDO::ERRMODE_EXCEPTION,
            PDO::ATTR_DEFAULT_FETCH_MODE => PDO::FETCH_ASSOC,
            PDO::ATTR_EMULATE_PREPARES   => false, // Важно для безопасности и правильных типов
        ]
    );
} catch (PDOException $e) {
    // В продакшене лучше писать ошибку в лог, а не выводить на экран
    die("Ошибка подключения к базе данных. Пожалуйста, попробуйте позже.");
}