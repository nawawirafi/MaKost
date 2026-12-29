<?php
declare(strict_types=1);
require_once dirname(__DIR__) . '/includes/init.php';

if ($_SERVER['REQUEST_METHOD'] !== 'POST') {
    redirect('pemilik/dashboard.php');
}

requireCsrf();
$user = requireRole('pemilik');
$pdo = db();

$fotoId = (int) ($_POST['foto_id'] ?? 0);
$kostId = (int) ($_POST['kost_id'] ?? 0);
$action = (string) ($_POST['action'] ?? '');

$stmt = $pdo->prepare(
    'SELECT f.id, f.kost_id, f.file_path, f.is_utama
     FROM kost_foto f
     JOIN kost k ON k.id = f.kost_id
     WHERE f.id = :fid AND f.kost_id = :kid AND k.pemilik_id = :pid
     LIMIT 1'
);
$stmt->execute([':fid' => $fotoId, ':kid' => $kostId, ':pid' => $user['id']]);
$foto = $stmt->fetch();

if (!$foto) {
    setFlash('error', 'Foto tidak ditemukan atau Anda tidak memiliki izin.');
    redirect('pemilik/dashboard.php');
}

if ($action === 'set_utama') {
    $pdo->prepare('UPDATE kost_foto SET is_utama = 0 WHERE kost_id = :kid')->execute([':kid' => $kostId]);
    $pdo->prepare('UPDATE kost_foto SET is_utama = 1 WHERE id = :fid')->execute([':fid' => $fotoId]);
    setFlash('success', 'Foto utama kost berhasil diperbarui.');
} elseif ($action === 'hapus') {
    $pdo->prepare('DELETE FROM kost_foto WHERE id = :fid')->execute([':fid' => $fotoId]);

    // Hapus file fisik hanya jika berasal dari folder uploads/kost/
    $relPath = str_replace('\\', '/', (string) $foto['file_path']);
    if (str_starts_with($relPath, 'uploads/kost/')) {
        $absPath = dirname(__DIR__) . DIRECTORY_SEPARATOR . str_replace('/', DIRECTORY_SEPARATOR, $relPath);
        if (is_file($absPath)) {
            @unlink($absPath);
        }
    }

    // Pastikan tetap ada 1 foto utama bila masih ada foto tersisa
    if ((int) $foto['is_utama'] === 1) {
        $nextStmt = $pdo->prepare('SELECT id FROM kost_foto WHERE kost_id = :kid ORDER BY urutan ASC, id ASC LIMIT 1');
        $nextStmt->execute([':kid' => $kostId]);
        if ($next = $nextStmt->fetch()) {
            $pdo->prepare('UPDATE kost_foto SET is_utama = 1 WHERE id = :id')->execute([':id' => $next['id']]);
        }
    }

    setFlash('info', 'Foto kost berhasil dihapus.');
}

redirect('pemilik/kost_form.php?id=' . $kostId);
