<?php
require_once 'header.php'; // Здесь уже подключаются config.php и functions.php

if (!isLoggedIn()) {
    redirect('input/login.php');
}

$user_id = (int)$_SESSION['user_id'];

if ($_SERVER['REQUEST_METHOD'] === 'POST' && isset($_FILES['avatar'])) {
    $file = $_FILES['avatar'];

    if ($file['error'] !== UPLOAD_ERR_OK) {
        $_SESSION['error_msg'] = "Ошибка при загрузке файла.";
        header("Location: profile.php");
        exit;
    }

    // 1. НАСТРАИВАЕМ ПРАВИЛЬНЫЕ ПУТИ
    // Физический путь для сервера (создает папку uploads/avatars, если её нет)
    $upload_dir = __DIR__ . '/uploads/avatars/';
    if (!is_dir($upload_dir)) {
        mkdir($upload_dir, 0777, true);
    }

    // URL путь для базы данных (с учетом твоего префикса /site/mart/)
    $base_url = "/site/mart/uploads/avatars/";

    // 2. ПРОВЕРКА РАСШИРЕНИЯ ФАЙЛА
    $extension = strtolower(pathinfo($file['name'], PATHINFO_EXTENSION));
    $allowed = ['jpg', 'jpeg', 'png', 'gif', 'webp'];

    if (!in_array($extension, $allowed)) {
        $_SESSION['error_msg'] = "Недопустимый формат файла. Разрешены: JPG, PNG, GIF, WEBP.";
        header("Location: profile.php");
        exit;
    }

    // 3. ГЕНЕРАЦИЯ УНИКАЛЬНОГО ИМЕНИ
    $new_filename = 'avatar_' . $user_id . '_' . time() . '.' . $extension;
    
    $target_file = $upload_dir . $new_filename; // Куда физически сохранить файл
    $db_url = $base_url . $new_filename;         // Что записать в базу данных

    // 4. ПЕРЕНОС ФАЙЛА И ОБНОВЛЕНИЕ БАЗЫ
    if (move_uploaded_file($file['tmp_name'], $target_file)) {
        // Обновляем поле avatar в таблице users
        $stmt = $pdo->prepare("UPDATE users SET avatar = ? WHERE id = ?");
        $stmt->execute([$db_url, $user_id]);

        $_SESSION['success_msg'] = "Аватар успешно обновлен!";
    } else {
        $_SESSION['error_msg'] = "Не удалось сохранить файл на сервере.";
    }
}

header("Location: profile.php");
exit;