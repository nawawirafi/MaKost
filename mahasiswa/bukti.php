<?php
declare(strict_types=1);
require_once dirname(__DIR__) . '/includes/init.php';

$user = requireLogin();
$pdo = db();

$id = (int) ($_GET['id'] ?? 0);
$stmt = $pdo->prepare(
    'SELECT bs.*, k.nama_kost, k.alamat, k.kelurahan, k.kecamatan, k.tipe, k.harga_bulanan, k.harga_tahunan, k.pemilik_id,
            m.nama AS nama_mahasiswa, m.email AS email_mahasiswa, m.no_whatsapp AS wa_mahasiswa,
            p.nama AS nama_pemilik, p.no_whatsapp AS wa_pemilik
     FROM booking_survei bs
     JOIN kost k ON k.id = bs.kost_id
     JOIN users m ON m.id = bs.mahasiswa_id
     JOIN users p ON p.id = k.pemilik_id
     WHERE bs.id = :id
     LIMIT 1'
);
$stmt->execute([':id' => $id]);
$b = $stmt->fetch();

if (!$b) {
    setFlash('error', 'Bukti pengajuan tidak ditemukan.');
    redirect(dashboardPathForRole($user['role']));
}

$allowed = $user['role'] === 'admin'
    || (int) $b['mahasiswa_id'] === (int) $user['id']
    || (int) $b['pemilik_id'] === (int) $user['id'];

if (!$allowed) {
    setFlash('error', 'Anda tidak memiliki izin melihat bukti pengajuan ini.');
    redirect(dashboardPathForRole($user['role']));
}
?>
<!DOCTYPE html>
<html lang="id">
<head>
    <meta charset="UTF-8">
    <meta name="viewport" content="width=device-width, initial-scale=1.0">
    <title>Bukti Pengajuan <?= e($b['kode_pengajuan']) ?> — MaKost Majene</title>
    <link rel="icon" type="image/svg+xml" href="<?= e(appUrl('assets/img/favicon.svg')) ?>">
    <link rel="stylesheet" href="<?= e(appUrl('assets/css/style.css')) ?>">
    <style>
        @media print {
            .no-print { display: none !important; }
            body { background: #fff; }
            .card { box-shadow: none; border: 1px solid #cbd5e1; }
        }
    </style>
</head>
<body>
<div class="container" style="max-width:740px;padding:28px 16px;">
    <div class="flex-row no-print mb-2" style="justify-content:space-between;">
        <a href="<?= e(appUrl(dashboardPathForRole($user['role']))) ?>" class="btn btn-outline btn-sm">&larr; Kembali ke Dashboard</a>
        <button type="button" onclick="window.print()" class="btn btn-primary btn-sm">Cetak / Simpan PDF</button>
    </div>

    <div class="card">
        <div style="background:var(--navy);color:#fff;padding:20px 24px;display:flex;justify-content:space-between;align-items:center;flex-wrap:wrap;gap:10px;">
            <div>
                <div style="font-size:0.78rem;letter-spacing:0.08em;text-transform:uppercase;color:#5eead4;">MaKost • Kabupaten Majene</div>
                <h2 style="margin:4px 0 0;font-size:1.35rem;">Bukti Pengajuan <?= e($b['jenis']) ?></h2>
            </div>
            <div style="text-align:right;">
                <div style="font-size:0.78rem;color:#cbd5e1;">Kode Pengajuan</div>
                <strong style="font-size:1.1rem;"><?= e($b['kode_pengajuan']) ?></strong>
            </div>
        </div>

        <div class="card-body">
            <div class="flex-row mb-2" style="justify-content:space-between;">
                <div>Status Pengajuan: <?= statusBookingBadge($b['status']) ?></div>
                <div class="small muted">Dibuat: <?= e(date('d M Y H:i', strtotime($b['created_at']))) ?> WITA</div>
            </div>

            <table>
                <tbody>
                    <tr>
                        <th style="width:220px;">Nama Mahasiswa</th>
                        <td><strong><?= e($b['nama_mahasiswa']) ?></strong> (WA: <?= e($b['wa_mahasiswa']) ?>)</td>
                    </tr>
                    <tr>
                        <th>Properti Kost</th>
                        <td>
                            <strong><?= e($b['nama_kost']) ?></strong> (<?= e($b['tipe']) ?>)<br>
                            <span class="small muted"><?= e($b['alamat']) ?>, Kel. <?= e($b['kelurahan']) ?>, Kec. <?= e($b['kecamatan']) ?></span>
                        </td>
                    </tr>
                    <tr>
                        <th>Pemilik Kost</th>
                        <td><?= e($b['nama_pemilik']) ?> (WA: <?= e($b['wa_pemilik']) ?>)</td>
                    </tr>
                    <tr>
                        <th>Jenis &amp; Durasi</th>
                        <td>
                            <strong><?= e($b['jenis']) ?></strong>
                            <?= !empty($b['durasi_sewa']) ? ' — Rencana Sewa ' . e($b['durasi_sewa']) : '' ?>
                        </td>
                    </tr>
                    <tr>
                        <th>Tanggal Rencana</th>
                        <td><strong><?= e(date('d F Y', strtotime($b['tanggal_rencana']))) ?></strong></td>
                    </tr>
                    <tr>
                        <th>Tarif Kost</th>
                        <td>
                            <?= e(rupiah((int) $b['harga_bulanan'])) ?> / bulan
                            <?= !empty($b['harga_tahunan']) ? ' &bull; ' . e(rupiah((int) $b['harga_tahunan'])) . ' / tahun' : '' ?>
                        </td>
                    </tr>
                    <tr>
                        <th>Catatan Mahasiswa</th>
                        <td><?= e($b['catatan_mahasiswa'] ?: '-') ?></td>
                    </tr>
                    <tr>
                        <th>Catatan Pemilik Kost</th>
                        <td><?= e($b['catatan_pemilik'] ?: '-') ?></td>
                    </tr>
                </tbody>
            </table>

            <p class="small muted mt-2 mb-0">
                Dokumen ini diterbitkan secara otomatis oleh sistem MaKost (Majene Kost) dengan mekanisme penguncian kuota kamar berbasis transaksi InnoDB.
            </p>
        </div>
    </div>
</div>
</body>
</html>
