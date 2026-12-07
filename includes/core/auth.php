<?php
/**
 * YOUTHKRA Authentication & Authorization Helpers
 * -------------------------------------------------------------
 * Menyediakan autentikasi sesi, fitur Ingat Saya (remember token cookie),
 * pengecekan role pengguna/admin, dan perlindungan token CSRF.
 */

const REMEMBER_COOKIE = 'youthkra_remember';
const REMEMBER_DAYS = 30;

function remember_cookie_options(int $expires): array
{
    return [
        'expires' => $expires,
        'path' => '/',
        'secure' => (!empty($_SERVER['HTTPS']) && $_SERVER['HTTPS'] !== 'off'),
        'httponly' => true,
        'samesite' => 'Lax',
    ];
}

function set_remember_cookie(string $token, int $expires): void
{
    setcookie(REMEMBER_COOKIE, $token, remember_cookie_options($expires));
}

function clear_remember_cookie(): void
{
    setcookie(REMEMBER_COOKIE, '', remember_cookie_options(time() - 3600));
}

function remember_user(array $user): void
{
    $token = bin2hex(random_bytes(32));
    $expires = time() + (REMEMBER_DAYS * 86400);
    db_exec(
        'UPDATE users SET remember_token_hash=?, remember_token_expires=? WHERE id=?',
        [hash('sha256', $token), date('Y-m-d H:i:s', $expires), $user['id']]
    );
    set_remember_cookie($token, $expires);
}

function restore_remembered_login(): void
{
    if (isset($_SESSION['user']) || empty($_COOKIE[REMEMBER_COOKIE])) {
        return;
    }

    $tokenHash = hash('sha256', $_COOKIE[REMEMBER_COOKIE]);
    $user = db_one(
        'SELECT * FROM users WHERE remember_token_hash=? AND remember_token_expires > NOW() LIMIT 1',
        [$tokenHash]
    );

    if (!$user || !$user['is_active'] || !$user['is_verified']) {
        clear_remember_cookie();
        return;
    }

    session_regenerate_id(true);
    $_SESSION['user'] = normalize_user($user);
    remember_user($user);
}

function is_logged_in(): bool
{
    return isset($_SESSION['user']);
}

function normalize_user(?array $user): ?array
{
    if (!$user) {
        return null;
    }
    if (empty($user['avatar']) && !empty($user['photo'])) {
        $user['avatar'] = $user['photo'];
    }
    return $user;
}

function user_avatar_path(?array $user): ?string
{
    if (!$user) {
        return null;
    }
    $path = $user['avatar'] ?? $user['photo'] ?? null;
    return $path ?: null;
}

function user(): ?array
{
    return normalize_user($_SESSION['user'] ?? null);
}

function is_admin(): bool
{
    return is_logged_in() && ($_SESSION['user']['role'] ?? '') === 'admin';
}

function require_login(): void
{
    if (!is_logged_in()) {
        redirect('login.php');
    }
}

function require_admin(): void
{
    if (!is_admin()) {
        flash('error', 'Akses admin diperlukan.');
        redirect('../login.php');
    }
}

function csrf_token(): string
{
    if (empty($_SESSION['csrf'])) {
        $_SESSION['csrf'] = bin2hex(random_bytes(24));
    }
    return $_SESSION['csrf'];
}

function csrf_field(): string
{
    return '<input type="hidden" name="csrf" value="' . e(csrf_token()) . '">';
}

function verify_csrf(): void
{
    if (!hash_equals($_SESSION['csrf'] ?? '', $_POST['csrf'] ?? '')) {
        http_response_code(419);
        exit('CSRF token tidak valid.');
    }
}

function client_ip(): string
{
    return $_SERVER['REMOTE_ADDR'] ?? '0.0.0.0';
}

function rate_limit_file(string $bucket, string $identifier): string
{
    $dir = __DIR__ . '/../../storage/rate_limits';
    if (!is_dir($dir)) {
        @mkdir($dir, 0777, true);
    }
    $htaccess = $dir . '/.htaccess';
    if (!file_exists($htaccess)) {
        @file_put_contents($htaccess, "Require all denied\n");
    }
    return $dir . '/' . hash('sha256', $bucket . '|' . $identifier) . '.json';
}

function rate_limit_read(string $file, int $windowSeconds): array
{
    if (!is_file($file)) {
        return ['attempts' => []];
    }
    $raw = @file_get_contents($file);
    $data = $raw ? json_decode($raw, true) : null;
    $attempts = is_array($data['attempts'] ?? null) ? $data['attempts'] : [];
    $cutoff = time() - $windowSeconds;
    $attempts = array_values(array_filter($attempts, static fn ($ts) => is_int($ts) && $ts > $cutoff));
    return ['attempts' => $attempts];
}

function rate_limit_check(string $bucket, string $identifier, int $maxAttempts = 5, int $windowSeconds = 300): int
{
    $file = rate_limit_file($bucket, $identifier);
    $data = rate_limit_read($file, $windowSeconds);
    if (count($data['attempts']) >= $maxAttempts) {
        $oldest = $data['attempts'][0] ?? time();
        return max(1, ($oldest + $windowSeconds) - time());
    }
    return 0;
}

function rate_limit_hit(string $bucket, string $identifier, int $windowSeconds = 300): void
{
    $file = rate_limit_file($bucket, $identifier);
    $data = rate_limit_read($file, $windowSeconds);
    $data['attempts'][] = time();
    @file_put_contents($file, json_encode($data), LOCK_EX);
}

function rate_limit_clear(string $bucket, string $identifier): void
{
    $file = rate_limit_file($bucket, $identifier);
    if (is_file($file)) {
        @unlink($file);
    }
}

// Inisialisasi pemulihan sesi ingat login otomatis jika cookie tersedia
restore_remembered_login();
