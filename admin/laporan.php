<?php
declare(strict_types=1);
require_once dirname(__DIR__) . '/includes/init.php';

$admin = requireRole('admin');
$pdo = db();

if ($_SERVER['REQUEST_METHOD'] === 'POST') {
    requireCsrf();
    $lapId = (int) ($_POST['laporan_id'] ?? 0);
    $status = (string) ($_POST['status'] ?? 'Ditinjau');
    $tanggapan = trim((string) ($_POST['tanggapan_admin'] ?? ''));
    $turunkanKost = !empty($_POST['turunkan_kost']);

    if ($lapId > 0 && in_array($status, ['Baru', 'Ditinjau', 'Selesai'], true)) {
        $lStmt = $pdo->prepare('SELECT kost_id FROM laporan_pengguna WHERE id = :id LIMIT 1');
        $lStmt->execute([':id' => $lapId]);
        $lap = $lStmt->fetch();

        if ($lap) {
            $upd = $pdo->prepare('UPDATE laporan_pengguna SET status = :st, tanggapan_admin = :tang WHERE id = :id');
            $upd->execute([
                ':st' => $status,
                ':tang' => $tanggapan !== '' ? $tanggapan : null,
                ':id' => $lapId,
            ]);

            if ($turunkanKost) {
                $updK = $pdo->prepare(
                    "UPDATE kost SET status_verifikasi = 'Perlu Revisi', catatan_revisi = :cat, verified_by = :adm WHERE id = :kid"
                );
                $updK->execute([
                    ':cat' => 'Ditangguhkan sementara berdasarkan laporan pengguna: ' . ($tanggapan ?: 'Mohon periksa dan perbarui keakuratan data kost.'),
                    ':adm' => $admin['id'],
                    ':kid' => (int) $lap['kost_id'],
                ]);
            }

            setFlash('success', 'Status laporan pengguna berhasil diperbarui.');
        }
    }
    redirect('admin/laporan.php');
}

$laporanList = $pdo->query(
    "SELECT lp.*, k.nama_kost, k.slug, k.status_verifikasi, u.nama AS nama_pelapor, u.email AS email_pelapor
     FROM laporan_pengguna lp
     JOIN kost k ON k.id = lp.kost_id
     JOIN users u ON u.id = lp.pelapor_id
     ORDER BY (lp.status = 'Baru') DESC, lp.created_at DESC"
)->fetchAll();

$pageTitle = 'Laporan Pengguna — Admin MaKost';
$activeNav = 'laporan';
require dirname(__DIR__) . '/includes/header.php';
?>

<section class="section">
    <div class="container">
        <div class="section-header">
            <div>
                <h2>Pemantauan Laporan Pengguna</h2>
                <p class="muted small mb-0">Tinjau laporan ketidaksesuaian data, foto, atau dugaan penipuan dari pengguna MaKost.</p>
            </div>
            <a href="<?= e(appUrl('admin/dashboard.php')) ?>" class="btn btn-outline btn-sm">&larr; Kembali ke Kurasi Kost</a>
        </div>

        <div class="card">
            <div class="card-body">
                <?php if (empty($laporanList)): ?>
                    <p class="muted mb-0">Belum ada laporan pengguna.</p>
                <?php else: ?>
                    <div class="table-wrap">
                        <table>
                            <thead>
                                <tr>
                                    <th>Kost Dilaporkan</th>
                                    <th>Pelapor &amp; Kategori</th>
                                    <th>Isi Laporan</th>
                                    <th>Status</th>
                                    <th>Tindak Lanjut Admin</th>
                                </tr>
                            </thead>
                            <tbody>
                                <?php foreach ($laporanList as $lp): ?>
                                    <tr>
                                        <td>
                                            <a href="<?= e(appUrl('detail.php?slug=' . urlencode($lp['slug']))) ?>" target="_blank">
                                                <strong><?= e($lp['nama_kost']) ?></strong>
                                            </a><br>
                                            <?= statusVerifikasiBadge($lp['status_verifikasi']) ?>
                                        </td>
                                        <td class="small">
                                            <strong><?= e($lp['nama_pelapor']) ?></strong><br>
                                            <span class="badge badge-warning"><?= e($lp['kategori']) ?></span>
                                        </td>
                                        <td class="small"><?= e($lp['deskripsi']) ?></td>
                                        <td>
                                            <span class="badge <?= $lp['status'] === 'Selesai' ? 'badge-success' : ($lp['status'] === 'Baru' ? 'badge-danger' : 'badge-warning') ?>">
                                                <?= e($lp['status']) ?>
                                            </span>
                                        </td>
                                        <td style="min-width:260px;">
                                            <form method="post" action="<?= e(appUrl('admin/laporan.php')) ?>" style="margin:0;">
                                                <?= csrfField() ?>
                                                <input type="hidden" name="laporan_id" value="<?= (int) $lp['id'] ?>">
                                                <select name="status" style="margin-bottom:6px;padding:6px 8px;font-size:0.84rem;">
                                                    <option value="Baru" <?= $lp['status'] === 'Baru' ? 'selected' : '' ?>>Baru</option>
                                                    <option value="Ditinjau" <?= $lp['status'] === 'Ditinjau' ? 'selected' : '' ?>>Ditinjau</option>
                                                    <option value="Selesai" <?= $lp['status'] === 'Selesai' ? 'selected' : '' ?>>Selesai</option>
                                                </select>
                                                <input type="text" name="tanggapan_admin" value="<?= e($lp['tanggapan_admin'] ?? '') ?>" placeholder="Tanggapan admin..." style="margin-bottom:6px;padding:6px 8px;font-size:0.84rem;">
                                                <label class="small" style="display:flex;align-items:center;gap:6px;margin-bottom:8px;font-weight:500;">
                                                    <input type="checkbox" name="turunkan_kost" value="1" style="width:auto;">
                                                    Turunkan kost ke status Perlu Revisi
                                                </label>
                                                <button type="submit" class="btn btn-primary btn-sm">Simpan Tindak Lanjut</button>
                                            </form>
                                        </td>
                                    </tr>
                                <?php endforeach; ?>
                            </tbody>
                        </table>
                    </div>
                <?php endif; ?>
            </div>
        </div>
    </div>
</section>

<?php require dirname(__DIR__) . '/includes/footer.php'; ?>
