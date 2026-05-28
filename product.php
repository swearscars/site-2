<?php
require_once 'header.php';

// ==========================================
// БЭКЕНД: Сбор данных
// ==========================================
$id = (int)($_GET['id'] ?? 0);

// Запрос к БД (включая old_price для скидок)
$stmt = $pdo->prepare("
    SELECT g.*, c.name as category_name, p.name as publisher_name,
    (SELECT AVG(rating) FROM reviews WHERE game_id = g.id) as avg_rating,
    (SELECT COUNT(*) FROM game_keys WHERE game_id = g.id AND is_sold = 0) as keys_count
    FROM games g
    LEFT JOIN categories c ON g.category_id = c.id
    LEFT JOIN publishers p ON g.publisher_id = p.id
    WHERE g.id = ?
");
$stmt->execute([$id]);
$game = $stmt->fetch();

// Если игра не найдена
if (!$game) {
    echo "<div class='container mt-5 text-center'>
            <h2 class='text-uppercase ls-wide'>Объект не найден</h2>
            <a href='index.php' class='btn btn-outline-light mt-3 rounded-0 text-uppercase'>Вернуться в каталог</a>
          </div>";
    require_once 'footer.php';
    exit;
}

// Логические флаги
$hasKeys = ((int)$game['keys_count'] > 0);
$hasDiscount = !empty($game['old_price']) && (float)$game['old_price'] > (float)$game['price'];

$isFavorite = false;
if (isLoggedIn()) {
    $stmtFav = $pdo->prepare("SELECT COUNT(*) FROM wishlist WHERE user_id = ? AND game_id = ?");
    $stmtFav->execute([(int)$_SESSION['user_id'], $game['id']]);
    $isFavorite = $stmtFav->fetchColumn() > 0;
}

// Настройка галереи для Fancybox
$stmtMedia = $pdo->prepare("SELECT type, url FROM game_media WHERE game_id = ?");
$stmtMedia->execute([$id]);
$mediaFiles = $stmtMedia->fetchAll();

$screenshots = [];
$trailerUrl = null;

foreach ($mediaFiles as $media) {
    if ($media['type'] === 'video' && !$trailerUrl) {
        $trailerUrl = $media['url'];
    } elseif ($media['type'] === 'image') {
        $screenshots[] = $media['url'];
    }
}
$mainGalleryLink = $trailerUrl ?? ($screenshots[0] ?? $game['image_url']);
?>

<div class="hero-immersive position-relative w-100 overflow-hidden bg-black" style="height: calc(100vh - 70px); margin-top: -24px;">
    
    <img src="<?= e($game['image_url']) ?>" class="position-absolute start-50 top-50 translate-middle w-100 h-100 object-fit-cover opacity-25" style="filter: blur(20px); z-index: 0; pointer-events: none;">

    <img src="<?= e($game['image_url']) ?>" class="position-absolute start-50 top-50 translate-middle h-100 object-fit-contain transition-5 grayscale-y" style="max-width: 100%; z-index: 1; pointer-events: none;">

    <div class="position-absolute w-100 h-100" style="background: linear-gradient(0deg, var(--y-black) 0%, rgba(10,10,10,0.4) 50%, rgba(0,0,0,0.2) 100%); z-index: 2;"></div>
    
    <div class="container h-100 d-flex flex-column justify-content-end pb-5 position-relative" style="z-index: 3;">
        <div class="row" data-aos="fade-up">
            <div class="col-lg-8">
                <span class="text-uppercase text-secondary ls-wide fw-bold mb-3 d-block" style="letter-spacing: 3px; font-size: 0.8rem;">
                    <?= e($game['category_name']) ?>
                </span>
                
                <h1 class="text-white text-uppercase fw-bold mb-4" style="font-size: clamp(2.5rem, 5vw, 4.5rem); letter-spacing: -2px; line-height: 1; text-shadow: 0 4px 15px rgba(0,0,0,0.9);">
                    <?= e($game['title']) ?>
                </h1>

                <div class="d-flex flex-wrap align-items-center gap-4 mt-5">
                    <div>
                        <?php if ($hasDiscount): ?>
                            <div class="d-flex align-items-center gap-2 mb-1">
                                <span class="badge bg-danger rounded-0 text-uppercase" style="font-size: 0.65rem; padding: 3px 6px;"><?= getDiscount((float)$game['price'], (float)$game['old_price']) ?></span>
                                <span class="text-muted text-decoration-line-through small" style="font-size: 0.8rem;"><?= formatPrice((float)$game['old_price']) ?></span>
                            </div>
                        <?php endif; ?>
                        <span class="fw-bold text-white" style="font-size: 2.6rem; line-height: 1; text-shadow: 0 2px 10px rgba(0,0,0,0.9);"><?= formatPrice((float)$game['price']) ?></span>
                    </div>

                    <div class="d-flex gap-2 align-items-end h-100">
                        <?php if ($hasKeys): ?>
                            <form action="cart_actions.php" method="POST" class="m-0">
                                <input type="hidden" name="game_id" value="<?= $game['id'] ?>">
                                <input type="hidden" name="action" value="add">
                                <button type="submit" class="btn btn-light rounded-0 px-5 text-uppercase fw-bold" style="height: 60px; font-size: 0.85rem; letter-spacing: 1px;">В корзину</button>
                            </form>
                        <?php else: ?>
                            <button class="btn rounded-0 px-5 text-uppercase fw-bold text-muted" disabled style="background-color: #1a1a1a; border: 1px solid #333 !important; height: 60px; font-size: 0.85rem;">
                                Ожидается поставка
                            </button>
                        <?php endif; ?>

                        <?php if (isLoggedIn()): ?>
                            <button type="button" id="wishlist-btn" data-game-id="<?= $game['id'] ?>" class="btn rounded-0 d-flex align-items-center justify-content-center transition-5" 
                                    style="background-color: rgba(0,0,0,0.6); backdrop-filter: blur(8px); height: 60px; width: 60px; border: 1px solid #444 !important;"
                                    title="<?= $isFavorite ? 'Удалить из избранного' : 'Добавить в избранное' ?>">
                                <i id="wishlist-icon" class="fa-heart <?= $isFavorite ? 'fas text-primary' : 'far text-white' ?> fs-4"></i>
                            </button>
                        <?php else: ?>
                            <a href="input/login.php" class="btn rounded-0 d-flex align-items-center justify-content-center text-decoration-none" 
                               style="background-color: rgba(0,0,0,0.6); backdrop-filter: blur(8px); height: 60px; width: 60px; border: 1px solid #444 !important;"
                               title="Войдите, чтобы добавить в избранное">
                                <i class="far fa-heart text-white fs-4"></i>
                            </a>
                        <?php endif; ?>
                    </div>
                </div>
            </div>
        </div>
    </div>

    <a href="<?= e($mainGalleryLink) ?>" data-fancybox="gallery" class="position-absolute d-none d-md-flex align-items-center text-decoration-none transition-5 hover-color" style="bottom: 40px; right: 40px; z-index: 10;">
        <span class="text-white text-uppercase ls-wide fw-bold small me-3" style="letter-spacing: 2px; text-shadow: 0 2px 10px rgba(0,0,0,0.8);">Смотреть трейлер и скриншоты</span>
        <div class="d-flex align-items-center justify-content-center border border-secondary" style="width: 60px; height: 60px; background: rgba(0,0,0,0.6); backdrop-filter: blur(5px);">
            <i class="fas fa-play text-white fs-5"></i>
        </div>
    </a>
</div>

<?php if ($trailerUrl || !empty($screenshots)): ?>
<div class="container-fluid bg-black pt-4 border-bottom border-secondary" style="border-color: #111 !important;">
    <div class="row g-2 justify-content-center px-2 px-md-5 pb-4" data-aos="fade-up" data-aos-delay="100">
        
        <?php if ($trailerUrl): ?>
        <div class="col-6 col-md-4 col-lg-2">
            <a href="<?= e($trailerUrl) ?>" data-fancybox="gallery" class="d-block position-relative border border-secondary transition-5 hover-color" style="height: 120px; border-color: #222 !important;">
                <img src="<?= e($game['image_url']) ?>" class="w-100 h-100 object-fit-cover" style="filter: brightness(0.3); shadow-none py-3" alt="Трейлер">
                <div class="position-absolute top-50 start-50 translate-middle">
                    <i class="fas fa-play-circle text-white" style="font-size: 2.5rem; text-shadow: 0 2px 10px rgba(0,0,0,0.5);"></i>
                </div>
            </a>
        </div>
        <?php endif; ?>

        <?php foreach (array_slice($screenshots, 0, 4) as $img): ?>
        <div class="col-6 col-md-4 col-lg-2">
            <a href="<?= e($img) ?>" data-fancybox="gallery" class="d-block border border-secondary transition-5 hover-color" style="height: 120px; border-color: #222 !important;">
                <img src="<?= e($img) ?>" class="w-100 h-100 object-fit-cover grayscale-y" alt="Скриншот">
            </a>
        </div>
        <?php endforeach; ?>
        
    </div>
</div>
<?php endif; ?>

<div class="container-fluid bg-black py-5">
    <div class="row justify-content-center my-4">
        <div class="col-11 col-md-9 col-lg-7 text-center" data-aos="fade-up">
            <p class="text-white-50 m-0" style="font-size: 1.25rem; line-height: 1.9; font-weight: 300; letter-spacing: 0.3px;">
                <?= nl2br(e($game['description'])) ?>
            </p>
        </div>
    </div>
</div>

<div class="container-fluid border-top border-bottom border-secondary bg-black" style="border-color: #111 !important;" data-aos="fade-up">
    <div class="row text-center text-uppercase ls-wide" style="font-size: 0.75rem;">
        <div class="col-6 col-md-3 py-4 border-end-md border-bottom-sm border-secondary" style="border-color: #111 !important;">
            <span class="text-secondary d-block mb-2" style="font-size: 0.65rem; letter-spacing: 1.5px;">Издатель</span>
            <span class="text-white fw-bold fs-6"><?= e($game['publisher_name'] ?? 'Не указано') ?></span>
        </div>
        <div class="col-6 col-md-3 py-4 border-end-md border-bottom-sm border-secondary" style="border-color: #111 !important;">
            <span class="text-secondary d-block mb-2" style="font-size: 0.65rem; letter-spacing: 1.5px;">Категория</span>
            <span class="text-white fw-bold fs-6"><?= e($game['category_name']) ?></span>
        </div>
        <div class="col-6 col-md-3 py-4 border-end-md border-secondary" style="border-color: #111 !important;">
            <span class="text-secondary d-block mb-2" style="font-size: 0.65rem; letter-spacing: 1.5px;">Рейтинг игроков</span>
            <span class="text-warning fw-bold fs-6"><i class="fas fa-star me-1"></i> <?= $game['avg_rating'] ? round((float)$game['avg_rating'], 1) : '0.0' ?></span>
        </div>
        <div class="col-6 col-md-3 py-4">
            <span class="text-secondary d-block mb-2" style="font-size: 0.65rem; letter-spacing: 1.5px;">Складской остаток</span>
            <?php if ($hasKeys): ?>
                <span class="text-success fw-bold fs-6"><i class="fas fa-check-circle me-1"></i> <?= $game['keys_count'] ?> шт.</span>
            <?php else: ?>
                <span class="text-danger fw-bold fs-6"><i class="fas fa-times-circle me-1"></i> Ожидается поставка</span>
            <?php endif; ?>
        </div>
    </div>
</div>

<div class="container py-5 mt-5" data-aos="fade-up">
    <div class="row justify-content-between g-5">
        
        <div class="col-lg-7">
            <h3 class="text-uppercase fw-bold text-white mb-5 ls-wide" style="font-size: 1.4rem; letter-spacing: 2px;">Рецензии сообщества</h3>
            <div class="pe-lg-4">
                <?php
                // ВАЖНО: Добавили u.avatar в SELECT для вывода изображений пользователей
                $stmtRev = $pdo->prepare("
                    SELECT r.*, u.nickname, u.avatar 
                    FROM reviews r 
                    JOIN users u ON r.user_id = u.id 
                    WHERE r.game_id = ? 
                    ORDER BY r.created_at DESC
                ");
                $stmtRev->execute([$id]);
                $reviews = $stmtRev->fetchAll();

                if (empty($reviews)): ?>
                    <div class="p-5 border border-secondary text-center bg-black" style="border-color: #111 !important;">
                        <p class="mb-0 text-uppercase ls-wide small text-secondary">Мнения игроков отсутствуют</p>
                    </div>
                <?php else: ?>
                    <?php foreach ($reviews as $rev): ?>
                        <div class="mb-4 pb-4 border-bottom border-secondary" style="border-color: #111 !important;">
                            
                            <div class="d-flex justify-content-between align-items-start mb-3">
                                <div class="d-flex align-items-center">
                                    <?php 
                                    // Логика формирования аватарки, как в личном кабинете
                                    $rev_avatar = $rev['avatar'] ? $rev['avatar'] : 'https://ui-avatars.com/api/?name='.urlencode($rev['nickname']).'&background=222&color=fff&size=64';
                                    ?>
                                    <img src="<?= $rev_avatar ?>" class="border border-secondary me-3 grayscale-y" style="width: 45px; height: 45px; object-fit: cover; border-color: #333 !important;" alt="Avatar">
                                    <div>
                                        <span class="fw-bold text-white text-uppercase ls-wide d-block" style="font-size: 0.9rem;"><?= e($rev['nickname']) ?></span>
                                        <div class="text-warning mt-1" style="font-size: 0.75rem; letter-spacing: 1px;">
                                            <?= str_repeat('★', (int)$rev['rating']) ?><?= str_repeat('<span class="text-secondary" style="color:#222 !important;">★</span>', 5 - (int)$rev['rating']) ?>
                                        </div>
                                    </div>
                                </div>
                                
                                <span class="small text-muted text-uppercase" style="font-size: 0.65rem;"><?= date('d.m.Y', strtotime($rev['created_at'])) ?></span>
                            </div>

                            <p class="text-white-50 mb-0 ps-md-5" style="line-height: 1.6; font-size: 0.95rem; font-weight: 300;">
                                <?= nl2br(e($rev['comment'])) ?>
                            </p>
                        </div>
                    <?php endforeach; ?>
                <?php endif; ?>
            </div>
        </div>

        <div class="col-lg-5">
            <div class="p-4 p-md-5 border border-secondary" style="background: #050505; border-color: #111 !important; position: sticky; top: 100px;">
                <h4 class="text-uppercase fw-bold text-white mb-4 ls-wide" style="font-size: 1.1rem; letter-spacing: 1px;">Добавить рецензию</h4>
                <?php if (isLoggedIn()): ?>
                    <form action="submit_review.php" method="POST">
                        <input type="hidden" name="game_id" value="<?= (int)$id ?>">
                        <div class="mb-4">
                            <label class="text-secondary small text-uppercase ls-wide mb-2" style="font-size: 0.65rem;">Ваш балл</label>
                            <select name="rating" class="form-select bg-black border-secondary text-white rounded-0 shadow-none py-2" style="border-color: #222 !important;">
                                <option value="5">5 — Идеально</option>
                                <option value="4">4 — Хорошо</option>
                                <option value="3">3 — Удовлетворительно</option>
                                <option value="2">2 — Слабо</option>
                                <option value="1">1 — Неиграбельно</option>
                            </select>
                        </div>
                        <div class="mb-4">
                            <label class="text-secondary small text-uppercase ls-wide mb-2" style="font-size: 0.65rem;">Текст отзыва</label>
                            <textarea name="comment" class="form-control bg-black border-secondary text-white rounded-0 shadow-none" rows="5" style="border-color: #222 !important; resize: none;" required></textarea>
                        </div>
                        <button type="submit" class="btn btn-outline-light w-100 rounded-0 text-uppercase fw-bold py-3" style="font-size: 0.8rem; letter-spacing: 1px;">Отправить на публикацию</button>
                    </form>
                <?php else: ?>
                    <div class="text-center py-5">
                        <i class="fas fa-lock fs-4 text-secondary mb-3" style="color: #222 !important;"></i>
                        <p class="text-muted small text-uppercase mb-4 ls-wide" style="font-size: 0.7rem;">Для написания отзыва необходим вход</p>
                        <a href="input/login.php" class="btn btn-outline-secondary rounded-0 px-4 py-2 text-uppercase fw-bold" style="font-size: 0.75rem;">Авторизоваться</a>
                    </div>
                <?php endif; ?>
            </div>
        </div>
    </div>
</div>

<div class="toast-container position-fixed bottom-0 end-0 p-4" style="z-index: 1100;">
    <div id="wishlistToast" class="toast align-items-center text-white bg-black border border-secondary rounded-0" role="alert" aria-live="assertive" aria-atomic="true" style="border-color: #222 !important;">
        <div class="d-flex">
            <div class="toast-body fw-bold text-uppercase ls-wide" id="wishlistToastMessage" style="font-size: 0.8rem;"></div>
            <button type="button" class="btn-close btn-close-white me-2 m-auto" data-bs-dismiss="toast" aria-label="Close"></button>
        </div>
    </div>
</div>

<style>
.hover-color { transition: all 0.3s ease; }
.hover-color:hover div { background-color: var(--y-white) !important; }
.hover-color:hover span { color: var(--y-black) !important; }
.hover-color:hover i { color: var(--y-black) !important; }
@media (max-width: 767.98px) {
    .border-end-md { border-right: none !important; }
    .border-bottom-sm { border-bottom: 1px solid #111 !important; }
}
@media (min-width: 768px) {
    .border-end-md { border-right: 1px solid #111 !important; }
}
</style>

<script>
document.addEventListener('DOMContentLoaded', function() {
    const wishlistBtn = document.getElementById('wishlist-btn');
    if (wishlistBtn) {
        wishlistBtn.addEventListener('click', function() {
            const gameId = this.getAttribute('data-game-id');
            const icon = document.getElementById('wishlist-icon');
            const toastEl = document.getElementById('wishlistToast');
            const toastMsg = document.getElementById('wishlistToastMessage');
            const toast = new bootstrap.Toast(toastEl, { delay: 3000 });

            fetch('wishlist_actions.php', {
                method: 'POST',
                headers: { 'Content-Type': 'application/json' },
                body: JSON.stringify({ game_id: gameId })
            })
            .then(response => response.json())
            .then(data => {
                if (data.status === 'added') {
                    icon.classList.remove('far', 'text-white'); 
                    icon.classList.add('fas', 'text-primary'); 
                    icon.style.setProperty('color', '#3b82f6', 'important');
                    wishlistBtn.setAttribute('title', 'Удалить из избранного');
                    toastMsg.innerHTML = '<i class="fas fa-check-circle text-primary me-2"></i>' + data.message;
                    toast.show();
                } else if (data.status === 'removed') {
                    icon.classList.remove('fas', 'text-primary'); 
                    icon.classList.add('far', 'text-white'); 
                    icon.style.setProperty('color', '#fff', 'important');
                    wishlistBtn.setAttribute('title', 'Добавить в избранное');
                    toastMsg.innerHTML = '<i class="fas fa-info-circle text-secondary me-2"></i>' + data.message;
                    toast.show();
                }
            })
            .catch(error => console.error('Ошибка:', error));
        });
    }
});
</script>

<?php require_once 'footer.php'; ?>