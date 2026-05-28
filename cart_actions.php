<?php
require_once 'config.php';
require_once 'functions.php';

if ($_SERVER['REQUEST_METHOD'] !== 'POST') {
    redirect('index.php');
}

$action = $_POST['action'] ?? '';
$game_id = (int)($_POST['game_id'] ?? 0);

if (!isset($_SESSION['cart'])) {
    $_SESSION['cart'] = [];
}

// Узнаем, сколько ключей физически доступно
$stmt = $pdo->prepare("SELECT COUNT(*) FROM game_keys WHERE game_id = ? AND is_sold = 0");
$stmt->execute([$game_id]);
$available_keys = (int)$stmt->fetchColumn();

if ($action === 'add' && $game_id > 0) {
    $current_qty = $_SESSION['cart'][$game_id] ?? 0;
    // Добавляем, только если доступных ключей больше, чем уже лежит в корзине
    if ($current_qty < $available_keys) {
        $_SESSION['cart'][$game_id] = $current_qty + 1;
    }
    header("Location: " . $_SERVER['HTTP_REFERER']);
    exit;
}

if ($action === 'update' && $game_id > 0) {
    $new_qty = (int)($_POST['quantity'] ?? 0);
    
    // Если пытаются купить больше, чем есть — урезаем до максимума
    if ($new_qty > $available_keys) {
        $new_qty = $available_keys;
    }
    
    if ($new_qty > 0) {
        $_SESSION['cart'][$game_id] = $new_qty;
    } else {
        unset($_SESSION['cart'][$game_id]);
    }
    redirect('cart.php');
}

if ($action === 'remove' && $game_id > 0) {
    unset($_SESSION['cart'][$game_id]);
    redirect('cart.php');
}
require_once 'telegram_core.php';

// Проверяем, привязан ли Telegram
$stmtTg = $pdo->prepare("SELECT telegram_id FROM users WHERE id = ?");
$stmtTg->execute([$user_id]);
$tg_id = $stmtTg->fetchColumn();

if ($tg_id) {
    $msg = "<b>Покупка успешна!</b>\n\nИгра: {$game_title}\nКлюч: <code>{$serial_key}</code>\n\nСпасибо за покупку в QuickKey!";
    sendTelegramMessage($tg_id, $msg);
}
redirect('index.php');