<?php
require_once 'config.php';
require_once 'functions.php';

$query = trim($_GET['q'] ?? '');
if (strlen($query) < 2) exit;

$stmt = $pdo->prepare("SELECT id, title, price, image_url FROM games WHERE title LIKE ? LIMIT 5");
$stmt->execute(['%' . $query . '%']);
$results = $stmt->fetchAll();

foreach ($results as $res): ?>
    <a href="product.php?id=<?= $res['id'] ?>" class="d-flex align-items-center p-2 text-decoration-none border-bottom border-secondary bg-dark search-result-item">
        <img src="<?= e($res['image_url']) ?>" style="width: 50px; height: 30px; object-fit: cover;" class="me-3">
        <div>
            <div class="text-white small fw-bold text-uppercase"><?= e($res['title']) ?></div>
            <div class="text-accent small"><?= formatPrice($res['price']) ?></div>
        </div>
    </a>
<?php endforeach; ?>