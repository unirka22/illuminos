<?php
// Оплата тарифа: банковская карта, СБП, ЮMoney
require __DIR__ . '/includes/config.php';
require_login();
$user = current_user();

$st = $pdo->prepare('SELECT * FROM plans WHERE id = ?');
$st->execute(array((int)(isset($_GET['plan']) ? $_GET['plan'] : 0)));
$plan = $st->fetch();
if (!$plan) redirect(BASE . '/pricing.php');

// Проверка номера карты по алгоритму Луна
function luhn($num) {
    $sum = 0; $alt = false;
    for ($i = strlen($num) - 1; $i >= 0; $i--) {
        $d = (int)$num[$i];
        if ($alt) { $d *= 2; if ($d > 9) $d -= 9; }
        $sum += $d; $alt = !$alt;
    }
    return $sum % 10 === 0;
}

$methods = array('card' => 'Банковская карта', 'sbp' => 'СБП', 'yoomoney' => 'ЮMoney');
$errors = array(); $method = 'card';

if ($_SERVER['REQUEST_METHOD'] === 'POST') {
    csrf_check();
    $method = isset($_POST['method']) ? $_POST['method'] : '';
    if (!isset($methods[$method])) $errors['method'] = 'Выберите способ оплаты';

    $last4 = null;
    if ($method === 'card') {
        $num = preg_replace('/\D/', '', $_POST['card_number']);
        if (strlen($num) !== 16 || !luhn($num)) $errors['card_number'] = 'Проверьте номер карты';
        if (!preg_match('/^(0[1-9]|1[0-2])\/(\d{2})$/', $_POST['card_exp'], $m) || mktime(0, 0, 0, $m[1] + 1, 1, 2000 + $m[2]) < time())
            $errors['card_exp'] = 'Срок действия в формате ММ/ГГ';
        if (!preg_match('/^\d{3}$/', $_POST['card_cvc'])) $errors['card_cvc'] = 'CVC — 3 цифры';
        if (!preg_match('/^[A-Za-z\s\-]{3,40}$/', trim($_POST['card_holder']))) $errors['card_holder'] = 'Имя как на карте, латиницей';
        $last4 = substr($num, -4);
    } elseif ($method !== '' && isset($methods[$method])) {
        if (!preg_match('/^\+?\d{10,12}$/', preg_replace('/[\s\-()]/', '', $_POST['phone']))) $errors['phone'] = 'Введите номер телефона';
    }

    if (!$errors) {
        // Платёж и продление подписки выполняются одной транзакцией
        $pdo->beginTransaction();
        $pdo->prepare('INSERT INTO payments (user_id, plan_id, amount, method, card_last4, status) VALUES (?, ?, ?, ?, ?, "paid")')
            ->execute(array($user['id'], $plan['id'], $plan['price'], $methods[$method], $last4));
        $from  = ($user['sub_until'] && $user['sub_until'] >= date('Y-m-d')) ? $user['sub_until'] : date('Y-m-d');
        $until = date('Y-m-d', strtotime($from . ' +' . (int)$plan['days'] . ' days'));
        $role  = $user['role'] === 'admin' ? 'admin' : 'subscriber';
        $pdo->prepare('UPDATE users SET sub_until = ?, role = ? WHERE id = ?')->execute(array($until, $role, $user['id']));
        $pdo->commit();
        flash('Оплата прошла. Подписка «' . $plan['name'] . '» действует до ' . date('d.m.Y', strtotime($until)) . '.');
        redirect(BASE . '/account.php');
    }
}

$err = function ($k) use ($errors) { return isset($errors[$k]) ? '<div class="invalid-feedback d-block">' . h($errors[$k]) . '</div>' : ''; };
$val = function ($k) { return h(isset($_POST[$k]) ? $_POST[$k] : ''); };
$pageTitle = 'Оплата';
require __DIR__ . '/includes/header.php';
?>
<div class="container py-5">
  <div class="row g-4 justify-content-center">
    <div class="col-lg-5 order-lg-2">
      <div class="panel">
        <div class="text-muted small">Вы оформляете</div>
        <h1 class="h3">Тариф «<?= h($plan['name']) ?>»</h1>
        <div class="plan-price"><?= number_format($plan['price'], 0, '', ' ') ?> ₽</div>
        <ul class="plan-list mb-0"><?php foreach (explode('|', $plan['features']) as $f): ?><li><?= h($f) ?></li><?php endforeach; ?></ul>
      </div>
    </div>
    <div class="col-lg-6">
      <form method="post" class="panel" id="pay-form" novalidate>
        <?= csrf_field() ?>
        <h2 class="h5 mb-3">Способ оплаты</h2>
        <div class="d-flex flex-wrap gap-2 mb-2">
          <?php foreach ($methods as $k => $label): ?>
            <input class="btn-check" type="radio" name="method" id="m-<?= $k ?>" value="<?= $k ?>" <?= $method === $k ? 'checked' : '' ?>>
            <label class="btn btn-ghost" for="m-<?= $k ?>"><?= h($label) ?></label>
          <?php endforeach; ?>
        </div>
        <?= $err('method') ?>

        <!-- Поля банковской карты -->
        <div id="box-card" class="mt-3">
          <div class="mb-3"><label class="form-label" for="card_number">Номер карты</label>
            <input class="form-control" id="card_number" name="card_number" inputmode="numeric" placeholder="0000 0000 0000 0000" maxlength="19" value="<?= $val('card_number') ?>"><?= $err('card_number') ?></div>
          <div class="row g-3">
            <div class="col-6"><label class="form-label" for="card_exp">Срок</label>
              <input class="form-control" id="card_exp" name="card_exp" placeholder="ММ/ГГ" maxlength="5" value="<?= $val('card_exp') ?>"><?= $err('card_exp') ?></div>
            <div class="col-6"><label class="form-label" for="card_cvc">CVC</label>
              <input class="form-control" id="card_cvc" name="card_cvc" type="password" inputmode="numeric" maxlength="3" autocomplete="off"><?= $err('card_cvc') ?></div>
          </div>
          <div class="my-3"><label class="form-label" for="card_holder">Владелец карты</label>
            <input class="form-control" id="card_holder" name="card_holder" placeholder="IVAN IVANOV" value="<?= $val('card_holder') ?>"><?= $err('card_holder') ?></div>
        </div>

        <!-- Телефон для СБП и ЮMoney -->
        <div id="box-phone" class="mt-3" hidden>
          <label class="form-label" for="phone">Телефон</label>
          <input class="form-control" id="phone" name="phone" type="tel" placeholder="+7 900 000 00 00" value="<?= $val('phone') ?>"><?= $err('phone') ?>
          <div class="form-text">Подтверждение придёт в приложение банка или кошелька.</div>
        </div>

        <button class="btn btn-illu btn-lg w-100 mt-4" type="submit">Оплатить <?= number_format($plan['price'], 0, '', ' ') ?> ₽</button>
        <div class="text-muted small mt-3">Данные карты не сохраняются, кроме последних четырёх цифр.</div>
      </form>
    </div>
  </div>
</div>
<?php require __DIR__ . '/includes/footer.php'; ?>
