<?php
declare(strict_types=1);
require_once dirname(__DIR__) . '/includes/init.php';
require_once dirname(__DIR__) . '/includes/booking_service.php';

$user = requireRole('pemilik');
$pdo = db();

// Proses aksi Pemilik: Setujui/Tolak Booking atau Update cepat ketersediaan kamar
if ($_SERVER['REQUEST_METHOD'] === 'POST') {
    requireCsrf();
    $action = (string) ($_POST['action'] ?? '');

    if ($action === 'proses_booking') {
        $bookingId = (int) ($_POST['booking_id'] ?? 0);
        $keputusan = (string) ($_POST['keputusan'] ?? '');
        $catatan = (string) ($_POST['catatan_pemilik'] ?? '');

        $res = prosesPengajuanPemilik((int) $user['id'], $bookingId, $keputusan, $catatan);
        setFlash($res['ok'] ? 'success' : 'error', $res['message']);
        redirect('pemilik/dashboard.php');
    } elseif ($action === 'update_kamar') {
        $kostId = (int) ($_POST['kost_id'] ?? 0);
        $sisaBaru = max(0, (int) ($_POST['sisa_kamar'] ?? 0));

        $kStmt = $pdo->prepare('SELECT id, total_kamar, kuota_dikunci FROM kost WHERE id = :id AND pemilik_id = :pid LIMIT 1');
        $kStmt->execute([':id' => $kostId, ':pid' => $user['id']]);
        $k = $kStmt->fetch();

        if ($k) {
            $sisaFinal = min((int) $k['total_kamar'], max($sisaBaru, (int) $k['kuota_dikunci']));
            $statusKetersediaan = $sisaFinal === 0 ? 'Penuh' : 'Tersedia';
            $upd = $pdo->prepare('UPDATE kost SET sisa_kamar = :sisa, status_ketersediaan = :st WHERE id = :id');
            $upd->execute([':sisa' => $sisaFinal, ':st' => $statusKetersediaan, ':id' => $kostId]);
            setFlash('success', 'Ketersediaan kamar berhasil diperbarui.');
        }
        redirect('pemilik/dashboard.php');
    }
}

// Daftar properti milik pemilik ini
$kostStmt = $pdo->prepare(
    "SELECT k.*, ka.singkatan, ka.nama_kampus,
            (SELECT COUNT(*) FROM kost_foto f WHERE f.kost_id = k.id) AS jml_foto
     FROM kost k
     LEFT JOIN kampus_area ka ON ka.id = k.kampus_area_id
     WHERE k.pemilik_id = :pid
     ORDER BY k.updated_at DESC"
);
$kostStmt->execute([':pid' => $user['id']]);
$kostList = $kostStmt->fetchAll();

// Daftar pengajuan survei & booking masuk
$bookStmt = $pdo->prepare(
    "SELECT bs.*, k.nama_kost, k.sisa_kamar, k.kuota_dikunci, u.nama AS nama_mahasiswa, u.no_whatsapp AS wa_mahasiswa
     FROM booking_survei bs
     JOIN kost k ON k.id = bs.kost_id
     JOIN users u ON u.id = bs.mahasiswa_id
     WHERE k.pemilik_id = :pid
     ORDER BY (bs.status = 'Menunggu') DESC, bs.created_at DESC"
);
$bookStmt->execute([':pid' => $user['id']]);
$bookingList = $bookStmt->fetchAll();

$tayangCount = count(array_filter($kostList, fn($k) => $k['status_verifikasi'] === 'Tayang'));
$revisiCount = count(array_filter($kostList, fn($k) => $k['status_verifikasi'] === 'Perlu Revisi'));
$pendingBookingCount = count(array_filter($bookingList, fn($b) => $b['status'] === 'Menunggu'));

$pageTitle = 'Dashboard Mitra Pemilik Kost — MaKost Majene';
$activeNav = 'dashboard';
require dirname(__DIR__) . '/includes/header.php';
?>

<section class="section">
    <div class="container">
        <div class="section-header">
            <div>
                <h2>Dashboard Mitra — <?= e($user['nama']) ?></h2>
                <p class="muted small mb-0">Kelola properti kost Anda di Majene dan proses pengajuan survei/booking mahasiswa.</p>
            </div>
            <a href="<?= e(appUrl('pemilik/kost_form.php')) ?>" class="btn btn-primary">+ Daftarkan Kost Baru</a>
        </div>

        <div class="stats-grid">
            <div class="stat-card">
                <div class="stat-label">Total Properti</div>
                <div class="stat-value"><?= count($kostList) ?></div>
            </div>
            <div class="stat-card">
                <div class="stat-label">Status Tayang</div>
                <div class="stat-value"><?= $tayangCount ?></div>
            </div>
            <div class="stat-card">
                <div class="stat-label">Perlu Revisi Admin</div>
                <div class="stat-value" style="color:<?= $revisiCount > 0 ? 'var(--danger)' : 'inherit' ?>;"><?= $revisiCount ?></div>
            </div>
            <div class="stat-card">
                <div class="stat-label">Pengajuan Menunggu</div>
                <div class="stat-value" style="color:<?= $pendingBookingCount > 0 ? 'var(--amber)' : 'inherit' ?>;"><?= $pendingBookingCount ?></div>
            </div>
        </div>

        <!-- Tabel Properti Kost -->
        <div class="card mb-2">
            <div class="card-body">
                <h3 style="margin-top:0;">Properti Kost Anda</h3>
                <?php if (empty($kostList)): ?>
                    <p class="muted mb-0">Belum ada kost yang didaftarkan. Klik tombol <strong>+ Daftarkan Kost Baru</strong> untuk memulai.</p>
                <?php else: ?>
                    <div class="table-wrap">
                        <table>
                            <thead>
                                <tr>
                                    <th>Nama Kost &amp; Lokasi</th>
                                    <th>Tipe &amp; Harga</th>
                                    <th>Kamar (Tersedia / Total)</th>
                                    <th>Status Kurasi Admin</th>
                                    <th>Aksi</th>
                                </tr>
                            </thead>
                            <tbody>
                                <?php foreach ($kostList as $k): ?>
                                    <tr>
                                        <td>
                                            <strong><?= e($k['nama_kost']) ?></strong><br>
                                            <span class="small muted">Kel. <?= e($k['kelurahan']) ?>, Kec. <?= e($k['kecamatan']) ?> &bull; <?= (int) $k['jml_foto'] ?> foto</span>
                                            <?php if ($k['status_verifikasi'] === 'Perlu Revisi' && !empty($k['catatan_revisi'])): ?>
                                                <div class="alert alert-error small mt-1 mb-0" style="padding:8px 10px;">
                                                    <strong>Catatan Revisi Admin:</strong> <?= e($k['catatan_revisi']) ?>
                                                </div>
                                            <?php endif; ?>
                                        </td>
                                        <td>
                                            <?= tipeKostBadge($k['tipe']) ?><br>
                                            <strong><?= e(rupiah((int) $k['harga_bulanan'])) ?></strong>/bln
                                        </td>
                                        <td>
                                            <form method="post" action="<?= e(appUrl('pemilik/dashboard.php')) ?>" class="flex-row" style="margin:0;">
                                                <?= csrfField() ?>
                                                <input type="hidden" name="action" value="update_kamar">
                                                <input type="hidden" name="kost_id" value="<?= (int) $k['id'] ?>">
                                                <input type="number" name="sisa_kamar" min="<?= (int) $k['kuota_dikunci'] ?>" max="<?= (int) $k['total_kamar'] ?>" value="<?= (int) $k['sisa_kamar'] ?>" style="width:72px;padding:6px 8px;">
                                                <span class="small muted">/ <?= (int) $k['total_kamar'] ?></span>
                                                <button type="submit" class="btn btn-outline btn-sm">Simpan</button>
                                            </form>
                                            <?php if ((int) $k['kuota_dikunci'] > 0): ?>
                                                <div class="small muted mt-1"><?= (int) $k['kuota_dikunci'] ?> kamar sedang dikunci booking</div>
                                            <?php endif; ?>
                                        </td>
                                        <td><?= statusVerifikasiBadge($k['status_verifikasi']) ?></td>
                                        <td>
                                            <div class="flex-row">
                                                <a href="<?= e(appUrl('pemilik/kost_form.php?id=' . (int) $k['id'])) ?>" class="btn btn-primary btn-sm">
                                                    <?= $k['status_verifikasi'] === 'Perlu Revisi' ? 'Perbaiki & Ajukan Ulang' : 'Edit' ?>
                                                </a>
                                                <a href="<?= e(appUrl('detail.php?slug=' . urlencode($k['slug']))) ?>" class="btn btn-outline btn-sm">Pratinjau</a>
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

        <!-- Tabel Pengajuan Survei & Booking Masuk -->
        <div class="card">
            <div class="card-body">
                <h3 style="margin-top:0;">Permintaan Survei &amp; Booking Kamar Masuk</h3>
                <?php if (empty($bookingList)): ?>
                    <p class="muted mb-0">Belum ada permintaan survei atau booking dari mahasiswa.</p>
                <?php else: ?>
                    <div class="table-wrap">
                        <table>
                            <thead>
                                <tr>
                                    <th>Kode &amp; Mahasiswa</th>
                                    <th>Properti &amp; Jenis</th>
                                    <th>Tanggal Rencana</th>
                                    <th>Status</th>
                                    <th>Keputusan Pemilik</th>
                                </tr>
                            </thead>
                            <tbody>
                                <?php foreach ($bookingList as $b): ?>
                                    <?php
                                    $waMhsMsg = sprintf(
                                        "Halo %s, saya pemilik %s dari MaKost. Terkait pengajuan %s (%s) tanggal %s...",
                                        $b['nama_mahasiswa'],
                                        $b['nama_kost'],
                                        $b['jenis'],
                                        $b['kode_pengajuan'],
                                        $b['tanggal_rencana']
                                    );
                                    ?>
                                    <tr>
                                        <td>
                                            <strong><?= e($b['kode_pengajuan']) ?></strong><br>
                                            <?= e($b['nama_mahasiswa']) ?>
                                            <?php if (!empty($b['catatan_mahasiswa'])): ?>
                                                <div class="small muted">Catatan: "<?= e($b['catatan_mahasiswa']) ?>"</div>
                                            <?php endif; ?>
                                        </td>
                                        <td>
                                            <strong><?= e($b['nama_kost']) ?></strong><br>
                                            <span class="badge <?= $b['jenis'] === 'Booking' ? 'badge-putra' : 'badge-muted' ?>"><?= e($b['jenis']) ?></span>
                                            <?php if (!empty($b['durasi_sewa'])): ?>
                                                <span class="small muted">(<?= e($b['durasi_sewa']) ?>)</span>
                                            <?php endif; ?>
                                        </td>
                                        <td><?= e(date('d M Y', strtotime($b['tanggal_rencana']))) ?></td>
                                        <td><?= statusBookingBadge($b['status']) ?></td>
                                        <td>
                                            <?php if ($b['status'] === 'Menunggu'): ?>
                                                <form method="post" action="<?= e(appUrl('pemilik/dashboard.php')) ?>" style="margin:0;">
                                                    <?= csrfField() ?>
                                                    <input type="hidden" name="action" value="proses_booking">
                                                    <input type="hidden" name="booking_id" value="<?= (int) $b['id'] ?>">
                                                    <input type="text" name="catatan_pemilik" placeholder="Catatan untuk mahasiswa (opsional)" style="margin-bottom:6px;padding:6px 8px;font-size:0.84rem;">
                                                    <div class="flex-row">
                                                        <button type="submit" name="keputusan" value="Disetujui" class="btn btn-primary btn-sm">Setujui</button>
                                                        <button type="submit" name="keputusan" value="Ditolak" class="btn btn-danger btn-sm" onclick="return confirm('Tolak pengajuan ini? Jika Booking, kunci kuota kamar akan dilepas.');">Tolak</button>
                                                        <a href="<?= e(whatsappUrl($b['wa_mahasiswa'], $waMhsMsg)) ?>" target="_blank" rel="noopener noreferrer" class="btn btn-wa btn-sm">WA</a>
                                                    </div>
                                                </form>
                                            <?php else: ?>
                                                <div class="small muted mb-1"><?= e($b['catatan_pemilik'] ?: 'Selesai diproses') ?></div>
                                                <a href="<?= e(whatsappUrl($b['wa_mahasiswa'], $waMhsMsg)) ?>" target="_blank" rel="noopener noreferrer" class="btn btn-wa btn-sm">Hubungi Mahasiswa (WA)</a>
                                            <?php endif; ?>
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
