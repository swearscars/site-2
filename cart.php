<?php
require_once 'header.php';

$cart_items = $_SESSION['cart'] ?? [];
$games = [];
$total_price = 0;

if (!empty($cart_items)) {
    $ids = array_keys($cart_items);
    $placeholders = implode(',', array_fill(0, count($ids), '?'));
   $stmt = $pdo->prepare("SELECT id, title, price, image_url, 
    (SELECT COUNT(*) FROM game_keys WHERE game_id = games.id AND is_sold = 0) as available_keys 
    FROM games 
    WHERE id IN ($placeholders)");
    $stmt->execute($ids);
    $games = $stmt->fetchAll();
    
    foreach ($games as $g) {
        $total_price += (float)$g['price'] * $cart_items[$g['id']];
    }
}
?>
<?php if (isset($_GET['error'])): ?>
    <div class="container-fluid px-md-5 mt-3">
        <div class="alert alert-danger bg-black border-danger text-white rounded-0 p-4 shadow-lg d-flex align-items-center" role="alert" data-aos="fade-down">
            <div class="me-3 fs-3">⚠️</div>
            <div>
                <strong class="text-uppercase ls-wide d-block mb-1">Ошибка транзакции</strong>
                <span class="small opacity-75"><?= e(urldecode($_GET['error'])) ?></span>
            </div>
            <button type="button" class="btn-close btn-close-white ms-auto shadow-none" data-bs-dismiss="alert" aria-label="Close"></button>
        </div>
    </div>
<?php endif; ?>
<div class="container-fluid px-md-5 mt-5 mb-5" data-aos="fade-in">
    <h2 class="text-uppercase fw-bold ls-tight mb-5 text-white">Ваша коллекция <span class="text-secondary small">(<?= count($games) ?>)</span></h2>

    <?php if (empty($games)): ?>
        <div class="py-5 border border-secondary text-center bg-black" data-aos="zoom-in">
            <h4 class="text-muted text-uppercase ls-wide mb-4">Корзина пуста</h4>
            <a href="index.php" class="y-link-white d-inline-block">Вернуться к просмотру</a>
        </div>
    <?php else: ?>
        <div class="row g-5">
            <div class="col-lg-8">
                <div class="border-top border-secondary">
                    <?php foreach ($games as $game): 
                        $qty = $cart_items[$game['id']];
                    ?>
                        <div class="d-flex align-items-center justify-content-between border-bottom border-secondary py-4 bg-black px-3" data-aos="fade-up">
                            <div class="d-flex align-items-center">
                                <div class="me-4" style="width: 120px; height: 80px; overflow: hidden; border: 1px solid #333;">
                                    <img src="<?= e($game['image_url']) ?>" class="w-100 h-100 object-fit-cover grayscale-y">
                                </div>
                                
                                <div>
                                    <h5 class="text-uppercase fw-bold ls-wide mb-1">
                                        <a href="product.php?id=<?= $game['id'] ?>" class="text-white text-decoration-none hover-white">
                                            <?= e($game['title']) ?>
                                        </a>
                                    </h5>
                                    <span class="text-secondary small"><?= formatPrice($game['price']) ?> / ед.</span>
                                </div>
                            </div>

                            <div class="d-flex align-items-center gap-3">
                                <div class="input-group input-group-sm border border-secondary" style="width: 130px;">
                                    <form action="cart_actions.php" method="POST" class="m-0">
                                        <input type="hidden" name="action" value="update">
                                        <input type="hidden" name="game_id" value="<?= $game['id'] ?>">
                                        <input type="hidden" name="quantity" value="<?= $qty - 1 ?>">
                                        <button class="btn btn-black text-white border-0 px-2 shadow-none" type="submit">−</button>
                                    </form>

                                    <input type="text" class="form-control bg-black text-white border-0 text-center shadow-none small" value="<?= $qty ?>" readonly>

                                    <form action="cart_actions.php" method="POST" class="m-0">
    <input type="hidden" name="action" value="update">
    <input type="hidden" name="game_id" value="<?= $game['id'] ?>">
    <input type="hidden" name="quantity" value="<?= $qty + 1 ?>">
    <button class="btn btn-black text-white border-0 px-2 shadow-none" type="submit" 
        <?= ($qty >= $game['available_keys']) ? 'disabled' : '' ?>>+</button>
</form>
                                </div>

                                <div class="ms-4 text-end" style="min-width: 100px;">
                                    <span class="text-white fw-bold"><?= formatPrice($game['price'] * $qty) ?></span>
                                </div>

                                <form action="cart_actions.php" method="POST" class="ms-3 m-0">
                                    <input type="hidden" name="action" value="remove">
                                    <input type="hidden" name="game_id" value="<?= $game['id'] ?>">
                                    <button type="submit" class="btn-close btn-close-white shadow-none" style="font-size: 0.7rem;"></button>
                                </form>
                            </div>
                        </div>
                    <?php endforeach; ?>
                </div>
            </div>

            <div class="col-lg-4" data-aos="fade-left">
                <div class="p-5 border border-secondary bg-black">
                    <h5 class="text-white text-uppercase ls-wide mb-4 pb-2 border-bottom border-secondary">Итог заказа</h5>
                    
                    <div class="d-flex justify-content-between mb-3 text-secondary small text-uppercase ls-wide">
                        <span>Всего позиций</span>
                        <span class="text-white"><?= array_sum($cart_items) ?> шт.</span>
                    </div>

                    <div class="d-flex justify-content-between align-items-center mt-5 mb-5 pt-3 border-top border-secondary">
                        <span class="text-secondary text-uppercase ls-wide">К оплате</span>
                        <span class="fs-2 fw-bold text-white"><?= formatPrice($total_price) ?></span>
                    </div>

                    <?php if (isLoggedIn()): ?>
                        <form action="buy.php" method="POST">
                            <button type="submit" class="y-buy-btn w-100 py-3">Оформить заказ</button>
                        </form>
                    <?php else: ?>
                        <a href="input/login.php" class="y-buy-btn text-decoration-none d-block text-center py-3" style="color: #666; border-color: #333;">Авторизация</a>
                    <?php endif; ?>
                    
                    <p class="text-muted text-center mt-4 mb-0" style="font-size: 10px; letter-spacing: 2px;">SECURE CHECKOUT</p>
                </div>
            </div>
        </div>
    <?php endif; ?>
</div>

<?php require_once 'footer.php'; ?>