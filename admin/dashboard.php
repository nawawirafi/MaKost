<?php
declare(strict_types=1);
require_once dirname(__DIR__) . '/includes/init.php';

$admin = requireRole('admin');
$pdo = db();

// Proses Kurasi Pre-Listing Kost (Flowchart 1: Disetujui -> Tayang | Tidak -> Perlu Revisi + catatan)
if ($_SERVER['REQUEST_METHOD'] === 'POST') {
    requireCsrf();
    $kostId = (int) ($_POST['kost_id'] ?? 0);
    $keputusan = (string) ($_POST['keputusan'] ?? '');
    $catatan = trim((string) ($_POST['catatan_revisi'] ?? ''));

    if ($kostId > 0 && in_array($keputusan, ['Tayang', 'Perlu Revisi'], true)) {
        if ($keputusan === 'Perlu Revisi' && mb_strlen($catatan) < 5) {
            setFlash('error', 'Catatan revisi wajib diisi (minimal 5 karakter) agar Pemilik Kost tahu bagian yang harus diperbaiki.');
        } else {
            $upd = $pdo->prepare(
                'UPDATE kost
                 SET status_verifikasi = :st, catatan_revisi = :cat, verified_by = :adm, verified_at = NOW()
                 WHERE id = :id'
            );
            $upd->execute([
                ':st' => $keputusan,
                ':cat' => $keputusan === 'Perlu Revisi' ? $catatan : null,
                ':adm' => $admin['id'],
                ':id' => $kostId,
            ]);
            setFlash(
                'success',
                $keputusan === 'Tayang'
                    ? 'Kost disetujui dan sekarang berstatus Tayang di katalog mahasiswa Majene.'
                    : 'Kost dikembalikan ke Pemilik dengan status Perlu Revisi.'
            );
        }
    }
    redirect('admin/dashboard.php');
}

// Statistik ringkasan
$stats = [
    'pending' => (int) $pdo->query("SELECT COUNT(*) FROM kost WHERE status_verifikasi = 'Menunggu Verifikasi'")->fetchColumn(),
    'tayang'  => (int) $pdo->query("SELECT COUNT(*) FROM kost WHERE status_verifikasi = 'Tayang'")->fetchColumn(),
    'revisi'  => (int) $pdo->query("SELECT COUNT(*) FROM kost WHERE status_verifikasi = 'Perlu Revisi'")->fetchColumn(),
    'laporan' => (int) $pdo->query("SELECT COUNT(*) FROM laporan_pengguna WHERE status != 'Selesai'")->fetchColumn(),
];

$filterStatus = (string) ($_GET['status'] ?? 'Menunggu Verifikasi');
$allowedFilter = ['Menunggu Verifikasi', 'Perlu Revisi', 'Tayang', 'Semua'];
if (!in_array($filterStatus, $allowedFilter, true)) {
    $filterStatus = 'Menunggu Verifikasi';
}

$sql = "SELECT k.*, u.nama AS nama_pemilik, u.no_whatsapp AS wa_pemilik, ka.singkatan, ka.nama_kampus,
               (SELECT COUNT(*) FROM kost_foto f WHERE f.kost_id = k.id) AS jml_foto
        FROM kost k
        JOIN users u ON u.id = k.pemilik_id
        LEFT JOIN kampus_area ka ON ka.id = k.kampus_area_id";
$params = [];
if ($filterStatus !== 'Semua') {
    $sql .= ' WHERE k.status_verifikasi = :st';
    $params[':st'] = $filterStatus;
}
$sql .= " ORDER BY (k.status_verifikasi = 'Menunggu Verifikasi') DESC, k.updated_at DESC";

$stmt = $pdo->prepare($sql);
$stmt->execute($params);
$kostList = $stmt->fetchAll();

$pageTitle = 'Panel Kurasi Admin — MaKost Majene';
$activeNav = 'dashboard';
require dirname(__DIR__) . '/includes/header.php';
?>

<section class="section">
    <div class="container">
        <div class="section-header">
            <div>
                <h2>Panel Kurasi Admin MaKost</h2>
                <p class="muted small mb-0">Verifikasi keaslian data, foto, dan alamat kost di Kabupaten Majene sebelum tayang.</p>
            </div>
            <div class="flex-row">
                <a href="<?= e(appUrl('admin/kampus_area.php')) ?>" class="btn btn-outline btn-sm">Kelola Kampus &amp; Area</a>
                <a href="<?= e(appUrl('admin/laporan.php')) ?>" class="btn btn-outline btn-sm">
                    Laporan Pengguna <?= $stats['laporan'] > 0 ? '(' . $stats['laporan'] . ')' : '' ?>
                </a>
            </div>
        </div>

        <div class="stats-grid">
            <div class="stat-card">
                <div class="stat-label">Menunggu Verifikasi</div>
                <div class="stat-value" style="color:var(--amber);"><?= $stats['pending'] ?></div>
            </div>
            <div class="stat-card">
                <div class="stat-label">Kost Tayang</div>
                <div class="stat-value" style="color:var(--teal);"><?= $stats['tayang'] ?></div>
            </div>
            <div class="stat-card">
                <div class="stat-label">Perlu Revisi</div>
                <div class="stat-value" style="color:var(--danger);"><?= $stats['revisi'] ?></div>
            </div>
            <div class="stat-card">
                <div class="stat-label">Laporan Aktif</div>
                <div class="stat-value"><?= $stats['laporan'] ?></div>
            </div>
        </div>

        <div class="flex-row mb-2">
            <?php foreach ($allowedFilter as $tab): ?>
                <a href="<?= e(appUrl('admin/dashboard.php?status=' . urlencode($tab))) ?>"
                   class="btn btn-sm <?= $filterStatus === $tab ? 'btn-navy' : 'btn-outline' ?>">
                    <?= e($tab) ?>
                </a>
            <?php endforeach; ?>
        </div>

        <div class="card">
            <div class="card-body">
                <h3 style="margin-top:0;">Daftar Kurasi Kost (<?= e($filterStatus) ?>)</h3>
                <?php if (empty($kostList)): ?>
                    <p class="muted mb-0">Tidak ada data kost pada kategori ini.</p>
                <?php else: ?>
                    <div class="table-wrap">
                        <table>
                            <thead>
                                <tr>
                                    <th>Properti &amp; Pemilik</th>
                                    <th>Lokasi Majene</th>
                                    <th>Harga &amp; Kamar</th>
                                    <th>Status</th>
                                    <th>Keputusan Kurasi Admin</th>
                                </tr>
                            </thead>
                            <tbody>
                                <?php foreach ($kostList as $k): ?>
                                    <tr>
                                        <td>
                                            <a href="<?= e(appUrl('detail.php?slug=' . urlencode($k['slug']))) ?>" target="_blank">
                                                <strong><?= e($k['nama_kost']) ?></strong>
                                            </a><br>
                                            <?= tipeKostBadge($k['tipe']) ?>
                                            <span class="small muted">&bull; <?= (int) $k['jml_foto'] ?> foto</span>
                                            <div class="small muted mt-1">Pemilik: <?= e($k['nama_pemilik']) ?> (<?= e($k['wa_pemilik']) ?>)</div>
                                        </td>
                                        <td class="small">
                                            <?= e($k['alamat']) ?><br>
                                            <strong>Kel. <?= e($k['kelurahan']) ?>, Kec. <?= e($k['kecamatan']) ?></strong><br>
                                            Jarak: <?= e(formatJarak((int) $k['jarak_kampus_meter'])) ?> ke <?= e($k['singkatan'] ?: $k['nama_kampus'] ?: '-') ?>
                                        </td>
                                        <td class="small">
                                            <strong><?= e(rupiah((int) $k['harga_bulanan'])) ?></strong>/bln<br>
                                            Sisa <?= (int) $k['sisa_kamar'] ?> / <?= (int) $k['total_kamar'] ?> kamar
                                        </td>
                                        <td>
                                            <?= statusVerifikasiBadge($k['status_verifikasi']) ?>
                                            <?php if (!empty($k['catatan_revisi'])): ?>
                                                <div class="small muted mt-1">Catatan: <?= e($k['catatan_revisi']) ?></div>
                                            <?php endif; ?>
                                        </td>
                                        <td style="min-width:260px;">
                                            <form method="post" action="<?= e(appUrl('admin/dashboard.php')) ?>" style="margin:0;">
                                                <?= csrfField() ?>
                                                <input type="hidden" name="kost_id" value="<?= (int) $k['id'] ?>">
                                                <input type="text" name="catatan_revisi" placeholder="Catatan revisi (wajib jika minta revisi)" style="margin-bottom:6px;padding:6px 8px;font-size:0.84rem;">
                                                <div class="flex-row">
                                                    <?php if ($k['status_verifikasi'] !== 'Tayang'): ?>
                                                        <button type="submit" name="keputusan" value="Tayang" class="btn btn-primary btn-sm">Setujui (Tayang)</button>
                                                    <?php endif; ?>
                                                    <button type="submit" name="keputusan" value="Perlu Revisi" class="btn btn-danger btn-sm">Perlu Revisi</button>
                                                    <a href="<?= e(appUrl('detail.php?slug=' . urlencode($k['slug']))) ?>" target="_blank" class="btn btn-outline btn-sm">Tinjau</a>
                                                </div>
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
