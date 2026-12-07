<?php
if (session_status() === PHP_SESSION_NONE) {
    $sessionDir = __DIR__ . '/../storage/sessions';
    if (!is_dir($sessionDir)) {
        @mkdir($sessionDir, 0777, true);
    }
    if (is_dir($sessionDir) && is_writable($sessionDir)) {
        session_save_path($sessionDir);
    } elseif (is_writable(sys_get_temp_dir())) {
        session_save_path(sys_get_temp_dir());
    }

    $secure = (!empty($_SERVER['HTTPS']) && $_SERVER['HTTPS'] !== 'off');
    session_set_cookie_params([
        'lifetime' => 0,
        'path' => '/',
        'domain' => '',
        'secure' => $secure,
        'httponly' => true,
        'samesite' => 'Lax',
    ]);

    if (!@session_start()) {
        if (isset($_COOKIE[session_name()])) {
            unset($_COOKIE[session_name()]);
        }
        session_id(bin2hex(random_bytes(16)));
        @session_start();
    }
}
$scheme = (!empty($_SERVER['HTTPS']) && $_SERVER['HTTPS'] !== 'off') ? 'https' : 'http';
$host = $_SERVER['HTTP_HOST'] ?? 'localhost';
// Root URL project dibuat konsisten walaupun halaman berada di folder /admin.
$documentRoot = str_replace('\\', '/', realpath($_SERVER['DOCUMENT_ROOT'] ?? '') ?: '');
$projectRoot = str_replace('\\', '/', realpath(__DIR__ . '/..') ?: dirname(__DIR__));
$basePath = '';
if ($documentRoot !== '' && str_starts_with($projectRoot, $documentRoot)) {
    $basePath = substr($projectRoot, strlen($documentRoot));
}
$basePath = '/' . trim(str_replace('\\', '/', $basePath), '/');
if ($basePath === '/') {
    $basePath = '';
}

define('APP_NAME', 'YOUTHKRA');
define('APP_TAGLINE', 'Satu Langkah, Sejuta Peluang untuk Generasi Emas 2045');
define('APP_DEBUG', getenv('APP_DEBUG') === '1' || getenv('APP_DEBUG') === 'true');
define('MAIL_ENABLED', getenv('MAIL_ENABLED') === '1' || getenv('MAIL_ENABLED') === 'true');
define('MAIL_FROM', getenv('MAIL_FROM') ?: 'no-reply@youthkra.local');
define('BASE_URL', $scheme . '://' . $host . $basePath);
define('UPLOAD_DIR', __DIR__ . '/../uploads/');
define('UPLOAD_URL', BASE_URL . '/uploads/');

if (!is_dir(UPLOAD_DIR)) {
    @mkdir(UPLOAD_DIR, 0777, true);
}
