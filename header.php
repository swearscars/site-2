<?php
require_once __DIR__ . '/config.php';
require_once __DIR__ . '/functions.php';

// Определяем базовый путь для ссылок
$base = "/site/mart/"; // Измени на свой путь в OpenServer (например "/" или "/mart/")
?>
<!DOCTYPE html>
<html lang="ru">
<head>
    <link rel="stylesheet" href="https://cdn.jsdelivr.net/npm/@fancyapps/ui@5.0/dist/fancybox/fancybox.css" />
    <link href="https://cdnjs.cloudflare.com/ajax/libs/font-awesome/6.4.0/css/all.min.css" rel="stylesheet">
    <link href="https://unpkg.com/aos@2.3.1/dist/aos.css" rel="stylesheet">
    <meta charset="UTF-8">
    <title>QuickKey - Магазин ключей</title>
    <link href="https://cdn.jsdelivr.net/npm/bootstrap@5.3.2/dist/css/bootstrap.min.css" rel="stylesheet">
    <link rel="stylesheet" href="<?= $base ?>assets/css/style.css">
</head>
<body>

<nav class="navbar navbar-expand-lg navbar-dark sticky-top">
    <div class="container">
        <a class="navbar-brand fw-bold text-accent" href="<?= $base ?>index.php">QuickKey</a>
        <div class="collapse navbar-collapse">
            <ul class="navbar-nav ms-auto align-items-center">
                <?php if (isLoggedIn()): ?>
                    <li class="nav-item me-3">
                        <span class="badge bg-primary px-3 py-2">
                            <?php 
                            // Безопасное получение баланса: если переменная уже создана в profile.php, берем её, иначе запрашиваем через функцию
                            echo isset($user_data['balance']) ? formatPrice((float)$user_data['balance']) : formatPrice(getUserBalance($pdo, $_SESSION['user_id'])); 
                            ?>
                        </span>
                    </li>
                    
                    <?php if (isAdmin()): ?>
                        <li class="nav-item me-3">
                            <a class="nav-link text-warning fw-bold" href="<?= $base ?>admin/admin_dashboard.php">АДМИНКА</a>
                        </li>
                    <?php endif; ?>

                    <li class="nav-item me-2">
                        <a class="nav-link position-relative" href="<?= $base ?>cart.php">
                            🛒 Корзина
                            <?php if (!empty($_SESSION['cart'])): ?>
                                <span class="position-absolute top-0 start-100 translate-middle badge rounded-pill bg-danger">
                                    <?= count($_SESSION['cart']) ?>
                                </span>
                            <?php endif; ?>
                        </a>
                    </li>
                    
                    <li class="nav-item"><a class="nav-link" href="<?= $base ?>profile.php">Профиль</a></li>
                    <li class="nav-item"><a class="btn btn-sm btn-outline-danger ms-2" href="<?= $base ?>input/logout.php">Выход</a></li>
                <?php else: ?>
                    <li class="nav-item"><a class="nav-link" href="<?= $base ?>input/login.php">Вход</a></li>
                    <li class="nav-item"><a class="btn btn-primary btn-sm ms-2" href="<?= $base ?>input/register.php">Регистрация</a></li>
                <?php endif; ?>
            </ul>
        </div>
    </div>
</nav>
<main class="container my-5">