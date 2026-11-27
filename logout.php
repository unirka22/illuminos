<?php
// Выход из аккаунта
require __DIR__ . '/includes/config.php';
$_SESSION = array();
session_destroy();
session_start();
flash('Вы вышли из аккаунта', 'secondary');
redirect(BASE . '/index.php');
