<?php
// Личный кабинет: подписка, избранное, история просмотра
require __DIR__ . '/includes/config.php';
require_login();
$user = current_user();

if ($_SERVER['REQUEST_METHOD'] === 'POST' && isset($_POST['clear_history'])) {
    csrf_check();
    $pdo->prepare('DELETE FROM history WHERE user_id = ?')->execute(array($user['id']));
    flash('История просмотра очищена', 'secondary');
    redirect(BASE . '/account.php#history');
}

$st = $pdo->prepare('SELECT t.* FROM favorites f JOIN titles t ON t.id = f.title_id WHERE f.user_id = ? ORDER BY f.created_at DESC');
$st->execute(array($user['id']));
$favs = $st->fetchAll();

$st = $pdo->prepare('SELECT t.*, h.viewed_at FROM history h JOIN titles t ON t.id = h.title_id WHERE h.user_id = ? ORDER BY h.viewed_at DESC LIMIT 30');
$st->execute(array($user['id']));
$hist = $st->fetchAll();

$st = $pdo->prepare('SELECT p.*, pl.name AS plan_name FROM payments p JOIN plans pl ON pl.id = p.plan_id WHERE p.user_id = ? ORDER BY p.created_at DESC LIMIT 10');
$st->execute(array($user['id']));
$pays = $st->fetchAll();

$roles = array('admin' => 'Администратор', 'subscriber' => 'Подписчик', 'user' => 'Пользователь');
$active = is_subscriber($user);
$pageTitle = 'Личный кабинет';
require __DIR__ . '/includes/header.php';
?>
<div class="container py-4">
  <div class="d-flex flex-wrap justify-content-between align-items-end gap-2 mb-3">
    <div><h1 class="h2 mb-1"><?= h($user['name']) ?></h1>
      <div class="text-muted"><?= h($user['email']) ?> · <?= h($roles[$user['role']]) ?></div></div>
    <?php if ($user['role'] === 'admin'): ?><a class="btn btn-ghost" href="<?= BASE ?>/admin/index.php">Админ-панель</a><?php endif; ?>
  </div>

  <!-- Вкладки кабинета -->
  <ul class="nav nav-tabs acc-tabs" role="tablist">
    <li class="nav-item"><button class="nav-link active" data-bs-toggle="tab" data-bs-target="#tab-sub" type="button">Подписка</button></li>
    <li class="nav-item"><button class="nav-link" data-bs-toggle="tab" data-bs-target="#tab-fav" type="button">Избранное (<?= count($favs) ?>)</button></li>
    <li class="nav-item"><button class="nav-link" id="history-btn" data-bs-toggle="tab" data-bs-target="#history" type="button">История</button></li>
  </ul>
  <div class="tab-content pt-4">
    <!-- Подписка -->
    <div class="tab-pane fade show active" id="tab-sub">
      <div class="panel mb-4">
        <?php if ($user['role'] === 'admin'): ?>
          <div class="h5 mb-1">Полный доступ</div><div class="text-muted">У администратора подписка не ограничена.</div>
        <?php elseif ($active): ?>
          <div class="h5 mb-1">Подписка активна</div><div class="text-muted">Действует до <?= date('d.m.Y', strtotime($user['sub_until'])) ?></div>
          <a class="btn btn-ghost mt-3" href="<?= BASE ?>/pricing.php">Продлить</a>
        <?php else: ?>
          <div class="h5 mb-1">Подписки нет</div><div class="text-muted">Выберите тариф, чтобы смотреть фильмы и сериалы целиком.</div>
          <a class="btn btn-illu mt-3" href="<?= BASE ?>/pricing.php">Выбрать тариф</a>
        <?php endif; ?>
      </div>
      <?php if ($pays): ?>
      <h2 class="h5">Платежи</h2>
      <div class="table-responsive"><table class="table align-middle">
        <thead><tr><th>Дата</th><th>Тариф</th><th>Способ</th><th class="text-end">Сумма</th></tr></thead>
        <tbody><?php foreach ($pays as $p): ?>
          <tr><td><?= date('d.m.Y H:i', strtotime($p['created_at'])) ?></td><td><?= h($p['plan_name']) ?></td><td><?= h($p['method']) ?><?= $p['card_last4'] ? ' •••• ' . h($p['card_last4']) : '' ?></td><td class="text-end"><?= (int)$p['amount'] ?> ₽</td></tr>
        <?php endforeach; ?></tbody></table></div>
      <?php endif; ?>
    </div>

    <!-- Избранное -->
    <div class="tab-pane fade" id="tab-fav">
      <?php if ($favs): ?><div class="row row-cols-2 row-cols-md-4 row-cols-lg-6 g-3"><?php foreach ($favs as $t) echo card($t); ?></div>
      <?php else: ?><div class="empty">Здесь появятся фильмы и сериалы, которые вы отметите кнопкой «В избранное».</div><?php endif; ?>
    </div>

    <!-- История просмотра -->
    <div class="tab-pane fade" id="history">
      <?php if ($hist): ?>
        <form method="post" class="mb-3"><?= csrf_field() ?><button class="btn btn-ghost btn-sm" name="clear_history" value="1" type="submit">Очистить историю</button></form>
        <ul class="hist-list">
          <?php foreach ($hist as $t): ?>
            <li><img src="<?= h($t['poster']) ?>" alt="" onerror="this.style.visibility='hidden'">
              <div><a href="<?= title_url($t) ?>"><?= h($t['title']) ?></a><div class="text-muted small"><?= type_label($t) ?> · <?= date('d.m.Y H:i', strtotime($t['viewed_at'])) ?></div></div></li>
          <?php endforeach; ?>
        </ul>
      <?php else: ?><div class="empty">Вы пока ничего не смотрели.</div><?php endif; ?>
    </div>
  </div>
</div>
<?php require __DIR__ . '/includes/footer.php'; ?>
