<?php
require_once '../header.php';
if (isLoggedIn()) redirect('../profile.php');

$error = '';
if ($_SERVER['REQUEST_METHOD'] === 'POST') {
    $email = $_POST['email'] ?? '';
    $pass = $_POST['password'] ?? '';

    $stmt = $pdo->prepare("SELECT * FROM users WHERE email = ?");
    $stmt->execute([$email]);
    $user = $stmt->fetch();

    if ($user && password_verify($pass, $user['password_hash'])) {
        $_SESSION['user_id'] = $user['id'];
        $_SESSION['username'] = $user['nickname'];
        $_SESSION['is_admin'] = $user['is_admin'];
        redirect('../index.php');
    } else {
        $error = "Неверные данные!";
    }
}
?>
<div class="row justify-content-center">
    <div class="col-md-4 text-center">
        <div class="card bg-dark p-4 border-0 shadow">
            <h3 class="mb-4 text-accent">Вход</h3>
            <?php if(isset($_GET['success'])): ?> <div class="alert alert-success p-2 small">Готово! Войдите.</div> <?php endif; ?>
            <?php if($error): ?> <div class="alert alert-danger p-2 small"><?= $error ?></div> <?php endif; ?>
            <form method="POST">
                <input type="email" name="email" class="form-control mb-3 bg-secondary border-0 text-white" placeholder="Email">
                <input type="password" name="password" class="form-control mb-4 bg-secondary border-0 text-white" placeholder="Пароль">
                <button class="btn btn-primary w-100">Войти</button>
            </form>
        </div>
    </div>
</div>
<?php require_once '../footer.php'; ?>