<?php
// Админ-панель: сводка
$pageTitle = 'Админ-панель';
require __DIR__ . '/_head.php';

$stat = array(
    'Пользователей'    => $pdo->query('SELECT COUNT(*) FROM users')->fetchColumn(),
    'Фильмов'          => $pdo->query('SELECT COUNT(*) FROM titles WHERE type = "movie"')->fetchColumn(),
    'Сериалов'         => $pdo->query('SELECT COUNT(*) FROM titles WHERE type = "series"')->fetchColumn(),
    'Активных подписок' => $pdo->query('SELECT COUNT(*) FROM users WHERE sub_until >= CURDATE()')->fetchColumn(),
    'Выручка, ₽'       => number_format((int)$pdo->query('SELECT COALESCE(SUM(amount),0) FROM payments WHERE status = "paid"')->fetchColumn(), 0, '', ' '),
    'Просмотров'       => $pdo->query('SELECT COUNT(*) FROM history')->fetchColumn(),
);
$pays = $pdo->query('SELECT p.*, u.email, pl.name AS plan_name FROM payments p JOIN users u ON u.id = p.user_id JOIN plans pl ON pl.id = p.plan_id ORDER BY p.created_at DESC LIMIT 10')->fetchAll();
$top = $pdo->query('SELECT t.title, COUNT(*) AS c FROM history h JOIN titles t ON t.id = h.title_id GROUP BY t.id ORDER BY c DESC LIMIT 5')->fetchAll();
?>
<div class="row g-3 mb-4">
  <?php foreach ($stat as $label => $v): ?>
    <div class="col-6 col-md-4 col-lg-2"><div class="stat"><div class="stat-num"><?= h($v) ?></div><div class="text-muted small"><?= h($label) ?></div></div></div>
  <?php endforeach; ?>
</div>
<div class="row g-4">
  <div class="col-lg-8">
    <h2 class="h5">Последние платежи</h2>
    <div class="table-responsive"><table class="table align-middle">
      <thead><tr><th>Дата</th><th>Пользователь</th><th>Тариф</th><th>Способ</th><th class="text-end">Сумма</th></tr></thead>
      <tbody>
      <?php foreach ($pays as $p): ?>
        <tr><td><?= date('d.m.Y H:i', strtotime($p['created_at'])) ?></td><td><?= h($p['email']) ?></td><td><?= h($p['plan_name']) ?></td><td><?= h($p['method']) ?></td><td class="text-end"><?= (int)$p['amount'] ?> ₽</td></tr>
      <?php endforeach; if (!$pays): ?><tr><td colspan="5" class="text-muted">Платежей пока нет</td></tr><?php endif; ?>
      </tbody></table></div>
  </div>
  <div class="col-lg-4">
    <h2 class="h5">Чаще всего смотрят</h2>
    <ul class="people">
      <?php foreach ($top as $r): ?><li><?= h($r['title']) ?> <span class="text-muted">— <?= (int)$r['c'] ?></span></li><?php endforeach; ?>
      <?php if (!$top): ?><li class="text-muted">Данных пока нет</li><?php endif; ?>
    </ul>
    <a class="btn btn-illu mt-2" href="<?= BASE ?>/admin/title_edit.php">Добавить фильм или сериал</a>
  </div>
</div>
<?php require __DIR__ . '/_foot.php'; ?>
