<?php
require_once 'header.php'; 

if (!isLoggedIn()) {
    redirect('input/login.php');
}

$user_id = (int)$_SESSION['user_id'];

if ($_SERVER['REQUEST_METHOD'] === 'POST' && isset($_FILES['avatar'])) {
    $file = $_FILES['avatar'];

    if ($file['error'] !== UPLOAD_ERR_OK) {
        $_SESSION['error_msg'] = "Ошибка при загрузке.";
        header("Location: profile.php");
        exit;
    }

    // Проверка расширения
    $extension = strtolower(pathinfo($file['name'], PATHINFO_EXTENSION));
    $allowed = ['jpg', 'jpeg', 'png', 'gif', 'webp'];

    if (!in_array($extension, $allowed)) {
        $_SESSION['error_msg'] = "Недопустимый формат.";
        header("Location: profile.php");
        exit;
    }

    // Читаем файл и кодируем в Base64
    $imageData = file_get_contents($file['tmp_name']);
    $base64 = 'data:image/' . $extension . ';base64,' . base64_encode($imageData);

    // Сохраняем строку в базу данных вместо пути к файлу
    $stmt = $pdo->prepare("UPDATE users SET avatar = ? WHERE id = ?");
    if ($stmt->execute([$base64, $user_id])) {
        $_SESSION['success_msg'] = "Аватар обновлен в базе данных!";
    } else {
        $_SESSION['error_msg'] = "Ошибка записи в БД.";
    }
}

header("Location: profile.php");
exit;