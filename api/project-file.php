<?php
/**
 * YOUTHKRA API: Secure Project File Streaming Endpoint
 * -------------------------------------------------------------
 * Menyajikan berkas tugas akhir secara aman dengan validasi hak akses kepemilikan / role admin.
 */

require_once __DIR__ . '/../includes/functions.php';
require_login();

$id = (int)($_GET['id'] ?? 0);
$row = db_one('SELECT s.*,u.name user_name FROM final_project_submissions s JOIN users u ON u.id=s.user_id WHERE s.id=?', [$id]);
if (!$row || (!is_admin() && (int)$row['user_id'] !== (int)user()['id']) || empty($row['project_file'])) {
    http_response_code(404);
    exit('File tidak ditemukan.');
}

$base = realpath(UPLOAD_DIR . 'private_projects');
$path = UPLOAD_DIR . ltrim($row['project_file'], '/\\');
$real = realpath($path);
if (!$real || !$base || strncmp($real, $base, strlen($base)) !== 0 || !is_file($real)) {
    http_response_code(404);
    exit('File tidak tersedia.');
}

$mime = (new finfo(FILEINFO_MIME_TYPE))->file($real) ?: 'application/octet-stream';
$download = basename($real);
header('Content-Type: ' . $mime);
header('Content-Length: ' . filesize($real));
header('Content-Disposition: inline; filename="' . $download . '"');
readfile($real);
exit;
