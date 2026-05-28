<?php
declare(strict_types=1);

/**
 * Безопасный вывод данных (защита от XSS)
 */
function e(?string $text): string {
    return htmlspecialchars((string)$text, ENT_QUOTES, 'UTF-8');
}

/**
 * Форматирование цены
 */
function formatPrice(float|int $price): string {
    return number_format((float)$price, 0, '', ' ') . ' ₽';
}

/**
 * Проверка авторизации
 */
function isLoggedIn(): bool {
    return isset($_SESSION['user_id']);
}

/**
 * Проверка прав администратора (понадобится для Шага 5)
 */
function isAdmin(): bool {
    return isset($_SESSION['is_admin']) && $_SESSION['is_admin'] === 1;
}

/**
 * Получение актуального баланса пользователя
 */
function getUserBalance(PDO $pdo, int $user_id): float {
    $stmt = $pdo->prepare("SELECT balance FROM users WHERE id = :id");
    $stmt->execute(['id' => $user_id]);
    $balance = $stmt->fetchColumn();
    return $balance !== false ? (float)$balance : 0.0;
}

/**
 * Быстрый редирект
 */
function redirect(string $url): void {
    header("Location: $url");
    exit;
}
/**
 * Расчет процента скидки
 * @param float $currentPrice Текущая (акционная) цена
 * @param float|null $oldPrice Старая цена
 * @return string Возвращает строку вида "-40%" или пустую строку
 */
function getDiscount(float $currentPrice, ?float $oldPrice): string {
    if ($oldPrice === null || $oldPrice <= 0 || $currentPrice >= $oldPrice) {
        return '';
    }
    
    $discount = (($oldPrice - $currentPrice) / $oldPrice) * 100;
    return '-' . round($discount) . '%';
}
function logAdminAction($pdo, $admin_id, $action_type, $details) {
    $stmt = $pdo->prepare("INSERT INTO admin_logs (admin_id, action_type, details) VALUES (?, ?, ?)");
    $stmt->execute([$admin_id, $action_type, $details]);
}