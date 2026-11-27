<?php
// Вспомогательные функции сайта

// Экранирование вывода (защита от XSS)
function h($s) { return htmlspecialchars((string)$s, ENT_QUOTES, 'UTF-8'); }

function redirect($url) { header('Location: ' . $url); exit; }

// Безопасный адрес для возврата после входа: только внутренние пути
function safe_next($n) {
    return (is_string($n) && $n !== '' && $n[0] === '/' && substr($n, 0, 2) !== '//') ? $n : BASE . '/account.php';
}

// Всплывающие сообщения
function flash($msg, $type = 'success') { $_SESSION['flash'][] = array($msg, $type); }

// Текущий пользователь (берём из БД, чтобы роль всегда была актуальной)
function current_user() {
    global $pdo;
    static $user = false;
    if ($user === false) {
        $user = null;
        if (!empty($_SESSION['uid'])) {
            $st = $pdo->prepare('SELECT * FROM users WHERE id = ?');
            $st->execute(array($_SESSION['uid']));
            $user = $st->fetch() ?: null;
        }
    }
    return $user;
}

// Подписка активна, если пользователь — админ или срок подписки не истёк
function is_subscriber($u = null) {
    $u = $u ? $u : current_user();
    if (!$u) return false;
    return $u['role'] === 'admin' || ($u['sub_until'] && $u['sub_until'] >= date('Y-m-d'));
}

// Доступ в личный кабинет только после авторизации
function require_login() {
    if (!current_user()) {
        flash('Войдите в аккаунт, чтобы продолжить', 'warning');
        redirect(BASE . '/login.php?next=' . urlencode($_SERVER['REQUEST_URI']));
    }
}

function require_admin() {
    $u = current_user();
    if (!$u || $u['role'] !== 'admin') { http_response_code(403); die('Доступ запрещён'); }
}

// CSRF-токен для всех POST-форм
function csrf() {
    if (empty($_SESSION['csrf'])) $_SESSION['csrf'] = bin2hex(random_bytes(16));
    return $_SESSION['csrf'];
}
function csrf_field() { return '<input type="hidden" name="csrf" value="' . csrf() . '">'; }
function csrf_check() {
    if (!isset($_POST['csrf']) || !hash_equals(csrf(), $_POST['csrf'])) { http_response_code(400); die('Неверный токен формы'); }
}

// Ссылка на страницу фильма (movie.php) или сериала (series.php)
function title_url($t) { return BASE . '/' . $t['type'] . '.php?id=' . (int)$t['id']; }

function type_label($t) { return $t['type'] === 'movie' ? 'Фильм' : 'Сериал'; }

// Карточка фильма/сериала для сеток
function card($t) {
    return '<div class="col"><a class="tcard" href="' . title_url($t) . '">'
        . '<div class="tcard-img"><span class="tcard-fallback">' . h($t['title']) . '</span>'
        . '<img src="' . h($t['poster']) . '" alt="' . h($t['title']) . '" loading="lazy" onerror="this.remove()">'
        . '<span class="badge-rate">★ ' . number_format($t['rating'], 1) . '</span></div>'
        . '<div class="tcard-title">' . h($t['title']) . '</div>'
        . '<div class="tcard-meta">' . (int)$t['year'] . ' · ' . type_label($t) . '</div></a></div>';
}

// Достаёт ID ролика из ссылки YouTube (или принимает сам ID)
function yt_id($s) {
    $s = trim($s);
    if (preg_match('~(?:v=|youtu\.be/|embed/)([A-Za-z0-9_-]{11})~', $s, $m)) return $m[1];
    return preg_match('~^[A-Za-z0-9_-]{11}$~', $s) ? $s : '';
}
