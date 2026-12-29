<?php
declare(strict_types=1);
require_once __DIR__ . '/includes/init.php';

logoutUser();
session_start();
setFlash('info', 'Anda telah keluar dari sesi MaKost.');
redirect('index.php');
