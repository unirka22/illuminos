<?php
// Главная страница: новинки, популярное, категории, рекомендации, поиск
require __DIR__ . '/includes/config.php';

$q    = trim(isset($_GET['q']) ? $_GET['q'] : '');
$slug = trim(isset($_GET['genre']) ? $_GET['genre'] : '');
$type = isset($_GET['type']) ? $_GET['type'] : '';
if (!in_array($type, array('movie', 'series'), true)) $type = '';
$filtered = ($q !== '' || $slug !== '' || $type !== '');

$genres = $pdo->query('SELECT * FROM genres ORDER BY name')->fetchAll();

if ($filtered) {
    // Поиск и фильтрация по категориям (параметры подставляются безопасно через prepare)
    $sql = 'SELECT DISTINCT t.* FROM titles t
            LEFT JOIN title_genres tg ON tg.title_id = t.id
            LEFT JOIN genres g ON g.id = tg.genre_id WHERE 1=1';
    $par = array();
    if ($q !== '')    { $sql .= ' AND (t.title LIKE ? OR t.director LIKE ? OR t.cast_list LIKE ?)'; $par[] = "%$q%"; $par[] = "%$q%"; $par[] = "%$q%"; }
    if ($slug !== '') { $sql .= ' AND g.slug = ?'; $par[] = $slug; }
    if ($type !== '') { $sql .= ' AND t.type = ?'; $par[] = $type; }
    $st = $pdo->prepare($sql . ' ORDER BY t.rating DESC');
    $st->execute($par);
    $results = $st->fetchAll();
} else {
    // Герой — самый высокооценённый из популярных
    $hero = $pdo->query('SELECT * FROM titles WHERE is_popular = 1 ORDER BY rating DESC, id DESC LIMIT 1')->fetch();
    // Топ новинки
    $new = $pdo->query('SELECT * FROM titles ORDER BY year DESC, id DESC LIMIT 6')->fetchAll();
    // Популярное
    $popular = $pdo->query('SELECT * FROM titles WHERE is_popular = 1 ORDER BY rating DESC LIMIT 6')->fetchAll();
    // Персональные рекомендации: жанры избранного и истории; для гостей — лучшие по оценке
    $user = current_user(); $recs = array(); $personal = false;
    if ($user) {
        $st = $pdo->prepare('SELECT DISTINCT t.* FROM titles t JOIN title_genres tg ON tg.title_id = t.id
            WHERE tg.genre_id IN (SELECT tg2.genre_id FROM title_genres tg2 WHERE tg2.title_id IN
                (SELECT title_id FROM favorites WHERE user_id = ? UNION SELECT title_id FROM history WHERE user_id = ?))
            AND t.id NOT IN (SELECT title_id FROM favorites WHERE user_id = ?)
            AND t.id NOT IN (SELECT title_id FROM history WHERE user_id = ?)
            ORDER BY t.rating DESC LIMIT 6');
        $st->execute(array($user['id'], $user['id'], $user['id'], $user['id']));
        $recs = $st->fetchAll();
        $personal = count($recs) > 0;
    }
    if (!$recs) $recs = $pdo->query('SELECT * FROM titles ORDER BY rating DESC LIMIT 6')->fetchAll();
}

// Ссылка на категорию с сохранением поиска и типа
function chip_url($slug, $q, $type) {
    $p = array_filter(array('type' => $type, 'genre' => $slug, 'q' => $q), 'strlen');
    return BASE . '/index.php' . ($p ? '?' . http_build_query($p) : '') . '#catalog';
}

$pageTitle = 'Главная';
require __DIR__ . '/includes/header.php';
?>

<?php if (!$filtered && $hero): ?>
<!-- Герой-блок -->
<section class="hero" style="--hero-img:url('<?= h($hero['poster']) ?>')">
  <div class="container">
    <div class="row align-items-center g-4">
      <div class="col-lg-7 order-2 order-lg-1">
        <div class="hero-meta"><?= h(type_label($hero)) ?> · <?= (int)$hero['year'] ?> · <?= h($hero['age']) ?> · ★ <?= number_format($hero['rating'], 1) ?></div>
        <h1 class="hero-title"><?= h($hero['title']) ?></h1>
        <p class="hero-text"><?= h($hero['description']) ?></p>
        <a class="btn btn-illu btn-lg me-2" href="<?= title_url($hero) ?>">Смотреть трейлер</a>
        <a class="btn btn-ghost btn-lg" href="<?= BASE ?>/pricing.php">Тарифы</a>
      </div>
      <div class="col-8 col-sm-5 col-lg-4 offset-lg-1 order-1 order-lg-2 mx-auto">
        <a href="<?= title_url($hero) ?>" class="hero-poster"><img src="<?= h($hero['poster']) ?>" alt="<?= h($hero['title']) ?>"></a>
      </div>
    </div>
  </div>
</section>
<?php endif; ?>

<div class="container pb-5">
  <!-- Категории контента и фильтр -->
  <section id="catalog" class="block">
    <h2 class="block-title">Категории</h2>
    <div class="chips">
      <a class="chip <?= $slug === '' ? 'active' : '' ?>" href="<?= chip_url('', $q, $type) ?>">Все жанры</a>
      <?php foreach ($genres as $g): ?>
        <a class="chip <?= $slug === $g['slug'] ? 'active' : '' ?>" href="<?= chip_url($g['slug'], $q, $type) ?>"><?= h($g['name']) ?></a>
      <?php endforeach; ?>
    </div>
    <?php if ($filtered): ?>
      <p class="text-muted mt-3">
        Найдено: <?= count($results) ?>
        <?php if ($q !== ''): ?> по запросу «<?= h($q) ?>»<?php endif; ?>
        · <a href="<?= BASE ?>/index.php">сбросить фильтры</a>
      </p>
      <?php if ($results): ?>
        <div class="row row-cols-2 row-cols-md-3 row-cols-lg-6 g-3">
          <?php foreach ($results as $t) echo card($t); ?>
        </div>
      <?php else: ?>
        <div class="empty">Ничего не нашли. Попробуйте другое название, имя актёра или жанр.</div>
      <?php endif; ?>
    <?php endif; ?>
  </section>

  <?php if (!$filtered): ?>
  <!-- Топ новинки -->
  <section class="block">
    <h2 class="block-title">Топ новинки</h2>
    <div class="row row-cols-2 row-cols-md-3 row-cols-lg-6 g-3"><?php foreach ($new as $t) echo card($t); ?></div>
  </section>

  <!-- Популярное -->
  <section class="block">
    <h2 class="block-title">Популярное сейчас</h2>
    <div class="row row-cols-2 row-cols-md-3 row-cols-lg-6 g-3"><?php foreach ($popular as $t) echo card($t); ?></div>
  </section>

  <!-- Рекомендации -->
  <section class="block">
    <h2 class="block-title"><?= $personal ? 'Подобрали для вас' : 'Выбор редакции' ?></h2>
    <?php if (!$user): ?><p class="text-muted">Войдите и добавляйте фильмы в избранное — рекомендации станут персональными.</p>
    <?php elseif (!$personal): ?><p class="text-muted">Добавьте несколько фильмов в избранное или посмотрите трейлер — подберём похожее.</p><?php endif; ?>
    <div class="row row-cols-2 row-cols-md-3 row-cols-lg-6 g-3"><?php foreach ($recs as $t) echo card($t); ?></div>
  </section>
  <?php endif; ?>
</div>

<?php require __DIR__ . '/includes/footer.php'; ?>
