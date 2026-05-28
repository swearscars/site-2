<?php
require_once 'header.php';

if (!isLoggedIn()) redirect('input/login.php');

$user_id = (int)$_SESSION['user_id'];

// ==========================================
// БЭКЕНД-ОБРАБОТЧИКИ (Имя, Email, Пароль, Отзывы)
// ==========================================
if ($_SERVER['REQUEST_METHOD'] === 'POST' && isset($_POST['action'])) {
    $action = $_POST['action'];

    // 1. Смена Никнейма
    if ($action === 'update_nickname') {
        $new_nickname = trim($_POST['new_nickname']);
        if (!empty($new_nickname)) {
            $stmtCheck = $pdo->prepare("SELECT COUNT(*) FROM users WHERE nickname = ? AND id != ?");
            $stmtCheck->execute([$new_nickname, $user_id]);
            if ($stmtCheck->fetchColumn() > 0) {
                $_SESSION['error_msg'] = "Этот никнейм уже занят!";
            } else {
                $stmtUpdate = $pdo->prepare("UPDATE users SET nickname = ? WHERE id = ?");
                $stmtUpdate->execute([$new_nickname, $user_id]);
                $_SESSION['success_msg'] = "Никнейм успешно обновлен!";
            }
        }
        header("Location: profile.php"); exit;
    }

    // 2. Смена Email
    if ($action === 'update_email') {
        $new_email = trim($_POST['new_email']);
        $stmtCheck = $pdo->prepare("SELECT COUNT(*) FROM users WHERE email = ? AND id != ?");
        $stmtCheck->execute([$new_email, $user_id]);
        if ($stmtCheck->fetchColumn() > 0) {
            $_SESSION['error_msg'] = "Этот Email уже занят!";
        } else {
            $stmtUpdate = $pdo->prepare("UPDATE users SET email = ? WHERE id = ?");
            $stmtUpdate->execute([$new_email, $user_id]);
            $_SESSION['success_msg'] = "Email успешно обновлен!";
        }
        header("Location: profile.php"); exit;
    }

    // 3. Смена Пароля
    if ($action === 'update_password') {
        $current_password = $_POST['current_password'];
        $new_password = $_POST['new_password'];
        
        $stmtPass = $pdo->prepare("SELECT password_hash FROM users WHERE id = ?");
        $stmtPass->execute([$user_id]);
        $hash = $stmtPass->fetchColumn();

        if (password_verify($current_password, $hash)) {
            $new_hash = password_hash($new_password, PASSWORD_DEFAULT);
            $stmtUpdate = $pdo->prepare("UPDATE users SET password_hash = ? WHERE id = ?");
            $stmtUpdate->execute([$new_hash, $user_id]);
            $_SESSION['success_msg'] = "Пароль успешно изменен!";
        } else {
            $_SESSION['error_msg'] = "Текущий пароль введен неверно!";
        }
        header("Location: profile.php"); exit;
    }

    // 4. Удаление отзыва
    if ($action === 'delete_review') {
        $review_id = (int)$_POST['review_id'];
        $stmtDel = $pdo->prepare("DELETE FROM reviews WHERE id = ? AND user_id = ?");
        $stmtDel->execute([$review_id, $user_id]);
        $_SESSION['success_msg'] = "Отзыв успешно удален!";
        header("Location: profile.php"); exit;
    }
}

// ==========================================
// СБОР ДАННЫХ ДЛЯ ОТОБРАЖЕНИЯ
// ==========================================
// 1. Получаем данные пользователя
$stmtUser = $pdo->prepare("SELECT nickname, email, balance, avatar FROM users WHERE id = ?");
$stmtUser->execute([$user_id]);
$user_data = $stmtUser->fetch();
// Генерируем код привязки Telegram, если его нет
if (empty($user_data['tg_auth_code']) && empty($user_data['telegram_id'])) {
    $code = bin2hex(random_bytes(16)); // Уникальный токен
    $pdo->prepare("UPDATE users SET tg_auth_code = ? WHERE id = ?")->execute([$code, $user_id]);
    $user_data['tg_auth_code'] = $code;
}

// 2. Получаем заказы (твой рабочий запрос)
$stmtOrders = $pdo->prepare("
    SELECT id, order_number, created_at, total_price 
    FROM orders 
    WHERE user_id = ? 
    ORDER BY created_at DESC
");
$stmtOrders->execute([$user_id]);
$orders = $stmtOrders->fetchAll();

// 3. Получаем Избранное
$stmtWish = $pdo->prepare("
    SELECT w.game_id, g.title, g.price, g.old_price, g.image_url
    FROM wishlist w
    JOIN games g ON w.game_id = g.id
    WHERE w.user_id = ?
    ORDER BY w.game_id DESC
");
$stmtWish->execute([$user_id]);
$wishlistItems = $stmtWish->fetchAll();

// 4. Получаем Отзывы
$stmtReviews = $pdo->prepare("
    SELECT r.*, g.title as game_title, g.image_url 
    FROM reviews r 
    JOIN games g ON r.game_id = g.id 
    WHERE r.user_id = ? 
    ORDER BY r.created_at DESC
");
$stmtReviews->execute([$user_id]);
$reviews = $stmtReviews->fetchAll();
?>

<div class="container-fluid px-md-5 mt-5 mb-5">
    <div class="row g-4">
        
        <div class="col-lg-4">
            <div class="y-profile-card p-4 mb-4 shadow-sm" style="background: #0a0a0a; border: 1px solid #222;">
                <div class="text-center">
                    <div class="avatar-wrapper mb-3" style="position: relative; display: inline-block;">
                        <?php 
                        $avatar_path = $user_data['avatar'] ? $user_data['avatar'] : 'https://ui-avatars.com/api/?name='.urlencode($user_data['nickname']).'&background=333&color=fff&size=128';
                        ?>
                        <img src="<?= e($avatar_path) ?>" class="profile-avatar shadow" id="avatar-preview" style="width: 140px; height: 140px; object-fit: cover; border-radius: 50%; border: 3px solid #1a1a1a;">
                        
                        <form action="upload_avatar.php" method="POST" enctype="multipart/form-data" id="avatar-form">
                            <label for="avatar-input" class="avatar-edit-btn" style="position: absolute; bottom: 5px; right: 5px; background: #3b82f6; color: white; width: 35px; height: 35px; border-radius: 50%; display: flex; align-items: center; justify-content: center; cursor: pointer;">
                                <i class="fa-solid fa-camera"></i> 
                            </label>
                            <input type="file" name="avatar" id="avatar-input" hidden accept="image/*" onchange="document.getElementById('avatar-form').submit()">
                        </form>
                    </div>

                    <h3 class="fw-bold mb-0 text-uppercase" style="letter-spacing: 1px; color: #fff;"><?= e($user_data['nickname']) ?></h3>
                    <p class="text-secondary small mb-4"><?= e($user_data['email']) ?></p>
                    
                    <div class="balance-display py-3 border-top border-bottom border-secondary mb-4">
                        <span class="text-muted text-uppercase small d-block mb-1" style="letter-spacing: 1px;">Доступный баланс</span>
                        <span class="fs-2 fw-bold text-white"><?= formatPrice($user_data['balance']) ?></span>
                        
                        <form action="topup.php" method="POST" class="mt-3">
                            <div class="input-group">
                                <input type="number" name="amount" class="form-control bg-dark border-secondary text-white shadow-none" placeholder="Сумма" min="1" required style="border-radius: 0;">
                                <button class="btn btn-primary shadow-none" type="submit" style="border-radius: 0; background-color: #3b82f6; border: none;">
                                    <i class="fa-solid fa-plus me-2"></i> Пополнить
                                </button>
                            </div>
                        </form>
                    </div>
                </div>

                <div class="nav flex-column nav-pills mt-2" id="profile-tabs" role="tablist">
                    <button class="nav-link text-start text-uppercase text-secondary fw-bold border border-secondary mb-2 active" data-bs-toggle="tab" data-bs-target="#tab-history" type="button" style="border-radius: 0; padding: 12px 20px; font-size: 0.8rem;">
                        <i class="fas fa-history me-2" style="width: 20px;"></i> Мои покупки
                    </button>
                    <button class="nav-link text-start text-uppercase text-secondary fw-bold border border-secondary mb-2" data-bs-toggle="tab" data-bs-target="#tab-security" type="button" style="border-radius: 0; padding: 12px 20px; font-size: 0.8rem;">
                        <i class="fas fa-lock me-2" style="width: 20px;"></i> Настройки безопасности
                    </button>
                    <button class="nav-link text-start text-uppercase text-secondary fw-bold border border-secondary mb-2" data-bs-toggle="tab" data-bs-target="#tab-wishlist" type="button" style="border-radius: 0; padding: 12px 20px; font-size: 0.8rem;">
                        <i class="fas fa-heart me-2" style="width: 20px;"></i> Избранное (<?= count($wishlistItems) ?>)
                    </button>
                    <button class="nav-link text-start text-uppercase text-secondary fw-bold border border-secondary mb-3" data-bs-toggle="tab" data-bs-target="#tab-reviews" type="button" style="border-radius: 0; padding: 12px 20px; font-size: 0.8rem;">
                        <i class="fas fa-star me-2" style="width: 20px;"></i> Мои отзывы (<?= count($reviews) ?>)
                    </button>
                    <a href="input/logout.php" class="btn btn-outline-danger w-100 rounded-0 text-start text-uppercase fw-bold" style="padding: 12px 20px; font-size: 0.8rem;">
                        <i class="fas fa-sign-out-alt me-2" style="width: 20px;"></i> Выход
                    </a>
                </div>
            </div>
        </div>

        <div class="col-lg-8">
            <div class="tab-content" id="profile-tabs-content">
                
                <div class="tab-pane fade show active" id="tab-history" role="tabpanel">
                    <h4 class="text-uppercase ls-wide mb-4 fw-bold text-white">История транзакций</h4>
                    <?php if (empty($orders)): ?>
                        <div class="p-5 text-center border border-secondary bg-black">
                            <p class="text-muted text-uppercase ls-wide m-0">У вас пока нет покупок</p>
                        </div>
                    <?php else: ?>
                        <div class="order-list">
                            <?php foreach ($orders as $order): ?>
                                <div class="order-item d-flex justify-content-between align-items-center p-3 mb-2 border border-secondary" 
                                     data-bs-toggle="modal" data-bs-target="#orderModal<?= $order['id'] ?>" style="cursor: pointer; background: #111;">
                                    <div>
                                        <span class="text-primary small fw-bold">#<?= e($order['order_number']) ?></span>
                                        <div class="text-muted small"><?= date('d.m.Y', strtotime($order['created_at'])) ?></div>
                                    </div>
                                    <div class="text-end">
                                        <div class="fw-bold text-white"><?= formatPrice($order['total_price']) ?></div>
                                        <span class="badge bg-success text-white small text-uppercase mt-1 border border-success">Выполнено</span>
                                    </div>
                                </div>
                            <?php endforeach; ?>
                        </div>
                    <?php endif; ?>
                </div>

                <div class="tab-pane fade" id="tab-security" role="tabpanel">
                    <h4 class="text-uppercase ls-wide mb-4 fw-bold text-white">Настройки профиля</h4>
                    <h5 class="text-white text-uppercase ls-wide mb-4 mt-5">Интеграция Telegram</h5>
<?php if (!empty($user_data['telegram_id'])): ?>
    <div class="p-3 border border-success text-success small text-uppercase ls-wide mb-3">
        <i class="fas fa-check-circle me-2"></i> Аккаунт успешно привязан
    </div>
<?php else: ?>
    <a href="https://t.me/jfgdynhb_bot?start=<?= $user_data['tg_auth_code'] ?>" target="_blank" class="btn btn-outline-info rounded-0 text-uppercase fw-bold px-4 py-2" style="font-size: 0.8rem;">
        <i class="fab fa-telegram-plane me-2"></i> Привязать Telegram
    </a>
    <p class="text-muted small mt-2">После привязки вы будете получать чеки и ключи напрямую в мессенджер.</p>
<?php endif; ?>
                    <div class="p-4 p-md-5 border border-secondary mb-4" style="background: #111;">
                        <h5 class="text-white text-uppercase ls-wide mb-4" style="font-size: 1rem;">Изменить Имя (Никнейм)</h5>
                        <form action="profile.php" method="POST">
                            <input type="hidden" name="action" value="update_nickname">
                            <div class="mb-4">
                                <label class="text-secondary small text-uppercase ls-wide mb-2" style="font-size: 0.65rem;">Ваше отображаемое имя</label>
                                <input type="text" name="new_nickname" class="form-control bg-black text-white border-secondary rounded-0 shadow-none" value="<?= e($user_data['nickname']) ?>" required>
                            </div>
                            <button type="submit" class="btn btn-outline-light rounded-0 text-uppercase fw-bold px-4 py-2" style="font-size: 0.8rem;">Сохранить имя</button>
                        </form>
                    </div>

                    <div class="p-4 p-md-5 border border-secondary mb-4" style="background: #111;">
                        <h5 class="text-white text-uppercase ls-wide mb-4" style="font-size: 1rem;">Изменить Email</h5>
                        <form action="profile.php" method="POST">
                            <input type="hidden" name="action" value="update_email">
                            <div class="mb-4">
                                <label class="text-secondary small text-uppercase ls-wide mb-2" style="font-size: 0.65rem;">Новый почтовый ящик</label>
                                <input type="email" name="new_email" class="form-control bg-black text-white border-secondary rounded-0 shadow-none" value="<?= e($user_data['email']) ?>" required>
                            </div>
                            <button type="submit" class="btn btn-outline-light rounded-0 text-uppercase fw-bold px-4 py-2" style="font-size: 0.8rem;">Сохранить изменения</button>
                        </form>
                    </div>

                    <div class="p-4 p-md-5 border border-secondary" style="background: #111;">
                        <h5 class="text-white text-uppercase ls-wide mb-4" style="font-size: 1rem;">Изменить пароль</h5>
                        <form action="profile.php" method="POST">
                            <input type="hidden" name="action" value="update_password">
                            <div class="row g-4 mb-4">
                                <div class="col-md-6">
                                    <label class="text-secondary small text-uppercase ls-wide mb-2" style="font-size: 0.65rem;">Текущий пароль</label>
                                    <input type="password" name="current_password" class="form-control bg-black text-white border-secondary rounded-0 shadow-none" required>
                                </div>
                                <div class="col-md-6">
                                    <label class="text-secondary small text-uppercase ls-wide mb-2" style="font-size: 0.65rem;">Новый пароль</label>
                                    <input type="password" name="new_password" class="form-control bg-black text-white border-secondary rounded-0 shadow-none" required>
                                </div>
                            </div>
                            <button type="submit" class="btn btn-outline-danger rounded-0 text-uppercase fw-bold px-4 py-2" style="font-size: 0.8rem;">Обновить пароль</button>
                        </form>
                    </div>
                </div>

                <div class="tab-pane fade" id="tab-wishlist" role="tabpanel">
                    <h4 class="text-uppercase ls-wide mb-4 fw-bold text-white">Список желаемого</h4>
                    
                    <?php if (empty($wishlistItems)): ?>
                        <div class="p-5 border border-secondary text-center bg-black text-secondary text-uppercase ls-wide small">
                            В вашем списке желаемого пока пусто
                        </div>
                    <?php else: ?>
                        <div class="row row-cols-1 row-cols-md-2 g-3">
                            <?php foreach ($wishlistItems as $item): ?>
                                <?php $isDiscounted = !empty($item['old_price']) && (float)$item['old_price'] > (float)$item['price']; ?>
                                <div class="col">
                                    <div class="card h-100 bg-black border-secondary rounded-0">
                                        <div class="row g-0 h-100">
                                            <div class="col-4 border-end border-secondary" style="height: 120px;">
                                                <img src="<?= e($item['image_url']) ?>" class="w-100 h-100 object-fit-cover" alt="Обложка">
                                            </div>
                                            <div class="col-8 d-flex flex-column justify-content-between p-3" style="background: #111;">
                                                <div>
                                                    <h6 class="text-white text-uppercase fw-bold m-0 text-truncate mb-1" style="font-size: 0.85rem;"><?= e($item['title']) ?></h6>
                                                    <div class="d-flex align-items-baseline gap-2">
                                                        <?php if ($isDiscounted): ?>
                                                            <span class="text-muted text-decoration-line-through small" style="font-size: 0.75rem;"><?= formatPrice((float)$item['old_price']) ?></span>
                                                        <?php endif; ?>
                                                        <span class="<?= $isDiscounted ? 'text-danger' : 'text-white' ?> fw-bold" style="font-size: 0.9rem;"><?= formatPrice((float)$item['price']) ?></span>
                                                    </div>
                                                </div>
                                                <div class="d-flex gap-2 mt-2">
                                                    <a href="product.php?id=<?= $item['game_id'] ?>" class="btn btn-sm btn-outline-light rounded-0 text-uppercase flex-grow-1" style="font-size: 0.7rem;">Открыть</a>
                                                    <form action="wishlist_actions.php" method="POST" class="m-0">
                                                        <input type="hidden" name="game_id" value="<?= $item['game_id'] ?>">
                                                        <input type="hidden" name="action" value="remove">
                                                        <button type="submit" class="btn btn-sm btn-outline-danger rounded-0 px-3" title="Удалить"><i class="fas fa-times"></i></button>
                                                    </form>
                                                </div>
                                            </div>
                                        </div>
                                    </div>
                                </div>
                            <?php endforeach; ?>
                        </div>
                    <?php endif; ?>
                </div>

                <div class="tab-pane fade" id="tab-reviews" role="tabpanel">
                    <h4 class="text-uppercase ls-wide mb-4 fw-bold text-white">Ваши рецензии</h4>
                    
                    <?php if (empty($reviews)): ?>
                        <div class="p-5 border border-secondary text-center bg-black text-secondary text-uppercase ls-wide small">
                            Вы еще не делились мнением об играх
                        </div>
                    <?php else: ?>
                        <div class="row g-4">
                            <?php foreach ($reviews as $rev): ?>
                                <div class="col-12">
                                    <div class="p-4 border border-secondary position-relative" style="background: #111;">
                                        <div class="d-flex justify-content-between align-items-start mb-3">
                                            <div>
                                                <h6 class="text-uppercase fw-bold text-white m-0 ls-wide" style="font-size: 0.95rem;"><?= e($rev['game_title']) ?></h6>
                                                <div class="text-warning mt-1" style="font-size: 0.75rem; letter-spacing: 2px;">
                                                    <?= str_repeat('★', (int)$rev['rating']) ?><?= str_repeat('<span class="text-secondary">★</span>', 5 - (int)$rev['rating']) ?>
                                                </div>
                                            </div>
                                            <span class="small text-muted text-uppercase" style="font-size: 0.65rem;"><?= date('d.m.Y', strtotime($rev['created_at'])) ?></span>
                                        </div>
                                        <p class="text-white-50 mb-4 small" style="line-height: 1.6;"><?= nl2br(e($rev['comment'])) ?></p>
                                        
                                        <form action="profile.php" method="POST" class="position-absolute bottom-0 end-0 m-3" onsubmit="return confirm('Удалить этот отзыв навсегда?');">
                                            <input type="hidden" name="action" value="delete_review">
                                            <input type="hidden" name="review_id" value="<?= $rev['id'] ?>">
                                            <button type="submit" class="btn btn-sm btn-link text-danger p-0 text-decoration-none text-uppercase small ls-wide" style="font-size: 0.65rem;"><i class="fas fa-trash me-1"></i> Удалить</button>
                                        </form>
                                    </div>
                                </div>
                            <?php endforeach; ?>
                        </div>
                    <?php endif; ?>
                </div>

            </div>
        </div>
    </div>
</div>

<?php foreach ($orders as $order): ?>
    <div class="modal fade" id="orderModal<?= $order['id'] ?>" tabindex="-1" aria-hidden="true">
        <div class="modal-dialog modal-dialog-centered">
            <div class="modal-content bg-black border border-secondary rounded-0">
                <div class="modal-body p-4">
                    <div class="text-center mb-4">
                        <h5 class="text-uppercase ls-widest fw-bold text-white">Электронный чек</h5>
                        <div class="text-muted small">QuickKey Digital Store</div>
                    </div>
                    
                    <div class="receipt-info mb-4 small">
                        <div class="d-flex justify-content-between mb-1">
                            <span class="text-muted">НОМЕР ЗАКАЗА:</span>
                            <span class="text-white fw-bold">#<?= e($order['order_number']) ?></span>
                        </div>
                        <div class="d-flex justify-content-between mb-1">
                            <span class="text-muted">ДАТА И ВРЕМЯ:</span>
                            <span class="text-white"><?= date('d.m.Y H:i', strtotime($order['created_at'])) ?></span>
                        </div>
                        <div class="d-flex justify-content-between">
                            <span class="text-muted">СТАТУС:</span>
                            <span class="text-success fw-bold text-uppercase">Оплачено</span>
                        </div>
                    </div>

                    <div class="receipt-items border-top border-bottom border-secondary py-3 mb-4">
                        <?php 
                        // Твой запрос, но с LEFT JOIN для защиты (если ключа нет, страница не упадет)
                        $stmtItems = $pdo->prepare("
                            SELECT oi.*, g.title, gk.serial_key 
                            FROM order_items oi
                            JOIN games g ON oi.game_id = g.id
                            LEFT JOIN game_keys gk ON oi.key_id = gk.id
                            WHERE oi.order_id = ?
                        ");
                        $stmtItems->execute([$order['id']]);
                        $items = $stmtItems->fetchAll();
                        
                        foreach ($items as $item): ?>
                            <div class="mb-3">
                                <div class="d-flex justify-content-between fw-bold small mb-1 text-white">
                                    <span><?= e($item['title']) ?></span>
                                    <span><?= formatPrice($item['price_at_purchase']) ?></span>
                                </div>
                                <div class="key-box p-2 bg-dark border border-secondary text-center small">
                                    <code class="text-primary fs-6"><?= !empty($item['serial_key']) ? e($item['serial_key']) : 'Ключ ожидается' ?></code>
                                </div>
                            </div>
                        <?php endforeach; ?>
                    </div>

                    <div class="d-flex justify-content-between align-items-center">
                        <span class="text-uppercase ls-wide fw-bold text-secondary">Итоговая сумма</span>
                        <span class="fs-3 fw-bold text-white"><?= formatPrice($order['total_price']) ?></span>
                    </div>

                    <button type="button" class="btn btn-outline-secondary w-100 mt-4 rounded-0 text-uppercase fw-bold" data-bs-dismiss="modal">Закрыть</button>
                </div>
            </div>
        </div>
    </div>
<?php endforeach; ?>

<div class="toast-container position-fixed bottom-0 end-0 p-4" style="z-index: 1100;">
    <div id="profileToast" class="toast align-items-center text-white bg-black border border-secondary rounded-0" role="alert" aria-live="assertive" aria-atomic="true">
        <div class="d-flex">
            <div class="toast-body fw-bold text-uppercase ls-wide" id="profileToastMessage" style="font-size: 0.8rem;"></div>
            <button type="button" class="btn-close btn-close-white me-2 m-auto" data-bs-dismiss="toast"></button>
        </div>
    </div>
</div>

<style>
/* Кастомные стили для вкладок (чтобы кнопки подсвечивались при нажатии) */
.nav-pills .nav-link { 
    transition: all 0.2s ease; 
    color: #6c757d !important;
}
.nav-pills .nav-link:hover { 
    background: #1a1a1a !important; 
    color: #fff !important; 
}
.nav-pills .nav-link.active {
    background: transparent !important;
    color: #fff !important;
    border-color: #3b82f6 !important;
    border-left: 4px solid #3b82f6 !important;
}
</style>

<script>
document.addEventListener('DOMContentLoaded', function() {
    // 1. Показ уведомлений (Toasts)
    <?php if (isset($_SESSION['success_msg']) || isset($_SESSION['error_msg'])): ?>
        const toastEl = document.getElementById('profileToast');
        const toastMsg = document.getElementById('profileToastMessage');
        const toast = new bootstrap.Toast(toastEl, { delay: 4000 });
        
        <?php if (isset($_SESSION['success_msg'])): ?>
            toastMsg.innerHTML = '<i class="fas fa-check-circle text-success me-2"></i> <?= $_SESSION['success_msg'] ?>';
            toastEl.style.borderColor = '#198754';
            <?php unset($_SESSION['success_msg']); ?>
        <?php elseif (isset($_SESSION['error_msg'])): ?>
            toastMsg.innerHTML = '<i class="fas fa-exclamation-circle text-danger me-2"></i> <?= $_SESSION['error_msg'] ?>';
            toastEl.style.borderColor = '#dc3545';
            <?php unset($_SESSION['error_msg']); ?>
        <?php endif; ?>
        
        toast.show();
    <?php endif; ?>

    // 2. Изолированный скрипт переключения вкладок
    const tabs = document.querySelectorAll('#profile-tabs button[data-bs-toggle="tab"]');
    tabs.forEach(button => {
        button.addEventListener('click', function(e) {
            e.preventDefault();
            tabs.forEach(btn => btn.classList.remove('active'));
            document.querySelectorAll('.tab-content .tab-pane').forEach(pane => {
                pane.classList.remove('show', 'active');
            });
            this.classList.add('active');
            const targetPane = document.querySelector(this.getAttribute('data-bs-target'));
            if (targetPane) targetPane.classList.add('show', 'active');
        });
    });
});
</script>

<?php require_once 'footer.php'; ?>