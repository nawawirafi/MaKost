<?php
declare(strict_types=1);

/**
 * Bootstrap Utama Aplikasi MaKost
 */

if (session_status() === PHP_SESSION_NONE) {
    session_set_cookie_params([
        'lifetime' => 0,
        'path' => '/',
        'httponly' => true,
        'samesite' => 'Lax',
        'secure' => !empty($_SERVER['HTTPS']) && $_SERVER['HTTPS'] !== 'off',
    ]);
    session_start();
}

require_once __DIR__ . '/helpers.php';
require_once dirname(__DIR__) . '/config/database.php';
require_once __DIR__ . '/csrf.php';
require_once __DIR__ . '/auth.php';
