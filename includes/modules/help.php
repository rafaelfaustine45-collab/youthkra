<?php
/**
 * YOUTHKRA Help Center & Support Ticket Module
 * -------------------------------------------------------------
 * Menyediakan pembuatan skema tiket bantuan, upload lampiran tiket, dan perhitungan tiket aktif.
 */

function ensure_help_center_schema(): void
{
    static $checked = false;
    if ($checked) {
        return;
    }
    $checked = true;
    try {
        db_exec("CREATE TABLE IF NOT EXISTS `help_tickets` (
            `id` INT UNSIGNED AUTO_INCREMENT PRIMARY KEY,
            `ticket_code` VARCHAR(32) NOT NULL UNIQUE,
            `user_id` INT UNSIGNED NOT NULL,
            `category` VARCHAR(60) NOT NULL,
            `priority` ENUM('biasa', 'penting', 'mendesak') NOT NULL DEFAULT 'biasa',
            `subject` VARCHAR(191) NOT NULL,
            `message` TEXT NOT NULL,
            `attachment` VARCHAR(255) NULL DEFAULT NULL,
            `status` ENUM('open', 'in_progress', 'resolved', 'closed') NOT NULL DEFAULT 'open',
            `admin_notes` TEXT NULL DEFAULT NULL,
            `created_at` TIMESTAMP NOT NULL DEFAULT CURRENT_TIMESTAMP,
            `updated_at` TIMESTAMP NOT NULL DEFAULT CURRENT_TIMESTAMP ON UPDATE CURRENT_TIMESTAMP,
            KEY `idx_ht_user` (`user_id`),
            KEY `idx_ht_status` (`status`)
        ) ENGINE=InnoDB DEFAULT CHARSET=utf8mb4");

        db_exec("CREATE TABLE IF NOT EXISTS `help_ticket_replies` (
            `id` INT UNSIGNED AUTO_INCREMENT PRIMARY KEY,
            `ticket_id` INT UNSIGNED NOT NULL,
            `user_id` INT UNSIGNED NOT NULL,
            `is_admin` TINYINT(1) NOT NULL DEFAULT 0,
            `message` TEXT NOT NULL,
            `attachment` VARCHAR(255) NULL DEFAULT NULL,
            `created_at` TIMESTAMP NOT NULL DEFAULT CURRENT_TIMESTAMP,
            KEY `idx_htr_ticket` (`ticket_id`)
        ) ENGINE=InnoDB DEFAULT CHARSET=utf8mb4");

        // Pastikan kolom district ada di tabel users
        $userCols = db_all("SHOW COLUMNS FROM users LIKE 'district'");
        if (empty($userCols)) {
            try {
                db_exec("ALTER TABLE users ADD COLUMN district VARCHAR(60) NULL DEFAULT NULL AFTER bio");
            } catch (Throwable $e) {}
        }
    } catch (Throwable $e) {
        // Table or columns might already exist
    }
}

function admin_pending_help_count(): int
{
    ensure_help_center_schema();
    try {
        $row = db_one("SELECT COUNT(*) c FROM help_tickets WHERE status IN ('open', 'in_progress')");
        return (int)($row['c'] ?? 0);
    } catch (Throwable $e) {
        return 0;
    }
}

function user_active_help_count(int $userId): int
{
    if ($userId <= 0) {
        return 0;
    }
    ensure_help_center_schema();
    try {
        $row = db_one("SELECT COUNT(*) c FROM help_tickets WHERE user_id=? AND status IN ('open', 'in_progress')", [$userId]);
        return (int)($row['c'] ?? 0);
    } catch (Throwable $e) {
        return 0;
    }
}

function upload_help_attachment(string $field): ?string
{
    if (empty($_FILES[$field]) || ($_FILES[$field]['error'] ?? UPLOAD_ERR_NO_FILE) === UPLOAD_ERR_NO_FILE) {
        return null;
    }
    if ($_FILES[$field]['error'] !== UPLOAD_ERR_OK) {
        throw new RuntimeException('Gagal mengunggah berkas lampiran.');
    }
    if ($_FILES[$field]['size'] > 10 * 1024 * 1024) {
        throw new RuntimeException('Ukuran berkas lampiran maksimal 10 MB.');
    }
    $tmp = $_FILES[$field]['tmp_name'];
    $original = $_FILES[$field]['name'] ?? 'attachment';
    $ext = strtolower(pathinfo($original, PATHINFO_EXTENSION));
    $allowed = ['jpg', 'jpeg', 'png', 'webp', 'pdf', 'doc', 'docx', 'zip', 'rar'];
    if (!in_array($ext, $allowed, true)) {
        throw new RuntimeException('Format lampiran harus berupa JPG, PNG, WEBP, PDF, DOC/DOCX, ZIP, atau RAR.');
    }
    $dir = UPLOAD_DIR . 'help' . DIRECTORY_SEPARATOR;
    if (!is_dir($dir) && !mkdir($dir, 0777, true) && !is_dir($dir)) {
        throw new RuntimeException('Folder upload bantuan tidak dapat dibuat.');
    }
    $filename = 'help_' . bin2hex(random_bytes(8)) . '.' . $ext;
    if (!move_uploaded_file($tmp, $dir . $filename)) {
        throw new RuntimeException('Gagal menyimpan berkas lampiran.');
    }
    return 'help/' . $filename;
}

function help_attachment_url(?string $path): ?string
{
    return $path ? UPLOAD_URL . ltrim($path, '/') : null;
}
