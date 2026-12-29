<?php
declare(strict_types=1);
require_once __DIR__ . '/includes/init.php';
require_once __DIR__ . '/includes/booking_service.php';

$pdo = db();
$user = currentUser();

$slug = trim((string) ($_GET['slug'] ?? ''));
$idParam = (int) ($_GET['id'] ?? 0);

if ($slug !== '') {
    $stmt = $pdo->prepare(
        "SELECT k.*, u.nama AS nama_pemilik, u.no_whatsapp AS wa_pemilik, ka.nama_kampus, ka.singkatan
         FROM kost k
         JOIN users u ON u.id = k.pemilik_id
         LEFT JOIN kampus_area ka ON ka.id = k.kampus_area_id
         WHERE k.slug = :slug
         LIMIT 1"
    );
    $stmt->execute([':slug' => $slug]);
} else {
    $stmt = $pdo->prepare(
        "SELECT k.*, u.nama AS nama_pemilik, u.no_whatsapp AS wa_pemilik, ka.nama_kampus, ka.singkatan
         FROM kost k
         JOIN users u ON u.id = k.pemilik_id
         LEFT JOIN kampus_area ka ON ka.id = k.kampus_area_id
         WHERE k.id = :id
         LIMIT 1"
    );
    $stmt->execute([':id' => $idParam]);
}

$kost = $stmt->fetch();
if (!$kost) {
    http_response_code(404);
    setFlash('error', 'Data kost tidak ditemukan.');
    redirect('index.php');
}

// Kurasi Admin: hanya kost Tayang yang tampil ke publik (kecuali pemiliknya sendiri atau admin)
$canPreviewUnpublished = $user && ($user['role'] === 'admin' || ($user['role'] === 'pemilik' && (int) $user['id'] === (int) $kost['pemilik_id']));
if ($kost['status_verifikasi'] !== 'Tayang' && !$canPreviewUnpublished) {
    setFlash('warning', 'Kost ini sedang dalam proses kurasi Admin MaKost dan belum tayang.');
    redirect('index.php');
}

$bookingResult = null;

// Proses POST: Pengajuan Survei/Booking ATAU Laporan Pengguna
if ($_SERVER['REQUEST_METHOD'] === 'POST') {
    requireCsrf();
    $action = (string) ($_POST['form_action'] ?? '');

    if ($action === 'booking_survei') {
        $mhs = requireRole('mahasiswa');
        $bookingResult = ajukanBookingAtauSurvei(
            (int) $mhs['id'],
            (int) $kost['id'],
            (string) ($_POST['jenis'] ?? 'Survei'),
            (string) ($_POST['tanggal_rencana'] ?? ''),
            $_POST['durasi_sewa'] ?? null,
            (string) ($_POST['catatan_mahasiswa'] ?? '')
        );

        if ($bookingResult['ok']) {
            setFlash('success', $bookingResult['message']);
            redirect('mahasiswa/dashboard.php');
        }

        // Refresh data kost agar sisa kamar terbaru langsung terlihat
        $refresh = $pdo->prepare('SELECT sisa_kamar, kuota_dikunci, status_ketersediaan FROM kost WHERE id = :id');
        $refresh->execute([':id' => (int) $kost['id']]);
        if ($r = $refresh->fetch()) {
            $kost = array_merge($kost, $r);
        }
    } elseif ($action === 'lapor_kost') {
        $pelapor = requireLogin();
        $kategori = (string) ($_POST['kategori'] ?? 'Data Tidak Akurat');
        $deskripsi = trim((string) ($_POST['deskripsi'] ?? ''));

        if (!in_array($kategori, ['Data Tidak Akurat', 'Foto Tidak Sesuai', 'Dugaan Penipuan', 'Lainnya'], true)) {
            $kategori = 'Lainnya';
        }
        if (mb_strlen($deskripsi) < 10) {
            setFlash('error', 'Mohon jelaskan laporan Anda minimal 10 karakter.');
        } else {
            $insLap = $pdo->prepare(
                "INSERT INTO laporan_pengguna (pelapor_id, kost_id, kategori, deskripsi, status)
                 VALUES (:pelapor, :kost, :kat, :desk, 'Baru')"
            );
            $insLap->execute([
                ':pelapor' => (int) $pelapor['id'],
                ':kost' => (int) $kost['id'],
                ':kat' => $kategori,
                ':desk' => $deskripsi,
            ]);
            setFlash('success', 'Laporan Anda telah dikirim ke Admin MaKost untuk ditinjau.');
            redirect('detail.php?slug=' . urlencode($kost['slug']));
        }
    }
}

// Ambil galeri foto & fasilitas kost
$fotoStmt = $pdo->prepare('SELECT file_path, is_utama FROM kost_foto WHERE kost_id = :id ORDER BY is_utama DESC, urutan ASC');
$fotoStmt->execute([':id' => (int) $kost['id']]);
$fotos = $fotoStmt->fetchAll();
if (empty($fotos)) {
    $fotos = [['file_path' => 'assets/img/kost-interior-1.svg', 'is_utama' => 1]];
}

$fasStmt = $pdo->prepare(
    'SELECT f.nama FROM kost_fasilitas kf JOIN fasilitas f ON f.id = kf.fasilitas_id WHERE kf.kost_id = :id ORDER BY f.id ASC'
);
$fasStmt->execute([':id' => (int) $kost['id']]);
$fasilitas = array_column($fasStmt->fetchAll(), 'nama');

$isFav = false;
if ($user && $user['role'] === 'mahasiswa') {
    $favStmt = $pdo->prepare('SELECT id FROM favorit WHERE mahasiswa_id = :mhs AND kost_id = :kost LIMIT 1');
    $favStmt->execute([':mhs' => $user['id'], ':kost' => (int) $kost['id']]);
    $isFav = (bool) $favStmt->fetch();
}
$isCmp = in_array((int) $kost['id'], getCompareIds(), true);
$availRooms = availableRooms($kost);

$waMessage = sprintf(
    "Halo %s, saya mahasiswa dari aplikasi MaKost. Saya tertarik dengan %s di %s (%s/bulan). Apakah kamar masih tersedia?",
    $kost['nama_pemilik'],
    $kost['nama_kost'],
    $kost['kelurahan'],
    rupiah((int) $kost['harga_bulanan'])
);
$waLink = whatsappUrl($kost['wa_pemilik'], $waMessage);

$pageTitle = $kost['nama_kost'] . ' — MaKost Majene';
$activeNav = 'beranda';
require __DIR__ . '/includes/header.php';
?>

<section class="section">
    <div class="container">
        <div class="mb-2 small">
            <a href="<?= e(appUrl('index.php')) ?>">&larr; Kembali ke Katalog Kost Majene</a>
        </div>

        <?php if ($kost['status_verifikasi'] !== 'Tayang'): ?>
            <div class="alert alert-warning">
                <strong>Mode Pratinjau:</strong> Status kost ini saat ini adalah <?= statusVerifikasiBadge($kost['status_verifikasi']) ?> dan belum tampil di katalog publik.
            </div>
        <?php endif; ?>

        <?php if ($bookingResult && !$bookingResult['ok']): ?>
            <div class="alert alert-error">
                <strong>Pengajuan Tidak Dapat Diproses:</strong> <?= e($bookingResult['message']) ?>
            </div>

            <?php if (!empty($bookingResult['similar'])): ?>
                <div class="card mb-2">
                    <div class="card-body">
                        <h3 style="margin-top:0;">Rekomendasi Kost Serupa yang Masih Tersedia</h3>
                        <div class="kost-grid">
                            <?php foreach ($bookingResult['similar'] as $sim): ?>
                                <div class="card">
                                    <div class="card-body">
                                        <div class="flex-row" style="justify-content:space-between;">
                                            <?= tipeKostBadge($sim['tipe']) ?>
                                            <span class="badge badge-success">Sisa <?= availableRooms($sim) ?> kamar</span>
                                        </div>
                                        <h4 style="margin:8px 0 4px;">
                                            <a href="<?= e(appUrl('detail.php?slug=' . urlencode($sim['slug']))) ?>"><?= e($sim['nama_kost']) ?></a>
                                        </h4>
                                        <div class="small muted"><?= e($sim['kelurahan']) ?> &bull; <?= e(formatJarak((int) $sim['jarak_kampus_meter'])) ?></div>
                                        <div class="kost-price mt-1"><?= e(rupiah((int) $sim['harga_bulanan'])) ?> <span>/bln</span></div>
                                    </div>
                                </div>
                            <?php endforeach; ?>
                        </div>
                    </div>
                </div>
            <?php endif; ?>
        <?php endif; ?>

        <div class="detail-grid">
            <!-- Kolom Kiri: Galeri, Informasi, Fasilitas, Peraturan -->
            <div>
                <div class="gallery-main">
                    <img id="galleryMainImg" src="<?= e(appUrl($fotos[0]['file_path'])) ?>" alt="<?= e($kost['nama_kost']) ?>">
                </div>
                <?php if (count($fotos) > 1): ?>
                    <div class="gallery-thumbs mb-2">
                        <?php foreach ($fotos as $idx => $ft): ?>
                            <img src="<?= e(appUrl($ft['file_path'])) ?>"
                                 data-src="<?= e(appUrl($ft['file_path'])) ?>"
                                 alt="Foto <?= $idx + 1 ?>"
                                 class="gallery-thumb-item <?= $idx === 0 ? 'active' : '' ?>">
                        <?php endforeach; ?>
                    </div>
                <?php endif; ?>

                <div class="card mt-2">
                    <div class="card-body">
                        <div class="flex-row" style="justify-content:space-between;">
                            <div class="flex-row">
                                <?= tipeKostBadge($kost['tipe']) ?>
                                <?= statusVerifikasiBadge($kost['status_verifikasi']) ?>
                                <?php if ($availRooms > 0): ?>
                                    <span class="badge badge-success">Tersedia <?= $availRooms ?> kamar</span>
                                <?php else: ?>
                                    <span class="badge badge-danger">Kamar Penuh</span>
                                <?php endif; ?>
                            </div>
                            <div class="flex-row">
                                <form method="post" action="<?= e(appUrl('api/compare.php')) ?>" style="margin:0;">
                                    <?= csrfField() ?>
                                    <input type="hidden" name="kost_id" value="<?= (int) $kost['id'] ?>">
                                    <button type="submit" class="btn <?= $isCmp ? 'btn-navy' : 'btn-outline' ?> btn-sm">
                                        <?= $isCmp ? 'Di Perbandingan' : '+ Bandingkan' ?>
                                    </button>
                                </form>
                                <?php if (!$user || $user['role'] === 'mahasiswa'): ?>
                                    <form method="post" action="<?= e(appUrl('api/favorit.php')) ?>" style="margin:0;">
                                        <?= csrfField() ?>
                                        <input type="hidden" name="kost_id" value="<?= (int) $kost['id'] ?>">
                                        <button type="submit" class="btn <?= $isFav ? 'btn-warning' : 'btn-outline' ?> btn-sm">
                                            <?= $isFav ? '★ Tersimpan' : '☆ Favorit' ?>
                                        </button>
                                    </form>
                                <?php endif; ?>
                            </div>
                        </div>

                        <h1 style="margin:12px 0 6px;font-size:1.6rem;"><?= e($kost['nama_kost']) ?></h1>
                        <p class="muted mb-2">
                            <?= e($kost['alamat']) ?>, Kel. <?= e($kost['kelurahan']) ?>, Kec. <?= e($kost['kecamatan']) ?>, Kabupaten Majene
                            <?php if (!empty($kost['nama_kampus'])): ?>
                                <br><strong>Jarak ke <?= e($kost['nama_kampus']) ?>:</strong> <?= e(formatJarak((int) $kost['jarak_kampus_meter'])) ?>
                            <?php endif; ?>
                        </p>

                        <h3>Deskripsi Hunian</h3>
                        <p><?= nl2br(e($kost['deskripsi'] ?: 'Tidak ada deskripsi tambahan.')) ?></p>

                        <h3>Fasilitas Tersedia</h3>
                        <div class="kost-facilities">
                            <?php foreach ($fasilitas as $fn): ?>
                                <span class="fac-tag" style="font-size:0.85rem;padding:6px 11px;">✓ <?= e($fn) ?></span>
                            <?php endforeach; ?>
                        </div>

                        <h3>Peraturan Kost</h3>
                        <div style="background:#f8fafc;border:1px solid var(--border);border-radius:8px;padding:14px;">
                            <?= nl2br(e($kost['peraturan'] ?: 'Mengikuti ketentuan umum pemilik kost.')) ?>
                        </div>
                    </div>
                </div>

                <!-- Formulir Laporan Pengguna (untuk kurasi & keamanan Admin MaKost) -->
                <?php if ($user && $user['role'] !== 'admin'): ?>
                    <div class="card mt-2">
                        <div class="card-body">
                            <h3 style="margin-top:0;">Laporkan Ketidaksesuaian Data Kost</h3>
                            <p class="small muted">Menemukan harga tidak sesuai, foto palsu, atau indikasi penipuan? Laporkan ke Admin MaKost.</p>
                            <form method="post" action="<?= e(appUrl('detail.php?slug=' . urlencode($kost['slug']))) ?>">
                                <?= csrfField() ?>
                                <input type="hidden" name="form_action" value="lapor_kost">
                                <div class="grid-2">
                                    <div class="form-group">
                                        <label for="kategori">Kategori Laporan</label>
                                        <select name="kategori" id="kategori">
                                            <option value="Data Tidak Akurat">Data Tidak Akurat</option>
                                            <option value="Foto Tidak Sesuai">Foto Tidak Sesuai</option>
                                            <option value="Dugaan Penipuan">Dugaan Penipuan</option>
                                            <option value="Lainnya">Lainnya</option>
                                        </select>
                                    </div>
                                    <div class="form-group">
                                        <label for="deskripsi_lapor">Keterangan Singkat</label>
                                        <input type="text" id="deskripsi_lapor" name="deskripsi" required minlength="10" placeholder="Jelaskan ketidaksesuaian yang ditemukan...">
                                    </div>
                                </div>
                                <button type="submit" class="btn btn-outline btn-sm">Kirim Laporan ke Admin</button>
                            </form>
                        </div>
                    </div>
                <?php endif; ?>
            </div>

            <!-- Kolom Kanan: Harga, WhatsApp, Form Survei / Booking (Anti-Double-Booking) -->
            <div>
                <div class="card" style="position:sticky;top:80px;">
                    <div class="card-body">
                        <div class="kost-price" style="font-size:1.5rem;">
                            <?= e(rupiah((int) $kost['harga_bulanan'])) ?> <span>/ bulan</span>
                        </div>
                        <?php if (!empty($kost['harga_tahunan'])): ?>
                            <div class="small muted">Sewa Tahunan: <strong><?= e(rupiah((int) $kost['harga_tahunan'])) ?></strong></div>
                        <?php endif; ?>

                        <div class="alert alert-info mt-2 small">
                            <strong>Status Kamar:</strong> <?= $availRooms ?> tersedia dari <?= (int) $kost['total_kamar'] ?> total kamar
                            <?php if ((int) $kost['kuota_dikunci'] > 0): ?>
                                <br>(<?= (int) $kost['kuota_dikunci'] ?> kamar sedang dikunci sementara oleh pengajuan booking aktif)
                            <?php endif; ?>
                        </div>

                        <div class="small muted mb-2">
                            Pemilik Kost: <strong><?= e($kost['nama_pemilik']) ?></strong>
                        </div>

                        <a href="<?= e($waLink) ?>" target="_blank" rel="noopener noreferrer" class="btn btn-wa btn-block mb-2">
                            Hubungi Pemilik via WhatsApp
                        </a>

                        <hr style="border:none;border-top:1px solid var(--border);margin:16px 0;">

                        <h3 style="margin-top:0;font-size:1.05rem;">Ajukan Jadwal Survei / Booking Kamar</h3>
                        <p class="small muted">
                            Dilindungi sistem penguncian kamar otomatis (<code>FOR UPDATE</code>) untuk mencegah <em>double-booking</em>.
                        </p>

                        <?php if ($kost['status_verifikasi'] !== 'Tayang'): ?>
                            <div class="alert alert-warning small mb-0">Pengajuan hanya aktif untuk kost berstatus <strong>Tayang</strong>.</div>
                        <?php elseif ($availRooms <= 0): ?>
                            <div class="alert alert-error small mb-0">
                                Saat ini seluruh kamar telah penuh atau sedang dikunci. Anda tetap dapat menghubungi pemilik via WhatsApp untuk menanyakan jadwal kosong berikutnya.
                            </div>
                        <?php elseif (!$user): ?>
                            <a href="<?= e(appUrl('login.php?next=' . urlencode($_SERVER['REQUEST_URI'] ?? ''))) ?>" class="btn btn-primary btn-block">
                                Masuk sebagai Mahasiswa untuk Booking / Survei
                            </a>
                        <?php elseif ($user['role'] !== 'mahasiswa'): ?>
                            <div class="alert alert-info small mb-0">
                                Fitur pengajuan survei &amp; booking khusus untuk akun <strong>Mahasiswa</strong>.
                            </div>
                        <?php else: ?>
                            <form method="post" action="<?= e(appUrl('detail.php?slug=' . urlencode($kost['slug']))) ?>">
                                <?= csrfField() ?>
                                <input type="hidden" name="form_action" value="booking_survei">

                                <div class="form-group">
                                    <label for="jenisPengajuan">Jenis Pengajuan</label>
                                    <select id="jenisPengajuan" name="jenis" required>
                                        <option value="Survei">Jadwal Survei Lokasi</option>
                                        <option value="Booking">Booking Kamar (Kunci Kuota Sementara)</option>
                                    </select>
                                </div>

                                <div class="form-group" id="durasiSewaWrap" style="display:none;">
                                    <label for="durasi_sewa">Rencana Durasi Sewa</label>
                                    <select id="durasi_sewa" name="durasi_sewa">
                                        <option value="Bulanan">Bulanan (<?= e(rupiah((int) $kost['harga_bulanan'])) ?>)</option>
                                        <?php if (!empty($kost['harga_tahunan'])): ?>
                                            <option value="Tahunan">Tahunan (<?= e(rupiah((int) $kost['harga_tahunan'])) ?>)</option>
                                        <?php endif; ?>
                                    </select>
                                </div>

                                <div class="form-group">
                                    <label for="tanggal_rencana">Tanggal Rencana Masuk / Survei</label>
                                    <input type="date" id="tanggal_rencana" name="tanggal_rencana" required min="<?= date('Y-m-d') ?>" value="<?= date('Y-m-d', strtotime('+1 day')) ?>">
                                </div>

                                <div class="form-group">
                                    <label for="catatan_mahasiswa">Catatan untuk Pemilik (Opsional)</label>
                                    <textarea id="catatan_mahasiswa" name="catatan_mahasiswa" rows="2" placeholder="Contoh: Rencana survei pukul 16.00 WITA setelah kuliah."></textarea>
                                </div>

                                <button type="submit" class="btn btn-primary btn-block">Kirim Pengajuan</button>
                            </form>
                        <?php endif; ?>
                    </div>
                </div>
            </div>
        </div>
    </div>
</section>

<?php require __DIR__ . '/includes/footer.php'; ?>
