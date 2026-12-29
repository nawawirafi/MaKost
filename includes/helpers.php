<?php
declare(strict_types=1);

/**
 * Fungsi Helper Umum Aplikasi MaKost
 */

function appConfig(): array
{
    static $config = null;
    if ($config === null) {
        $config = require dirname(__DIR__) . DIRECTORY_SEPARATOR . 'config' . DIRECTORY_SEPARATOR . 'config.php';
    }
    return $config;
}

function basePath(): string
{
    $configured = rtrim((string) appConfig()['base_url'], '/');
    if ($configured !== '') {
        return $configured;
    }

    // Deteksi otomatis base path jika dijalankan di subfolder (mis. localhost/MaKost)
    $docRoot = str_replace('\\', '/', realpath($_SERVER['DOCUMENT_ROOT'] ?? '') ?: '');
    $appRoot = str_replace('\\', '/', realpath(dirname(__DIR__)) ?: '');

    if ($docRoot !== '' && str_starts_with($appRoot, $docRoot)) {
        $rel = trim(substr($appRoot, strlen($docRoot)), '/');
        return $rel === '' ? '' : '/' . $rel;
    }

    return '';
}

function appUrl(string $path = ''): string
{
    $base = basePath();
    $clean = ltrim($path, '/');
    return ($base === '' ? '' : $base) . '/' . $clean;
}

function e(?string $value): string
{
    return htmlspecialchars((string) $value, ENT_QUOTES, 'UTF-8');
}

function rupiah(?int $amount): string
{
    if ($amount === null) {
        return '-';
    }
    return 'Rp ' . number_format($amount, 0, ',', '.');
}

function formatJarak(int $meter): string
{
    if ($meter >= 1000) {
        return number_format($meter / 1000, 1, ',', '.') . ' km';
    }
    return $meter . ' m';
}

function normalizeWhatsapp(string $phone): string
{
    $digits = preg_replace('/\D+/', '', $phone) ?? '';
    if (str_starts_with($digits, '0')) {
        $digits = '62' . substr($digits, 1);
    } elseif ($digits !== '' && !str_starts_with($digits, '62')) {
        $digits = '62' . $digits;
    }
    return $digits;
}

function whatsappUrl(string $phone, string $message): string
{
    $wa = normalizeWhatsapp($phone);
    return 'https://wa.me/' . rawurlencode($wa) . '?text=' . rawurlencode($message);
}

function slugify(string $text): string
{
    $text = strtolower(trim($text));
    $text = preg_replace('/[^a-z0-9]+/', '-', $text) ?? 'kost';
    $text = trim($text, '-');
    return $text !== '' ? $text : 'kost';
}

function generateUniqueSlug(PDO $pdo, string $namaKost, ?int $excludeId = null): string
{
    $base = slugify($namaKost);
    $slug = $base;
    $counter = 1;

    while (true) {
        $sql = 'SELECT id FROM kost WHERE slug = :slug';
        $params = [':slug' => $slug];
        if ($excludeId !== null) {
            $sql .= ' AND id != :exclude_id';
            $params[':exclude_id'] = $excludeId;
        }
        $stmt = $pdo->prepare($sql);
        $stmt->execute($params);
        if (!$stmt->fetch()) {
            return $slug;
        }
        $counter++;
        $slug = $base . '-' . $counter;
    }
}

function setFlash(string $type, string $message): void
{
    $_SESSION['_flash'][] = [
        'type' => $type,
        'message' => $message,
    ];
}

function consumeFlashes(): array
{
    $flashes = $_SESSION['_flash'] ?? [];
    unset($_SESSION['_flash']);
    return $flashes;
}

function redirect(string $path): never
{
    if (!preg_match('#^https?://#i', $path) && !str_starts_with($path, '/')) {
        $path = appUrl($path);
    }
    header('Location: ' . $path);
    exit;
}

function statusVerifikasiBadge(string $status): string
{
    return match ($status) {
        'Tayang' => '<span class="badge badge-success">Tayang</span>',
        'Menunggu Verifikasi' => '<span class="badge badge-warning">Menunggu Verifikasi</span>',
        'Perlu Revisi' => '<span class="badge badge-danger">Perlu Revisi</span>',
        default => '<span class="badge">' . e($status) . '</span>',
    };
}

function statusBookingBadge(string $status): string
{
    return match ($status) {
        'Disetujui' => '<span class="badge badge-success">Disetujui</span>',
        'Menunggu' => '<span class="badge badge-warning">Menunggu</span>',
        'Ditolak' => '<span class="badge badge-danger">Ditolak</span>',
        'Batal' => '<span class="badge badge-muted">Batal</span>',
        default => '<span class="badge">' . e($status) . '</span>',
    };
}

function tipeKostBadge(string $tipe): string
{
    return match ($tipe) {
        'Putra' => '<span class="badge badge-putra">Putra</span>',
        'Putri' => '<span class="badge badge-putri">Putri</span>',
        'Campur' => '<span class="badge badge-campur">Campur</span>',
        default => '<span class="badge">' . e($tipe) . '</span>',
    };
}

function availableRooms(array $kost): int
{
    return max(0, (int) ($kost['sisa_kamar'] ?? 0) - (int) ($kost['kuota_dikunci'] ?? 0));
}

function getCompareIds(): array
{
    $ids = $_SESSION['compare_kost_ids'] ?? [];
    if (!is_array($ids)) {
        return [];
    }
    return array_values(array_unique(array_filter(array_map('intval', $ids), fn($id) => $id > 0)));
}
