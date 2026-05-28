<?php
require_once '../config.php';
require_once '../functions.php';

// Проверка прав администратора и метода передачи данных
if (!isAdmin() || $_SERVER['REQUEST_METHOD'] !== 'POST') {
    header("Location: ../index.php");
    exit;
}

// Вспомогательная функция ведения логов аудита
if (!function_exists('logAdminAction')) {
    function logAdminAction($pdo, $admin_id, $action_type, $details) {
        $stmt = $pdo->prepare("INSERT INTO admin_logs (admin_id, action_type, details) VALUES (?, ?, ?)");
        $stmt->execute([$admin_id, $action_type, $details]);
    }
}

$action = $_POST['action'] ?? '';
$admin_id = (int)$_SESSION['user_id'];

// ==========================================
// 1. ОПЕРАЦИЯ: ДОБАВЛЕНИЕ НОВОЙ ИГРЫ
// ==========================================
if ($action === 'add_game') {
    $title = trim($_POST['title'] ?? '');
    $price = (float)($_POST['price'] ?? 0);
    $old_price = !empty($_POST['old_price']) ? (float)$_POST['old_price'] : null;
    $category_id = (int)($_POST['category_id'] ?? 0);
    $publisher_id = (int)($_POST['publisher_id'] ?? 0);
    $desc = trim($_POST['description'] ?? '');

    $image_url = 'uploads/games/default.jpg'; // Путь по умолчанию
    
    if (!empty($_FILES['image_file']['name'])) {
        $upload_dir = '../uploads/games/';
        if (!is_dir($upload_dir)) mkdir($upload_dir, 0777, true);
        
        $filename = time() . '_' . basename($_FILES['image_file']['name']);
        $target_path = $upload_dir . $filename;
        
        if (move_uploaded_file($_FILES['image_file']['tmp_name'], $target_path)) {
            $image_url = 'uploads/games/' . $filename;
        }
    }

    $stmt = $pdo->prepare("INSERT INTO games (title, price, old_price, category_id, publisher_id, image_url, description) VALUES (?, ?, ?, ?, ?, ?, ?)");
    $stmt->execute([$title, $price, $old_price, $category_id, $publisher_id, $image_url, $desc]);
    
    logAdminAction($pdo, $admin_id, 'ADD_GAME', "Добавлена игра: " . $title . " (Цена: " . $price . " руб)");
    $_SESSION['success_msg'] = "Игра успешно добавлена!";
    header("Location: admin_dashboard.php");
    exit;
}

// ==========================================
// 2. ОПЕРАЦИЯ: РЕДАКТИРОВАНИЕ ИГРЫ (UPDATE)
// ==========================================
if ($action === 'edit_game') {
    $game_id = (int)($_POST['game_id'] ?? 0);
    $title = trim($_POST['title'] ?? '');
    $price = (float)($_POST['price'] ?? 0);
    $old_price = !empty($_POST['old_price']) ? (float)$_POST['old_price'] : null;
    $category_id = (int)($_POST['category_id'] ?? 0);
    $publisher_id = (int)($_POST['publisher_id'] ?? 0);
    $desc = trim($_POST['description'] ?? '');

    // Получаем текущую картинку, чтобы не стереть её
    $stmtCurrent = $pdo->prepare("SELECT image_url FROM games WHERE id = ?");
    $stmtCurrent->execute([$game_id]);
    $current_image = $stmtCurrent->fetchColumn();

    if (!empty($_FILES['image_file']['name'])) {
        $upload_dir = '../uploads/games/';
        if (!is_dir($upload_dir)) mkdir($upload_dir, 0777, true);
        
        $filename = time() . '_' . basename($_FILES['image_file']['name']);
        $target_path = $upload_dir . $filename;
        
        if (move_uploaded_file($_FILES['image_file']['tmp_name'], $target_path)) {
            $current_image = 'uploads/games/' . $filename;
        }
    }

    $stmt = $pdo->prepare("
        UPDATE games 
        SET title = ?, price = ?, old_price = ?, category_id = ?, publisher_id = ?, image_url = ?, description = ? 
        WHERE id = ?
    ");
    $stmt->execute([$title, $price, $old_price, $category_id, $publisher_id, $current_image, $desc, $game_id]);

    logAdminAction($pdo, $admin_id, 'EDIT_GAME', "Изменена игра ID " . $game_id . ": " . $title);
    $_SESSION['success_msg'] = "Данные игры успешно обновлены!";
    header("Location: admin_dashboard.php");
    exit;
}

// ==========================================
// 3. ОПЕРАЦИЯ: УДАЛЕНИЕ ИГРЫ (DELETE)
// ==========================================
if ($action === 'delete_game') {
    $game_id = (int)($_POST['game_id'] ?? 0);

    // Берем название игры для логов перед удалением
    $stmtTitle = $pdo->prepare("SELECT title FROM games WHERE id = ?");
    $stmtTitle->execute([$game_id]);
    $title = $stmtTitle->fetchColumn();

    $stmt = $pdo->prepare("DELETE FROM games WHERE id = ?");
    $stmt->execute([$game_id]);

    logAdminAction($pdo, $admin_id, 'DELETE_GAME', "Удалена игра: " . $title . " (ID: " . $game_id . ")");
    $_SESSION['success_msg'] = "Игра успешно удалена из каталога!";
    header("Location: admin_dashboard.php");
    exit;
}

// ==========================================
// 4. ОПЕРАЦИЯ: ПОПОЛНЕНИЕ КЛЮЧЕЙ (ИМПОРТ)
// ==========================================
if ($action === 'load_keys') {
    $game_id = (int)$_POST['game_id'];
    $keys_list = $_POST['keys_list'] ?? '';
    
    // Бьем строки на массив
    $keys_array = array_filter(array_map('trim', explode("\n", $keys_list)));
    $added = 0;

    $insertStmt = $pdo->prepare("INSERT INTO game_keys (game_id, serial_key, is_sold) VALUES (?, ?, 0)");

    foreach ($keys_array as $key) {
        if (empty($key)) continue;
        try {
            $insertStmt->execute([$game_id, $key]);
            $added++;
        } catch (PDOException $e) {
            // Игнорируем дубликаты ключей, если они уже есть в системе
        }
    }

    logAdminAction($pdo, $admin_id, 'LOAD_KEYS', "Импортировано " . $added . " ключей для игры ID " . $game_id);
    $_SESSION['success_msg'] = "Успешно добавлено ключей: " . $added . " шт.";
    header("Location: admin_dashboard.php");
    exit;
}

// ==========================================
// 5. ОПЕРАЦИЯ: УПРАВЛЕНИЕ КЛИЕНТАМИ И БАЛАНСОМ
// ==========================================
if ($action === 'edit_user') {
    $user_id = (int)$_POST['user_id'];
    $nickname = trim($_POST['nickname'] ?? '');
    $email = trim($_POST['email'] ?? '');
    $balance = (float)$_POST['balance'];
    $is_admin = (int)$_POST['is_admin'];

    $stmt = $pdo->prepare("UPDATE users SET nickname = ?, email = ?, balance = ?, is_admin = ? WHERE id = ?");
    $stmt->execute([$nickname, $email, $balance, $is_admin, $user_id]);

    logAdminAction($pdo, $admin_id, 'EDIT_USER', "Изменен профиль пользователя " . $nickname . " (ID: " . $user_id . ", Баланс: " . $balance . ")");
    $_SESSION['success_msg'] = "Данные пользователя сохранены!";
    header("Location: admin_dashboard.php");
    exit;
}

// Если экшн не совпал
header("Location: admin_dashboard.php");
exit;