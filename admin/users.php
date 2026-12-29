<?php
declare(strict_types=1);
require_once dirname(__DIR__) . '/includes/init.php';

$admin = requireRole('admin');
$pdo = db();

if ($_SERVER['REQUEST_METHOD'] === 'POST') {
    requireCsrf();
    $targetId = (int) ($_POST['user_id'] ?? 0);
    $newActive = (int) ($_POST['is_active'] ?? 1) === 1 ? 1 : 0;

    if ($targetId > 0 && $targetId !== (int) $admin['id']) {
        $upd = $pdo->prepare('UPDATE users SET is_active = :act WHERE id = :id');
        $upd->execute([':act' => $newActive, ':id' => $targetId]);
        setFlash('success', $newActive === 1 ? 'Akun pengguna diaktifkan kembali.' : 'Akun pengguna berhasil dinonaktifkan.');
    } else {
        setFlash('warning', 'Tidak dapat mengubah status akun Admin yang sedang aktif.');
    }
    redirect('admin/users.php');
}

$roleFilter = (string) ($_GET['role'] ?? 'semua');
$allowed = ['semua', 'mahasiswa', 'pemilik', 'admin'];
if (!in_array($roleFilter, $allowed, true)) {
    $roleFilter = 'semua';
}

$sql = 'SELECT u.*,
               (SELECT COUNT(*) FROM kost k WHERE k.pemilik_id = u.id) AS jml_kost,
               (SELECT COUNT(*) FROM booking_survei bs WHERE bs.mahasiswa_id = u.id) AS jml_booking
        FROM users u';
$params = [];
if ($roleFilter !== 'semua') {
    $sql .= ' WHERE u.role = :role';
    $params[':role'] = $roleFilter;
}
$sql .= ' ORDER BY u.created_at DESC';

$stmt = $pdo->prepare($sql);
$stmt->execute($params);
$users = $stmt->fetchAll();

$pageTitle = 'Kelola Pengguna — Admin MaKost';
$activeNav = 'users';
require dirname(__DIR__) . '/includes/header.php';
?>

<section class="section">
    <div class="container">
        <div class="section-header">
            <div>
                <h2>Kelola Pengguna MaKost</h2>
                <p class="muted small mb-0">Pantau akun Mahasiswa, Mitra Pemilik Kost, dan Admin MaKost.</p>
            </div>
            <a href="<?= e(appUrl('admin/dashboard.php')) ?>" class="btn btn-outline btn-sm">&larr; Kembali ke Kurasi Kost</a>
        </div>

        <div class="flex-row mb-2">
            <?php foreach ($allowed as $tab): ?>
                <a href="<?= e(appUrl('admin/users.php?role=' . urlencode($tab))) ?>"
                   class="btn btn-sm <?= $roleFilter === $tab ? 'btn-navy' : 'btn-outline' ?>">
                    <?= e(ucfirst($tab)) ?>
                </a>
            <?php endforeach; ?>
        </div>

        <div class="card">
            <div class="card-body">
                <div class="table-wrap">
                    <table>
                        <thead>
                            <tr>
                                <th>Nama &amp; Email</th>
                                <th>WhatsApp</th>
                                <th>Peran</th>
                                <th>Aktivitas</th>
                                <th>Status</th>
                                <th>Aksi</th>
                            </tr>
                        </thead>
                        <tbody>
                            <?php foreach ($users as $u): ?>
                                <tr>
                                    <td>
                                        <strong><?= e($u['nama']) ?></strong><br>
                                        <span class="small muted"><?= e($u['email']) ?></span>
                                    </td>
                                    <td class="small"><?= e($u['no_whatsapp']) ?></td>
                                    <td><span class="badge badge-muted"><?= e(ucfirst($u['role'])) ?></span></td>
                                    <td class="small">
                                        <?php if ($u['role'] === 'pemilik'): ?>
                                            <?= (int) $u['jml_kost'] ?> properti kost
                                        <?php elseif ($u['role'] === 'mahasiswa'): ?>
                                            <?= (int) $u['jml_booking'] ?> pengajuan survei/booking
                                        <?php else: ?>
                                            Administrator
                                        <?php endif; ?>
                                    </td>
                                    <td>
                                        <?= (int) $u['is_active'] === 1
                                            ? '<span class="badge badge-success">Aktif</span>'
                                            : '<span class="badge badge-danger">Nonaktif</span>' ?>
                                    </td>
                                    <td>
                                        <?php if ((int) $u['id'] !== (int) $admin['id']): ?>
                                            <form method="post" action="<?= e(appUrl('admin/users.php')) ?>" style="margin:0;">
                                                <?= csrfField() ?>
                                                <input type="hidden" name="user_id" value="<?= (int) $u['id'] ?>">
                                                <?php if ((int) $u['is_active'] === 1): ?>
                                                    <input type="hidden" name="is_active" value="0">
                                                    <button type="submit" class="btn btn-danger btn-sm" onclick="return confirm('Nonaktifkan akun ini?');">Nonaktifkan</button>
                                                <?php else: ?>
                                                    <input type="hidden" name="is_active" value="1">
                                                    <button type="submit" class="btn btn-primary btn-sm">Aktifkan</button>
                                                <?php endif; ?>
                                            </form>
                                        <?php else: ?>
                                            <span class="small muted">Akun Anda</span>
                                        <?php endif; ?>
                                    </td>
                                </tr>
                            <?php endforeach; ?>
                        </tbody>
                    </table>
                </div>
            </div>
        </div>
    </div>
</section>

<?php require dirname(__DIR__) . '/includes/footer.php'; ?>
