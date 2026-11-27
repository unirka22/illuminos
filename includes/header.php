<?php
// Общая шапка сайта
require_once __DIR__ . '/config.php';
$u = current_user();
$pageTitle = isset($pageTitle) ? $pageTitle : 'Онлайн-кинотеатр';
?>
<!doctype html>
<html lang="ru" data-bs-theme="dark">
<head>
  <meta charset="utf-8">
  <meta name="viewport" content="width=device-width, initial-scale=1">
  <title><?= h($pageTitle) ?> · Illuminos</title>
  <!-- Bootstrap 5: сетка и компоненты -->
  <link href="https://cdn.jsdelivr.net/npm/bootstrap@5.3.3/dist/css/bootstrap.min.css" rel="stylesheet">
  <!-- Шрифты: Unbounded (заголовки) и Onest (текст) -->
  <link href="https://fonts.googleapis.com/css2?family=Onest:wght@400;500;600&family=Unbounded:wght@500;700&display=swap" rel="stylesheet">
  <!-- Основной стиль сайта -->
  <link href="<?= BASE ?>/assets/css/style.css" rel="stylesheet">
</head>
<body>
<!-- Навигация -->
<nav class="navbar navbar-expand-lg site-nav sticky-top">
  <div class="container">
    <a class="navbar-brand logo" href="<?= BASE ?>/index.php"><span class="logo-dot"></span>Illuminos</a>
    <button class="navbar-toggler" type="button" data-bs-toggle="collapse" data-bs-target="#nav" aria-label="Меню"><span class="navbar-toggler-icon"></span></button>
    <div class="collapse navbar-collapse" id="nav">
      <ul class="navbar-nav me-auto">
        <li class="nav-item"><a class="nav-link" href="<?= BASE ?>/index.php">Главная</a></li>
        <li class="nav-item"><a class="nav-link" href="<?= BASE ?>/index.php?type=movie#catalog">Фильмы</a></li>
        <li class="nav-item"><a class="nav-link" href="<?= BASE ?>/index.php?type=series#catalog">Сериалы</a></li>
        <li class="nav-item"><a class="nav-link" href="<?= BASE ?>/pricing.php">Тарифы</a></li>
      </ul>
      <!-- Поиск по фильмам и сериалам -->
      <form class="search-form me-lg-3 my-2 my-lg-0" action="<?= BASE ?>/index.php#catalog" method="get" role="search">
        <input class="form-control" type="search" name="q" placeholder="Фильм, сериал или актёр" aria-label="Поиск" value="<?= h(isset($_GET['q']) ? $_GET['q'] : '') ?>">
      </form>
      <?php if ($u): ?>
        <div class="dropdown">
          <a class="btn btn-ghost dropdown-toggle" href="#" data-bs-toggle="dropdown"><?= h($u['name']) ?></a>
          <ul class="dropdown-menu dropdown-menu-end">
            <li><a class="dropdown-item" href="<?= BASE ?>/account.php">Личный кабинет</a></li>
            <?php if ($u['role'] === 'admin'): ?><li><a class="dropdown-item" href="<?= BASE ?>/admin/index.php">Админ-панель</a></li><?php endif; ?>
            <li><hr class="dropdown-divider"></li>
            <li><a class="dropdown-item" href="<?= BASE ?>/logout.php">Выйти</a></li>
          </ul>
        </div>
      <?php else: ?>
        <a class="btn btn-ghost me-2" href="<?= BASE ?>/login.php">Войти</a>
        <a class="btn btn-illu" href="<?= BASE ?>/register.php">Регистрация</a>
      <?php endif; ?>
    </div>
  </div>
</nav>
<!-- Сообщения об успехе и ошибках -->
<?php if (!empty($_SESSION['flash'])): ?>
  <div class="container mt-3">
  <?php foreach ($_SESSION['flash'] as $f): ?>
    <div class="alert alert-<?= h($f[1]) ?> alert-dismissible fade show"><?= h($f[0]) ?><button type="button" class="btn-close" data-bs-dismiss="alert"></button></div>
  <?php endforeach; unset($_SESSION['flash']); ?>
  </div>
<?php endif; ?>
<main>
