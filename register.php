<?php
// Регистрация нового пользователя
require __DIR__ . '/includes/config.php';
if (current_user()) redirect(BASE . '/account.php');

$errors = array(); $name = ''; $email = '';
if ($_SERVER['REQUEST_METHOD'] === 'POST') {
    csrf_check();
    $name  = trim($_POST['name']);
    $email = trim($_POST['email']);
    $pass  = $_POST['password'];
    $pass2 = $_POST['password2'];

    // Валидация всех полей
    if (mb_strlen($name) < 2 || mb_strlen($name) > 50) $errors['name'] = 'Имя — от 2 до 50 символов';
    elseif (!preg_match('/^[\p{L}\s\-]+$/u', $name))    $errors['name'] = 'Имя может содержать только буквы, пробел и дефис';
    if (!filter_var($email, FILTER_VALIDATE_EMAIL))     $errors['email'] = 'Введите корректный email';
    if (strlen($pass) < 6 || !preg_match('/[A-Za-z]/', $pass) || !preg_match('/\d/', $pass))
        $errors['password'] = 'Пароль — минимум 6 символов, с буквой и цифрой';
    if ($pass !== $pass2) $errors['password2'] = 'Пароли не совпадают';

    if (!$errors) {
        $st = $pdo->prepare('SELECT 1 FROM users WHERE email = ?');
        $st->execute(array($email));
        if ($st->fetch()) $errors['email'] = 'Этот email уже зарегистрирован';
    }
    if (!$errors) {
        $pdo->prepare('INSERT INTO users (name, email, password, role) VALUES (?, ?, ?, "user")')
            ->execute(array($name, $email, password_hash($pass, PASSWORD_DEFAULT)));
        session_regenerate_id(true);
        $_SESSION['uid'] = $pdo->lastInsertId();
        flash('Добро пожаловать в Illuminos! Выберите тариф, чтобы смотреть фильмы целиком.');
        redirect(BASE . '/pricing.php');
    }
}
$pageTitle = 'Регистрация';
require __DIR__ . '/includes/header.php';
?>
<div class="container auth-wrap">
  <form class="auth-card" method="post" novalidate>
    <h1 class="h3 mb-4">Создать аккаунт</h1>
    <?= csrf_field() ?>
    <?php foreach (array(
        array('name', 'Имя', 'text', $name, 'name'),
        array('email', 'Email', 'email', $email, 'email'),
        array('password', 'Пароль', 'password', '', 'new-password'),
        array('password2', 'Повторите пароль', 'password', '', 'new-password')) as $f): ?>
      <div class="mb-3">
        <label class="form-label" for="<?= $f[0] ?>"><?= $f[1] ?></label>
        <input class="form-control <?= isset($errors[$f[0]]) ? 'is-invalid' : '' ?>" id="<?= $f[0] ?>" name="<?= $f[0] ?>" type="<?= $f[2] ?>" value="<?= h($f[3]) ?>" autocomplete="<?= $f[4] ?>" required>
        <?php if (isset($errors[$f[0]])): ?><div class="invalid-feedback"><?= h($errors[$f[0]]) ?></div><?php endif; ?>
      </div>
    <?php endforeach; ?>
    <button class="btn btn-illu w-100" type="submit">Зарегистрироваться</button>
    <p class="text-muted small mt-3 mb-0">Уже есть аккаунт? <a href="<?= BASE ?>/login.php">Войти</a></p>
  </form>
</div>
<?php require __DIR__ . '/includes/footer.php'; ?>
