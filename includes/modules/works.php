<?php
/**
 * YOUTHKRA Creative Works & Portofolio Module
 * -------------------------------------------------------------
 * Menyediakan fungsi pengecekan skema moderasi karya dan penghitungan kurasi karya tertunda.
 */

function ensure_works_moderation_schema(): void
{
    static $checked = false;
    if ($checked) {
        return;
    }
    $checked = true;
    try {
        $cols = db_all("SHOW COLUMNS FROM works");
        $existing = array_column($cols, 'Field');

        if (!in_array('moderation_status', $existing, true)) {
            try { db_exec("ALTER TABLE works ADD COLUMN moderation_status ENUM('pending', 'published', 'rejected') NOT NULL DEFAULT 'pending'"); } catch (Throwable $e) {}
        }
        if (!in_array('rejection_reason', $existing, true)) {
            try { db_exec("ALTER TABLE works ADD COLUMN rejection_reason VARCHAR(255) NULL DEFAULT NULL"); } catch (Throwable $e) {}
        }
    } catch (Throwable $e) {
        // Table or columns might already exist
    }
}

function admin_pending_works_count(): int
{
    ensure_works_moderation_schema();
    try {
        $row = db_one("SELECT COUNT(*) c FROM works WHERE moderation_status='pending'");
        return (int)($row['c'] ?? 0);
    } catch (Throwable $e) {
        return 0;
    }
}
