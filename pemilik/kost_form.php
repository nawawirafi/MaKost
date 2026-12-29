<?php
declare(strict_types=1);
require_once dirname(__DIR__) . '/includes/init.php';
require_once dirname(__DIR__) . '/includes/upload.php';

$user = requireRole('pemilik');
$pdo = db();

$editId = (int) ($_GET['id'] ?? $_POST['kost_id'] ?? 0);
$kost = null;
$selectedFas = [];
$existingFotos = [];

if ($editId > 0) {
    $stmt = $pdo->prepare('SELECT * FROM kost WHERE id = :id AND pemilik_id = :pid LIMIT 1');
    $stmt->execute([':id' => $editId, ':pid' => $user['id']]);
    $kost = $stmt->fetch();
    if (!$kost) {
        setFlash('error', 'Properti kost tidak ditemukan.');
        redirect('pemilik/dashboard.php');
    }

    $fStmt = $pdo->prepare('SELECT fasilitas_id FROM kost_fasilitas WHERE kost_id = :id');
    $fStmt->execute([':id' => $editId]);
    $selectedFas = array_map('intval', array_column($fStmt->fetchAll(), 'fasilitas_id'));

    $pStmt = $pdo->prepare('SELECT * FROM kost_foto WHERE kost_id = :id ORDER BY is_utama DESC, urutan ASC');
    $pStmt->execute([':id' => $editId]);
    $existingFotos = $pStmt->fetchAll();
}

$kampusList = $pdo->query('SELECT id, nama_kampus, singkatan, kelurahan, kecamatan FROM kampus_area ORDER BY nama_kampus ASC')->fetchAll();
$fasilitasList = $pdo->query('SELECT id, nama FROM fasilitas ORDER BY id ASC')->fetchAll();

$errors = [];

if ($_SERVER['REQUEST_METHOD'] === 'POST') {
    requireCsrf();

    $namaKost = trim((string) ($_POST['nama_kost'] ?? ''));
    $kampusAreaId = (int) ($_POST['kampus_area_id'] ?? 0);
    $alamat = trim((string) ($_POST['alamat'] ?? ''));
    $kelurahan = trim((string) ($_POST['kelurahan'] ?? ''));
    $kecamatan = trim((string) ($_POST['kecamatan'] ?? 'Banggae Timur'));
    $jarak = max(50, (int) ($_POST['jarak_kampus_meter'] ?? 500));
    $tipe = (string) ($_POST['tipe'] ?? 'Putra');
    $hargaBulanan = max(0, (int) ($_POST['harga_bulanan'] ?? 0));
    $hargaTahunanRaw = trim((string) ($_POST['harga_tahunan'] ?? ''));
    $hargaTahunan = $hargaTahunanRaw !== '' ? max(0, (int) $hargaTahunanRaw) : null;
    $totalKamar = max(1, (int) ($_POST['total_kamar'] ?? 1));
    $sisaKamar = min($totalKamar, max(0, (int) ($_POST['sisa_kamar'] ?? $totalKamar)));
    $deskripsi = trim((string) ($_POST['deskripsi'] ?? ''));
    $peraturan = trim((string) ($_POST['peraturan'] ?? ''));
    $selectedFas = array_values(array_unique(array_filter(array_map('intval', (array) ($_POST['fasilitas'] ?? [])), fn($v) => $v > 0)));

    if (mb_strlen($namaKost) < 4) {
        $errors[] = 'Nama kost minimal 4 karakter.';
    }
    if (mb_strlen($alamat) < 6) {
        $errors[] = 'Alamat lengkap di Kabupaten Majene wajib diisi.';
    }
    if ($kelurahan === '') {
        $errors[] = 'Kelurahan/Desa di Majene wajib diisi.';
    }
    if (!in_array($tipe, ['Putra', 'Putri', 'Campur'], true)) {
        $errors[] = 'Tipe kost tidak valid.';
    }
    if ($hargaBulanan < 100000) {
        $errors[] = 'Harga sewa bulanan minimal Rp 100.000.';
    }

    if (empty($errors)) {
        try {
            $pdo->beginTransaction();

            $statusKetersediaan = $sisaKamar === 0 ? 'Penuh' : 'Tersedia';

            if ($kost) {
                $slug = generateUniqueSlug($pdo, $namaKost, (int) $kost['id']);
                // Sesuai Flowchart 1: perbaikan data/revisi dikirim kembali ke Admin dengan status Menunggu Verifikasi
                $newVerifStatus = $kost['status_verifikasi'] === 'Tayang' ? 'Tayang' : 'Menunggu Verifikasi';
                $clearCatatan = $newVerifStatus === 'Menunggu Verifikasi' ? null : $kost['catatan_revisi'];

                $upd = $pdo->prepare(
                    'UPDATE kost
                     SET kampus_area_id = :ka, nama_kost = :nama, slug = :slug, alamat = :alamat,
                         kelurahan = :kel, kecamatan = :kec, jarak_kampus_meter = :jarak, tipe = :tipe,
                         harga_bulanan = :hbln, harga_tahunan = :hthn, total_kamar = :tot, sisa_kamar = :sisa,
                         status_ketersediaan = :sket, status_verifikasi = :sver, catatan_revisi = :catrev,
                         deskripsi = :desk, peraturan = :perat
                     WHERE id = :id AND pemilik_id = :pid'
                );
                $upd->execute([
                    ':ka' => $kampusAreaId > 0 ? $kampusAreaId : null,
                    ':nama' => $namaKost,
                    ':slug' => $slug,
                    ':alamat' => $alamat,
                    ':kel' => $kelurahan,
                    ':kec' => $kecamatan,
                    ':jarak' => $jarak,
                    ':tipe' => $tipe,
                    ':hbln' => $hargaBulanan,
                    ':hthn' => $hargaTahunan,
                    ':tot' => $totalKamar,
                    ':sisa' => max($sisaKamar, (int) $kost['kuota_dikunci']),
                    ':sket' => $statusKetersediaan,
                    ':sver' => $newVerifStatus,
                    ':catrev' => $clearCatatan,
                    ':desk' => $deskripsi,
                    ':perat' => $peraturan,
                    ':id' => (int) $kost['id'],
                    ':pid' => $user['id'],
                ]);
                $kostId = (int) $kost['id'];
            } else {
                $slug = generateUniqueSlug($pdo, $namaKost);
                $ins = $pdo->prepare(
                    "INSERT INTO kost (
                        pemilik_id, kampus_area_id, nama_kost, slug, alamat, kelurahan, kecamatan,
                        jarak_kampus_meter, tipe, harga_bulanan, harga_tahunan, total_kamar, sisa_kamar,
                        status_ketersediaan, status_verifikasi, deskripsi, peraturan
                     ) VALUES (
                        :pid, :ka, :nama, :slug, :alamat, :kel, :kec,
                        :jarak, :tipe, :hbln, :hthn, :tot, :sisa,
                        :sket, 'Menunggu Verifikasi', :desk, :perat
                     )"
                );
                $ins->execute([
                    ':pid' => $user['id'],
                    ':ka' => $kampusAreaId > 0 ? $kampusAreaId : null,
                    ':nama' => $namaKost,
                    ':slug' => $slug,
                    ':alamat' => $alamat,
                    ':kel' => $kelurahan,
                    ':kec' => $kecamatan,
                    ':jarak' => $jarak,
                    ':tipe' => $tipe,
                    ':hbln' => $hargaBulanan,
                    ':hthn' => $hargaTahunan,
                    ':tot' => $totalKamar,
                    ':sisa' => $sisaKamar,
                    ':sket' => $statusKetersediaan,
                    ':desk' => $deskripsi,
                    ':perat' => $peraturan,
                ]);
                $kostId = (int) $pdo->lastInsertId();
            }

            // Sinkronisasi fasilitas
            $pdo->prepare('DELETE FROM kost_fasilitas WHERE kost_id = :id')->execute([':id' => $kostId]);
            if (!empty($selectedFas)) {
                $insFas = $pdo->prepare('INSERT IGNORE INTO kost_fasilitas (kost_id, fasilitas_id) VALUES (:kid, :fid)');
                foreach ($selectedFas as $fid) {
                    $insFas->execute([':kid' => $kostId, ':fid' => $fid]);
                }
            }

            // Unggah foto kost (validasi MIME, ukuran, kompresi ringan)
            $uploadWarnings = [];
            if (!empty($_FILES['fotos'])) {
                $up = handleKostPhotoUploads($_FILES['fotos'], $kostId);
                $uploadWarnings = $up['errors'];

                if (!empty($up['paths'])) {
                    $hasMainStmt = $pdo->prepare('SELECT COUNT(*) FROM kost_foto WHERE kost_id = :id AND is_utama = 1');
                    $hasMainStmt->execute([':id' => $kostId]);
                    $hasMain = (int) $hasMainStmt->fetchColumn() > 0;

                    $insFoto = $pdo->prepare('INSERT INTO kost_foto (kost_id, file_path, is_utama, urutan) VALUES (:kid, :path, :utama, :urut)');
                    foreach ($up['paths'] as $idx => $path) {
                        $insFoto->execute([
                            ':kid' => $kostId,
                            ':path' => $path,
                            ':utama' => (!$hasMain && $idx === 0) ? 1 : 0,
                            ':urut' => $idx + 1,
                        ]);
                    }
                }
            }

            $pdo->commit();

            $msg = $kost
                ? 'Data kost berhasil diperbarui dan siap ditinjau.'
                : 'Kost berhasil didaftarkan dengan status Menunggu Verifikasi Admin MaKost.';
            if (!empty($uploadWarnings)) {
                $msg .= ' Catatan foto: ' . implode(' ', $uploadWarnings);
            }
            setFlash('success', $msg);
            redirect('pemilik/dashboard.php');
        } catch (Throwable $e) {
            if ($pdo->inTransaction()) {
                $pdo->rollBack();
            }
            $errors[] = 'Gagal menyimpan data kost. Pastikan semua isian benar.';
        }
    }
}

$pageTitle = ($kost ? 'Edit Properti Kost' : 'Daftarkan Kost Baru') . ' — MaKost Majene';
$activeNav = 'tambah_kost';
require dirname(__DIR__) . '/includes/header.php';
?>

<section class="section">
    <div class="container" style="max-width:860px;">
        <div class="mb-2 small">
            <a href="<?= e(appUrl('pemilik/dashboard.php')) ?>">&larr; Kembali ke Dashboard Mitra</a>
        </div>

        <div class="card">
            <div class="card-body">
                <h2 style="margin-top:0;"><?= $kost ? 'Edit / Perbaiki Data Kost' : 'Daftarkan Properti Kost Baru' ?></h2>
                <p class="muted small">
                    Setiap kost baru atau hasil revisi akan masuk ke antrean <strong>Menunggu Verifikasi</strong> dan ditinjau oleh Admin MaKost sebelum tayang di katalog mahasiswa.
                </p>

                <?php if ($kost && $kost['status_verifikasi'] === 'Perlu Revisi' && !empty($kost['catatan_revisi'])): ?>
                    <div class="alert alert-error">
                        <strong>Catatan Revisi dari Admin MaKost:</strong><br>
                        <?= e($kost['catatan_revisi']) ?>
                    </div>
                <?php endif; ?>

                <?php if (!empty($errors)): ?>
                    <div class="alert alert-error">
                        <?php foreach ($errors as $err): ?>
                            <div>• <?= e($err) ?></div>
                        <?php endforeach; ?>
                    </div>
                <?php endif; ?>

                <form method="post" action="<?= e(appUrl('pemilik/kost_form.php' . ($kost ? '?id=' . (int) $kost['id'] : ''))) ?>" enctype="multipart/form-data">
                    <?= csrfField() ?>
                    <?php if ($kost): ?>
                        <input type="hidden" name="kost_id" value="<?= (int) $kost['id'] ?>">
                    <?php endif; ?>

                    <div class="grid-2">
                        <div class="form-group">
                            <label for="nama_kost">Nama Kost *</label>
                            <input type="text" id="nama_kost" name="nama_kost" required value="<?= e($_POST['nama_kost'] ?? $kost['nama_kost'] ?? '') ?>" placeholder="Contoh: Pondok Putri Padhang-Padhang">
                        </div>

                        <div class="form-group">
                            <label for="tipe">Tipe Kost *</label>
                            <?php $curTipe = $_POST['tipe'] ?? $kost['tipe'] ?? 'Putri'; ?>
                            <select id="tipe" name="tipe" required>
                                <option value="Putra" <?= $curTipe === 'Putra' ? 'selected' : '' ?>>Putra</option>
                                <option value="Putri" <?= $curTipe === 'Putri' ? 'selected' : '' ?>>Putri</option>
                                <option value="Campur" <?= $curTipe === 'Campur' ? 'selected' : '' ?>>Campur</option>
                            </select>
                        </div>
                    </div>

                    <div class="grid-2">
                        <div class="form-group">
                            <label for="kampus_area_id">Kampus / Area Terdekat di Majene *</label>
                            <?php $curKa = (int) ($_POST['kampus_area_id'] ?? $kost['kampus_area_id'] ?? 0); ?>
                            <select id="kampus_area_id" name="kampus_area_id" required>
                                <option value="0">-- Pilih Kampus / Area --</option>
                                <?php foreach ($kampusList as $ka): ?>
                                    <option value="<?= (int) $ka['id'] ?>" <?= $curKa === (int) $ka['id'] ? 'selected' : '' ?>>
                                        <?= e($ka['nama_kampus']) ?> (<?= e($ka['kelurahan']) ?>)
                                    </option>
                                <?php endforeach; ?>
                            </select>
                        </div>

                        <div class="form-group">
                            <label for="jarak_kampus_meter">Jarak ke Kampus Terdekat (meter) *</label>
                            <input type="number" id="jarak_kampus_meter" name="jarak_kampus_meter" required min="50" step="50" value="<?= e((string) ($_POST['jarak_kampus_meter'] ?? $kost['jarak_kampus_meter'] ?? 400)) ?>">
                        </div>
                    </div>

                    <div class="grid-2">
                        <div class="form-group">
                            <label for="kelurahan">Kelurahan / Desa *</label>
                            <input type="text" id="kelurahan" name="kelurahan" required value="<?= e($_POST['kelurahan'] ?? $kost['kelurahan'] ?? '') ?>" placeholder="Contoh: Tande Timur, Totoli, Lembang, Baru">
                        </div>

                        <div class="form-group">
                            <label for="kecamatan">Kecamatan di Kab. Majene *</label>
                            <?php $curKec = $_POST['kecamatan'] ?? $kost['kecamatan'] ?? 'Banggae Timur'; ?>
                            <select id="kecamatan" name="kecamatan" required>
                                <?php foreach (['Banggae Timur', 'Banggae', 'Pamboang', 'Sendana', 'Tammerodo Sendana', 'Tubo Sendana', 'Malunda', 'Ulumanda'] as $kec): ?>
                                    <option value="<?= e($kec) ?>" <?= $curKec === $kec ? 'selected' : '' ?>><?= e($kec) ?></option>
                                <?php endforeach; ?>
                            </select>
                        </div>
                    </div>

                    <div class="form-group">
                        <label for="alamat">Alamat Lengkap Kost *</label>
                        <textarea id="alamat" name="alamat" rows="2" required placeholder="Nama jalan, lorong, nomor rumah, dan patokan terdekat"><?= e($_POST['alamat'] ?? $kost['alamat'] ?? '') ?></textarea>
                    </div>

                    <div class="grid-2">
                        <div class="form-group">
                            <label for="harga_bulanan">Harga Sewa Bulanan (Rp) *</label>
                            <input type="number" id="harga_bulanan" name="harga_bulanan" required min="100000" step="25000" value="<?= e((string) ($_POST['harga_bulanan'] ?? $kost['harga_bulanan'] ?? 600000)) ?>">
                        </div>

                        <div class="form-group">
                            <label for="harga_tahunan">Harga Sewa Tahunan (Rp, Opsional)</label>
                            <input type="number" id="harga_tahunan" name="harga_tahunan" min="0" step="100000" value="<?= e((string) ($_POST['harga_tahunan'] ?? $kost['harga_tahunan'] ?? '')) ?>" placeholder="Kosongkan jika hanya bulanan">
                        </div>
                    </div>

                    <div class="grid-2">
                        <div class="form-group">
                            <label for="total_kamar">Jumlah Total Kamar *</label>
                            <input type="number" id="total_kamar" name="total_kamar" required min="1" value="<?= e((string) ($_POST['total_kamar'] ?? $kost['total_kamar'] ?? 5)) ?>">
                        </div>

                        <div class="form-group">
                            <label for="sisa_kamar">Sisa Kamar Tersedia Saat Ini *</label>
                            <input type="number" id="sisa_kamar" name="sisa_kamar" required min="0" value="<?= e((string) ($_POST['sisa_kamar'] ?? $kost['sisa_kamar'] ?? 3)) ?>">
                        </div>
                    </div>

                    <div class="form-group">
                        <label>Pilih Fasilitas Kost</label>
                        <div class="facility-checks" style="margin-top:4px;padding-top:8px;">
                            <?php foreach ($fasilitasList as $fas): ?>
                                <label class="chip-check">
                                    <input type="checkbox" name="fasilitas[]" value="<?= (int) $fas['id'] ?>"
                                        <?= in_array((int) $fas['id'], $selectedFas, true) ? 'checked' : '' ?>>
                                    <span><?= e($fas['nama']) ?></span>
                                </label>
                            <?php endforeach; ?>
                        </div>
                    </div>

                    <div class="form-group">
                        <label for="deskripsi">Deskripsi Singkat Kost</label>
                        <textarea id="deskripsi" name="deskripsi" rows="3" placeholder="Ceritakan keunggulan lokasi, lingkungan, air, listrik, dan suasana kost..."><?= e($_POST['deskripsi'] ?? $kost['deskripsi'] ?? '') ?></textarea>
                    </div>

                    <div class="form-group">
                        <label for="peraturan">Peraturan Kost</label>
                        <textarea id="peraturan" name="peraturan" rows="3" placeholder="Contoh: Jam malam tamu, ketentuan listrik, kebersihan bersama..."><?= e($_POST['peraturan'] ?? $kost['peraturan'] ?? '') ?></textarea>
                    </div>

                    <div class="form-group">
                        <label for="fotos">Unggah Foto Kost (JPG/PNG/WebP, maks 3 MB per foto, kompresi otomatis)</label>
                        <input type="file" id="fotos" name="fotos[]" accept="image/jpeg,image/png,image/webp" multiple>
                    </div>

                    <div class="flex-row mt-2">
                        <button type="submit" class="btn btn-primary">
                            <?= $kost ? 'Simpan Perubahan' : 'Kirim untuk Verifikasi Admin' ?>
                        </button>
                        <a href="<?= e(appUrl('pemilik/dashboard.php')) ?>" class="btn btn-outline">Batal</a>
                    </div>
                </form>

                <?php if ($kost && !empty($existingFotos)): ?>
                    <hr style="border:none;border-top:1px solid var(--border);margin:24px 0;">
                    <h3 style="margin-top:0;">Kelola Galeri Foto Tersimpan (<?= count($existingFotos) ?>)</h3>
                    <div class="kost-grid">
                        <?php foreach ($existingFotos as $ef): ?>
                            <div class="card">
                                <img src="<?= e(appUrl($ef['file_path'])) ?>" alt="Foto kost" style="width:100%;aspect-ratio:16/10;object-fit:cover;">
                                <div class="card-body" style="padding:12px;">
                                    <div class="flex-row" style="justify-content:space-between;">
                                        <?php if ((int) $ef['is_utama'] === 1): ?>
                                            <span class="badge badge-success">Foto Utama</span>
                                        <?php else: ?>
                                            <form method="post" action="<?= e(appUrl('pemilik/foto_action.php')) ?>" style="margin:0;">
                                                <?= csrfField() ?>
                                                <input type="hidden" name="kost_id" value="<?= (int) $kost['id'] ?>">
                                                <input type="hidden" name="foto_id" value="<?= (int) $ef['id'] ?>">
                                                <input type="hidden" name="action" value="set_utama">
                                                <button type="submit" class="btn btn-outline btn-sm">Jadikan Utama</button>
                                            </form>
                                        <?php endif; ?>

                                        <form method="post" action="<?= e(appUrl('pemilik/foto_action.php')) ?>" style="margin:0;" onsubmit="return confirm('Hapus foto ini?');">
                                            <?= csrfField() ?>
                                            <input type="hidden" name="kost_id" value="<?= (int) $kost['id'] ?>">
                                            <input type="hidden" name="foto_id" value="<?= (int) $ef['id'] ?>">
                                            <input type="hidden" name="action" value="hapus">
                                            <button type="submit" class="btn btn-danger btn-sm">Hapus</button>
                                        </form>
                                    </div>
                                </div>
                            </div>
                        <?php endforeach; ?>
                    </div>
                <?php endif; ?>
            </div>
        </div>
    </div>
</section>

<?php require dirname(__DIR__) . '/includes/footer.php'; ?>
