<?php
declare(strict_types=1);
require_once __DIR__ . '/includes/init.php';

$pdo = db();
$user = currentUser();

// Ambil master kampus/area & fasilitas untuk filter
$kampusList = $pdo->query('SELECT id, nama_kampus, singkatan, kelurahan, kecamatan FROM kampus_area ORDER BY nama_kampus ASC')->fetchAll();
$fasilitasList = $pdo->query('SELECT id, nama FROM fasilitas ORDER BY id ASC')->fetchAll();

// Parameter filter pencarian (Flowchart 2)
$q = trim((string) ($_GET['q'] ?? ''));
$kampusId = (int) ($_GET['kampus_id'] ?? 0);
$tipe = (string) ($_GET['tipe'] ?? '');
$maxJarak = (int) ($_GET['max_jarak'] ?? 0);
$hargaMin = (int) ($_GET['harga_min'] ?? 0);
$hargaMax = (int) ($_GET['harga_max'] ?? 0);
$selectedFas = array_values(array_unique(array_filter(array_map('intval', (array) ($_GET['fasilitas'] ?? [])), fn($v) => $v > 0)));

$where = ["k.status_verifikasi = 'Tayang'"];
$params = [];

if ($q !== '') {
    $where[] = '(k.nama_kost LIKE :q1 OR k.kelurahan LIKE :q2 OR k.kecamatan LIKE :q3 OR k.alamat LIKE :q4)';
    $like = '%' . $q . '%';
    $params[':q1'] = $like;
    $params[':q2'] = $like;
    $params[':q3'] = $like;
    $params[':q4'] = $like;
}
if ($kampusId > 0) {
    $where[] = 'k.kampus_area_id = :kampus_id';
    $params[':kampus_id'] = $kampusId;
}
if (in_array($tipe, ['Putra', 'Putri', 'Campur'], true)) {
    $where[] = 'k.tipe = :tipe';
    $params[':tipe'] = $tipe;
}
if ($maxJarak > 0) {
    $where[] = 'k.jarak_kampus_meter <= :max_jarak';
    $params[':max_jarak'] = $maxJarak;
}
if ($hargaMin > 0) {
    $where[] = 'k.harga_bulanan >= :harga_min';
    $params[':harga_min'] = $hargaMin;
}
if ($hargaMax > 0) {
    $where[] = 'k.harga_bulanan <= :harga_max';
    $params[':harga_max'] = $hargaMax;
}
if (!empty($selectedFas)) {
    foreach ($selectedFas as $idx => $fid) {
        $key = ':fas_' . $idx;
        $where[] = "EXISTS (SELECT 1 FROM kost_fasilitas kf WHERE kf.kost_id = k.id AND kf.fasilitas_id = $key)";
        $params[$key] = $fid;
    }
}

$sql = "SELECT k.*, ka.nama_kampus, ka.singkatan,
               (SELECT file_path FROM kost_foto f WHERE f.kost_id = k.id ORDER BY f.is_utama DESC, f.urutan ASC LIMIT 1) AS foto_utama
        FROM kost k
        LEFT JOIN kampus_area ka ON ka.id = k.kampus_area_id
        WHERE " . implode(' AND ', $where) . "
        ORDER BY (k.sisa_kamar - k.kuota_dikunci > 0) DESC, k.jarak_kampus_meter ASC, k.harga_bulanan ASC";

$stmt = $pdo->prepare($sql);
$stmt->execute($params);
$kostList = $stmt->fetchAll();

// Ambil fasilitas tiap kost dalam 1 query agar efisien
$kostFasMap = [];
if (!empty($kostList)) {
    $kostIds = array_column($kostList, 'id');
    $placeholders = implode(',', array_fill(0, count($kostIds), '?'));
    $fStmt = $pdo->prepare(
        "SELECT kf.kost_id, f.nama
         FROM kost_fasilitas kf
         JOIN fasilitas f ON f.id = kf.fasilitas_id
         WHERE kf.kost_id IN ($placeholders)
         ORDER BY f.id ASC"
    );
    $fStmt->execute($kostIds);
    foreach ($fStmt->fetchAll() as $row) {
        $kostFasMap[(int) $row['kost_id']][] = $row['nama'];
    }
}

// Ambil daftar favorit mahasiswa saat ini
$favoritIds = [];
if ($user && $user['role'] === 'mahasiswa') {
    $favStmt = $pdo->prepare('SELECT kost_id FROM favorit WHERE mahasiswa_id = :mhs');
    $favStmt->execute([':mhs' => $user['id']]);
    $favoritIds = array_map('intval', array_column($favStmt->fetchAll(), 'kost_id'));
}

$compareIds = getCompareIds();

$pageTitle = 'MaKost — Cari Kost Mahasiswa Terverifikasi di Kabupaten Majene';
$activeNav = 'beranda';
require __DIR__ . '/includes/header.php';
?>

<section class="hero">
    <div class="container">
        <span class="hero-eyebrow">Kabupaten Majene • Kurasi Admin • Anti-Double-Booking</span>
        <h1>Temukan Kost Mahasiswa Terverifikasi di Majene</h1>
        <p>
            Cari kost dekat UNSULBAR, STAIN Majene, STIKES, dan pusat kota. Bandingkan hingga 3 kost sekaligus,
            ajukan jadwal survei atau booking kamar tanpa khawatir pemesanan ganda.
        </p>

        <form method="get" action="<?= e(appUrl('index.php')) ?>" class="filter-card">
            <div class="filter-grid">
                <div class="form-group">
                    <label for="q">Kata Kunci / Kelurahan</label>
                    <input type="text" id="q" name="q" value="<?= e($q) ?>" placeholder="Nama kost, Tande Timur, Totoli, Lembang...">
                </div>

                <div class="form-group">
                    <label for="kampus_id">Kampus / Area Majene</label>
                    <select id="kampus_id" name="kampus_id">
                        <option value="0">Semua Kampus & Area</option>
                        <?php foreach ($kampusList as $k): ?>
                            <option value="<?= (int) $k['id'] ?>" <?= $kampusId === (int) $k['id'] ? 'selected' : '' ?>>
                                <?= e($k['singkatan'] ?: $k['nama_kampus']) ?> — <?= e($k['kelurahan']) ?>
                            </option>
                        <?php endforeach; ?>
                    </select>
                </div>

                <div class="form-group">
                    <label for="tipe">Tipe Kost</label>
                    <select id="tipe" name="tipe">
                        <option value="">Semua Tipe</option>
                        <option value="Putra" <?= $tipe === 'Putra' ? 'selected' : '' ?>>Putra</option>
                        <option value="Putri" <?= $tipe === 'Putri' ? 'selected' : '' ?>>Putri</option>
                        <option value="Campur" <?= $tipe === 'Campur' ? 'selected' : '' ?>>Campur</option>
                    </select>
                </div>

                <div class="form-group">
                    <label for="max_jarak">Jarak Maks ke Kampus</label>
                    <select id="max_jarak" name="max_jarak">
                        <option value="0">Bebas Jarak</option>
                        <option value="300" <?= $maxJarak === 300 ? 'selected' : '' ?>>&le; 300 m (Jalan kaki)</option>
                        <option value="500" <?= $maxJarak === 500 ? 'selected' : '' ?>>&le; 500 m</option>
                        <option value="1000" <?= $maxJarak === 1000 ? 'selected' : '' ?>>&le; 1 km</option>
                        <option value="2000" <?= $maxJarak === 2000 ? 'selected' : '' ?>>&le; 2 km</option>
                    </select>
                </div>

                <div class="form-group">
                    <label for="harga_max">Harga Maks / Bulan</label>
                    <select id="harga_max" name="harga_max">
                        <option value="0">Semua Harga</option>
                        <option value="600000" <?= $hargaMax === 600000 ? 'selected' : '' ?>>&le; Rp 600.000</option>
                        <option value="800000" <?= $hargaMax === 800000 ? 'selected' : '' ?>>&le; Rp 800.000</option>
                        <option value="1000000" <?= $hargaMax === 1000000 ? 'selected' : '' ?>>&le; Rp 1.000.000</option>
                        <option value="1500000" <?= $hargaMax === 1500000 ? 'selected' : '' ?>>&le; Rp 1.500.000</option>
                    </select>
                </div>
            </div>

            <div class="facility-checks">
                <span class="small muted" style="align-self:center;font-weight:600;margin-right:4px;">Fasilitas:</span>
                <?php foreach ($fasilitasList as $fas): ?>
                    <label class="chip-check">
                        <input type="checkbox" name="fasilitas[]" value="<?= (int) $fas['id'] ?>"
                            <?= in_array((int) $fas['id'], $selectedFas, true) ? 'checked' : '' ?>>
                        <span><?= e($fas['nama']) ?></span>
                    </label>
                <?php endforeach; ?>
            </div>

            <div class="flex-row mt-2" style="justify-content:space-between;">
                <div class="flex-row">
                    <input type="number" name="harga_min" value="<?= $hargaMin > 0 ? $hargaMin : '' ?>" placeholder="Harga min (opsional)" style="width:180px;">
                    <button type="submit" class="btn btn-primary">Cari Kost</button>
                    <a href="<?= e(appUrl('index.php')) ?>" class="btn btn-outline">Reset Filter</a>
                </div>
                <span class="small muted">Menampilkan <strong><?= count($kostList) ?></strong> kost berstatus <strong>Tayang</strong></span>
            </div>
        </form>
    </div>
</section>

<section class="section">
    <div class="container">
        <div class="section-header">
            <h2>Katalog Kost Terverifikasi di Majene</h2>
            <?php if (!$user): ?>
                <a href="<?= e(appUrl('register.php?role=pemilik')) ?>" class="btn btn-outline btn-sm">Punya Kost di Majene? Daftarkan Gratis</a>
            <?php endif; ?>
        </div>

        <?php if (empty($kostList)): ?>
            <div class="card">
                <div class="card-body" style="text-align:center;padding:40px 20px;">
                    <h3 style="margin-top:0;">Belum ada kost yang sesuai kriteria filter</h3>
                    <p class="muted">Coba longgarkan batas harga, jarak ke kampus, atau pilihan fasilitas Anda.</p>
                    <a href="<?= e(appUrl('index.php')) ?>" class="btn btn-primary">Lihat Semua Kost Tayang</a>
                </div>
            </div>
        <?php else: ?>
            <div class="kost-grid">
                <?php foreach ($kostList as $kost): ?>
                    <?php
                    $kid = (int) $kost['id'];
                    $avail = availableRooms($kost);
                    $foto = $kost['foto_utama'] ?: 'assets/img/kost-interior-1.svg';
                    $isFav = in_array($kid, $favoritIds, true);
                    $isCmp = in_array($kid, $compareIds, true);
                    $fasItems = $kostFasMap[$kid] ?? [];
                    ?>
                    <article class="kost-card">
                        <a href="<?= e(appUrl('detail.php?slug=' . urlencode($kost['slug']))) ?>" class="kost-thumb">
                            <img src="<?= e(appUrl($foto)) ?>" alt="<?= e($kost['nama_kost']) ?>" loading="lazy">
                            <div class="kost-thumb-badges">
                                <?= tipeKostBadge($kost['tipe']) ?>
                                <?php if ($avail > 0): ?>
                                    <span class="badge badge-success">Sisa <?= $avail ?> kamar</span>
                                <?php else: ?>
                                    <span class="badge badge-danger">Penuh</span>
                                <?php endif; ?>
                            </div>
                        </a>

                        <div class="kost-content">
                            <h3 class="kost-title">
                                <a href="<?= e(appUrl('detail.php?slug=' . urlencode($kost['slug']))) ?>">
                                    <?= e($kost['nama_kost']) ?>
                                </a>
                            </h3>

                            <div class="kost-meta">
                                <?= e($kost['kelurahan']) ?>, <?= e($kost['kecamatan']) ?>
                                <?php if (!empty($kost['singkatan']) || !empty($kost['nama_kampus'])): ?>
                                    &bull; <?= e(formatJarak((int) $kost['jarak_kampus_meter'])) ?> ke <?= e($kost['singkatan'] ?: $kost['nama_kampus']) ?>
                                <?php endif; ?>
                            </div>

                            <div class="kost-facilities">
                                <?php foreach (array_slice($fasItems, 0, 5) as $fn): ?>
                                    <span class="fac-tag"><?= e($fn) ?></span>
                                <?php endforeach; ?>
                                <?php if (count($fasItems) > 5): ?>
                                    <span class="fac-tag">+<?= count($fasItems) - 5 ?> lagi</span>
                                <?php endif; ?>
                            </div>

                            <div class="kost-price-row">
                                <div class="kost-price">
                                    <?= e(rupiah((int) $kost['harga_bulanan'])) ?> <span>/ bulan</span>
                                </div>
                                <?php if (!empty($kost['harga_tahunan'])): ?>
                                    <span class="small muted"><?= e(rupiah((int) $kost['harga_tahunan'])) ?>/thn</span>
                                <?php endif; ?>
                            </div>

                            <div class="kost-actions">
                                <a href="<?= e(appUrl('detail.php?slug=' . urlencode($kost['slug']))) ?>" class="btn btn-primary btn-sm" style="flex:1;">
                                    Detail &amp; Booking
                                </a>

                                <form method="post" action="<?= e(appUrl('api/compare.php')) ?>" style="margin:0;">
                                    <?= csrfField() ?>
                                    <input type="hidden" name="kost_id" value="<?= $kid ?>">
                                    <button type="submit" class="btn <?= $isCmp ? 'btn-navy' : 'btn-outline' ?> btn-sm" title="Bandingkan Kost">
                                        <?= $isCmp ? 'Dibandingkan' : 'Bandingkan' ?>
                                    </button>
                                </form>

                                <?php if (!$user || $user['role'] === 'mahasiswa'): ?>
                                    <form method="post" action="<?= e(appUrl('api/favorit.php')) ?>" style="margin:0;">
                                        <?= csrfField() ?>
                                        <input type="hidden" name="kost_id" value="<?= $kid ?>">
                                        <button type="submit" class="btn <?= $isFav ? 'btn-warning' : 'btn-outline' ?> btn-sm" title="Simpan Favorit">
                                            <?= $isFav ? '★' : '☆' ?>
                                        </button>
                                    </form>
                                <?php endif; ?>
                            </div>
                        </div>
                    </article>
                <?php endforeach; ?>
            </div>
        <?php endif; ?>
    </div>
</section>

<?php require __DIR__ . '/includes/footer.php'; ?>
