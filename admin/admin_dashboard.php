<?php
require_once '../header.php';

if (!isAdmin()) {
    echo "<div class='container mt-5'><div class='alert alert-dark border-secondary text-uppercase ls-wide rounded-0'>Доступ ограничен</div></div>";
    require_once '../footer.php'; 
    exit;
}
if ($_SERVER['REQUEST_METHOD'] === 'POST' && isset($_POST['action'])) {
    $action = $_POST['action'];

    // --- ОПЕРАЦИИ С КАТЕГОРИЯМИ ---
    if ($action === 'add_category') {
        // INSERT INTO categories (name) VALUES (?)
    }
    if ($action === 'edit_category') {
        // UPDATE categories SET name = ? WHERE id = ?
    }
    if ($action === 'delete_category') {
        // DELETE FROM categories WHERE id = ?
    }

    // --- ОПЕРАЦИИ С ИЗДАТЕЛЯМИ ---
    if ($action === 'add_publisher') {
        // INSERT INTO publishers (name) VALUES (?)
    }
    if ($action === 'edit_publisher') {
        // UPDATE publishers SET name = ? WHERE id = ?
    }
    if ($action === 'delete_publisher') {
        // DELETE FROM publishers WHERE id = ?
    }

    // После любого действия сохраняем сообщение в сессию и обновляем страницу
    $_SESSION['success_msg'] = "Действие выполнено успешно!";
    header("Location: admin_dashboard.php"); exit;
}
// ==========================================
// БЭКЕНД: СБОР ДАННЫХ ДЛЯ ВСЕХ МОДУЛЕЙ
// ==========================================

// 1. Дашборд: Статистика
$totalRevenue = $pdo->query("SELECT SUM(total_price) FROM orders")->fetchColumn() ?: 0;
$totalUsers = $pdo->query("SELECT COUNT(*) FROM users")->fetchColumn();
$totalSoldKeys = $pdo->query("SELECT COUNT(*) FROM game_keys WHERE is_sold = 1")->fetchColumn();

// 1.1 Дашборд: Low Stock (Критические остатки < 3)
$stmtLowStock = $pdo->query("
    SELECT g.id, g.title, COUNT(gk.id) as keys_count 
    FROM games g 
    LEFT JOIN game_keys gk ON g.id = gk.game_id AND gk.is_sold = 0 
    GROUP BY g.id 
    HAVING keys_count < 3 
    ORDER BY keys_count ASC
");
$lowStockGames = $stmtLowStock->fetchAll();

// 2. Каталог Игр
$games = $pdo->query("
    SELECT g.*, c.name as category_name, p.name as publisher_name,
    (SELECT COUNT(*) FROM game_keys WHERE game_id = g.id AND is_sold = 0) as keys_count
    FROM games g
    LEFT JOIN categories c ON g.category_id = c.id
    LEFT JOIN publishers p ON g.publisher_id = p.id
    ORDER BY g.id DESC
")->fetchAll();

// 3. Пользователи
$users = $pdo->query("SELECT * FROM users ORDER BY id DESC")->fetchAll();

// 4. Финансы и Отчеты (Заказы)
$orders = $pdo->query("
    SELECT o.*, u.nickname, u.email 
    FROM orders o 
    JOIN users u ON o.user_id = u.id 
    ORDER BY o.created_at DESC
")->fetchAll();

// 5. Справочники (Категории и Издатели)
$categories = $pdo->query("SELECT * FROM categories ORDER BY name ASC")->fetchAll();
$publishers = $pdo->query("SELECT * FROM publishers ORDER BY name ASC")->fetchAll();

// 6. Логи аудита
$logs = $pdo->query("
    SELECT l.*, u.nickname 
    FROM admin_logs l 
    JOIN users u ON l.admin_id = u.id 
    ORDER BY l.created_at DESC LIMIT 100
")->fetchAll();
?>

<div class="container-fluid px-0 mt-4 mb-5">
    <div class="d-flex flex-column flex-md-row">
        
        <div class="admin-sidebar border-end border-secondary no-print" style="width: 250px; min-height: 70vh; border-color: #333 !important;">
            <div class="nav flex-column nav-pills me-0" id="v-pills-tab" role="tablist" aria-orientation="vertical">
                <button class="nav-link active text-start" data-bs-toggle="pill" data-bs-target="#tab-dashboard" type="button"><i class="fas fa-chart-line me-2"></i> Дашборд</button>
                <button class="nav-link text-start" data-bs-toggle="pill" data-bs-target="#tab-catalog" type="button"><i class="fas fa-gamepad me-2"></i> Каталог Игр</button>
                <button class="nav-link text-start" data-bs-toggle="pill" data-bs-target="#tab-users" type="button"><i class="fas fa-users me-2"></i> Пользователи</button>
                <button class="nav-link text-start" data-bs-toggle="pill" data-bs-target="#tab-finance" type="button"><i class="fas fa-wallet me-2"></i> Финансы и Отчеты</button>
                <button class="nav-link text-start" data-bs-toggle="pill" data-bs-target="#tab-dicts" type="button"><i class="fas fa-book me-2"></i> Справочники</button>
                <button class="nav-link text-start" data-bs-toggle="pill" data-bs-target="#tab-logs" type="button"><i class="fas fa-history me-2"></i> Логи действий</button>
            </div>
        </div>

        <div class="main-content flex-grow-1 p-4 p-md-5">
            <div class="tab-content" id="v-pills-tabContent">
                
                <div class="tab-pane fade show active" id="tab-dashboard" role="tabpanel">
                    <h3 class="text-white text-uppercase fw-bold ls-wide mb-4 no-print">Общая сводка</h3>
                    
                    <div class="row g-4 mb-5 no-print">
                        <div class="col-md-4">
                            <div class="p-4 border border-secondary bg-black">
                                <span class="text-secondary small text-uppercase ls-wide">Выручка магазина</span>
                                <h2 class="text-white fw-bold m-0 mt-2"><?= formatPrice((float)$totalRevenue) ?></h2>
                            </div>
                        </div>
                        <div class="col-md-4">
                            <div class="p-4 border border-secondary bg-black">
                                <span class="text-secondary small text-uppercase ls-wide">Продано ключей</span>
                                <h2 class="text-white fw-bold m-0 mt-2"><?= $totalSoldKeys ?> шт.</h2>
                            </div>
                        </div>
                        <div class="col-md-4">
                            <div class="p-4 border border-secondary bg-black">
                                <span class="text-secondary small text-uppercase ls-wide">Пользователей</span>
                                <h2 class="text-white fw-bold m-0 mt-2"><?= $totalUsers ?></h2>
                            </div>
                        </div>
                    </div>

                    <div class="p-4 border border-danger no-print" style="background: rgba(220,53,69,0.05);">
                        <div class="d-flex justify-content-between align-items-center mb-4 border-bottom border-danger pb-2">
                            <h5 class="text-danger text-uppercase fw-bold m-0"><i class="fas fa-exclamation-triangle me-2"></i> Критические остатки (Low Stock)</h5>
                            <span class="badge bg-danger rounded-0">Дефицит ключей</span>
                        </div>
                        <?php if(empty($lowStockGames)): ?>
                            <p class="text-secondary m-0">Склад заполнен. Дефицита позиций нет.</p>
                        <?php else: ?>
                            <div class="table-responsive">
                                <table class="table table-dark-yohji m-0">
                                    <tbody>
                                        <?php foreach($lowStockGames as $ls): ?>
                                        <tr>
                                            <td class="fw-bold text-white"><?= e($ls['title']) ?></td>
                                            <td class="text-danger fw-bold text-end">Осталось: <?= $ls['keys_count'] ?> шт.</td>
                                            <td class="text-end" style="width: 150px;">
                                                <button class="btn btn-sm btn-outline-danger rounded-0 text-uppercase" onclick="switchTab('#tab-catalog')">Импорт ключей</button>
                                            </td>
                                        </tr>
                                        <?php endforeach; ?>
                                    </tbody>
                                </table>
                            </div>
                        <?php endif; ?>
                    </div>
                </div>

                <div class="tab-pane fade" id="tab-catalog" role="tabpanel">
                    <div class="d-flex justify-content-between align-items-center mb-4 border-bottom border-secondary pb-3">
                        <h3 class="text-white text-uppercase fw-bold ls-wide m-0">Управление каталогом</h3>
                        <button class="btn btn-light rounded-0 text-uppercase fw-bold" data-bs-toggle="modal" data-bs-target="#addGameModal" style="font-size: 0.8rem;">+ Добавить игру</button>
                    </div>
<div class="mb-3">
    <input type="text" id="adminSearch" class="form-control bg-dark text-white border-secondary rounded-0" placeholder="Быстрый поиск по названию...">
</div>
                    <div class="table-responsive">
                        <table class="table table-dark-yohji align-middle">
                            <thead>
                                <tr>
                                    <th>ID</th>
                                    <th>Обложка</th>
                                    <th>Название</th>
                                    <th>Категория / Издатель</th>
                                    <th>Цена</th>
                                    <th>Остаток</th>
                                    <th class="text-end">Действия</th>
                                </tr>
                            </thead>
                            <tbody id="adminGamesTable">
                                <?php foreach($games as $g): ?>
                                <tr>
                                    <td><?= $g['id'] ?></td>
                                    <td><img src="<?= $base . e($g['image_url']) ?>" style="width: 40px; height: 40px; object-fit: cover;" class="border border-secondary"></td>
                                    <td class="fw-bold text-white"><?= e($g['title']) ?></td>
                                    <td><span class="text-secondary"><?= e($g['category_name']) ?><br><?= e($g['publisher_name']) ?></span></td>
                                    <td><?= formatPrice((float)$g['price']) ?></td>
                                    <td>
                                        <?php if($g['keys_count'] < 3): ?>
                                            <span class="text-danger fw-bold"><?= $g['keys_count'] ?> шт.</span>
                                        <?php else: ?>
                                            <span class="text-success"><?= $g['keys_count'] ?> шт.</span>
                                        <?php endif; ?>
                                    </td>
                                    <td class="text-end">
                                        <button class="btn btn-sm btn-outline-success rounded-0" title="Добавить ключи" data-bs-toggle="modal" data-bs-target="#addKeysModal<?= $g['id'] ?>"><i class="fas fa-key"></i></button>
                                        <button class="btn btn-sm btn-outline-light rounded-0 mx-1" title="Редактировать игры" data-bs-toggle="modal" data-bs-target="#editGameModal<?= $g['id'] ?>"><i class="fas fa-edit"></i></button>
                                        <form action="admin_actions.php" method="POST" class="d-inline" onsubmit="return confirm('Вы уверены? Это действие удалит игру и все связанные ключи!');">
                                            <input type="hidden" name="action" value="delete_game">
                                            <input type="hidden" name="game_id" value="<?= $g['id'] ?>">
                                            <button type="submit" class="btn btn-sm btn-outline-danger rounded-0" title="Удалить"><i class="fas fa-trash"></i></button>
                                        </form>
                                    </td>
                                </tr>
                                <?php endforeach; ?>
                            </tbody>
                        </table>
                    </div>
                </div>

                <div class="tab-pane fade" id="tab-users" role="tabpanel">
                    <h3 class="text-white text-uppercase fw-bold ls-wide mb-4 border-bottom border-secondary pb-3">Управление клиентами</h3>
                    <div class="table-responsive">
                        <table class="table table-dark-yohji">
                            <thead>
                                <tr>
                                    <th>ID</th>
                                    <th>Никнейм</th>
                                    <th>Email</th>
                                    <th>Баланс</th>
                                    <th>Роль</th>
                                    <th class="text-end">Управление</th>
                                </tr>
                            </thead>
                            <tbody>
                                <?php foreach($users as $u): ?>
                                <tr>
                                    <td><?= $u['id'] ?></td>
                                    <td class="text-white fw-bold"><?= e($u['nickname']) ?></td>
                                    <td><?= e($u['email']) ?></td>
                                    <td class="text-white"><?= formatPrice((float)$u['balance']) ?></td>
                                    <td>
                                        <?= $u['is_admin'] == 1 ? '<span class="badge bg-danger rounded-0">Админ</span>' : '<span class="badge bg-secondary rounded-0">Клиент</span>' ?>
                                    </td>
                                    <td class="text-end">
                                        <button class="btn btn-sm btn-outline-light rounded-0" data-bs-toggle="modal" data-bs-target="#editUserModal<?= $u['id'] ?>">Настроить</button>
                                    </td>
                                </tr>
                                <?php endforeach; ?>
                            </tbody>
                        </table>
                    </div>
                </div>

                <div class="tab-pane fade" id="tab-finance" role="tabpanel">
                    <div class="d-flex justify-content-between align-items-center mb-4 border-bottom border-secondary pb-3">
                        <div>
                            <h3 class="text-white text-uppercase fw-bold ls-wide m-0 print-only text-dark">Финансовый отчет QuickKey</h3>
                            <h3 class="text-white text-uppercase fw-bold ls-wide m-0 no-print">Реестр транзакций</h3>
                        </div>
                        <button class="btn btn-outline-light rounded-0 text-uppercase no-print" onclick="window.print()"><i class="fas fa-print me-2"></i> В печать</button>
                    </div>

                    <div class="table-responsive">
                        <table class="table table-dark-yohji">
                            <thead>
                                <tr>
                                    <th>Чек (Номер)</th>
                                    <th>Дата</th>
                                    <th>Покупатель</th>
                                    <th>Email</th>
                                    <th class="text-end">Сумма (RUB)</th>
                                </tr>
                            </thead>
                            <tbody>
                                <?php foreach($orders as $o): ?>
                                <tr>
                                    <td class="fw-bold text-white"><?= e($o['order_number']) ?></td>
                                    <td><?= date('d.m.Y H:i', strtotime($o['created_at'])) ?></td>
                                    <td><?= e($o['nickname']) ?></td>
                                    <td><?= e($o['email']) ?></td>
                                    <td class="text-end fw-bold text-white"><?= formatPrice((float)$o['total_price']) ?></td>
                                </tr>
                                <?php endforeach; ?>
                            </tbody>
                            <tfoot>
                                <tr>
                                    <td colspan="4" class="text-end text-uppercase fw-bold">Итоговая выручка:</td>
                                    <td class="text-end fw-bold text-white fs-5"><?= formatPrice((float)$totalRevenue) ?></td>
                                </tr>
                            </tfoot>
                        </table>
                    </div>
                </div>

                <div class="tab-pane fade" id="tab-dicts" role="tabpanel">
                    <h3 class="text-white text-uppercase fw-bold ls-wide mb-4 border-bottom border-secondary pb-3">Справочники системы</h3>
                    <div class="row g-5">
                        <div class="col-md-6">
                            <h5 class="text-secondary text-uppercase mb-3">Жанры (Categories)</h5>
                            <table class="table table-dark-yohji">
                                <tbody>
                                    <?php foreach($categories as $c): ?>
                                        <tr><td><?= e($c['name']) ?></td></tr>
                                    <?php endforeach; ?>
                                </tbody>
                            </table>
                        </div>
                        <div class="col-md-6">
                            <h5 class="text-secondary text-uppercase mb-3">Издатели (Publishers)</h5>
                            <table class="table table-dark-yohji">
                                <tbody>
                                    <?php foreach($publishers as $p): ?>
                                        <tr><td><?= e($p['name']) ?></td></tr>
                                    <?php endforeach; ?>
                                </tbody>
                            </table>
                        </div>
                    </div>
                </div>

                <div class="tab-pane fade" id="tab-logs" role="tabpanel">
                    <h3 class="text-white text-uppercase fw-bold ls-wide mb-4 border-bottom border-secondary pb-3">Журнал безопасности</h3>
                    <div class="table-responsive">
                        <table class="table table-dark-yohji">
                            <thead>
                                <tr>
                                    <th>Дата/Время</th>
                                    <th>Администратор</th>
                                    <th>Событие</th>
                                    <th>Детали</th>
                                </tr>
                            </thead>
                            <tbody>
                                <?php if(empty($logs)): ?>
                                    <tr><td colspan="4" class="text-center text-secondary py-4">Журнал пуст</td></tr>
                                <?php else: ?>
                                    <?php foreach($logs as $log): ?>
                                    <tr>
                                        <td style="white-space: nowrap;"><?= date('d.m.Y H:i:s', strtotime($log['created_at'])) ?></td>
                                        <td class="fw-bold text-white"><?= e($log['nickname']) ?></td>
                                        <td><span class="badge bg-secondary rounded-0 text-uppercase" style="border: 1px solid #444;"><?= e($log['action_type']) ?></span></td>
                                        <td class="text-secondary small"><?= e($log['details']) ?></td>
                                    </tr>
                                    <?php endforeach; ?>
                                <?php endif; ?>
                            </tbody>
                        </table>
                    </div>
                </div>

            </div>
        </div>
    </div>
</div>


<div class="modal fade" id="addGameModal" tabindex="-1" aria-hidden="true">
    <div class="modal-dialog modal-lg modal-dialog-centered">
        <form action="admin_actions.php" method="POST" enctype="multipart/form-data" class="modal-content bg-black border-secondary rounded-0" style="border-color: #333 !important;">
            <input type="hidden" name="action" value="add_game">
            <div class="modal-header border-secondary"><h5 class="modal-title text-uppercase text-white">Новая позиция каталога</h5><button type="button" class="btn-close btn-close-white" data-bs-dismiss="modal"></button></div>
            <div class="modal-body row g-3">
                <div class="col-md-12">
                    <label class="text-secondary small text-uppercase">Название игры</label>
                    <input type="text" name="title" class="form-control" required>
                </div>
                <div class="col-md-6">
                    <label class="text-secondary small text-uppercase">Цена (RUB)</label>
                    <input type="number" step="0.01" name="price" class="form-control" required>
                </div>
                <div class="col-md-6">
                    <label class="text-secondary small text-uppercase">Старая цена (Скидка)</label>
                    <input type="number" step="0.01" name="old_price" class="form-control" placeholder="Оставить пустым если нет скидки">
                </div>
                <div class="col-md-6">
                    <label class="text-secondary small text-uppercase">Категория</label>
                    <select name="category_id" class="form-select">
                        <?php foreach($categories as $c): ?><option value="<?= $c['id'] ?>"><?= e($c['name']) ?></option><?php endforeach; ?>
                    </select>
                </div>
                <div class="col-md-6">
                    <label class="text-secondary small text-uppercase">Издатель</label>
                    <select name="publisher_id" class="form-select">
                        <?php foreach($publishers as $p): ?><option value="<?= $p['id'] ?>"><?= e($p['name']) ?></option><?php endforeach; ?>
                    </select>
                </div>
                <div class="col-12">
                    <label class="text-secondary small text-uppercase">Загрузка обложки</label>
                    <input type="file" name="image_file" class="form-control" accept="image/*" required>
                </div>
                <div class="col-12">
                    <label class="text-secondary small text-uppercase">Описание игры</label>
                    <textarea name="description" class="form-control" rows="4"></textarea>
                </div>
            </div>
            <div class="modal-footer border-secondary"><button type="submit" class="btn btn-light rounded-0 text-uppercase fw-bold w-100">Создать карточку</button></div>
        </form>
    </div>
</div>

<?php foreach($games as $g): ?>
<div class="modal fade" id="addKeysModal<?= $g['id'] ?>" tabindex="-1" aria-hidden="true">
    <div class="modal-dialog modal-dialog-centered">
        <form action="admin_actions.php" method="POST" class="modal-content bg-black border-secondary rounded-0" style="border-color: #333 !important;">
            <input type="hidden" name="action" value="load_keys">
            <input type="hidden" name="game_id" value="<?= $g['id'] ?>">
            <div class="modal-header border-secondary"><h5 class="modal-title text-uppercase text-white">Ключи: <?= e($g['title']) ?></h5><button type="button" class="btn-close btn-close-white" data-bs-dismiss="modal"></button></div>
            <div class="modal-body">
                <label class="text-secondary small text-uppercase mb-2">Список лицензионных ключей</label>
                <textarea name="keys_list" class="form-control" rows="6" placeholder="Пример формата:&#10;XXXXX-XXXXX-XXXXX&#10;YYYYY-YYYYY-YYYYY" required></textarea>
                <small class="text-muted mt-2 d-block">Каждый ключ должен быть введен строго с новой строки.</small>
            </div>
            <div class="modal-footer border-secondary"><button type="submit" class="btn btn-success rounded-0 text-uppercase w-100 fw-bold">Загрузить ключи на склад</button></div>
        </form>
    </div>
</div>

<div class="modal fade" id="editGameModal<?= $g['id'] ?>" tabindex="-1" aria-hidden="true">
    <div class="modal-dialog modal-lg modal-dialog-centered">
        <form action="admin_actions.php" method="POST" enctype="multipart/form-data" class="modal-content bg-black border-secondary rounded-0" style="border-color: #333 !important;">
            <input type="hidden" name="action" value="edit_game">
            <input type="hidden" name="game_id" value="<?= $g['id'] ?>">
            <div class="modal-header border-secondary"><h5 class="modal-title text-uppercase text-white">Редактирование ID: <?= $g['id'] ?></h5><button type="button" class="btn-close btn-close-white" data-bs-dismiss="modal"></button></div>
            <div class="modal-body row g-3">
                <div class="col-md-12">
                    <label class="text-secondary small text-uppercase">Название</label>
                    <input type="text" name="title" class="form-control" value="<?= e($g['title']) ?>" required>
                </div>
                <div class="col-md-6">
                    <label class="text-secondary small text-uppercase">Текущая цена (RUB)</label>
                    <input type="number" step="0.01" name="price" class="form-control" value="<?= (float)$g['price'] ?>" required>
                </div>
                <div class="col-md-6">
                    <label class="text-secondary small text-uppercase">Старая цена</label>
                    <input type="number" step="0.01" name="old_price" class="form-control" value="<?= $g['old_price'] ? (float)$g['old_price'] : '' ?>">
                </div>
                <div class="col-md-6">
                    <label class="text-secondary small text-uppercase">Категория</label>
                    <select name="category_id" class="form-select">
                        <?php foreach($categories as $c): ?>
                            <option value="<?= $c['id'] ?>" <?= $g['category_id'] == $c['id'] ? 'selected' : '' ?>><?= e($c['name']) ?></option>
                        <?php endforeach; ?>
                    </select>
                </div>
                <div class="col-md-6">
                    <label class="text-secondary small text-uppercase">Издатель</label>
                    <select name="publisher_id" class="form-select">
                        <?php foreach($publishers as $p): ?>
                            <option value="<?= $p['id'] ?>" <?= $g['publisher_id'] == $p['id'] ? 'selected' : '' ?>><?= e($p['name']) ?></option>
                        <?php endforeach; ?>
                    </select>
                </div>
                <div class="col-12">
                    <label class="text-secondary small text-uppercase">Обновить обложку (Необязательно)</label>
                    <input type="file" name="image_file" class="form-control" accept="image/*">
                    <small class="text-muted mt-1 d-block">Если файл не выбран, останется старое изображение.</small>
                </div>
                <div class="col-12">
                    <label class="text-secondary small text-uppercase">Описание</label>
                    <textarea name="description" class="form-control" rows="4"><?= e($g['description']) ?></textarea>
                </div>
            </div>
            <div class="modal-footer border-secondary"><button type="submit" class="btn btn-outline-light rounded-0 text-uppercase fw-bold w-100">Сохранить изменения</button></div>
        </form>
    </div>
</div>
<?php endforeach; ?>

<?php foreach($users as $u): ?>
<div class="modal fade" id="editUserModal<?= $u['id'] ?>" tabindex="-1" aria-hidden="true">
    <div class="modal-dialog modal-dialog-centered">
        <form action="admin_actions.php" method="POST" class="modal-content bg-black border-secondary rounded-0" style="border-color: #333 !important;">
            <input type="hidden" name="action" value="edit_user">
            <input type="hidden" name="user_id" value="<?= $u['id'] ?>">
            <div class="modal-header border-secondary"><h5 class="modal-title text-uppercase text-white">Профиль ID: <?= $u['id'] ?></h5><button type="button" class="btn-close btn-close-white" data-bs-dismiss="modal"></button></div>
            <div class="modal-body">
                <div class="mb-3">
                    <label class="text-secondary small text-uppercase">Никнейм</label>
                    <input type="text" name="nickname" class="form-control" value="<?= e($u['nickname']) ?>" required>
                </div>
                <div class="mb-3">
                    <label class="text-secondary small text-uppercase">Email</label>
                    <input type="email" name="email" class="form-control" value="<?= e($u['email']) ?>" required>
                </div>
                <div class="mb-3">
                    <label class="text-secondary small text-uppercase">Ручная корректировка баланса (RUB)</label>
                    <input type="number" step="0.01" name="balance" class="form-control" value="<?= (float)$u['balance'] ?>" required>
                </div>
                <div class="mb-3">
                    <label class="text-secondary small text-uppercase">Права доступа</label>
                    <select name="is_admin" class="form-select">
                        <option value="0" <?= $u['is_admin'] == 0 ? 'selected' : '' ?>>Клиент</option>
                        <option value="1" <?= $u['is_admin'] == 1 ? 'selected' : '' ?>>Администратор</option>
                    </select>
                </div>
            </div>
            <div class="modal-footer border-secondary"><button type="submit" class="btn btn-outline-light rounded-0 text-uppercase w-100">Сохранить профиль</button></div>
        </form>
    </div>
</div>
<?php endforeach; ?>


<div class="toast-container position-fixed bottom-0 end-0 p-4" style="z-index: 1100;">
    <div id="adminToast" class="toast align-items-center text-white bg-black border border-secondary rounded-0" role="alert" aria-live="assertive" aria-atomic="true">
        <div class="d-flex">
            <div class="toast-body fw-bold text-uppercase ls-wide" id="adminToastMessage" style="font-size: 0.8rem;"></div>
            <button type="button" class="btn-close btn-close-white me-2 m-auto" data-bs-dismiss="toast"></button>
        </div>
    </div>
</div>

<script>
function switchTab(tabId) {
    var triggerEl = document.querySelector('.admin-sidebar button[data-bs-target="' + tabId + '"]');
    if (triggerEl) {
        var tab = new bootstrap.Tab(triggerEl);
        tab.show();
    }
}

document.addEventListener('DOMContentLoaded', function() {
    <?php if (isset($_SESSION['success_msg']) || isset($_SESSION['error_msg'])): ?>
        const toastEl = document.getElementById('adminToast');
        const toastMsg = document.getElementById('adminToastMessage');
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
});
</script>
<script>
document.addEventListener('DOMContentLoaded', function() {
    const searchInput = document.getElementById('adminSearch');
    const tableBody = document.getElementById('adminGamesTable');

    if (searchInput && tableBody) {
        searchInput.addEventListener('keyup', function() {
            const filter = this.value.toLowerCase();
            const rows = tableBody.getElementsByTagName('tr');

            for (let i = 0; i < rows.length; i++) {
                // Ищем совпадение в тексте всей строки (название, категория и т.д.)
                const rowText = rows[i].textContent.toLowerCase();
                rows[i].style.display = rowText.includes(filter) ? "" : "none";
            }
        });
    }
});
</script>
<?php require_once '../footer.php'; ?>