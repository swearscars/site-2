<?php
require_once 'header.php';

// ==========================================
// 1. СБОР ПАРАМЕТРОВ ФИЛЬТРАЦИИ И СОРТИРОВКИ
// ==========================================
$search_query    = trim($_GET['search'] ?? '');
$category_filter = isset($_GET['category']) ? (int)$_GET['category'] : 0;
$publisher_filter= isset($_GET['publisher']) ? (int)$_GET['publisher'] : 0;
$min_rating      = isset($_GET['min_rating']) ? (int)$_GET['min_rating'] : 0; // Наш новый фильтр
$in_stock        = isset($_GET['in_stock']) ? 1 : 0;
$sort_order      = trim($_GET['sort'] ?? 'new'); // Наша новая сортировка

// Списки для отображения в селектах (жанры и издатели)
$categories = $pdo->query("SELECT id, name FROM categories ORDER BY name ASC")->fetchAll();
$publishers = $pdo->query("SELECT id, name FROM publishers ORDER BY name ASC")->fetchAll();

// ==========================================
// 2. ПОСТРОЕНИЕ ДИНАМИЧЕСКОГО SQL-ЗАПРОСА
// ==========================================
$sql = "
    SELECT g.*, c.name as category_name, p.name as publisher_name,
    (SELECT AVG(rating) FROM reviews WHERE game_id = g.id) as avg_rating,
    (SELECT COUNT(*) FROM game_keys WHERE game_id = g.id AND is_sold = 0) as keys_count
    FROM games g
    LEFT JOIN categories c ON g.category_id = c.id
    LEFT JOIN publishers p ON g.publisher_id = p.id
    WHERE 1=1
";

$params = [];

// Фильтр: Поиск по названием (твой код)
if ($search_query !== '') {
    $sql .= " AND g.title LIKE ?";
    $params[] = '%' . $search_query . '%';
}

// Фильтр: Категория (твой код)
if ($category_filter > 0) {
    $sql .= " AND g.category_id = ?";
    $params[] = $category_filter;
}

// Фильтр: Издатель (твой код)
if ($publisher_filter > 0) {
    $sql .= " AND g.publisher_id = ?";
    $params[] = $publisher_filter;
}

// Фильтр: Только в наличии (твой код)
if ($in_stock) {
    $sql .= " AND (SELECT COUNT(*) FROM game_keys WHERE game_id = g.id AND is_sold = 0) > 0";
}

// НОВЫЙ Фильтр: Минимальный рейтинг (в твоем стиле через подзапрос, без HAVING)
if ($min_rating > 0) {
    $sql .= " AND (SELECT AVG(rating) FROM reviews WHERE game_id = g.id) >= ?";
    $params[] = $min_rating;
}

// ==========================================
// 3. ДИНАМИЧЕСКАЯ СОРТИРОВКА (ПРАВИЛЬНАЯ)
// ==========================================
if ($sort_order === 'rating_desc') {
    // Сортировка по рейтингу: от самого высокого к самому низкому.
    // Сначала считаем рейтинг в ORDER BY, чтобы отсортировать игры.
    $sql .= " ORDER BY (SELECT AVG(rating) FROM reviews WHERE game_id = g.id) DESC, g.id DESC";
} elseif ($sort_order === 'price_asc') {
    $sql .= " ORDER BY g.price ASC, g.id DESC";
} elseif ($sort_order === 'price_desc') {
    $sql .= " ORDER BY g.price DESC, g.id DESC";
} else {
    // По умолчанию: сначала новые
    $sql .= " ORDER BY g.id DESC";
}

// Выполняем запрос
$stmt = $pdo->prepare($sql);
$stmt->execute($params);
$games = $stmt->fetchAll(); // Переменная $games сохранена, как в твоем оригинале
?>

<div class="container-fluid px-md-5 mt-4 mb-5">
    <div class="row g-4">
        
        <div class="col-lg-3" data-aos="fade-right">
            <div class="p-4 border border-secondary bg-black">
                <h5 class="text-white text-uppercase ls-wide mb-4 pb-2 border-bottom border-secondary">Фильтрация</h5>
                
                <form method="GET" action="catalog.php">
                    
                   <div class="mb-4 position-relative">
    <label class="text-secondary small text-uppercase ls-wide mb-2">Быстрый поиск</label>
    <input type="text" id="liveSearch" name="search" value="<?= e($search_query) ?>" class="form-control bg-transparent border-secondary text-white rounded-0 shadow-none" placeholder="Например: Cyberpunk..." autocomplete="off">
    
    <div id="searchResults" class="position-absolute w-100 shadow-lg border-start border-end border-bottom border-secondary" style="z-index: 1050; top: 100%; background-color: var(--y-black);"></div>
</div>
<div class="mb-4">
    <label class="text-secondary small text-uppercase ls-wide mb-2" style="font-size: 0.65rem;">Рейтинг игроков</label>
    <select name="min_rating" class="form-select bg-black text-white border-secondary rounded-0 shadow-none" style="border-color: #333 !important;">
        <option value="0" <?= $min_rating == 0 ? 'selected' : '' ?>>Любой рейтинг</option>
        <option value="4" <?= $min_rating == 4 ? 'selected' : '' ?>>От 4 звезд и выше ★</option>
        <option value="3" <?= $min_rating == 3 ? 'selected' : '' ?>>От 3 звезд и выше ★</option>
        <option value="2" <?= $min_rating == 2 ? 'selected' : '' ?>>От 2 звезд и выше ★</option>
    </select>
</div>

<div class="mb-4">
    <label class="text-secondary small text-uppercase ls-wide mb-2" style="font-size: 0.65rem;">Сортировка</label>
    <select name="sort" class="form-select bg-black text-white border-secondary rounded-0 shadow-none" style="border-color: #333 !important;">
        <option value="new" <?= $sort_order === 'new' ? 'selected' : '' ?>>Сначала новинки</option>
        <option value="rating_desc" <?= $sort_order === 'rating_desc' ? 'selected' : '' ?>>По рейтингу (высокий → низкий) ★</option>
        <option value="price_asc" <?= $sort_order === 'price_asc' ? 'selected' : '' ?>>Цена: от дешевых к дорогим</option>
        <option value="price_desc" <?= $sort_order === 'price_desc' ? 'selected' : '' ?>>Цена: от дорогих к дешевым</option>
    </select>
</div>
                    <div class="mb-4">
                        <label class="text-secondary small text-uppercase ls-wide mb-2">Жанр / Категория</label>
                        <select name="category" class="form-select bg-transparent border-secondary text-white rounded-0 shadow-none">
                            <option value="0" class="bg-dark">Все жанры</option>
                            <?php foreach ($categories as $cat): ?>
                                <option value="<?= $cat['id'] ?>" class="bg-dark" <?= $category_filter === (int)$cat['id'] ? 'selected' : '' ?>>
                                    <?= e($cat['name']) ?>
                                </option>
                            <?php endforeach; ?>
                        </select>
                    </div>

                    <div class="mb-4">
                        <label class="text-secondary small text-uppercase ls-wide mb-2">Издатель</label>
                        <select name="publisher" class="form-select bg-transparent border-secondary text-white rounded-0 shadow-none">
                            <option value="0" class="bg-dark">Все издатели</option>
                            <?php foreach ($publishers as $pub): ?>
                                <option value="<?= $pub['id'] ?>" class="bg-dark" <?= $publisher_filter === (int)$pub['id'] ? 'selected' : '' ?>>
                                    <?= e($pub['name']) ?>
                                </option>
                            <?php endforeach; ?>
                        </select>
                    </div>

                    <div class="mb-4 form-check">
                        <input type="checkbox" name="in_stock" value="1" class="form-check-input bg-transparent border-secondary rounded-0 shadow-none" id="inStockCheck" <?= $in_stock ? 'checked' : '' ?>>
                        <label class="form-check-label text-white small text-uppercase ls-wide mt-1" for="inStockCheck">
                            Только в наличии
                        </label>
                    </div>

                    <button type="submit" class="btn btn-outline-light w-100 py-2 mb-2 text-uppercase rounded-0 fw-bold" style="font-size: 0.8rem; letter-spacing: 1px;">Применить</button>
                    
                    <?php if ($category_filter > 0 || $publisher_filter > 0 || $search_query !== '' || $in_stock): ?>
                        <a href="catalog.php" class="btn btn-outline-secondary w-100 rounded-0 text-uppercase small py-2" style="font-size: 0.75rem;">Сбросить фильтры</a>
                    <?php endif; ?>
                </form>
            </div>
        </div>

        <div class="col-lg-9" data-aos="fade-up">
            <div class="d-flex justify-content-between align-items-end mb-4 border-bottom border-secondary pb-2">
                <h3 class="text-white text-uppercase fw-bold m-0 ls-tight">Каталог игр</h3>
                <small class="text-muted text-uppercase">Найдено: <?= count($games) ?></small>
            </div>

            <?php if (empty($games)): ?>
                <div class="text-center py-5 border border-secondary border-dashed mt-4">
                    <p class="text-muted small text-uppercase ls-wide m-0">По вашему запросу ничего не найдено</p>
                </div>
            <?php else: ?>
                <div class="row row-cols-1 row-cols-md-2 row-cols-xl-3 g-4">
                    <?php foreach ($games as $game): ?>
                        <div class="col">
                            <div class="card h-100 bg-black border-secondary game-card-hover text-decoration-none">
                                <div class="position-relative overflow-hidden" style="height: 160px;">
                                    <img src="<?= e($game['image_url']) ?>" class="w-100 h-100 object-fit-cover grayscale-y transition-5" alt="<?= e($game['title']) ?>">
                                    
                                    <span class="position-absolute bottom-0 end-0 bg-dark text-white-50 small px-2 py-1 border-top border-start border-secondary" style="font-size: 0.7rem;">
                                        <?= (int)$game['keys_count'] > 0 ? 'В наличии: ' . $game['keys_count'] . ' шт.' : 'Нет в наличии' ?>
                                    </span>
                                </div>
                                <div class="card-body d-flex flex-column justify-content-between p-3">
                                    <div>
                                        <div class="d-flex justify-content-between align-items-start mb-1">
                                            <h6 class="text-white text-uppercase fw-bold m-0 text-truncate pe-2" style="max-width: 75%;"><?= e($game['title']) ?></h6>
                                            <span class="badge bg-secondary rounded-0 small" style="font-size: 0.65rem;">
                                                ★ <?= $game['avg_rating'] ? round((float)$game['avg_rating'], 1) : '0.0' ?>
                                            </span>
                                        </div>
                                        <small class="text-muted text-uppercase d-block mb-3" style="font-size: 0.7rem; letter-spacing: 0.5px;">
                                            <?= e($game['publisher_name'] ?? 'Неизвестен') ?>
                                        </small>
                                    </div>
                                    <div class="d-flex justify-content-between align-items-center pt-2 border-top border-secondary mt-auto">
                                        <span class="fw-bold text-white fs-5"><?= formatPrice((float)$game['price']) ?></span>
                                        <a href="product.php?id=<?= $game['id'] ?>" class="btn btn-sm btn-outline-light rounded-0 text-uppercase px-3" style="font-size: 0.7rem; letter-spacing: 1px;">
                                            Купить
                                        </a>
                                    </div>
                                </div>
                            </div>
                        </div>
                    <?php endforeach; ?>
                </div>
            <?php endif; ?>
        </div>

    </div>
</div>

<style>
/* Стилизация чекбокса для темной темы */
.form-check-input:checked {
    background-color: var(--y-white);
    border-color: var(--y-white);
}
.form-check-input:focus {
    box-shadow: none;
    border-color: #666;
}
</style>
<script>
document.getElementById('liveSearch').addEventListener('input', function() {
    let q = this.value;
    let results = document.getElementById('searchResults');
    if (q.length < 2) {
        results.innerHTML = '';
        return;
    }
    // Обращаемся к твоему готовому файлу search_ajax.php
    fetch('search_ajax.php?q=' + encodeURIComponent(q))
        .then(response => response.text())
        .then(data => {
            results.innerHTML = data;
        });
});

// Закрытие выпадающего списка при клике в любое другое место
document.addEventListener('click', function(e) {
    if (e.target.id !== 'liveSearch') {
        let results = document.getElementById('searchResults');
        if (results) results.innerHTML = '';
    }
});
</script>
<?php require_once 'footer.php'; ?>