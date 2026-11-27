<?php
// Общая шапка админ-панели: пускаем только администратора
require_once __DIR__ . '/../includes/config.php';
require_admin();
$pageTitle = isset($pageTitle) ? $pageTitle : 'Админ-панель';
require __DIR__ . '/../includes/header.php';
$cur = basename($_SERVER['SCRIPT_NAME']);
?>
<div class="container py-4">
  <!-- Меню админ-панели -->
  <ul class="nav admin-nav mb-4">
    <li class="nav-item"><a class="nav-link <?= $cur === 'index.php' ? 'active' : '' ?>" href="<?= BASE ?>/admin/index.php">Обзор</a></li>
    <li class="nav-item"><a class="nav-link <?= in_array($cur, array('titles.php', 'title_edit.php')) ? 'active' : '' ?>" href="<?= BASE ?>/admin/titles.php">Фильмы и сериалы</a></li>
    <li class="nav-item"><a class="nav-link <?= $cur === 'users.php' ? 'active' : '' ?>" href="<?= BASE ?>/admin/users.php">Пользователи</a></li>
  </ul>
