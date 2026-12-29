<?php
declare(strict_types=1);
require_once dirname(__DIR__) . '/includes/init.php';

if ($_SERVER['REQUEST_METHOD'] !== 'POST') {
    redirect('index.php');
}

requireCsrf();
$user = requireRole('mahasiswa');
$kostId = (int) ($_POST['kost_id'] ?? 0);
$back = $_SERVER['HTTP_REFERER'] ?? appUrl('index.php');

if ($kostId <= 0) {
    setFlash('error', 'Kost tidak valid.');
    header('Location: ' . $back);
    exit;
}

$pdo = db();
$check = $pdo->prepare('SELECT id FROM favorit WHERE mahasiswa_id = :mhs AND kost_id = :kost LIMIT 1');
$check->execute([':mhs' => $user['id'], ':kost' => $kostId]);
$existing = $check->fetch();

if ($existing) {
    $del = $pdo->prepare('DELETE FROM favorit WHERE id = :id');
    $del->execute([':id' => $existing['id']]);
    setFlash('info', 'Kost dihapus dari daftar favorit.');
} else {
    $ins = $pdo->prepare('INSERT IGNORE INTO favorit (mahasiswa_id, kost_id) VALUES (:mhs, :kost)');
    $ins->execute([':mhs' => $user['id'], ':kost' => $kostId]);
    setFlash('success', 'Kost disimpan ke daftar favorit Anda.');
}

header('Location: ' . $back);
exit;
