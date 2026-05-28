<?php
require_once 'config.php';
require_once 'functions.php';

// 1. Проверка авторизации
if (!isLoggedIn()) {
    redirect('input/login.php');
}

// Получаем корзину. Важно: у тебя там [id => qty]
$cart = $_SESSION['cart'] ?? [];

if (empty($cart)) {
    redirect('cart.php?error=' . urlencode("Ваша корзина пуста"));
}

$user_id = (int)$_SESSION['user_id'];

try {
    $pdo->beginTransaction();

    // 2. Получаем данные всех игр из корзины
    $ids = array_keys($cart);
    $placeholders = implode(',', array_fill(0, count($ids), '?'));
    
    // Используем FOR UPDATE для блокировки строк игр
    $stmt = $pdo->prepare("SELECT id, title, price FROM games WHERE id IN ($placeholders) FOR UPDATE");
    $stmt->execute($ids);
    
    $games_raw = $stmt->fetchAll(PDO::FETCH_ASSOC);
    $games_info = [];
    foreach ($games_raw as $row) {
        $games_info[$row['id']] = $row;
    }

    $total_price = 0;
    $items_to_buy = [];

    // 3. Проверка ключей для каждой игры и каждой единицы товара
    foreach ($cart as $game_id => $quantity) {
        if (!isset($games_info[$game_id])) continue;

        $game = $games_info[$game_id];
        $qty = (int)$quantity;

        // Берем сразу нужное количество УНИКАЛЬНЫХ свободных ключей
        $stmtKeys = $pdo->prepare("SELECT id FROM game_keys WHERE game_id = :game_id AND is_sold = 0 LIMIT :limit FOR UPDATE");
        $stmtKeys->bindValue(':game_id', $game_id, PDO::PARAM_INT);
        $stmtKeys->bindValue(':limit', $qty, PDO::PARAM_INT);
        $stmtKeys->execute();
        
        $available_keys = $stmtKeys->fetchAll(PDO::FETCH_COLUMN);

        // Если кто-то успел купить ключ, пока мы были в корзине
        if (count($available_keys) < $qty) {
            throw new Exception("Недостаточно ключей для игры '" . $game['title'] . "'. В наличии: " . count($available_keys));
        }

        // Добавляем найденные уникальные ключи в список на покупку
        foreach ($available_keys as $keyId) {
            $total_price += (float)$game['price'];
            $items_to_buy[] = [
                'game_id' => $game_id,
                'key_id'  => $keyId,
                'price'   => $game['price']
            ];
        }
    }

    // 4. Проверка баланса пользователя
    $stmtUser = $pdo->prepare("SELECT balance FROM users WHERE id = ? FOR UPDATE");
    $stmtUser->execute([$user_id]);
    $balance = (float)$stmtUser->fetchColumn();

    if ($balance < $total_price) {
        throw new Exception("Недостаточно средств. Итого: " . formatPrice($total_price) . ". Ваш баланс: " . formatPrice($balance));
    }

    // 5. Оформление транзакции
    // Списание денег
    $stmtUpdateBalance = $pdo->prepare("UPDATE users SET balance = balance - ? WHERE id = ?");
    $stmtUpdateBalance->execute([$total_price, $user_id]);

    // Создание заказа
    $orderNumber = 'QK-' . strtoupper(dechex(time())) . rand(100, 999);
    $stmtOrder = $pdo->prepare("INSERT INTO orders (user_id, order_number, total_price) VALUES (?, ?, ?)");
    $stmtOrder->execute([$user_id, $orderNumber, $total_price]);
    $orderId = $pdo->lastInsertId();

    // Запись позиций и пометка ключей
    $stmtItem = $pdo->prepare("INSERT INTO order_items (order_id, game_id, key_id, price_at_purchase) VALUES (?, ?, ?, ?)");
    $stmtMarkSold = $pdo->prepare("UPDATE game_keys SET is_sold = 1 WHERE id = ?");

    foreach ($items_to_buy as $item) {
        $stmtItem->execute([$orderId, $item['game_id'], $item['key_id'], $item['price']]);
        $stmtMarkSold->execute([$item['key_id']]);
    }

    $pdo->commit();

    // 6. Очистка корзины и редирект
    $_SESSION['cart'] = [];
    header("Location: profile.php?success=1");
    exit;

} catch (Exception $e) {
    if ($pdo->inTransaction()) {
        $pdo->rollBack();
    }
    // Если что-то пошло не так, возвращаем в корзину с ошибкой
    header("Location: cart.php?error=" . urlencode($e->getMessage()));
    exit;
}