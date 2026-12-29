<?php
declare(strict_types=1);
require_once __DIR__ . '/includes/init.php';

if (isLoggedIn()) {
    redirect(dashboardPathForRole(currentUser()['role']));
}

$error = '';
$nama = '';
$email = '';
$wa = '';
$role = ($_GET['role'] ?? 'mahasiswa') === 'pemilik' ? 'pemilik' : 'mahasiswa';

if ($_SERVER['REQUEST_METHOD'] === 'POST') {
    requireCsrf();
    $nama = (string) ($_POST['nama'] ?? '');
    $email = (string) ($_POST['email'] ?? '');
    $wa = (string) ($_POST['no_whatsapp'] ?? '');
    $password = (string) ($_POST['password'] ?? '');
    $role = (string) ($_POST['role'] ?? 'mahasiswa');

    $res = registerUser($nama, $email, $wa, $password, $role);
    if ($res['ok']) {
        setFlash('success', 'Pendaftaran berhasil! Selamat datang di MaKost Majene.');
        redirect(dashboardPathForRole($res['role']));
    }
    $error = $res['message'];
}

$pageTitle = 'Daftar Akun — MaKost Majene';
$activeNav = 'register';
require __DIR__ . '/includes/header.php';
?>
<section class="section">
    <div class="container">
        <div class="auth-wrap card">
            <div class="card-body">
                <h2 style="margin-top:0;">Daftar Akun MaKost</h2>
                <p class="muted small">Pilih peran sebagai Mahasiswa pencari kost atau Mitra Pemilik Kost di Kabupaten Majene.</p>

                <?php if ($error !== ''): ?>
                    <div class="alert alert-error"><?= e($error) ?></div>
                <?php endif; ?>

                <form method="post" action="<?= e(appUrl('register.php')) ?>">
                    <?= csrfField() ?>

                    <div class="form-group">
                        <label for="role">Daftar Sebagai</label>
                        <select id="role" name="role" required>
                            <option value="mahasiswa" <?= $role === 'mahasiswa' ? 'selected' : '' ?>>Mahasiswa (Pencari Kost)</option>
                            <option value="pemilik" <?= $role === 'pemilik' ? 'selected' : '' ?>>Pemilik Kost (Mitra MaKost)</option>
                        </select>
                    </div>

                    <div class="form-group">
                        <label for="nama">Nama Lengkap</label>
                        <input type="text" id="nama" name="nama" value="<?= e($nama) ?>" required placeholder="Contoh: Rafika Putri">
                    </div>

                    <div class="form-group">
                        <label for="email">Email</label>
                        <input type="email" id="email" name="email" value="<?= e($email) ?>" required placeholder="nama@email.com">
                    </div>

                    <div class="form-group">
                        <label for="no_whatsapp">Nomor WhatsApp Aktif</label>
                        <input type="tel" id="no_whatsapp" name="no_whatsapp" value="<?= e($wa) ?>" required placeholder="082190112233">
                    </div>

                    <div class="form-group">
                        <label for="password">Kata Sandi (minimal 6 karakter)</label>
                        <input type="password" id="password" name="password" required minlength="6" placeholder="Buat kata sandi aman">
                    </div>

                    <button type="submit" class="btn btn-primary btn-block">Daftar Sekarang</button>
                </form>

                <p class="small muted mt-2 mb-0" style="text-align:center;">
                    Sudah punya akun? <a href="<?= e(appUrl('login.php')) ?>">Masuk di sini</a>
                </p>
            </div>
        </div>
    </div>
</section>
<?php require __DIR__ . '/includes/footer.php'; ?>
