<?php
require_once '../header.php';
if (isLoggedIn()) redirect('../profile.php');

$error = '';
if ($_SERVER['REQUEST_METHOD'] === 'POST') {
    $user = trim($_POST['username'] ?? '');
    $email = trim($_POST['email'] ?? '');
    $pass = $_POST['password'] ?? '';

    if (!$user || !$email || !$pass) {
        $error = "Заполните все поля!";
    } elseif (mb_strlen($pass) < 6) {
        $error = "Пароль должен быть не короче 6 символов!";
    } elseif (!preg_match('/[^a-zA-Z0-9а-яА-ЯёЁ]/u', $pass)) {
        $error = "Пароль должен содержать хотя бы один спецсимвол (например: !@#$%^&*)!";
    } else {
        $check = $pdo->prepare("SELECT id FROM users WHERE email = ?");
        $check->execute([$email]);
        if ($check->fetch()) {
            $error = "Email уже занят!";
        } else {
            // ДОБАВЛЕНО: Проверка на занятость никнейма
            $checkNick = $pdo->prepare("SELECT id FROM users WHERE nickname = ?");
            $checkNick->execute([$user]);
            
            if ($checkNick->fetch()) {
                $error = "Этот никнейм уже занят!";
            } else {
                $hash = password_hash($pass, PASSWORD_DEFAULT);
                $stmt = $pdo->prepare("INSERT INTO users (nickname, email, password_hash, balance, is_admin) VALUES (?, ?, ?, 0, 0)");
                if ($stmt->execute([$user, $email, $hash])) {
                    redirect('login.php?success=1');
                }
            }
        }
    }
}
?>
<div class="row justify-content-center">
    <div class="col-md-4">
        <div class="card bg-dark p-4 border-0 shadow">
            <h3 class="text-center mb-4">Регистрация</h3>
            <?php if($error): ?> <div class="alert alert-danger p-2 small"><?= $error ?></div> <?php endif; ?>
            <form method="POST">
                <input type="text" name="username" class="form-control mb-3 bg-secondary border-0 text-white" placeholder="Никнейм" required>
                <input type="email" name="email" class="form-control mb-3 bg-secondary border-0 text-white" placeholder="Email" required>
                <input type="password" name="password" class="form-control mb-4 bg-secondary border-0 text-white" placeholder="Пароль" required>
                <button class="btn btn-primary w-100">Создать аккаунт</button>
            </form>
        </div>
    </div>
</div>
<?php require_once '../footer.php'; ?>