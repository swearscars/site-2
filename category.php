<?php
require_once 'header.php';

// 1. Получаем ID категории
$category_id = (int)($_GET['id'] ?? 0);

// 2. Получаем название категории для динамического заголовка
$stmtCat = $pdo->prepare("SELECT name FROM categories WHERE id = ?");
$stmtCat->execute([$category_id]);
$category = $stmtCat->fetch();

if (!$category) {
    echo "<div class='container mt-5 text-center py-5'>
            <h2 class='text-uppercase ls-wide fw-bold text-danger'>Категория не найдена</h2>
            <a href='catalog.php' class='y-link-white mt-4 d-inline-block'>Перейти в каталог</a>
          </div>";
    require_once 'footer.php';
    exit;
}

// 3. Выборка игр только текущей категории
$stmtGames = $pdo->prepare("
    SELECT g.*, p.name as publisher_name,
    (SELECT AVG(rating) FROM reviews WHERE game_id = g.id) as avg_rating,
    (SELECT COUNT(*) FROM game_keys WHERE game_id = g.id AND is_sold = 0) as keys_count
    FROM games g
    LEFT JOIN publishers p ON g.publisher_id = p.id
    WHERE g.category_id = ?
    ORDER BY g.id DESC
");
$stmtGames->execute([$category_id]);
$games = $stmtGames->fetchAll();
?>

<div class="container-fluid px-md-5 mt-4 mb-5" data-aos="fade-up">
    <div class="d-flex justify-content-between align-items-end mb-5 border-bottom border-secondary pb-3">
        <div>
            <h2 class="fw-bold text-white text-uppercase ls-tight m-0">Жанр: <?= e($category['name']) ?></h2>
            <small class="text-muted text-uppercase ls-wide">QuickKey Сортировка</small>
        </div>
        <a href="catalog.php" class="y-link-sm">Все категории</a>
    </div>

    <?php if (empty($games)): ?>
        <div class="text-center py-5 border border-secondary border-dashed">
            <p class="text-muted small text-uppercase ls-wide m-0">В этой категории пока нет доступных игр</p>
        </div>
    <?php else: ?>
        <div class="row row-cols-1 row-cols-md-2 row-cols-lg-3 row-cols-xl-4 g-4">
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
                            <div class="d-flex justify-content-between align-items-center pt-2 border-top border-secondary">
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

<?php require_once 'footer.php'; ?>