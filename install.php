<?php
declare(strict_types=1);

/**
 * Installer 1-Klik MaKost (Majene Kost)
 * Membuat database makost_db, mengimpor schema.sql & seed.sql, dan menyimpan config/local.php
 */

if (session_status() === PHP_SESSION_NONE) {
    session_start();
}

require_once __DIR__ . '/includes/helpers.php';
require_once __DIR__ . '/includes/csrf.php';

$cfg = appConfig()['db'];
$host = (string) ($_POST['db_host'] ?? $cfg['host']);
$port = (string) ($_POST['db_port'] ?? $cfg['port']);
$name = (string) ($_POST['db_name'] ?? $cfg['name']);
$user = (string) ($_POST['db_user'] ?? $cfg['user']);
$pass = (string) ($_POST['db_pass'] ?? $cfg['pass']);
$withSeed = isset($_POST['with_seed']) ? (bool) $_POST['with_seed'] : true;

$checks = [
    'PHP 8.0+' => version_compare(PHP_VERSION, '8.0.0', '>='),
    'Ekstensi PDO MySQL' => extension_loaded('pdo_mysql'),
    'Ekstensi Fileinfo (Validasi MIME)' => extension_loaded('fileinfo'),
    'Ekstensi GD (Kompresi Foto)' => extension_loaded('gd'),
    'Folder uploads/kost dapat ditulis' => is_writable(__DIR__ . '/uploads/kost') || !is_dir(__DIR__ . '/uploads/kost'),
];

$messages = [];
$error = '';
$installed = false;

if ($_SERVER['REQUEST_METHOD'] === 'POST') {
    if (!verifyCsrf()) {
        $error = 'Token keamanan formulir tidak valid. Silakan muat ulang halaman.';
    } elseif (!preg_match('/^[a-zA-Z0-9_]+$/', $name)) {
        $error = 'Nama database hanya boleh berisi huruf, angka, dan garis bawah (_).';
    } else {
        try {
            $dsn = sprintf('mysql:host=%s;port=%s;charset=utf8mb4', $host, $port);
            $pdo = new PDO($dsn, $user, $pass, [
                PDO::ATTR_ERRMODE => PDO::ERRMODE_EXCEPTION,
                PDO::ATTR_EMULATE_PREPARES => true,
            ]);

            $pdo->exec("CREATE DATABASE IF NOT EXISTS `$name` CHARACTER SET utf8mb4 COLLATE utf8mb4_unicode_ci");
            $pdo->exec("USE `$name`");

            // Impor schema.sql
            $schemaSql = file_get_contents(__DIR__ . '/database/schema.sql');
            if ($schemaSql === false) {
                throw new RuntimeException('File database/schema.sql tidak ditemukan.');
            }
            $schemaSql = preg_replace('/CREATE DATABASE.*?;/is', '', $schemaSql) ?? $schemaSql;
            $schemaSql = preg_replace('/USE\s+`?[a-zA-Z0-9_]+`?\s*;/i', '', $schemaSql) ?? $schemaSql;
            $pdo->exec($schemaSql);
            $messages[] = "Skema tabel berhasil dibuat pada database '$name'.";

            // Impor seed.sql (opsional)
            if ($withSeed) {
                $seedSql = file_get_contents(__DIR__ . '/database/seed.sql');
                if ($seedSql !== false) {
                    $seedSql = preg_replace('/USE\s+`?[a-zA-Z0-9_]+`?\s*;/i', '', $seedSql) ?? $seedSql;
                    $pdo->exec($seedSql);
                    $messages[] = 'Data awal Kabupaten Majene (kampus, kost contoh, dan akun demo) berhasil diimpor.';
                }
            }

            // Simpan config/local.php
            $localPhp = "<?php\nreturn [\n    'db' => [\n"
                . "        'host' => " . var_export($host, true) . ",\n"
                . "        'port' => " . var_export($port, true) . ",\n"
                . "        'name' => " . var_export($name, true) . ",\n"
                . "        'user' => " . var_export($user, true) . ",\n"
                . "        'pass' => " . var_export($pass, true) . ",\n"
                . "    ],\n];\n";

            if (@file_put_contents(__DIR__ . '/config/local.php', $localPhp) !== false) {
                $messages[] = 'Konfigurasi koneksi disimpan ke config/local.php.';
            }

            $installed = true;
        } catch (Throwable $e) {
            $error = 'Instalasi gagal: ' . $e->getMessage();
        }
    }
}
?>
<!DOCTYPE html>
<html lang="id">
<head>
    <meta charset="UTF-8">
    <meta name="viewport" content="width=device-width, initial-scale=1.0">
    <title>Setup Installer — MaKost Majene</title>
    <link rel="icon" type="image/svg+xml" href="<?= e(appUrl('assets/img/favicon.svg')) ?>">
    <link rel="stylesheet" href="<?= e(appUrl('assets/css/style.css')) ?>">
</head>
<body>
<header class="navbar">
    <div class="container navbar-inner">
        <a href="<?= e(appUrl('index.php')) ?>" class="brand">
            <span class="brand-mark">M</span>
            <span>MaKost <span class="brand-sub">Setup Installer</span></span>
        </a>
    </div>
</header>

<main class="section">
    <div class="container" style="max-width:700px;">
        <div class="card">
            <div class="card-body">
                <h2 style="margin-top:0;">Instalasi Cepat Database MaKost</h2>
                <p class="muted small">
                    Halaman ini membantu membuat database <code>makost_db</code>, mengimpor seluruh tabel InnoDB,
                    serta memasukkan data awal kampus &amp; kost di Kabupaten Majene dalam satu klik.
                </p>

                <div class="mb-2">
                    <strong>Pemeriksaan Lingkungan Server:</strong>
                    <div class="kost-facilities mt-1">
                        <?php foreach ($checks as $label => $ok): ?>
                            <span class="badge <?= $ok ? 'badge-success' : 'badge-warning' ?>">
                                <?= $ok ? '✓' : '!' ?> <?= e($label) ?>
                            </span>
                        <?php endforeach; ?>
                    </div>
                </div>

                <?php if ($error !== ''): ?>
                    <div class="alert alert-error"><?= e($error) ?></div>
                <?php endif; ?>

                <?php if ($installed): ?>
                    <div class="alert alert-success">
                        <strong>Instalasi MaKost Berhasil!</strong>
                        <?php foreach ($messages as $m): ?>
                            <div>• <?= e($m) ?></div>
                        <?php endforeach; ?>
                    </div>
                    <div class="alert alert-info small">
                        <strong>Akun Demo Siap Pakai (Kata sandi: <code>password</code>):</strong><br>
                        Admin: <code>admin@makost.id</code> &bull;
                        Pemilik: <code>pemilik1@makost.id</code> &bull;
                        Mahasiswa: <code>mahasiswa@makost.id</code>
                    </div>
                    <div class="flex-row">
                        <a href="<?= e(appUrl('index.php')) ?>" class="btn btn-primary">Buka Beranda MaKost</a>
                        <a href="<?= e(appUrl('login.php')) ?>" class="btn btn-outline">Halaman Login</a>
                    </div>
                <?php else: ?>
                    <form method="post" action="<?= e(appUrl('install.php')) ?>">
                        <?= csrfField() ?>
                        <div class="grid-2">
                            <div class="form-group">
                                <label for="db_host">Host MySQL / MariaDB</label>
                                <input type="text" id="db_host" name="db_host" value="<?= e($host) ?>" required>
                            </div>
                            <div class="form-group">
                                <label for="db_port">Port</label>
                                <input type="text" id="db_port" name="db_port" value="<?= e($port) ?>" required>
                            </div>
                        </div>
                        <div class="grid-2">
                            <div class="form-group">
                                <label for="db_name">Nama Database</label>
                                <input type="text" id="db_name" name="db_name" value="<?= e($name) ?>" required>
                            </div>
                            <div class="form-group">
                                <label for="db_user">Username Database</label>
                                <input type="text" id="db_user" name="db_user" value="<?= e($user) ?>" required>
                            </div>
                        </div>
                        <div class="form-group">
                            <label for="db_pass">Password Database (kosongkan jika default Laragon/XAMPP)</label>
                            <input type="password" id="db_pass" name="db_pass" value="<?= e($pass) ?>">
                        </div>
                        <label class="small" style="display:flex;align-items:center;gap:8px;margin-bottom:16px;">
                            <input type="checkbox" name="with_seed" value="1" <?= $withSeed ? 'checked' : '' ?> style="width:auto;">
                            Impor data contoh Kabupaten Majene (kampus, 6 properti kost, fasilitas, &amp; akun demo)
                        </label>
                        <button type="submit" class="btn btn-primary btn-block">Jalankan Instalasi Sekarang</button>
                    </form>
                <?php endif; ?>
            </div>
        </div>
    </div>
</main>
</body>
</html>
