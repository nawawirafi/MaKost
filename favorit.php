<?php
declare(strict_types=1);
require_once __DIR__ . '/includes/init.php';

$user = requireRole('mahasiswa');
$pdo = db();

$stmt = $pdo->prepare(
    "SELECT k.*, ka.singkatan, ka.nama_kampus,
            (SELECT file_path FROM kost_foto f WHERE f.kost_id = k.id ORDER BY f.is_utama DESC, f.urutan ASC LIMIT 1) AS foto_utama
     FROM favorit fav
     JOIN kost k ON k.id = fav.kost_id
     LEFT JOIN kampus_area ka ON ka.id = k.kampus_area_id
     WHERE fav.mahasiswa_id = :mhs AND k.status_verifikasi = 'Tayang'
     ORDER BY fav.created_at DESC"
);
$stmt->execute([':mhs' => $user['id']]);
$favoritList = $stmt->fetchAll();

$pageTitle = 'Kost Favorit Saya — MaKost Majene';
$activeNav = 'favorit';
require __DIR__ . '/includes/header.php';
?>

<section class="section">
    <div class="container">
        <div class="section-header">
            <h2>Kost Favorit Saya (<?= count($favoritList) ?>)</h2>
            <a href="<?= e(appUrl('index.php')) ?>" class="btn btn-outline btn-sm">Cari Kost Lainnya</a>
        </div>

        <?php if (empty($favoritList)): ?>
            <div class="card">
                <div class="card-body" style="text-align:center;padding:36px 20px;">
                    <h3 style="margin-top:0;">Belum ada kost favorit tersimpan</h3>
                    <p class="muted">Klik ikon bintang (☆) pada katalog kost untuk menyimpannya agar mudah diakses kembali.</p>
                    <a href="<?= e(appUrl('index.php')) ?>" class="btn btn-primary">Jelajahi Katalog Kost</a>
                </div>
            </div>
        <?php else: ?>
            <div class="kost-grid">
                <?php foreach ($favoritList as $kost): ?>
                    <?php $avail = availableRooms($kost); ?>
                    <article class="kost-card">
                        <a href="<?= e(appUrl('detail.php?slug=' . urlencode($kost['slug']))) ?>" class="kost-thumb">
                            <img src="<?= e(appUrl($kost['foto_utama'] ?: 'assets/img/kost-interior-1.svg')) ?>" alt="<?= e($kost['nama_kost']) ?>">
                            <div class="kost-thumb-badges">
                                <?= tipeKostBadge($kost['tipe']) ?>
                                <span class="badge <?= $avail > 0 ? 'badge-success' : 'badge-danger' ?>">
                                    <?= $avail > 0 ? "Sisa $avail kamar" : 'Penuh' ?>
                                </span>
                            </div>
                        </a>
                        <div class="kost-content">
                            <h3 class="kost-title">
                                <a href="<?= e(appUrl('detail.php?slug=' . urlencode($kost['slug']))) ?>"><?= e($kost['nama_kost']) ?></a>
                            </h3>
                            <div class="kost-meta">
                                <?= e($kost['kelurahan']) ?> &bull; <?= e(formatJarak((int) $kost['jarak_kampus_meter'])) ?> ke <?= e($kost['singkatan'] ?: $kost['nama_kampus']) ?>
                            </div>
                            <div class="kost-price-row">
                                <div class="kost-price"><?= e(rupiah((int) $kost['harga_bulanan'])) ?> <span>/ bln</span></div>
                            </div>
                            <div class="kost-actions">
                                <a href="<?= e(appUrl('detail.php?slug=' . urlencode($kost['slug']))) ?>" class="btn btn-primary btn-sm" style="flex:1;">Detail &amp; Booking</a>
                                <form method="post" action="<?= e(appUrl('api/favorit.php')) ?>" style="margin:0;">
                                    <?= csrfField() ?>
                                    <input type="hidden" name="kost_id" value="<?= (int) $kost['id'] ?>">
                                    <button type="submit" class="btn btn-outline btn-sm">Hapus ★</button>
                                </form>
                            </div>
                        </div>
                    </article>
                <?php endforeach; ?>
            </div>
        <?php endif; ?>
    </div>
</section>

<?php require __DIR__ . '/includes/footer.php'; ?>
