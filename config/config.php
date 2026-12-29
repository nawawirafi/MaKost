<?php
declare(strict_types=1);

/**
 * Konfigurasi Aplikasi MaKost (Majene Kost)
 * Mendukung environment variables atau override melalui config/local.php
 */

$defaultConfig = [
    'app_name' => 'MaKost — Majene Kost',
    'app_tagline' => 'Platform Pencarian, Perbandingan, Survei & Booking Kost Mahasiswa Kabupaten Majene',
    'base_url' => getenv('MAKOST_BASE_URL') ?: '',
    'timezone' => 'Asia/Makassar', // WITA (Kabupaten Majene, Sulawesi Barat)
    'db' => [
        'host' => getenv('MAKOST_DB_HOST') ?: '127.0.0.1',
        'port' => getenv('MAKOST_DB_PORT') ?: '3306',
        'name' => getenv('MAKOST_DB_NAME') ?: 'makost_db',
        'user' => getenv('MAKOST_DB_USER') ?: 'root',
        'pass' => getenv('MAKOST_DB_PASS') ?: '',
        'charset' => 'utf8mb4',
    ],
    'upload' => [
        'dir' => dirname(__DIR__) . DIRECTORY_SEPARATOR . 'uploads' . DIRECTORY_SEPARATOR . 'kost',
        'web_path' => 'uploads/kost',
        'max_size_bytes' => 3 * 1024 * 1024, // 3 MB per foto
        'max_files' => 6,
        'max_width' => 1280,
        'jpeg_quality' => 78,
        'allowed_mimes' => [
            'image/jpeg' => 'jpg',
            'image/png'  => 'png',
            'image/webp' => 'webp',
        ],
    ],
];

$localConfigFile = __DIR__ . DIRECTORY_SEPARATOR . 'local.php';
if (is_file($localConfigFile)) {
    $local = require $localConfigFile;
    if (is_array($local)) {
        $defaultConfig = array_replace_recursive($defaultConfig, $local);
    }
}

date_default_timezone_set($defaultConfig['timezone']);

return $defaultConfig;
