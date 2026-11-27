<?php
// Авторизация пользователя (администратор, подписчик, пользователь)
require __DIR__ . '/includes/config.php';
if (current_user()) redirect(BASE . '/account.php');

$error = ''; $email = '';
if ($_SERVER['REQUEST_METHOD'] === 'POST') {
    csrf_check();
    $email = trim($_POST['email']);
    $pass  = $_POST['password'];
    if (!filter_var($email, FILTER_VALIDATE_EMAIL) || $pass === '') {
        $error = 'Введите email и пароль';
    } else {
        $st = $pdo->prepare('SELECT * FROM users WHERE email = ?');
        $st->execute(array($email));
        $row = $st->fetch();
        if ($row && password_verify($pass, $row['password'])) {
            session_regenerate_id(true);
            $_SESSION['uid'] = $row['id'];
            redirect(safe_next(isset($_GET['next']) ? $_GET['next'] : ''));
        }
        $error = 'Неверный email или пароль';
    }
}
$pageTitle = 'Вход';
require __DIR__ . '/includes/header.php';
?>
<div class="container auth-wrap">
  <form class="auth-card" method="post" novalidate>
    <h1 class="h3 mb-4">Вход</h1>
    <?= csrf_field() ?>
    <?php if ($error): ?><div class="alert alert-danger"><?= h($error) ?></div><?php endif; ?>
    <div class="mb-3"><label class="form-label" for="email">Email</label>
      <input class="form-control" id="email" name="email" type="email" value="<?= h($email) ?>" autocomplete="email" required></div>
    <div class="mb-3"><label class="form-label" for="password">Пароль</label>
      <input class="form-control" id="password" name="password" type="password" autocomplete="current-password" required></div>
    <button class="btn btn-illu w-100" type="submit">Войти</button>
    <p class="text-muted small mt-3 mb-0">Нет аккаунта? <a href="<?= BASE ?>/register.php">Зарегистрироваться</a></p>
  </form>
</div>
<?php require __DIR__ . '/includes/footer.php'; ?>
