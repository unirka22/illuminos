<?php
// Общий шаблон страницы фильма/сериала. $expectedType задаётся в movie.php / series.php
require_once __DIR__ . '/config.php';

$id = (int)(isset($_GET['id']) ? $_GET['id'] : 0);
$st = $pdo->prepare('SELECT * FROM titles WHERE id = ? AND type = ?');
$st->execute(array($id, $expectedType));
$t = $st->fetch();

if (!$t) {
    http_response_code(404);
    $pageTitle = 'Не найдено';
    require __DIR__ . '/header.php';
    echo '<div class="container py-5"><div class="empty">Такой страницы нет. <a href="' . BASE . '/index.php">Вернуться на главную</a></div></div>';
    require __DIR__ . '/footer.php';
    exit;
}

// Жанры
$st = $pdo->prepare('SELECT g.* FROM genres g JOIN title_genres tg ON tg.genre_id = g.id WHERE tg.title_id = ?');
$st->execute(array($id));
$tGenres = $st->fetchAll();

// Похожие: тот же тип и общие жанры
$st = $pdo->prepare('SELECT DISTINCT t2.* FROM titles t2 JOIN title_genres a ON a.title_id = t2.id
    WHERE t2.type = ? AND t2.id <> ? AND a.genre_id IN (SELECT genre_id FROM title_genres WHERE title_id = ?)
    ORDER BY t2.rating DESC LIMIT 6');
$st->execute(array($t['type'], $id, $id));
$similar = $st->fetchAll();

// Сезоны и эпизоды (только сериалы)
$seasons = array();
if ($t['type'] === 'series') {
    $st = $pdo->prepare('SELECT * FROM episodes WHERE title_id = ? ORDER BY season, num');
    $st->execute(array($id));
    foreach ($st->fetchAll() as $e) $seasons[$e['season']][] = $e;
}

// В избранном ли
$user = current_user(); $isFav = false;
if ($user) {
    $st = $pdo->prepare('SELECT 1 FROM favorites WHERE user_id = ? AND title_id = ?');
    $st->execute(array($user['id'], $id));
    $isFav = (bool)$st->fetch();
}

$people = function ($s) { return array_filter(array_map('trim', explode(',', $s))); };
$pageTitle = $t['title'];
require __DIR__ . '/header.php';
?>
<!-- Шапка страницы с фоном из обложки -->
<section class="title-head" style="--hero-img:url('<?= h($t['poster']) ?>')">
  <div class="container">
    <div class="row g-4 align-items-center">
      <div class="col-6 col-md-3 mx-auto"><div class="hero-poster"><img src="<?= h($t['poster']) ?>" alt="<?= h($t['title']) ?>"></div></div>
      <div class="col-md-9">
        <div class="hero-meta"><?= type_label($t) ?> · <?= (int)$t['year'] ?> · <?= h($t['age']) ?> · <?= h($t['duration']) ?></div>
        <h1 class="hero-title"><?= h($t['title']) ?></h1>
        <div class="chips mb-3"><?php foreach ($tGenres as $g): ?><a class="chip" href="<?= BASE ?>/index.php?genre=<?= h($g['slug']) ?>#catalog"><?= h($g['name']) ?></a><?php endforeach; ?></div>
        <!-- Описание и оценка -->
        <p class="hero-text"><?= h($t['description']) ?></p>
        <div class="rating-box">
          <div class="rating-num"><?= number_format($t['rating'], 1) ?></div>
          <div class="flex-grow-1"><div class="small text-muted mb-1">Оценка зрителей из 10</div>
            <div class="progress rating-bar"><div class="progress-bar" style="width: <?= (float)$t['rating'] * 10 ?>%"></div></div></div>
        </div>
        <div class="d-flex flex-wrap gap-2 mt-3">
          <a class="btn btn-illu btn-lg" href="<?= BASE ?>/watch.php?id=<?= (int)$t['id'] ?>">Смотреть</a>
          <?php if ($user): ?>
            <form method="post" action="<?= BASE ?>/favorite.php"><?= csrf_field() ?>
              <input type="hidden" name="title_id" value="<?= (int)$t['id'] ?>">
              <input type="hidden" name="back" value="<?= h($_SERVER['REQUEST_URI']) ?>">
              <button class="btn btn-ghost btn-lg" type="submit"><?= $isFav ? '✓ В избранном' : '+ В избранное' ?></button>
            </form>
          <?php else: ?>
            <a class="btn btn-ghost btn-lg" href="<?= BASE ?>/login.php?next=<?= urlencode($_SERVER['REQUEST_URI']) ?>">+ В избранное</a>
          <?php endif; ?>
        </div>
      </div>
    </div>
  </div>
</section>

<div class="container pb-5">
  <div class="row g-5">
    <div class="col-lg-8">
      <!-- Трейлер -->
      <section class="block">
        <h2 class="block-title">Трейлер</h2>
        <div class="ratio ratio-16x9 trailer">
          <iframe src="https://www.youtube-nocookie.com/embed/<?= h($t['trailer']) ?>" title="Трейлер: <?= h($t['title']) ?>" loading="lazy"
                  allow="accelerometer; encrypted-media; picture-in-picture" allowfullscreen></iframe>
        </div>
      </section>

      <?php if ($t['type'] === 'series'): ?>
      <!-- Сезоны и эпизоды -->
      <section class="block">
        <h2 class="block-title">Сезоны и эпизоды</h2>
        <p class="text-muted"><?= h($t['duration']) ?></p>
        <?php if ($seasons): foreach ($seasons as $sn => $eps): ?>
          <h3 class="h6 mt-3">Сезон <?= (int)$sn ?></h3>
          <ul class="ep-list">
            <?php foreach ($eps as $e): ?>
              <li><span class="ep-num"><?= (int)$e['num'] ?></span><span class="ep-name"><?= h($e['name']) ?></span><span class="text-muted small"><?= h($e['duration']) ?></span></li>
            <?php endforeach; ?>
          </ul>
        <?php endforeach; else: ?><div class="empty">Список эпизодов скоро появится.</div><?php endif; ?>
      </section>
      <?php endif; ?>
    </div>

    <!-- Режиссёр и актёры -->
    <aside class="col-lg-4">
      <section class="block">
        <h2 class="block-title">Создатели</h2>
        <div class="people-label">Режиссёр</div>
        <ul class="people"><?php foreach ($people($t['director']) as $p): ?><li><?= h($p) ?></li><?php endforeach; ?></ul>
        <div class="people-label mt-3">В ролях</div>
        <ul class="people"><?php foreach ($people($t['cast_list']) as $p): ?><li><?= h($p) ?></li><?php endforeach; ?></ul>
      </section>
    </aside>
  </div>

  <!-- Похожие -->
  <?php if ($similar): ?>
  <section class="block">
    <h2 class="block-title">Похожие <?= $t['type'] === 'movie' ? 'фильмы' : 'сериалы' ?></h2>
    <div class="row row-cols-2 row-cols-md-3 row-cols-lg-6 g-3"><?php foreach ($similar as $s) echo card($s); ?></div>
  </section>
  <?php endif; ?>
</div>
<?php require __DIR__ . '/footer.php'; ?>
