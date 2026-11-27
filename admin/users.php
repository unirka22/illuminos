<?php
// Админ-панель: пользователи и роли
require_once __DIR__ . '/../includes/config.php';
require_admin();
$me = current_user();

if ($_SERVER['REQUEST_METHOD'] === 'POST') {
    csrf_check();
    $uid = (int)$_POST['uid'];
    if ($uid === (int)$me['id']) {
        flash('Свою учётную запись менять нельзя', 'warning');
    } elseif (isset($_POST['delete'])) {
        $pdo->prepare('DELETE FROM users WHERE id = ?')->execute(array($uid));
        flash('Пользователь удалён', 'secondary');
    } elseif (isset($_POST['role']) && in_array($_POST['role'], array('user', 'subscriber', 'admin'), true)) {
        $pdo->prepare('UPDATE users SET role = ? WHERE id = ?')->execute(array($_POST['role'], $uid));
        // Подписчику без действующего срока выдаём 30 дней
        if ($_POST['role'] === 'subscriber') $pdo->prepare('UPDATE users SET sub_until = DATE_ADD(CURDATE(), INTERVAL 30 DAY) WHERE id = ? AND (sub_until IS NULL OR sub_until < CURDATE())')->execute(array($uid));
        flash('Роль обновлена');
    }
    redirect(BASE . '/admin/users.php');
}

$users = $pdo->query('SELECT * FROM users ORDER BY id')->fetchAll();
$pageTitle = 'Пользователи';
require __DIR__ . '/_head.php';
$roles = array('user' => 'Пользователь', 'subscriber' => 'Подписчик', 'admin' => 'Администратор');
?>
<h1 class="h4 mb-3">Пользователи (<?= count($users) ?>)</h1>
<div class="table-responsive"><table class="table align-middle">
  <thead><tr><th>Имя</th><th>Email</th><th>Подписка до</th><th>Регистрация</th><th>Роль</th><th></th></tr></thead>
  <tbody>
  <?php foreach ($users as $r): ?>
    <tr>
      <td><?= h($r['name']) ?></td><td><?= h($r['email']) ?></td>
      <td><?= $r['sub_until'] ? date('d.m.Y', strtotime($r['sub_until'])) : '—' ?></td>
      <td><?= date('d.m.Y', strtotime($r['created_at'])) ?></td>
      <td>
        <form method="post" class="d-flex gap-2"><?= csrf_field() ?><input type="hidden" name="uid" value="<?= (int)$r['id'] ?>">
          <select class="form-select form-select-sm" name="role" <?= $r['id'] == $me['id'] ? 'disabled' : '' ?>>
            <?php foreach ($roles as $k => $lbl): ?><option value="<?= $k ?>" <?= $r['role'] === $k ? 'selected' : '' ?>><?= $lbl ?></option><?php endforeach; ?>
          </select>
          <?php if ($r['id'] != $me['id']): ?><button class="btn btn-ghost btn-sm" type="submit">Сохранить</button><?php endif; ?>
        </form>
      </td>
      <td class="text-end">
        <?php if ($r['id'] != $me['id']): ?>
        <form method="post" onsubmit="return confirm('Удалить пользователя?')"><?= csrf_field() ?><input type="hidden" name="uid" value="<?= (int)$r['id'] ?>">
          <button class="btn btn-sm btn-outline-danger" name="delete" value="1">Удалить</button></form>
        <?php endif; ?>
      </td>
    </tr>
  <?php endforeach; ?>
  </tbody></table></div>
<?php require __DIR__ . '/_foot.php'; ?>
