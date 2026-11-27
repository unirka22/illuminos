<?php
// Подключение к базе данных (PDO, MariaDB) и запуск сессии
session_start();

define('DB_HOST', 'localhost');
define('DB_NAME', 'illuminos');
define('DB_USER', 'root');   // стандартный пользователь phpMyAdmin
define('DB_PASS', '');       // пароль по умолчанию пустой

// BASE — путь к папке сайта относительно корня веб-сервера (например /illuminos)
$docRoot = str_replace('\\', '/', realpath($_SERVER['DOCUMENT_ROOT']));
$siteDir = str_replace('\\', '/', realpath(__DIR__ . '/..'));
define('BASE', rtrim(str_replace($docRoot, '', $siteDir), '/'));

try {
    $pdo = new PDO(
        'mysql:host=' . DB_HOST . ';dbname=' . DB_NAME . ';charset=utf8mb4',
        DB_USER,
        DB_PASS,
        [
            PDO::ATTR_ERRMODE            => PDO::ERRMODE_EXCEPTION,
            PDO::ATTR_DEFAULT_FETCH_MODE => PDO::FETCH_ASSOC,
        ]
    );
} catch (PDOException $e) {
    die('Не удалось подключиться к базе данных. Импортируйте database.sql через phpMyAdmin и проверьте includes/config.php');
}

require_once __DIR__ . '/functions.php';
