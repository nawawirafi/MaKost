<?php
declare(strict_types=1);
require_once dirname(__DIR__) . '/includes/init.php';

if ($_SERVER['REQUEST_METHOD'] !== 'POST') {
    redirect('bandingkan.php');
}

requireCsrf();
$action = (string) ($_POST['action'] ?? 'toggle');
$kostId = (int) ($_POST['kost_id'] ?? 0);
$back = $_SERVER['HTTP_REFERER'] ?? appUrl('index.php');

$ids = getCompareIds();

if ($action === 'clear') {
    $_SESSION['compare_kost_ids'] = [];
    setFlash('info', 'Daftar perbandingan kost telah dikosongkan.');
} elseif ($kostId > 0) {
    if (in_array($kostId, $ids, true)) {
        $ids = array_values(array_filter($ids, fn($id) => $id !== $kostId));
        $_SESSION['compare_kost_ids'] = $ids;
        setFlash('info', 'Kost dikeluarkan dari daftar perbandingan.');
    } else {
        if (count($ids) >= 3) {
            setFlash('warning', 'Maksimal 3 kost dapat dibandingkan sekaligus. Hapus salah satu terlebih dahulu.');
        } else {
            $ids[] = $kostId;
            $_SESSION['compare_kost_ids'] = $ids;
            setFlash('success', 'Kost ditambahkan ke perbandingan (' . count($ids) . '/3).');
        }
    }
}

header('Location: ' . $back);
exit;
