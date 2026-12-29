<?php
declare(strict_types=1);

/**
 * Koneksi Database PDO (Prepared Statements Native untuk proteksi SQL Injection)
 */
function db(): PDO
{
    static $pdo = null;
    if ($pdo instanceof PDO) {
        return $pdo;
    }

    $config = appConfig()['db'];
    $dsn = sprintf(
        'mysql:host=%s;port=%s;dbname=%s;charset=%s',
        $config['host'],
        $config['port'],
        $config['name'],
        $config['charset']
    );

    try {
        $pdo = new PDO($dsn, $config['user'], $config['pass'], [
            PDO::ATTR_ERRMODE            => PDO::ERRMODE_EXCEPTION,
            PDO::ATTR_DEFAULT_FETCH_MODE => PDO::FETCH_ASSOC,
            PDO::ATTR_EMULATE_PREPARES   => false, // Native prepared statements
        ]);
    } catch (PDOException $e) {
        http_response_code(500);
        echo '<!DOCTYPE html><html lang="id"><head><meta charset="utf-8"><title>Koneksi Database Bermasalah</title>'
            . '<style>body{font-family:system-ui,sans-serif;max-width:640px;margin:60px auto;padding:0 20px;color:#1e293b}'
            . '.box{background:#fff7ed;border:1px solid #fdba74;border-radius:12px;padding:24px}</style></head><body>'
            . '<div class="box"><h2>Koneksi Database MaKost Belum Siap</h2>'
            . '<p>Pastikan layanan MySQL/MariaDB aktif (Laragon/XAMPP) lalu jalankan '
            . '<a href="' . htmlspecialchars(appUrl('install.php'), ENT_QUOTES, 'UTF-8') . '" style="color:#0f766e;font-weight:700;">Setup Installer 1-Klik (install.php)</a> '
            . 'atau impor manual <code>database/schema.sql</code> serta <code>database/seed.sql</code>.</p>'
            . '<p>Sesuaikan kredensial pada <code>config/config.php</code> atau buat <code>config/local.php</code>.</p>'
            . '</div></body></html>';
        exit;
    }

    return $pdo;
}
