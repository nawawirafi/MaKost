<?php
declare(strict_types=1);
require_once dirname(__DIR__) . '/includes/init.php';
require_once dirname(__DIR__) . '/includes/booking_service.php';

$user = requireRole('mahasiswa');
$pdo = db();

if ($_SERVER['REQUEST_METHOD'] === 'POST') {
    requireCsrf();
    $action = (string) ($_POST['action'] ?? '');
    if ($action === 'batalkan') {
        $bookingId = (int) ($_POST['booking_id'] ?? 0);
        $res = batalkanPengajuanMahasiswa((int) $user['id'], $bookingId);
        setFlash($res['ok'] ? 'success' : 'error', $res['message']);
        redirect('mahasiswa/dashboard.php');
    }
}

$stmt = $pdo->prepare(
    "SELECT bs.*, k.nama_kost, k.slug, k.kelurahan, k.harga_bulanan, u.nama AS nama_pemilik, u.no_whatsapp AS wa_pemilik
     FROM booking_survei bs
     JOIN kost k ON k.id = bs.kost_id
     JOIN users u ON u.id = k.pemilik_id
     WHERE bs.mahasiswa_id = :mhs
     ORDER BY bs.created_at DESC"
);
$stmt->execute([':mhs' => $user['id']]);
$pengajuanList = $stmt->fetchAll();

$favCountStmt = $pdo->prepare('SELECT COUNT(*) FROM favorit WHERE mahasiswa_id = :mhs');
$favCountStmt->execute([':mhs' => $user['id']]);
$favCount = (int) $favCountStmt->fetchColumn();

$menungguCount = count(array_filter($pengajuanList, fn($p) => $p['status'] === 'Menunggu'));
$disetujuiCount = count(array_filter($pengajuanList, fn($p) => $p['status'] === 'Disetujui'));

$pageTitle = 'Pengajuan Saya — Mahasiswa MaKost';
$activeNav = 'dashboard';
require dirname(__DIR__) . '/includes/header.php';
?>

<section class="section">
    <div class="container">
        <div class="section-header">
            <div>
                <h2>Dashboard Mahasiswa — <?= e($user['nama']) ?></h2>
                <p class="muted small mb-0">Pantau status pengajuan jadwal survei dan booking kamar Anda di Majene.</p>
            </div>
            <a href="<?= e(appUrl('index.php')) ?>" class="btn btn-primary btn-sm">Cari Kost Baru</a>
        </div>

        <div class="stats-grid">
            <div class="stat-card">
                <div class="stat-label">Total Pengajuan</div>
                <div class="stat-value"><?= count($pengajuanList) ?></div>
            </div>
            <div class="stat-card">
                <div class="stat-label">Menunggu Konfirmasi</div>
                <div class="stat-value"><?= $menungguCount ?></div>
            </div>
            <div class="stat-card">
                <div class="stat-label">Disetujui</div>
                <div class="stat-value"><?= $disetujuiCount ?></div>
            </div>
            <div class="stat-card">
                <div class="stat-label">Kost Favorit</div>
                <div class="stat-value"><?= $favCount ?></div>
            </div>
        </div>

        <div class="card">
            <div class="card-body">
                <h3 style="margin-top:0;">Riwayat Pengajuan Survei &amp; Booking Kamar</h3>
                <?php if (empty($pengajuanList)): ?>
                    <p class="muted mb-0">Anda belum mengajukan survei atau booking kamar. Silakan pilih kost di <a href="<?= e(appUrl('index.php')) ?>">katalog utama</a>.</p>
                <?php else: ?>
                    <div class="table-wrap">
                        <table>
                            <thead>
                                <tr>
                                    <th>Kode &amp; Kost</th>
                                    <th>Jenis</th>
                                    <th>Tgl Rencana</th>
                                    <th>Status</th>
                                    <th>Catatan Pemilik</th>
                                    <th>Aksi</th>
                                </tr>
                            </thead>
                            <tbody>
                                <?php foreach ($pengajuanList as $p): ?>
                                    <?php
                                    $waMsg = sprintf(
                                        "Halo %s, saya %s dari MaKost terkait pengajuan %s (%s) untuk %s tanggal %s.",
                                        $p['nama_pemilik'],
                                        $user['nama'],
                                        $p['jenis'],
                                        $p['kode_pengajuan'],
                                        $p['nama_kost'],
                                        $p['tanggal_rencana']
                                    );
                                    ?>
                                    <tr>
                                        <td>
                                            <strong><?= e($p['kode_pengajuan']) ?></strong><br>
                                            <a href="<?= e(appUrl('detail.php?slug=' . urlencode($p['slug']))) ?>"><?= e($p['nama_kost']) ?></a>
                                            <div class="small muted"><?= e($p['kelurahan']) ?></div>
                                        </td>
                                        <td>
                                            <strong><?= e($p['jenis']) ?></strong>
                                            <?php if (!empty($p['durasi_sewa'])): ?>
                                                <div class="small muted"><?= e($p['durasi_sewa']) ?></div>
                                            <?php endif; ?>
                                        </td>
                                        <td><?= e(date('d M Y', strtotime($p['tanggal_rencana']))) ?></td>
                                        <td><?= statusBookingBadge($p['status']) ?></td>
                                        <td class="small"><?= e($p['catatan_pemilik'] ?: '-') ?></td>
                                        <td>
                                            <div class="flex-row">
                                                <a href="<?= e(appUrl('mahasiswa/bukti.php?id=' . (int) $p['id'])) ?>" class="btn btn-outline btn-sm">Bukti</a>
                                                <a href="<?= e(whatsappUrl($p['wa_pemilik'], $waMsg)) ?>" target="_blank" rel="noopener noreferrer" class="btn btn-wa btn-sm">
                                                    WhatsApp
                                                </a>
                                                <?php if ($p['status'] === 'Menunggu'): ?>
                                                    <form method="post" action="<?= e(appUrl('mahasiswa/dashboard.php')) ?>" style="margin:0;" onsubmit="return confirm('Batalkan pengajuan ini? Jika berupa Booking, kuota kamar yang dikunci akan dilepas kembali.');">
                                                        <?= csrfField() ?>
                                                        <input type="hidden" name="action" value="batalkan">
                                                        <input type="hidden" name="booking_id" value="<?= (int) $p['id'] ?>">
                                                        <button type="submit" class="btn btn-outline btn-sm">Batalkan</button>
                                                    </form>
                                                <?php endif; ?>
                                            </div>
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
