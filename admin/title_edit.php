<?php
// Админ-панель: добавление и редактирование фильма/сериала
require_once __DIR__ . '/../includes/config.php';
require_admin();

$id = (int)(isset($_GET['id']) ? $_GET['id'] : 0);
$t = array('type' => 'movie', 'title' => '', 'year' => date('Y'), 'description' => '', 'poster' => '', 'trailer' => '', 'rating' => '7.0',
           'age' => '16+', 'duration' => '', 'director' => '', 'cast_list' => '', 'is_popular' => 0);
$sel = array();
if ($id) {
    $st = $pdo->prepare('SELECT * FROM titles WHERE id = ?'); $st->execute(array($id));
    $row = $st->fetch();
    if (!$row) redirect(BASE . '/admin/titles.php');
    $t = $row;
    $st = $pdo->prepare('SELECT genre_id FROM title_genres WHERE title_id = ?'); $st->execute(array($id));
    $sel = $st->fetchAll(PDO::FETCH_COLUMN);
}
$genres = $pdo->query('SELECT * FROM genres ORDER BY name')->fetchAll();
$errors = array();

if ($_SERVER['REQUEST_METHOD'] === 'POST') {
    csrf_check();
    foreach (array('title', 'description', 'poster', 'trailer', 'age', 'duration', 'director', 'cast_list') as $k) $t[$k] = trim($_POST[$k]);
    $t['type'] = $_POST['type'] === 'series' ? 'series' : 'movie';
    $t['year'] = (int)$_POST['year'];
    $t['rating'] = str_replace(',', '.', $_POST['rating']);
    $t['is_popular'] = isset($_POST['is_popular']) ? 1 : 0;
    $sel = isset($_POST['genres']) ? array_map('intval', $_POST['genres']) : array();

    // Валидация
    if ($t['title'] === '') $errors['title'] = 'Укажите название';
    if ($t['year'] < 1900 || $t['year'] > 2100) $errors['year'] = 'Год от 1900 до 2100';
    if (!is_numeric($t['rating']) || $t['rating'] < 0 || $t['rating'] > 10) $errors['rating'] = 'Оценка от 0 до 10';
    if (!filter_var($t['poster'], FILTER_VALIDATE_URL)) $errors['poster'] = 'Нужна ссылка на изображение';
    $yt = yt_id($t['trailer']);
    if ($yt === '') $errors['trailer'] = 'Вставьте ссылку на YouTube или ID ролика';
    if ($t['description'] === '') $errors['description'] = 'Добавьте описание';
    if ($t['duration'] === '') $errors['duration'] = 'Укажите длительность или число сезонов';
    if (!$sel) $errors['genres'] = 'Выберите хотя бы один жанр';

    if (!$errors) {
        $vals = array($t['type'], $t['title'], $t['year'], $t['description'], $t['poster'], $yt, $t['rating'], $t['age'], $t['duration'], $t['director'], $t['cast_list'], $t['is_popular']);
        $pdo->beginTransaction();
        if ($id) {
            $vals[] = $id;
            $pdo->prepare('UPDATE titles SET type=?, title=?, year=?, description=?, poster=?, trailer=?, rating=?, age=?, duration=?, director=?, cast_list=?, is_popular=? WHERE id=?')->execute($vals);
            $pdo->prepare('DELETE FROM title_genres WHERE title_id = ?')->execute(array($id));
        } else {
            $pdo->prepare('INSERT INTO titles (type, title, year, description, poster, trailer, rating, age, duration, director, cast_list, is_popular) VALUES (?,?,?,?,?,?,?,?,?,?,?,?)')->execute($vals);
            $id = $pdo->lastInsertId();
        }
        $ins = $pdo->prepare('INSERT INTO title_genres (title_id, genre_id) VALUES (?, ?)');
        foreach ($sel as $gid) $ins->execute(array($id, $gid));
        $pdo->commit();
        flash('Сохранено');
        redirect(BASE . '/admin/titles.php');
    }
}

$e = function ($k) use ($errors) { return isset($errors[$k]) ? '<div class="invalid-feedback d-block">' . h($errors[$k]) . '</div>' : ''; };
$pageTitle = $id ? 'Редактирование' : 'Новая запись';
require __DIR__ . '/_head.php';
?>
<h1 class="h4 mb-4"><?= $id ? 'Редактирование: ' . h($t['title']) : 'Новый фильм или сериал' ?></h1>
<form method="post" class="panel" novalidate><?= csrf_field() ?>
  <div class="row g-3">
    <div class="col-md-8"><label class="form-label">Название</label><input class="form-control" name="title" value="<?= h($t['title']) ?>"><?= $e('title') ?></div>
    <div class="col-md-2"><label class="form-label">Тип</label>
      <select class="form-select" name="type"><option value="movie" <?= $t['type'] === 'movie' ? 'selected' : '' ?>>Фильм</option><option value="series" <?= $t['type'] === 'series' ? 'selected' : '' ?>>Сериал</option></select></div>
    <div class="col-md-2"><label class="form-label">Год</label><input class="form-control" name="year" type="number" value="<?= h($t['year']) ?>"><?= $e('year') ?></div>
    <div class="col-12"><label class="form-label">Описание</label><textarea class="form-control" name="description" rows="3"><?= h($t['description']) ?></textarea><?= $e('description') ?></div>
    <div class="col-md-6"><label class="form-label">Ссылка на обложку</label><input class="form-control" name="poster" value="<?= h($t['poster']) ?>" placeholder="https://..."><?= $e('poster') ?></div>
    <div class="col-md-6"><label class="form-label">Трейлер (ссылка YouTube или ID)</label><input class="form-control" name="trailer" value="<?= h($t['trailer']) ?>"><?= $e('trailer') ?></div>
    <div class="col-md-3"><label class="form-label">Оценка (0–10)</label><input class="form-control" name="rating" value="<?= h($t['rating']) ?>"><?= $e('rating') ?></div>
    <div class="col-md-3"><label class="form-label">Возраст</label>
      <select class="form-select" name="age"><?php foreach (array('0+', '6+', '12+', '16+', '18+') as $a): ?><option <?= $t['age'] === $a ? 'selected' : '' ?>><?= $a ?></option><?php endforeach; ?></select></div>
    <div class="col-md-6"><label class="form-label">Длительность / сезоны</label><input class="form-control" name="duration" value="<?= h($t['duration']) ?>" placeholder="2 ч 10 мин или 3 сезона"><?= $e('duration') ?></div>
    <div class="col-md-6"><label class="form-label">Режиссёр</label><input class="form-control" name="director" value="<?= h($t['director']) ?>"></div>
    <div class="col-md-6"><label class="form-label">Актёры (через запятую)</label><input class="form-control" name="cast_list" value="<?= h($t['cast_list']) ?>"></div>
    <div class="col-12"><label class="form-label d-block">Жанры</label>
      <?php foreach ($genres as $g): ?>
        <div class="form-check form-check-inline"><input class="form-check-input" type="checkbox" name="genres[]" id="g<?= $g['id'] ?>" value="<?= $g['id'] ?>" <?= in_array($g['id'], $sel) ? 'checked' : '' ?>><label class="form-check-label" for="g<?= $g['id'] ?>"><?= h($g['name']) ?></label></div>
      <?php endforeach; ?><?= $e('genres') ?></div>
    <div class="col-12"><div class="form-check"><input class="form-check-input" type="checkbox" name="is_popular" id="pop" <?= $t['is_popular'] ? 'checked' : '' ?>><label class="form-check-label" for="pop">Показывать в разделе «Популярное»</label></div></div>
  </div>
  <div class="mt-4 d-flex gap-2"><button class="btn btn-illu" type="submit">Сохранить</button><a class="btn btn-ghost" href="<?= BASE ?>/admin/titles.php">Отмена</a></div>
</form>
<?php require __DIR__ . '/_foot.php'; ?>
