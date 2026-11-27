<?php
// Добавление/удаление из избранного (POST)
require __DIR__ . '/includes/config.php';
require_login();
if ($_SERVER['REQUEST_METHOD'] !== 'POST') redirect(BASE . '/index.php');
csrf_check();

$user = current_user();
$tid = (int)$_POST['title_id'];
$st = $pdo->prepare('SELECT 1 FROM favorites WHERE user_id = ? AND title_id = ?');
$st->execute(array($user['id'], $tid));
if ($st->fetch()) {
    $pdo->prepare('DELETE FROM favorites WHERE user_id = ? AND title_id = ?')->execute(array($user['id'], $tid));
    flash('Удалено из избранного', 'secondary');
} else {
    $pdo->prepare('INSERT IGNORE INTO favorites (user_id, title_id) VALUES (?, ?)')->execute(array($user['id'], $tid));
    flash('Добавлено в избранное');
}
redirect(safe_next(isset($_POST['back']) ? $_POST['back'] : ''));
