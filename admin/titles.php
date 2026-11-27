<?php
// Админ-панель: список фильмов и сериалов, удаление
require_once __DIR__ . '/../includes/config.php';
require_admin();

if ($_SERVER['REQUEST_METHOD'] === 'POST' && isset($_POST['delete'])) {
    csrf_check();
    $pdo->prepare('DELETE FROM titles WHERE id = ?')->execute(array((int)$_POST['delete']));
    flash('Запись удалена', 'secondary');
    redirect(BASE . '/admin/titles.php');
}

$list = $pdo->query('SELECT * FROM titles ORDER BY id DESC')->fetchAll();
$pageTitle = 'Фильмы и сериалы';
require __DIR__ . '/_head.php';
?>
<div class="d-flex justify-content-between align-items-center mb-3">
  <h1 class="h4 mb-0">Фильмы и сериалы (<?= count($list) ?>)</h1>
  <a class="btn btn-illu" href="<?= BASE ?>/admin/title_edit.php">Добавить</a>
</div>
<div class="table-responsive"><table class="table align-middle">
  <thead><tr><th></th><th>Название</th><th>Тип</th><th>Год</th><th>Оценка</th><th>Популярное</th><th></th></tr></thead>
  <tbody>
  <?php foreach ($list as $t): ?>
    <tr>
      <td><img class="thumb" src="<?= h($t['poster']) ?>" alt="" onerror="this.style.visibility='hidden'"></td>
      <td><a href="<?= title_url($t) ?>"><?= h($t['title']) ?></a></td>
      <td><?= type_label($t) ?></td><td><?= (int)$t['year'] ?></td><td><?= number_format($t['rating'], 1) ?></td><td><?= $t['is_popular'] ? 'Да' : '—' ?></td>
      <td class="text-end text-nowrap">
        <a class="btn btn-ghost btn-sm" href="<?= BASE ?>/admin/title_edit.php?id=<?= (int)$t['id'] ?>">Изменить</a>
        <form method="post" class="d-inline" onsubmit="return confirm('Удалить «<?= h(addslashes($t['title'])) ?>»?')">
          <?= csrf_field() ?><button class="btn btn-sm btn-outline-danger" name="delete" value="<?= (int)$t['id'] ?>">Удалить</button>
        </form>
      </td>
    </tr>
  <?php endforeach; ?>
  </tbody></table></div>
<?php require __DIR__ . '/_foot.php'; ?>
