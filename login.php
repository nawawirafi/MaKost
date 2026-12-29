<?php
declare(strict_types=1);
require_once __DIR__ . '/includes/init.php';

if (isLoggedIn()) {
    redirect(dashboardPathForRole(currentUser()['role']));
}

$error = '';
$email = '';
$next = (string) ($_GET['next'] ?? $_POST['next'] ?? '');

if ($_SERVER['REQUEST_METHOD'] === 'POST') {
    requireCsrf();
    $email = (string) ($_POST['email'] ?? '');
    $password = (string) ($_POST['password'] ?? '');

    $res = loginAttempt($email, $password);
    if ($res['ok']) {
        setFlash('success', 'Selamat datang kembali, ' . $res['user']['nama'] . '!');
        if ($next !== '' && str_starts_with($next, '/') && !str_starts_with($next, '//')) {
            header('Location: ' . $next);
            exit;
        }
        redirect(dashboardPathForRole($res['user']['role']));
    }
    $error = $res['message'];
}

$pageTitle = 'Masuk — MaKost Majene';
$activeNav = 'login';
require __DIR__ . '/includes/header.php';
?>
<section class="section">
    <div class="container">
        <div class="auth-wrap card">
            <div class="card-body">
                <h2 style="margin-top:0;">Masuk ke MaKost</h2>
                <p class="muted small">Gunakan akun Mahasiswa, Pemilik Kost, atau Admin MaKost Anda.</p>

                <?php if ($error !== ''): ?>
                    <div class="alert alert-error"><?= e($error) ?></div>
                <?php endif; ?>

                <form method="post" action="<?= e(appUrl('login.php')) ?>">
                    <?= csrfField() ?>
                    <input type="hidden" name="next" value="<?= e($next) ?>">

                    <div class="form-group">
                        <label for="email">Email</label>
                        <input type="email" id="email" name="email" value="<?= e($email) ?>" required autocomplete="email" placeholder="nama@email.com">
                    </div>

                    <div class="form-group">
                        <label for="password">Kata Sandi</label>
                        <input type="password" id="password" name="password" required autocomplete="current-password" placeholder="Masukkan kata sandi">
                    </div>

                    <button type="submit" class="btn btn-primary btn-block">Masuk</button>
                </form>

                <p class="small muted mt-2 mb-0" style="text-align:center;">
                    Belum punya akun? <a href="<?= e(appUrl('register.php')) ?>">Daftar di sini</a>
                </p>

                <div class="alert alert-info mt-2 mb-0 small">
                    <strong>Akun Demo (seed.sql) — Kata sandi: <code>password</code></strong><br>
                    • Admin: <code>admin@makost.id</code><br>
                    • Pemilik: <code>pemilik1@makost.id</code><br>
                    • Mahasiswa: <code>mahasiswa@makost.id</code>
                </div>
            </div>
        </div>
    </div>
</section>
<?php require __DIR__ . '/includes/footer.php'; ?>
