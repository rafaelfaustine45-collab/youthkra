<?php
/**
 * YOUTHKRA Community & Chat Module
 * -------------------------------------------------------------
 * Menyediakan fungsi schema komunitas, moderasi persetujuan, lampiran obrolan media,
 * kategori komunitas resmi, serta daftar kecamatan Kabupaten Karanganyar.
 */

function ensure_community_chat_media_schema(): void
{
    static $checked = false;
    if ($checked) {
        return;
    }
    $checked = true;
    try {
        $cols = db_all("SHOW COLUMNS FROM community_messages LIKE 'attachment_type'");
        if (empty($cols)) {
            db_exec("ALTER TABLE community_messages 
                ADD COLUMN attachment_type VARCHAR(20) NULL DEFAULT NULL AFTER message,
                ADD COLUMN attachment_url VARCHAR(255) NULL DEFAULT NULL AFTER attachment_type,
                ADD COLUMN attachment_name VARCHAR(255) NULL DEFAULT NULL AFTER attachment_url,
                ADD COLUMN attachment_size INT UNSIGNED NULL DEFAULT NULL AFTER attachment_name,
                ADD COLUMN attachment_duration INT UNSIGNED NULL DEFAULT NULL AFTER attachment_size");
        }
    } catch (Throwable $e) {
        // Table or columns might already exist or DB not ready
    }
}

function ensure_community_approval_schema(): void
{
    static $checked = false;
    if ($checked) {
        return;
    }
    $checked = true;
    try {
        $cols = db_all("SHOW COLUMNS FROM communities");
        $existing = array_column($cols, 'Field');

        if (!in_array('creator_user_id', $existing, true)) {
            try { db_exec("ALTER TABLE communities ADD COLUMN creator_user_id INT UNSIGNED NULL DEFAULT NULL"); } catch (Throwable $e) {}
        }
        if (!in_array('status', $existing, true)) {
            try { db_exec("ALTER TABLE communities ADD COLUMN status ENUM('pending', 'approved', 'rejected') NOT NULL DEFAULT 'approved'"); } catch (Throwable $e) {}
        }
        if (!in_array('rejection_reason', $existing, true)) {
            try { db_exec("ALTER TABLE communities ADD COLUMN rejection_reason VARCHAR(255) NULL DEFAULT NULL"); } catch (Throwable $e) {}
        }
        if (!in_array('created_at', $existing, true)) {
            try { db_exec("ALTER TABLE communities ADD COLUMN created_at TIMESTAMP NOT NULL DEFAULT CURRENT_TIMESTAMP"); } catch (Throwable $e) {}
        }
    } catch (Throwable $e) {
        // Table or columns might already exist or DB not ready
    }
}

function admin_pending_community_count(): int
{
    ensure_community_approval_schema();
    try {
        $row = db_one("SELECT COUNT(*) c FROM communities WHERE status='pending'");
        return (int)($row['c'] ?? 0);
    } catch (Throwable $e) {
        return 0;
    }
}

function chat_attachment_url(?string $path): ?string
{
    return $path ? UPLOAD_URL . ltrim($path, '/') : null;
}

function upload_chat_attachment(string $field): ?array
{
    if (empty($_FILES[$field]) || ($_FILES[$field]['error'] ?? UPLOAD_ERR_NO_FILE) === UPLOAD_ERR_NO_FILE) {
        return null;
    }
    if ($_FILES[$field]['error'] !== UPLOAD_ERR_OK) {
        throw new RuntimeException('Gagal mengunggah lampiran chat.');
    }

    $tmp = $_FILES[$field]['tmp_name'];
    $originalName = basename($_FILES[$field]['name'] ?? 'attachment');
    $size = (int)($_FILES[$field]['size'] ?? 0);
    $ext = strtolower(pathinfo($originalName, PATHINFO_EXTENSION));

    $finfo = new finfo(FILEINFO_MIME_TYPE);
    $mime = $finfo->file($tmp);

    $imageMimes = [
        'image/jpeg' => 'jpg',
        'image/png' => 'png',
        'image/webp' => 'webp',
        'image/gif' => 'gif',
    ];
    $audioMimes = [
        'audio/webm' => 'webm',
        'audio/ogg' => 'ogg',
        'video/webm' => 'webm',
        'audio/wav' => 'wav',
        'audio/x-wav' => 'wav',
        'audio/mpeg' => 'mp3',
        'audio/mp3' => 'mp3',
        'audio/mp4' => 'm4a',
        'audio/x-m4a' => 'm4a',
        'audio/aac' => 'aac',
    ];

    $type = 'file';
    $targetExt = $ext;

    if (isset($imageMimes[$mime])) {
        $type = 'image';
        $targetExt = $imageMimes[$mime];
        if ($size > 10 * 1024 * 1024) {
            throw new RuntimeException('Ukuran foto maksimal 10 MB.');
        }
    } elseif (isset($audioMimes[$mime])) {
        $type = 'audio';
        $targetExt = $audioMimes[$mime];
        if ($size > 20 * 1024 * 1024) {
            throw new RuntimeException('Ukuran voice note maksimal 20 MB.');
        }
    } else {
        $type = 'file';
        if ($size > 25 * 1024 * 1024) {
            throw new RuntimeException('Ukuran file dokumen maksimal 25 MB.');
        }
        $allowedDocs = ['pdf', 'doc', 'docx', 'xls', 'xlsx', 'ppt', 'pptx', 'txt', 'zip', 'rar', 'csv'];
        if (!in_array($ext, $allowedDocs, true)) {
            throw new RuntimeException('Format dokumen tidak didukung. Harap gunakan PDF, DOC/DOCX, XLS/XLSX, PPT/PPTX, TXT, CSV, atau ZIP/RAR.');
        }
        $targetExt = $ext;
    }

    $subdir = 'community_chat';
    $dir = UPLOAD_DIR . $subdir . DIRECTORY_SEPARATOR;
    if (!is_dir($dir) && !mkdir($dir, 0777, true) && !is_dir($dir)) {
        throw new RuntimeException('Folder lampiran chat tidak dapat dibuat.');
    }

    $prefix = match ($type) {
        'image' => 'chat_img_',
        'audio' => 'chat_vn_',
        default => 'chat_doc_'
    };

    $filename = $prefix . bin2hex(random_bytes(10)) . '.' . $targetExt;
    if (!move_uploaded_file($tmp, $dir . $filename)) {
        throw new RuntimeException('File lampiran gagal disimpan.');
    }

    return [
        'type' => $type,
        'url' => $subdir . '/' . $filename,
        'name' => $originalName,
        'size' => $size,
    ];
}

/**
 * Daftar kategori resmi komunitas YOUTHKRA (tersinkronisasi dengan database dan modul web).
 */
function get_community_categories(): array
{
    static $categories = null;
    if ($categories !== null) {
        return $categories;
    }

    $baseCategories = [
        'Teknologi & Digital',
        'Seni, Desain & Kreatif',
        'Bisnis & Kewirausahaan',
        'Sosial & Lingkungan',
        'Pendidikan & Literasi',
        'Olahraga & Kesehatan',
        'Musik & Pertunjukan',
        'Media & Jurnalistik',
    ];

    try {
        $skillCats = db_all("SELECT DISTINCT name FROM skill_categories WHERE name IS NOT NULL AND TRIM(name) != '' ORDER BY id");
        foreach ($skillCats as $sc) {
            $name = trim($sc['name']);
            if ($name !== '' && !in_array($name, $baseCategories, true)) {
                $baseCategories[] = $name;
            }
        }
    } catch (Throwable $e) {
        // Abaikan jika tabel tidak ditemukan
    }

    try {
        $existing = db_all("SELECT DISTINCT category FROM communities WHERE category IS NOT NULL AND TRIM(category) != '' ORDER BY category");
        foreach ($existing as $ec) {
            $cat = trim($ec['category']);
            if ($cat !== '' && !in_array($cat, $baseCategories, true)) {
                $baseCategories[] = $cat;
            }
        }
    } catch (Throwable $e) {
        // Abaikan jika error
    }

    $categories = array_values(array_unique(array_filter($baseCategories)));
    return $categories;
}

/**
 * 17 Kecamatan Resmi di Kabupaten Karanganyar, Jawa Tengah
 */
function get_karanganyar_districts(): array
{
    return [
        'Karanganyar',
        'Colomadu',
        'Jaten',
        'Gondangrejo',
        'Kebakkramat',
        'Tasikmadu',
        'Karangpandan',
        'Matesih',
        'Tawangmangu',
        'Ngargoyoso',
        'Jenawi',
        'Kerjo',
        'Mojogedang',
        'Jumantono',
        'Jumapolo',
        'Jatipuro',
        'Jatiyoso',
    ];
}
