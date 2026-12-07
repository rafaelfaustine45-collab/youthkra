<?php
/**
 * YOUTHKRA Utility & Formatting Helpers
 * -------------------------------------------------------------
 * Menyediakan fungsi sanitasi, formatting waktu & berkas, flash messages, dan upload berkas.
 */

function e(?string $value): string
{
    return htmlspecialchars($value ?? '', ENT_QUOTES, 'UTF-8');
}

function redirect(string $url): never
{
    header("Location: {$url}");
    exit;
}

function flash(string $type, string $message): void
{
    $_SESSION['flash'][] = ['type' => $type, 'message' => $message];
}

function pull_flashes(): array
{
    $items = $_SESSION['flash'] ?? [];
    unset($_SESSION['flash']);
    return $items;
}

function fmt_date(?string $date): string
{
    if (!$date) {
        return '-';
    }
    $ts = strtotime($date);
    return $ts ? date('d M Y', $ts) : '-';
}

function fmt_filesize(?int $bytes): string
{
    if (!$bytes || $bytes <= 0) {
        return '0 B';
    }
    $units = ['B', 'KB', 'MB', 'GB'];
    $i = (int)floor(log($bytes, 1024));
    if ($i >= count($units)) {
        $i = count($units) - 1;
    }
    return round($bytes / pow(1024, $i), 1) . ' ' . $units[$i];
}

function fmt_duration(?int $seconds): string
{
    if (!$seconds || $seconds <= 0) {
        return '0:00';
    }
    $m = floor($seconds / 60);
    $s = $seconds % 60;
    return sprintf('%d:%02d', $m, $s);
}

function active(string $file): string
{
    return basename($_SERVER['PHP_SELF']) === $file ? 'active' : '';
}

function initials(string $name): string
{
    $p = preg_split('/\s+/', trim($name));
    return strtoupper(substr($p[0] ?? 'U', 0, 1) . substr($p[1] ?? '', 0, 1));
}

function notify(int $userId, string $title, string $message, string $type = 'info'): void
{
    db_exec('INSERT INTO notifications(user_id,title,message,type) VALUES(?,?,?,?)', [$userId, $title, $message, $type]);
}

function send_app_mail(string $toEmail, string $subject, string $body): bool
{
    if (!defined('MAIL_ENABLED') || !MAIL_ENABLED || !filter_var($toEmail, FILTER_VALIDATE_EMAIL)) {
        return false;
    }
    $from = defined('MAIL_FROM') ? MAIL_FROM : 'no-reply@youthkra.local';
    $headers = "From: YOUTHKRA <{$from}>\r\nContent-Type: text/plain; charset=UTF-8\r\n";
    return @mail($toEmail, $subject, $body, $headers);
}

function current_path(): string
{
    return basename($_SERVER['PHP_SELF']);
}

function upload_image(string $field, string $subdir = '', string $prefix = 'yk_'): ?string
{
    if (empty($_FILES[$field]) || ($_FILES[$field]['error'] ?? UPLOAD_ERR_NO_FILE) === UPLOAD_ERR_NO_FILE) {
        return null;
    }
    if ($_FILES[$field]['error'] !== UPLOAD_ERR_OK) {
        throw new RuntimeException('Upload gambar gagal.');
    }
    if ($_FILES[$field]['size'] > 5 * 1024 * 1024) {
        throw new RuntimeException('Ukuran gambar maksimal 5 MB.');
    }
    $tmp = $_FILES[$field]['tmp_name'];
    $finfo = new finfo(FILEINFO_MIME_TYPE);
    $mime = $finfo->file($tmp);
    $allowed = ['image/jpeg' => 'jpg', 'image/png' => 'png', 'image/webp' => 'webp'];
    if (!isset($allowed[$mime])) {
        throw new RuntimeException('Format gambar harus JPG, PNG, atau WEBP.');
    }
    $dir = UPLOAD_DIR . ($subdir !== '' ? trim($subdir, '/\\') . DIRECTORY_SEPARATOR : '');
    if (!is_dir($dir) && !mkdir($dir, 0777, true) && !is_dir($dir)) {
        throw new RuntimeException('Folder upload tidak dapat dibuat.');
    }
    $filename = $prefix . bin2hex(random_bytes(10)) . '.' . $allowed[$mime];
    if (!move_uploaded_file($tmp, $dir . $filename)) {
        throw new RuntimeException('Gambar gagal disimpan.');
    }
    return ($subdir !== '' ? trim($subdir, '/\\') . '/' : '') . $filename;
}

function avatar_url(?string $path): ?string
{
    return $path ? UPLOAD_URL . ltrim($path, '/') : null;
}

function upload_project_file(string $field, string $subdir = 'private_projects', string $prefix = 'project_'): ?string
{
    if (empty($_FILES[$field]) || ($_FILES[$field]['error'] ?? UPLOAD_ERR_NO_FILE) === UPLOAD_ERR_NO_FILE) {
        return null;
    }
    if ($_FILES[$field]['error'] !== UPLOAD_ERR_OK) {
        throw new RuntimeException('Upload file proyek gagal.');
    }
    if ($_FILES[$field]['size'] > 20 * 1024 * 1024) {
        throw new RuntimeException('Ukuran file proyek maksimal 20 MB.');
    }
    $tmp = $_FILES[$field]['tmp_name'];
    $original = $_FILES[$field]['name'] ?? '';
    $ext = strtolower(pathinfo($original, PATHINFO_EXTENSION));
    $allowed = ['zip', 'pdf', 'doc', 'docx'];
    if (!in_array($ext, $allowed, true)) {
        throw new RuntimeException('File proyek harus ZIP, PDF, DOC, atau DOCX.');
    }
    $finfo = new finfo(FILEINFO_MIME_TYPE);
    $mime = $finfo->file($tmp);
    $allowedMimes = [
        'zip' => ['application/zip', 'application/x-zip-compressed', 'application/octet-stream'],
        'pdf' => ['application/pdf'],
        'doc' => ['application/msword', 'application/octet-stream'],
        'docx' => ['application/vnd.openxmlformats-officedocument.wordprocessingml.document', 'application/zip', 'application/octet-stream'],
    ];
    if (!in_array($mime, $allowedMimes[$ext] ?? [], true)) {
        throw new RuntimeException('Jenis file proyek tidak valid.');
    }
    $dir = UPLOAD_DIR . trim($subdir, '/\\') . DIRECTORY_SEPARATOR;
    if (!is_dir($dir) && !mkdir($dir, 0777, true) && !is_dir($dir)) {
        throw new RuntimeException('Folder upload proyek tidak dapat dibuat.');
    }
    $filename = $prefix . bin2hex(random_bytes(10)) . '.' . $ext;
    if (!move_uploaded_file($tmp, $dir . $filename)) {
        throw new RuntimeException('File proyek gagal disimpan.');
    }
    return trim($subdir, '/\\') . '/' . $filename;
}
