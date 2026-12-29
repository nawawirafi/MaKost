<?php
declare(strict_types=1);

$pageTitle = $pageTitle ?? 'MaKost — Pencarian Kost Mahasiswa Kabupaten Majene';
$activeNav = $activeNav ?? '';
$user = currentUser();
$compareIds = getCompareIds();
$compareCount = count($compareIds);
$flashes = consumeFlashes();
?>
<!DOCTYPE html>
<html lang="id">
<head>
    <meta charset="UTF-8">
    <meta name="viewport" content="width=device-width, initial-scale=1.0">
    <title><?= e($pageTitle) ?></title>
    <link rel="icon" type="image/svg+xml" href="<?= e(appUrl('assets/img/favicon.svg')) ?>">
    <link rel="stylesheet" href="<?= e(appUrl('assets/css/style.css')) ?>">
</head>
<body>
<header class="navbar">
    <div class="container navbar-inner">
        <a href="<?= e(appUrl('index.php')) ?>" class="brand">
            <span class="brand-mark">M</span>
            <span>
                MaKost
                <span class="brand-sub">Majene Kost Mahasiswa</span>
            </span>
        </a>

        <button type="button" class="nav-toggle" id="navToggle" aria-label="Buka menu">Menu</button>

        <nav class="nav-links" id="navLinks">
            <a href="<?= e(appUrl('index.php')) ?>" class="<?= $activeNav === 'beranda' ? 'active' : '' ?>">Cari Kost</a>
            <a href="<?= e(appUrl('bandingkan.php')) ?>" class="<?= $activeNav === 'bandingkan' ? 'active' : '' ?>">
                Bandingkan
                <?php if ($compareCount > 0): ?>
                    <span class="pill-count"><?= $compareCount ?></span>
                <?php endif; ?>
            </a>

            <?php if ($user): ?>
                <?php if ($user['role'] === 'mahasiswa'): ?>
                    <a href="<?= e(appUrl('favorit.php')) ?>" class="<?= $activeNav === 'favorit' ? 'active' : '' ?>">Favorit</a>
                    <a href="<?= e(appUrl('mahasiswa/dashboard.php')) ?>" class="<?= $activeNav === 'dashboard' ? 'active' : '' ?>">Pengajuan Saya</a>
                <?php elseif ($user['role'] === 'pemilik'): ?>
                    <a href="<?= e(appUrl('pemilik/dashboard.php')) ?>" class="<?= $activeNav === 'dashboard' ? 'active' : '' ?>">Dashboard Mitra</a>
                    <a href="<?= e(appUrl('pemilik/kost_form.php')) ?>" class="<?= $activeNav === 'tambah_kost' ? 'active' : '' ?>">+ Daftarkan Kost</a>
                <?php elseif ($user['role'] === 'admin'): ?>
                    <a href="<?= e(appUrl('admin/dashboard.php')) ?>" class="<?= $activeNav === 'dashboard' ? 'active' : '' ?>">Panel Admin</a>
                    <a href="<?= e(appUrl('admin/kampus_area.php')) ?>" class="<?= $activeNav === 'kampus' ? 'active' : '' ?>">Kampus & Area</a>
                    <a href="<?= e(appUrl('admin/laporan.php')) ?>" class="<?= $activeNav === 'laporan' ? 'active' : '' ?>">Laporan</a>
                    <a href="<?= e(appUrl('admin/users.php')) ?>" class="<?= $activeNav === 'users' ? 'active' : '' ?>">Pengguna</a>
                <?php endif; ?>
                <a href="<?= e(appUrl('profil.php')) ?>" class="<?= $activeNav === 'profil' ? 'active' : '' ?>">Profil</a>
                <a href="<?= e(appUrl('logout.php')) ?>">Keluar (<?= e(explode(' ', $user['nama'])[0]) ?>)</a>
            <?php else: ?>
                <a href="<?= e(appUrl('login.php')) ?>" class="<?= $activeNav === 'login' ? 'active' : '' ?>">Masuk</a>
                <a href="<?= e(appUrl('register.php')) ?>" class="nav-cta <?= $activeNav === 'register' ? 'active' : '' ?>">Daftar</a>
            <?php endif; ?>
        </nav>
    </div>
</header>

<?php if (!empty($flashes)): ?>
    <div class="container">
        <?php foreach ($flashes as $f): ?>
            <div class="alert alert-<?= e($f['type']) ?>">
                <?= e($f['message']) ?>
            </div>
        <?php endforeach; ?>
    </div>
<?php endif; ?>

<main>
