<?php
require_once 'header.php';

// ==========================================
// БЛОК 1. СБОР ДАННЫХ ИЗ БД ЧЕРЕЗ PDO
// ==========================================

// 1. Hero-карусель (Последние 4 добавленные игры)
$stmtHero = $pdo->query("
    SELECT id, title, price, image_url, description 
    FROM games 
    ORDER BY id DESC 
    LIMIT 4
");
$heroGames = $stmtHero->fetchAll();

// 2. Тренды недели (8 популярных игр с подсчетом ключей и рейтинга)
$stmtTrending = $pdo->query("
    SELECT g.*, p.name as publisher_name,
    (SELECT AVG(rating) FROM reviews WHERE game_id = g.id) as avg_rating,
    (SELECT COUNT(*) FROM game_keys WHERE game_id = g.id AND is_sold = 0) as keys_count
    FROM games g
    LEFT JOIN publishers p ON g.publisher_id = p.id
    ORDER BY g.id ASC 
    LIMIT 8
");
$trendingGames = $stmtTrending->fetchAll();

// 3. Умные рекомендации (3 случайные игры из РАЗНЫХ категорий)
$stmtRand = $pdo->query("
    SELECT g.id, g.title, g.price, g.image_url, c.name as category_name, g.category_id
    FROM games g
    JOIN categories c ON g.category_id = c.id
    ORDER BY RAND()
    LIMIT 15
");
$rawRecommendations = $stmtRand->fetchAll();

$recommendedGames = [];
$usedCategories = [];

foreach ($rawRecommendations as $rec) {
    if (!in_array($rec['category_id'], $usedCategories)) {
        $recommendedGames[] = $rec;
        $usedCategories[] = $rec['category_id'];
    }
    if (count($recommendedGames) === 3) {
        break; // Набрали 3 уникальные категории
    }
}
?>

<div class="container-fluid px-md-5 mt-4 mb-4" data-aos="fade-down">
    <div class="row justify-content-center">
        <div class="col-lg-8 position-relative">
            <div class="p-1 border" style="background-color: var(--y-black); border-color: #333 !important;">
                <div class="input-group">
                    <span class="input-group-text bg-transparent border-0 text-secondary"><i class="fas fa-search"></i></span>
                    <input type="text" id="liveSearch" class="form-control bg-transparent border-0 text-white shadow-none py-3 text-uppercase" 
                           placeholder="Поиск по архиву QuickKey..." autocomplete="off" style="font-size: 0.85rem; letter-spacing: 2px;">
                </div>
            </div>
            <div id="searchResults" class="position-absolute w-100 shadow-lg border-start border-end border-bottom" style="z-index: 1050; top: 100%; background-color: var(--y-black); border-color: #333 !important;"></div>
        </div>
    </div>
</div>

<?php if (!empty($heroGames)): ?>
<div class="container-fluid px-md-5 mb-5" data-aos="fade-in">
    <div id="heroCarousel" class="carousel slide carousel-fade" data-bs-ride="carousel" style="border: 1px solid #333;">
        <div class="carousel-indicators">
            <?php foreach ($heroGames as $index => $game): ?>
                <button type="button" data-bs-target="#heroCarousel" data-bs-slide-to="<?= $index ?>" class="<?= $index === 0 ? 'active' : '' ?>"></button>
            <?php endforeach; ?>
        </div>
        <div class="carousel-inner" style="background-color: var(--y-black);">
            <?php foreach ($heroGames as $index => $game): ?>
                <div class="carousel-item <?= $index === 0 ? 'active' : '' ?>" style="height: 500px;">
                    <div class="position-absolute w-100 h-100" style="background: linear-gradient(180deg, rgba(0,0,0,0.2) 0%, var(--y-black) 100%); z-index: 1;"></div>
                    <img src="<?= e($game['image_url']) ?>" class="d-block w-100 h-100 object-fit-cover grayscale-y" alt="<?= e($game['title']) ?>">
                    
                    <div class="carousel-caption d-flex flex-column align-items-start justify-content-end text-start bottom-0 pb-5 px-md-5" style="z-index: 2; left: 5%; right: 5%;">
                        <span class="badge text-uppercase rounded-0 mb-3 px-3 py-2" style="background-color: var(--y-white); color: var(--y-black); letter-spacing: 2px;">NEW ARRIVAL</span>
                        <h1 class="text-uppercase fw-bold m-0 display-4 mb-2" style="color: var(--y-white); font-weight: 800; letter-spacing: -1px;"><?= e($game['title']) ?></h1>
                        <p class="small text-truncate d-none d-md-block mb-4" style="color: #888; max-width: 600px; font-size: 0.9rem;"><?= e($game['description']) ?></p>
                        
                        <div class="d-flex align-items-center gap-4">
                            <span class="fs-2 fw-bold" style="color: var(--y-white);"><?= formatPrice((float)$game['price']) ?></span>
                            <a href="product.php?id=<?= $game['id'] ?>" class="btn-yohji text-decoration-none">В каталог</a>
                        </div>
                    </div>
                </div>
            <?php endforeach; ?>
        </div>
        <button class="carousel-control-prev" type="button" data-bs-target="#heroCarousel" data-bs-slide="prev" style="z-index: 3;">
            <span class="carousel-control-prev-icon"></span>
        </button>
        <button class="carousel-control-next" type="button" data-bs-target="#heroCarousel" data-bs-slide="next" style="z-index: 3;">
            <span class="carousel-control-next-icon"></span>
        </button>
    </div>
</div>
<?php endif; ?>

<div class="container-fluid px-md-5 mb-5">
    <div class="d-flex justify-content-between align-items-end mb-4 border-bottom pb-2" style="border-color: #333 !important;" data-aos="fade-right">
        <h3 class="text-uppercase fw-bold m-0" style="color: var(--y-white); letter-spacing: -1px;">Тренды недели</h3>
        <a href="catalog.php" class="text-decoration-none text-uppercase small" style="color: #888; letter-spacing: 1px;">Все игры</a>
    </div>

    <div class="row row-cols-1 row-cols-sm-2 row-cols-md-3 row-cols-xl-4 g-4">
        <?php foreach ($trendingGames as $game): ?>
            <div class="col" data-aos="fade-up">
                <div class="card h-100 rounded-0 trend-card" style="background-color: var(--y-black); border: 1px solid #333;">
                    
                    <div class="position-relative overflow-hidden card-img-wrapper" style="height: 180px;">
                        <img src="<?= e($game['image_url']) ?>" class="w-100 h-100 object-fit-cover trend-img" alt="<?= e($game['title']) ?>">
                        
                        <span class="position-absolute bottom-0 end-0 text-white-50 small px-2 py-1 border-top border-start" style="background-color: rgba(0,0,0,0.8); border-color: #333 !important; font-size: 0.65rem; z-index: 2;">
                            <?= (int)$game['keys_count'] > 0 ? 'Доступно: ' . $game['keys_count'] . ' шт.' : 'Нет в наличии' ?>
                        </span>
                        
                        <div class="card-hover-overlay position-absolute w-100 h-100 d-flex justify-content-center align-items-center" style="top: 0; left: 0; background: rgba(0,0,0,0.6); z-index: 3; opacity: 0; transition: 0.3s;">
                            <a href="product.php?id=<?= $game['id'] ?>" class="btn btn-outline-light rounded-0 text-uppercase btn-sm px-4">Смотреть</a>
                        </div>
                    </div>

                    <div class="card-body d-flex flex-column justify-content-between p-3">
                        <div>
                            <div class="d-flex justify-content-between align-items-start mb-1">
                                <h6 class="text-uppercase fw-bold m-0 text-truncate pe-2" style="color: var(--y-white); max-width: 80%;"><?= e($game['title']) ?></h6>
                                <span class="badge border rounded-0 small" style="background-color: var(--y-black); color: #888; border-color: #333 !important; font-size: 0.65rem;">
                                    ★ <?= $game['avg_rating'] ? round((float)$game['avg_rating'], 1) : '0.0' ?>
                                </span>
                            </div>
                            <small class="text-uppercase d-block mb-3" style="color: #666; font-size: 0.65rem; letter-spacing: 0.5px;">
                                <?= e($game['publisher_name'] ?? 'Не указан') ?>
                            </small>
                        </div>
                        <div class="price-block d-flex align-items-center gap-2">
    <?php 
    // Проверяем, есть ли скидка (старая цена больше текущей)
    $hasDiscount = !empty($game['old_price']) && (float)$game['old_price'] > (float)$game['price']; 
    ?>

    <?php if ($hasDiscount): ?>
        <span class="badge bg-danger rounded-0 text-uppercase" style="letter-spacing: 1px;">
            <?= getDiscount((float)$game['price'], (float)$game['old_price']) ?>
        </span>
        
        <span class="text-muted text-decoration-line-through small">
            <?= formatPrice((float)$game['old_price']) ?>
        </span>
    <?php endif; ?>

    <span class="fw-bold fs-5 <?= $hasDiscount ? 'text-danger' : 'text-white' ?>">
        <?= formatPrice((float)$game['price']) ?>
    </span>
</div>
                    </div>
                </div>
            </div>
        <?php endforeach; ?>
    </div>
</div>

<?php if (count($recommendedGames) === 3): ?>
<div class="container-fluid px-md-5 mb-5">
    <div class="p-4 border" style="background-color: #080808; border-color: #333 !important;" data-aos="zoom-in">
        <h5 class="text-uppercase mb-4 pb-2 border-bottom text-center" style="color: var(--y-white); border-color: #333 !important; letter-spacing: 2px;">Мы рекомендуем</h5>
        <div class="row g-4 justify-content-center">
            <?php foreach ($recommendedGames as $rec): ?>
                <div class="col-md-4">
                    <a href="product.php?id=<?= $rec['id'] ?>" class="d-flex align-items-center text-decoration-none border p-3 rec-card" style="background-color: var(--y-black); border-color: #333 !important; transition: 0.3s;">
                        <img src="<?= e($rec['image_url']) ?>" style="width: 80px; height: 80px;" class="object-fit-cover me-3 border border-secondary">
                        <div>
                            <span class="small text-uppercase d-block mb-1" style="color: #888; font-size: 0.6rem; letter-spacing: 1px;"><?= e($rec['category_name']) ?></span>
                            <h6 class="text-uppercase fw-bold m-0 mb-1 text-truncate" style="color: var(--y-white); max-width: 150px; font-size: 0.85rem;"><?= e($rec['title']) ?></h6>
                            <span class="fs-6 fw-bold" style="color: var(--y-white);"><?= formatPrice((float)$rec['price']) ?></span>
                        </div>
                    </a>
                </div>
            <?php endforeach; ?>
        </div>
    </div>
</div>
<?php endif; ?>

<script>
// Живой поиск
document.getElementById('liveSearch').addEventListener('input', function() {
    let q = this.value;
    let results = document.getElementById('searchResults');
    if (q.length < 2) {
        results.innerHTML = '';
        return;
    }
    fetch('search_ajax.php?q=' + encodeURIComponent(q))
        .then(response => response.text())
        .then(data => {
            results.innerHTML = data;
        });
});

// Закрытие поиска при клике вне поля
document.addEventListener('click', function(e) {
    if (e.target.id !== 'liveSearch') {
        document.getElementById('searchResults').innerHTML = '';
    }
});
</script>

<style>
/* Стили для Карусели */
.carousel-indicators [data-bs-target] {
    width: 30px;
    height: 2px;
    background-color: var(--y-white);
    border: none;
}
.btn-yohji {
    background: transparent;
    color: var(--y-white);
    border: 1px solid var(--y-white);
    padding: 10px 24px;
    text-transform: uppercase;
    font-size: 0.75rem;
    font-weight: 700;
    transition: all 0.3s ease;
}
.btn-yohji:hover {
    background: var(--y-white);
    color: var(--y-black);
}

/* Эффекты наведения для Трендов (масштаб + кнопка) */
.trend-card:hover {
    border-color: #555 !important;
}
.trend-img {
    transition: transform 0.5s ease, filter 0.5s ease;
    filter: grayscale(100%);
}
.trend-card:hover .trend-img {
    transform: scale(1.08);
    filter: grayscale(0%);
}
.trend-card:hover .card-hover-overlay {
    opacity: 1 !important;
}

/* Эффект инверсии для Рекомендаций */
.rec-card:hover {
    background-color: var(--y-white) !important;
    border-color: var(--y-white) !important;
}
.rec-card:hover h6, .rec-card:hover span.fs-6 {
    color: var(--y-black) !important;
}
</style>

<?php require_once 'footer.php'; ?>