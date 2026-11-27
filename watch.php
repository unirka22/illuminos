<?php
// Просмотр: доступен авторизованным пользователям с активной подпиской
require __DIR__ . '/includes/config.php';
require_login();
$id = (int)(isset($_GET['id']) ? $_GET['id'] : 0);
$st = $pdo->prepare('SELECT * FROM titles WHERE id = ?');
$st->execute(array($id));
$t = $st->fetch();
if (!$t) redirect(BASE . '/index.php');

if (!is_subscriber()) {
    flash('Для просмотра нужна подписка. Выберите тариф.', 'warning');
    redirect(BASE . '/pricing.php');
}

// Записываем просмотр в историю
$user = current_user();
$pdo->prepare('INSERT INTO history (user_id, title_id) VALUES (?, ?)')->execute(array($user['id'], $id));

$pageTitle = 'Смотреть: ' . $t['title'];
require __DIR__ . '/includes/header.php';
?>
<div class="container py-4">
  <a class="text-muted small" href="<?= title_url($t) ?>">← <?= h($t['title']) ?></a>
  <h1 class="h3 my-3"><?= h($t['title']) ?></h1>
  <div class="ratio ratio-16x9 trailer">
    <iframe src="https://www.youtube-nocookie.com/embed/<?= h($t['trailer']) ?>?autoplay=1" title="<?= h($t['title']) ?>"
            allow="autoplay; accelerometer; encrypted-media; picture-in-picture" allowfullscreen></iframe>
  </div>
  <p class="text-muted mt-3"><?= h($t['description']) ?></p>
</div>
<?php require __DIR__ . '/includes/footer.php'; ?>
