<?php
declare(strict_types=1);

/**
 * Sistem Autentikasi & Otorisasi Berbasis Peran (Mahasiswa, Pemilik Kost, Admin MaKost)
 */

function currentUser(): ?array
{
    if (empty($_SESSION['user_id'])) {
        return null;
    }

    static $cachedUser = null;
    static $cachedId = null;

    $sessionId = (int) $_SESSION['user_id'];
    if ($cachedUser !== null && $cachedId === $sessionId) {
        return $cachedUser;
    }

    $stmt = db()->prepare('SELECT id, nama, email, no_whatsapp, role, is_active FROM users WHERE id = :id LIMIT 1');
    $stmt->execute([':id' => $sessionId]);
    $user = $stmt->fetch();

    if (!$user || (int) $user['is_active'] !== 1) {
        unset($_SESSION['user_id']);
        return null;
    }

    $cachedUser = $user;
    $cachedId = $sessionId;
    return $user;
}

function isLoggedIn(): bool
{
    return currentUser() !== null;
}

function loginAttempt(string $email, string $password): array
{
    $email = strtolower(trim($email));
    if ($email === '' || $password === '') {
        return ['ok' => false, 'message' => 'Email dan kata sandi wajib diisi.'];
    }

    $stmt = db()->prepare('SELECT id, nama, email, no_whatsapp, password_hash, role, is_active FROM users WHERE email = :email LIMIT 1');
    $stmt->execute([':email' => $email]);
    $user = $stmt->fetch();

    if (!$user || !password_verify($password, $user['password_hash'])) {
        return ['ok' => false, 'message' => 'Email atau kata sandi tidak sesuai.'];
    }

    if ((int) $user['is_active'] !== 1) {
        return ['ok' => false, 'message' => 'Akun Anda sedang dinonaktifkan. Hubungi Admin MaKost.'];
    }

    session_regenerate_id(true);
    $_SESSION['user_id'] = (int) $user['id'];

    return ['ok' => true, 'user' => $user];
}

function registerUser(string $nama, string $email, string $noWhatsapp, string $password, string $role): array
{
    $nama = trim($nama);
    $email = strtolower(trim($email));
    $wa = normalizeWhatsapp($noWhatsapp);

    if (!in_array($role, ['mahasiswa', 'pemilik'], true)) {
        return ['ok' => false, 'message' => 'Peran pendaftaran tidak valid.'];
    }
    if (mb_strlen($nama) < 3) {
        return ['ok' => false, 'message' => 'Nama lengkap minimal 3 karakter.'];
    }
    if (!filter_var($email, FILTER_VALIDATE_EMAIL)) {
        return ['ok' => false, 'message' => 'Format alamat email tidak valid.'];
    }
    if (strlen($wa) < 10 || strlen($wa) > 16) {
        return ['ok' => false, 'message' => 'Nomor WhatsApp tidak valid (contoh: 082190112233).'];
    }
    if (strlen($password) < 6) {
        return ['ok' => false, 'message' => 'Kata sandi minimal 6 karakter.'];
    }

    $pdo = db();
    $check = $pdo->prepare('SELECT id FROM users WHERE email = :email LIMIT 1');
    $check->execute([':email' => $email]);
    if ($check->fetch()) {
        return ['ok' => false, 'message' => 'Email sudah terdaftar. Silakan masuk atau gunakan email lain.'];
    }

    $hash = password_hash($password, PASSWORD_BCRYPT);
    $insert = $pdo->prepare(
        'INSERT INTO users (nama, email, no_whatsapp, password_hash, role) VALUES (:nama, :email, :wa, :hash, :role)'
    );
    $insert->execute([
        ':nama' => $nama,
        ':email' => $email,
        ':wa' => $wa,
        ':hash' => $hash,
        ':role' => $role,
    ]);

    session_regenerate_id(true);
    $_SESSION['user_id'] = (int) $pdo->lastInsertId();

    return ['ok' => true, 'role' => $role];
}

function logoutUser(): void
{
    $_SESSION = [];
    if (ini_get('session.use_cookies')) {
        $params = session_get_cookie_params();
        setcookie(
            session_name(),
            '',
            time() - 42000,
            $params['path'],
            $params['domain'],
            $params['secure'],
            $params['httponly']
        );
    }
    session_destroy();
}

function requireLogin(): array
{
    $user = currentUser();
    if ($user === null) {
        setFlash('warning', 'Silakan masuk terlebih dahulu untuk melanjutkan.');
        $next = $_SERVER['REQUEST_URI'] ?? '';
        redirect('login.php' . ($next !== '' ? '?next=' . urlencode($next) : ''));
    }
    return $user;
}

function requireRole(string|array $roles): array
{
    $user = requireLogin();
    $allowed = is_array($roles) ? $roles : [$roles];

    if (!in_array($user['role'], $allowed, true)) {
        setFlash('error', 'Anda tidak memiliki izin mengakses halaman tersebut.');
        redirect(dashboardPathForRole($user['role']));
    }

    return $user;
}

function dashboardPathForRole(string $role): string
{
    return match ($role) {
        'admin' => 'admin/dashboard.php',
        'pemilik' => 'pemilik/dashboard.php',
        default => 'mahasiswa/dashboard.php',
    };
}
