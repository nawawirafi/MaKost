<?php
declare(strict_types=1);
require_once __DIR__ . '/includes/init.php';

$user = requireLogin();
$pdo = db();

$errors = [];

if ($_SERVER['REQUEST_METHOD'] === 'POST') {
    requireCsrf();
    $action = (string) ($_POST['action'] ?? 'update_profile');

    if ($action === 'update_profile') {
        $nama = trim((string) ($_POST['nama'] ?? ''));
        $wa = normalizeWhatsapp((string) ($_POST['no_whatsapp'] ?? ''));

        if (mb_strlen($nama) < 3) {
            $errors[] = 'Nama lengkap minimal 3 karakter.';
        }
        if (strlen($wa) < 10 || strlen($wa) > 16) {
            $errors[] = 'Nomor WhatsApp tidak valid.';
        }

        if (empty($errors)) {
            $upd = $pdo->prepare('UPDATE users SET nama = :nama, no_whatsapp = :wa WHERE id = :id');
            $upd->execute([':nama' => $nama, ':wa' => $wa, ':id' => $user['id']]);
            setFlash('success', 'Profil Anda berhasil diperbarui.');
            redirect('profil.php');
        }
    } elseif ($action === 'update_password') {
        $currentPass = (string) ($_POST['current_password'] ?? '');
        $newPass = (string) ($_POST['new_password'] ?? '');
        $confirmPass = (string) ($_POST['confirm_password'] ?? '');

        $stmt = $pdo->prepare('SELECT password_hash FROM users WHERE id = :id LIMIT 1');
        $stmt->execute([':id' => $user['id']]);
        $row = $stmt->fetch();

        if (!$row || !password_verify($currentPass, $row['password_hash'])) {
            $errors[] = 'Kata sandi saat ini tidak sesuai.';
        } elseif (strlen($newPass) < 6) {
            $errors[] = 'Kata sandi baru minimal 6 karakter.';
        } elseif ($newPass !== $confirmPass) {
            $errors[] = 'Konfirmasi kata sandi baru tidak cocok.';
        } else {
            $upd = $pdo->prepare('UPDATE users SET password_hash = :hash WHERE id = :id');
            $upd->execute([':hash' => password_hash($newPass, PASSWORD_BCRYPT), ':id' => $user['id']]);
            setFlash('success', 'Kata sandi berhasil diperbarui.');
            redirect('profil.php');
        }
    }
}

$pageTitle = 'Profil Akun — MaKost Majene';
$activeNav = 'profil';
require __DIR__ . '/includes/header.php';
?>

<section class="section">
    <div class="container" style="max-width:780px;">
        <div class="section-header">
            <div>
                <h2>Pengaturan Profil Akun</h2>
                <p class="muted small mb-0">Perbarui nama, nomor WhatsApp aktif, atau kata sandi akun Anda.</p>
            </div>
            <a href="<?= e(appUrl(dashboardPathForRole($user['role']))) ?>" class="btn btn-outline btn-sm">&larr; Kembali ke Dashboard</a>
        </div>

        <?php if (!empty($errors)): ?>
            <div class="alert alert-error">
                <?php foreach ($errors as $err): ?>
                    <div>• <?= e($err) ?></div>
                <?php endforeach; ?>
            </div>
        <?php endif; ?>

        <div class="grid-2">
            <div class="card">
                <div class="card-body">
                    <h3 style="margin-top:0;">Informasi Pribadi</h3>
                    <form method="post" action="<?= e(appUrl('profil.php')) ?>">
                        <?= csrfField() ?>
                        <input type="hidden" name="action" value="update_profile">

                        <div class="form-group">
                            <label>Email Akun</label>
                            <input type="email" value="<?= e($user['email']) ?>" disabled style="background:#f1f5f9;">
                        </div>

                        <div class="form-group">
                            <label>Peran</label>
                            <input type="text" value="<?= e(ucfirst($user['role'])) ?>" disabled style="background:#f1f5f9;">
                        </div>

                        <div class="form-group">
                            <label for="nama">Nama Lengkap</label>
                            <input type="text" id="nama" name="nama" required value="<?= e($user['nama']) ?>">
                        </div>

                        <div class="form-group">
                            <label for="no_whatsapp">Nomor WhatsApp</label>
                            <input type="tel" id="no_whatsapp" name="no_whatsapp" required value="<?= e($user['no_whatsapp']) ?>">
                        </div>

                        <button type="submit" class="btn btn-primary btn-block">Simpan Profil</button>
                    </form>
                </div>
            </div>

            <div class="card">
                <div class="card-body">
                    <h3 style="margin-top:0;">Ubah Kata Sandi</h3>
                    <form method="post" action="<?= e(appUrl('profil.php')) ?>">
                        <?= csrfField() ?>
                        <input type="hidden" name="action" value="update_password">

                        <div class="form-group">
                            <label for="current_password">Kata Sandi Saat Ini</label>
                            <input type="password" id="current_password" name="current_password" required>
                        </div>

                        <div class="form-group">
                            <label for="new_password">Kata Sandi Baru (min. 6 karakter)</label>
                            <input type="password" id="new_password" name="new_password" required minlength="6">
                        </div>

                        <div class="form-group">
                            <label for="confirm_password">Ulangi Kata Sandi Baru</label>
                            <input type="password" id="confirm_password" name="confirm_password" required minlength="6">
                        </div>

                        <button type="submit" class="btn btn-navy btn-block">Perbarui Kata Sandi</button>
                    </form>
                </div>
            </div>
        </div>
    </div>
</section>

<?php require __DIR__ . '/includes/footer.php'; ?>
