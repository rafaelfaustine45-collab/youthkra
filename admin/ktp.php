<?php
require_once '../includes/functions.php';
require_admin();

$id = (int)($_GET['id'] ?? 0);
$u = db_one("SELECT name, ktp_photo FROM users WHERE id=? AND role='user'", [$id]);
if (!$u || empty($u['ktp_photo'])) {
    http_response_code(404);
    exit('Foto KTP tidak ditemukan.');
}

$file = UPLOAD_DIR . ltrim($u['ktp_photo'], '/');
$real = realpath($file);
$base = realpath(UPLOAD_DIR . 'private_ktp');
if (!$real || !$base || strncmp($real, $base, strlen($base)) !== 0 || !is_file($real)) {
    http_response_code(404);
    exit('Foto KTP tidak ditemukan.');
}

$mime = (new finfo(FILEINFO_MIME_TYPE))->file($real);
$allowed = ['image/jpeg', 'image/png', 'image/webp'];
if (!in_array($mime, $allowed, true)) {
    http_response_code(415);
    exit('Format file tidak didukung.');
}

$safeName = preg_replace('/[^a-z0-9_-]/i', '-', $u['name']);
header('Content-Type: ' . $mime);
header('Content-Disposition: inline; filename="ktp-' . $safeName . '"');
readfile($real);
