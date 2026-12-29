<?php
declare(strict_types=1);
require_once __DIR__ . '/includes/init.php';

$pdo = db();
$compareIds = getCompareIds();
$kosts = [];
$fasMap = [];
$allFasilitas = $pdo->query('SELECT id, nama FROM fasilitas ORDER BY id ASC')->fetchAll();

if (!empty($compareIds)) {
    $placeholders = implode(',', array_fill(0, count($compareIds), '?'));
    $stmt = $pdo->prepare(
        "SELECT k.*, ka.nama_kampus, ka.singkatan, u.no_whatsapp AS wa_pemilik, u.nama AS nama_pemilik,
                (SELECT file_path FROM kost_foto f WHERE f.kost_id = k.id ORDER BY f.is_utama DESC, f.urutan ASC LIMIT 1) AS foto_utama
         FROM kost k
         JOIN users u ON u.id = k.pemilik_id
         LEFT JOIN kampus_area ka ON ka.id = k.kampus_area_id
         WHERE k.id IN ($placeholders) AND k.status_verifikasi = 'Tayang'"
    );
    $stmt->execute($compareIds);
    $kosts = $stmt->fetchAll();

    if (!empty($kosts)) {
        $fStmt = $pdo->prepare("SELECT kost_id, fasilitas_id FROM kost_fasilitas WHERE kost_id IN ($placeholders)");
        $fStmt->execute($compareIds);
        foreach ($fStmt->fetchAll() as $row) {
            $fasMap[(int) $row['kost_id']][] = (int) $row['fasilitas_id'];
        }
    }
}

$pageTitle = 'Bandingkan Kost (2–3 Pilihan) — MaKost Majene';
$activeNav = 'bandingkan';
require __DIR__ . '/includes/header.php';
?>

<section class="section">
    <div class="container">
        <div class="section-header">
            <div>
                <h2>Bandingkan Kost Berdampingan</h2>
                <p class="muted small mb-0">Bandingkan 2 hingga 3 kost di Kabupaten Majene berdasarkan harga, fasilitas, tipe, jarak kampus, dan sisa kamar.</p>
            </div>
            <?php if (!empty($kosts)): ?>
                <form method="post" action="<?= e(appUrl('api/compare.php')) ?>" style="margin:0;">
                    <?= csrfField() ?>
                    <input type="hidden" name="action" value="clear">
                    <button type="submit" class="btn btn-outline btn-sm">Kosongkan Perbandingan</button>
                </form>
            <?php endif; ?>
        </div>

        <?php if (count($kosts) < 2): ?>
            <div class="card">
                <div class="card-body" style="text-align:center;padding:36px 20px;">
                    <h3 style="margin-top:0;">Pilih minimal 2 kost (maksimal 3) untuk dibandingkan</h3>
                    <p class="muted">Saat ini Anda baru memilih <strong><?= count($kosts) ?></strong> kost. Klik tombol <strong>Bandingkan</strong> pada kartu kost di beranda.</p>
                    <a href="<?= e(appUrl('index.php')) ?>" class="btn btn-primary">Jelajahi Katalog Kost</a>
                </div>
            </div>
        <?php else: ?>
            <div class="card">
                <div class="table-wrap">
                    <table>
                        <thead>
                            <tr>
                                <th style="width:200px;">Kriteria Perbandingan</th>
                                <?php foreach ($kosts as $k): ?>
                                    <th>
                                        <div style="text-transform:none;letter-spacing:0;">
                                            <img src="<?= e(appUrl($k['foto_utama'] ?: 'assets/img/kost-interior-1.svg')) ?>"
                                                 alt="<?= e($k['nama_kost']) ?>"
                                                 style="width:100%;height:130px;object-fit:cover;border-radius:8px;margin-bottom:8px;">
                                            <a href="<?= e(appUrl('detail.php?slug=' . urlencode($k['slug']))) ?>" style="font-size:0.98rem;color:var(--navy);">
                                                <?= e($k['nama_kost']) ?>
                                            </a>
                                        </div>
                                    </th>
                                <?php endforeach; ?>
                            </tr>
                        </thead>
                        <tbody>
                            <tr>
                                <td><strong>Harga Bulanan</strong></td>
                                <?php foreach ($kosts as $k): ?>
                                    <td><strong style="color:var(--teal);font-size:1.05rem;"><?= e(rupiah((int) $k['harga_bulanan'])) ?></strong> / bln</td>
                                <?php endforeach; ?>
                            </tr>
                            <tr>
                                <td><strong>Harga Tahunan</strong></td>
                                <?php foreach ($kosts as $k): ?>
                                    <td><?= e(rupiah($k['harga_tahunan'] ? (int) $k['harga_tahunan'] : null)) ?></td>
                                <?php endforeach; ?>
                            </tr>
                            <tr>
                                <td><strong>Tipe Kost</strong></td>
                                <?php foreach ($kosts as $k): ?>
                                    <td><?= tipeKostBadge($k['tipe']) ?></td>
                                <?php endforeach; ?>
                            </tr>
                            <tr>
                                <td><strong>Area / Kelurahan</strong></td>
                                <?php foreach ($kosts as $k): ?>
                                    <td><?= e($k['kelurahan']) ?>, Kec. <?= e($k['kecamatan']) ?></td>
                                <?php endforeach; ?>
                            </tr>
                            <tr>
                                <td><strong>Jarak ke Kampus Terdekat</strong></td>
                                <?php foreach ($kosts as $k): ?>
                                    <td>
                                        <strong><?= e(formatJarak((int) $k['jarak_kampus_meter'])) ?></strong>
                                        <?php if (!empty($k['singkatan']) || !empty($k['nama_kampus'])): ?>
                                            <br><span class="small muted"><?= e($k['singkatan'] ?: $k['nama_kampus']) ?></span>
                                        <?php endif; ?>
                                    </td>
                                <?php endforeach; ?>
                            </tr>
                            <tr>
                                <td><strong>Sisa Kamar Tersedia</strong></td>
                                <?php foreach ($kosts as $k): ?>
                                    <?php $avail = availableRooms($k); ?>
                                    <td>
                                        <?php if ($avail > 0): ?>
                                            <span class="badge badge-success"><?= $avail ?> kamar tersedia</span>
                                        <?php else: ?>
                                            <span class="badge badge-danger">Penuh</span>
                                        <?php endif; ?>
                                    </td>
                                <?php endforeach; ?>
                            </tr>
                            <?php foreach ($allFasilitas as $fas): ?>
                                <tr>
                                    <td><?= e($fas['nama']) ?></td>
                                    <?php foreach ($kosts as $k): ?>
                                        <?php $has = in_array((int) $fas['id'], $fasMap[(int) $k['id']] ?? [], true); ?>
                                        <td>
                                            <?= $has
                                                ? '<span style="color:var(--success);font-weight:700;">✓ Ada</span>'
                                                : '<span class="muted">—</span>' ?>
                                        </td>
                                    <?php endforeach; ?>
                                </tr>
                            <?php endforeach; ?>
                            <tr>
                                <td><strong>Aksi</strong></td>
                                <?php foreach ($kosts as $k): ?>
                                    <td>
                                        <div class="flex-row">
                                            <a href="<?= e(appUrl('detail.php?slug=' . urlencode($k['slug']))) ?>" class="btn btn-primary btn-sm">Detail / Booking</a>
                                            <form method="post" action="<?= e(appUrl('api/compare.php')) ?>" style="margin:0;">
                                                <?= csrfField() ?>
                                                <input type="hidden" name="kost_id" value="<?= (int) $k['id'] ?>">
                                                <button type="submit" class="btn btn-outline btn-sm">Hapus</button>
                                            </form>
                                        </div>
                                    </td>
                                <?php endforeach; ?>
                            </tr>
                        </tbody>
                    </table>
                </div>
            </div>
        <?php endif; ?>
    </div>
</section>

<?php require __DIR__ . '/includes/footer.php'; ?>
