<?php
// webhook.php
require_once 'config.php';
require_once 'functions.php';
require_once 'telegram_core.php';

// Получаем входящий JSON от Telegram
$content = file_get_contents("php://input");
$update = json_decode($content, true);

if (!isset($update['message'])) exit;

$msg = $update['message'];
$chat_id = $msg['chat']['id'];
$text = trim($msg['text'] ?? '');

// 1. АВТОРИЗАЦИЯ (Связка аккаунта через /start CODE)
if (strpos($text, '/start ') === 0) {
    $code = str_replace('/start ', '', $text);
    
    $stmt = $pdo->prepare("SELECT id, nickname FROM users WHERE tg_auth_code = ? LIMIT 1");
    $stmt->execute([$code]);
    $user = $stmt->fetch();
    
    if ($user) {
        // Привязываем telegram_id и стираем одноразовый код
        $pdo->prepare("UPDATE users SET telegram_id = ?, tg_auth_code = NULL WHERE id = ?")->execute([$chat_id, $user['id']]);
        sendTelegramMessage($chat_id, "<b>Синхронизация успешна.</b>\nДобро пожаловать, {$user['nickname']}.\n\nДоступные команды:\n/balance — Ваш счет\n/my_keys — Купленные ключи\n/catalog — Популярные игры");
    } else {
        sendTelegramMessage($chat_id, "Ошибка: Код авторизации недействителен или уже использован.");
    }
    exit;
}

// ==========================================
// ДАЛЬНЕЙШИЕ КОМАНДЫ ТОЛЬКО ДЛЯ АВТОРИЗОВАННЫХ
// ==========================================
$stmt = $pdo->prepare("SELECT id, nickname, balance, is_admin FROM users WHERE telegram_id = ? LIMIT 1");
$stmt->execute([$chat_id]);
$user = $stmt->fetch();

if (!$user) {
    sendTelegramMessage($chat_id, "Аккаунт не привязан. Перейдите в настройки профиля на сайте QuickKey, чтобы синхронизировать Telegram.");
    exit;
}

// 2. ОБРАБОТКА КЛИЕНТСКИХ КОМАНД
switch ($text) {
    case '/balance':
        sendTelegramMessage($chat_id, "Баланс: <b>" . formatPrice((float)$user['balance']) . "</b>");
        break;

    case '/my_keys':
        $stmtKeys = $pdo->prepare("
            SELECT g.title, gk.serial_key 
            FROM order_items oi 
            JOIN games g ON oi.game_id = g.id 
            JOIN game_keys gk ON oi.key_id = gk.id 
            JOIN orders o ON oi.order_id = o.id 
            WHERE o.user_id = ? 
            ORDER BY o.created_at DESC LIMIT 5
        ");
        $stmtKeys->execute([$user['id']]);
        $keys = $stmtKeys->fetchAll();
        
        if (empty($keys)) {
            sendTelegramMessage($chat_id, "У вас пока нет купленных игр.");
        } else {
            $reply = "<b>Ваши последние покупки:</b>\n\n";
            foreach ($keys as $k) {
                // Тег <code> позволяет скопировать ключ по клику
                $reply .= "▪️ {$k['title']}\nКлюч: <code>{$k['serial_key']}</code>\n\n";
            }
            sendTelegramMessage($chat_id, $reply);
        }
        break;

    case '/catalog':
        $games = $pdo->query("SELECT title, price FROM games ORDER BY id DESC LIMIT 5")->fetchAll();
        $reply = "<b>Новинки каталога:</b>\n\n";
        foreach ($games as $g) {
            $reply .= "— {$g['title']} [ <b>" . formatPrice((float)$g['price']) . "</b> ]\n";
        }
        $reply .= "\nПолный список: <a href='https://твоя-ссылка.com'>перейти на сайт</a>";
        sendTelegramMessage($chat_id, $reply);
        break;
        
    case '/start':
        sendTelegramMessage($chat_id, "Ваш профиль уже привязан.\n\n/balance — Баланс\n/my_keys — Ключи\n/catalog — Каталог");
        break;
}

// 3. АДМИНСКИЕ КОМАНДЫ (Скрытые)
if ($user['is_admin'] == 1) {
    if ($text === '/stats') {
        $today = date('Y-m-d');
        $rev = $pdo->prepare("SELECT SUM(total_price) FROM orders WHERE DATE(created_at) = ?");
        $rev->execute([$today]);
        $revenue = $rev->fetchColumn() ?: 0;
        sendTelegramMessage($chat_id, "<b>Статистика за сегодня:</b>\nВыручка: " . formatPrice((float)$revenue));
    }
}
exit;
?>