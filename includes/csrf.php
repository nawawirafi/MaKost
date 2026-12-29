<?php
declare(strict_types=1);

/**
 * Proteksi CSRF untuk seluruh formulir pengiriman data MaKost
 */

function csrfToken(): string
{
    if (empty($_SESSION['_csrf_token']) || !is_string($_SESSION['_csrf_token'])) {
        $_SESSION['_csrf_token'] = bin2hex(random_bytes(32));
    }
    return $_SESSION['_csrf_token'];
}

function csrfField(): string
{
    return '<input type="hidden" name="_csrf_token" value="' . htmlspecialchars(csrfToken(), ENT_QUOTES, 'UTF-8') . '">';
}

function verifyCsrf(?string $token = null): bool
{
    $submitted = $token ?? ($_POST['_csrf_token'] ?? $_SERVER['HTTP_X_CSRF_TOKEN'] ?? '');
    $sessionToken = $_SESSION['_csrf_token'] ?? '';

    if (!is_string($submitted) || !is_string($sessionToken) || $submitted === '' || $sessionToken === '') {
        return false;
    }

    return hash_equals($sessionToken, $submitted);
}

function requireCsrf(): void
{
    if (!verifyCsrf()) {
        http_response_code(403);
        setFlash('error', 'Sesi formulir tidak valid atau kedaluwarsa (CSRF). Silakan muat ulang halaman dan coba lagi.');
        $referer = $_SERVER['HTTP_REFERER'] ?? appUrl('index.php');
        header('Location: ' . $referer);
        exit;
    }
}
