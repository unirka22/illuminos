<?php
// Тарифы и их возможности
require __DIR__ . '/includes/config.php';
$plans = $pdo->query('SELECT * FROM plans ORDER BY price')->fetchAll();
$pageTitle = 'Тарифы';
require __DIR__ . '/includes/header.php';
?>
<div class="container py-5">
  <div class="text-center mb-5">
    <h1 class="display-6 hero-title">Выберите свой тариф</h1>
    <p class="text-muted">Оплата в один шаг. Отменить продление можно в любой момент.</p>
  </div>
  <div class="row g-4 justify-content-center">
    <?php foreach ($plans as $p): ?>
    <div class="col-md-6 col-lg-4">
      <div class="plan <?= $p['is_hit'] ? 'plan-hit' : '' ?>">
        <?php if ($p['is_hit']): ?><div class="plan-flag">Выбирают чаще всего</div><?php endif; ?>
        <h2 class="h4"><?= h($p['name']) ?></h2>
        <div class="plan-price"><?= number_format($p['price'], 0, '', ' ') ?> ₽ <small>/ <?= $p['days'] >= 365 ? 'год' : ($p['days'] . ' дней') ?></small></div>
        <ul class="plan-list">
          <?php foreach (explode('|', $p['features']) as $f): ?><li><?= h($f) ?></li><?php endforeach; ?>
        </ul>
        <a class="btn <?= $p['is_hit'] ? 'btn-illu' : 'btn-ghost' ?> w-100" href="<?= BASE ?>/pay.php?plan=<?= (int)$p['id'] ?>">Оформить</a>
      </div>
    </div>
    <?php endforeach; ?>
  </div>
</div>
<?php require __DIR__ . '/includes/footer.php'; ?>
