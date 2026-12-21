<?php
// Nạp file này ở đầu MỌI trang: require __DIR__ . '/config/init.php';
define('BASE_PATH', dirname(__DIR__));

header('Content-Type: text/html; charset=UTF-8');

require_once __DIR__ . '/helpers.php';
require_once __DIR__ . '/database.php';
require_once __DIR__ . '/auth.php';


if (config('app.debug', false)) {
    ini_set('display_errors', '1');
    error_reporting(E_ALL);
} else {
    ini_set('display_errors', '0');
}

if (session_status() === PHP_SESSION_NONE) {
    session_start();
}