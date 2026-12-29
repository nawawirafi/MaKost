<?php
declare(strict_types=1);
require_once dirname(__DIR__) . '/includes/init.php';

requireRole('admin');
$pdo = db();

if ($_SERVER['REQUEST_METHOD'] === 'POST') {
    requireCsrf();
    $action = (string) ($_POST['action'] ?? '');

    if ($action === 'tambah') {
        $nama = trim((string) ($_POST['nama_kampus'] ?? ''));
        $singkatan = trim((string) ($_POST['singkatan'] ?? ''));
        $kelurahan = trim((string) ($_POST['kelurahan'] ?? ''));
        $kecamatan = trim((string) ($_POST['kecamatan'] ?? 'Banggae Timur'));
        $deskripsi = trim((string) ($_POST['deskripsi'] ?? ''));

        if (mb_strlen($nama) < 3 || $kelurahan === '') {
            setFlash('error', 'Nama kampus/area dan kelurahan wajib diisi.');
        } else {
            $ins = $pdo->prepare(
                'INSERT INTO kampus_area (nama_kampus, singkatan, kelurahan, kecamatan, deskripsi)
                 VALUES (:nama, :singk, :kel, :kec, :desk)'
            );
            $ins->execute([
                ':nama' => $nama,
                ':singk' => $singkatan !== '' ? $singkatan : null,
                ':kel' => $kelurahan,
                ':kec' => $kecamatan,
                ':desk' => $deskripsi !== '' ? $deskripsi : null,
            ]);
            setFlash('success', 'Data kampus/area Majene berhasil ditambahkan.');
        }
    } elseif ($action === 'hapus') {
        $id = (int) ($_POST['id'] ?? 0);
        if ($id > 0) {
            $del = $pdo->prepare('DELETE FROM kampus_area WHERE id = :id');
            $del->execute([':id' => $id]);
            setFlash('info', 'Data kampus/area berhasil dihapus.');
        }
    }
    redirect('admin/kampus_area.php');
}

$kampusList = $pdo->query(
    'SELECT ka.*, (SELECT COUNT(*) FROM kost k WHERE k.kampus_area_id = ka.id) AS jml_kost
     FROM kampus_area ka
     ORDER BY ka.nama_kampus ASC'
)->fetchAll();

$pageTitle = 'Kelola Kampus & Area Majene — Admin MaKost';
$activeNav = 'kampus';
require dirname(__DIR__) . '/includes/header.php';
?>

<section class="section">
    <div class="container">
        <div class="section-header">
            <div>
                <h2>Kelola Data Kampus &amp; Area di Kabupaten Majene</h2>
                <p class="muted small mb-0">Data ini digunakan sebagai acuan jarak dan filter pencarian mahasiswa.</p>
            </div>
            <a href="<?= e(appUrl('admin/dashboard.php')) ?>" class="btn btn-outline btn-sm">&larr; Kembali ke Kurasi Kost</a>
        </div>

        <div class="detail-grid">
            <div class="card">
                <div class="card-body">
                    <h3 style="margin-top:0;">Daftar Kampus &amp; Area Majene</h3>
                    <div class="table-wrap">
                        <table>
                            <thead>
                                <tr>
                                    <th>Kampus / Area</th>
                                    <th>Kelurahan / Kecamatan</th>
                                    <th>Jumlah Kost</th>
                                    <th>Aksi</th>
                                </tr>
                            </thead>
                            <tbody>
                                <?php foreach ($kampusList as $ka): ?>
                                    <tr>
                                        <td>
                                            <strong><?= e($ka['nama_kampus']) ?></strong>
                                            <?php if (!empty($ka['singkatan'])): ?>
                                                <span class="badge badge-muted"><?= e($ka['singkatan']) ?></span>
                                            <?php endif; ?>
                                            <?php if (!empty($ka['deskripsi'])): ?>
                                                <div class="small muted mt-1"><?= e($ka['deskripsi']) ?></div>
                                            <?php endif; ?>
                                        </td>
                                        <td class="small">Kel. <?= e($ka['kelurahan']) ?><br>Kec. <?= e($ka['kecamatan']) ?></td>
                                        <td><?= (int) $ka['jml_kost'] ?> kost</td>
                                        <td>
                                            <form method="post" action="<?= e(appUrl('admin/kampus_area.php')) ?>" style="margin:0;" onsubmit="return confirm('Hapus kampus/area ini?');">
                                                <?= csrfField() ?>
                                                <input type="hidden" name="action" value="hapus">
                                                <input type="hidden" name="id" value="<?= (int) $ka['id'] ?>">
                                                <button type="submit" class="btn btn-danger btn-sm">Hapus</button>
                                            </form>
                                        </td>
                                    </tr>
                                <?php endforeach; ?>
                            </tbody>
                        </table>
                    </div>
                </div>
            </div>

            <div class="card">
                <div class="card-body">
                    <h3 style="margin-top:0;">Tambah Kampus / Area Baru</h3>
                    <form method="post" action="<?= e(appUrl('admin/kampus_area.php')) ?>">
                        <?= csrfField() ?>
                        <input type="hidden" name="action" value="tambah">

                        <div class="form-group">
                            <label for="nama_kampus">Nama Kampus / Area *</label>
                            <input type="text" id="nama_kampus" name="nama_kampus" required placeholder="Contoh: Universitas Sulawesi Barat (Kampus Baru)">
                        </div>

                        <div class="form-group">
                            <label for="singkatan">Singkatan (Opsional)</label>
                            <input type="text" id="singkatan" name="singkatan" placeholder="Contoh: UNSULBAR">
                        </div>

                        <div class="form-group">
                            <label for="kelurahan">Kelurahan / Desa *</label>
                            <input type="text" id="kelurahan" name="kelurahan" required placeholder="Contoh: Tande Timur">
                        </div>

                        <div class="form-group">
                            <label for="kecamatan">Kecamatan *</label>
                            <select id="kecamatan" name="kecamatan" required>
                                <?php foreach (['Banggae Timur', 'Banggae', 'Pamboang', 'Sendana', 'Tammerodo Sendana', 'Tubo Sendana', 'Malunda', 'Ulumanda'] as $kec): ?>
                                    <option value="<?= e($kec) ?>"><?= e($kec) ?></option>
                                <?php endforeach; ?>
                            </select>
                        </div>

                        <div class="form-group">
                            <label for="deskripsi">Deskripsi Singkat</label>
                            <textarea id="deskripsi" name="deskripsi" rows="2" placeholder="Keterangan area sekitar kampus..."></textarea>
                        </div>

                        <button type="submit" class="btn btn-primary btn-block">Simpan Kampus / Area</button>
                    </form>
                </div>
            </div>
        </div>
    </div>
</section>

<?php require dirname(__DIR__) . '/includes/footer.php'; ?>
