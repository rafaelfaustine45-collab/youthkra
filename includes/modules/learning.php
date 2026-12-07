<?php
/**
 * YOUTHKRA Learning & Gamification Module
 * -------------------------------------------------------------
 * Menyediakan sistem progres belajar, penilaian kuis, evaluasi tugas akhir,
 * sinkronisasi lencana prestasi (badges/gamifikasi), dan generator barcode sertifikat SVG ISO/IEC 15417.
 */

function ensure_gamification_schema(): void
{
    static $checked = false;
    if ($checked) {
        return;
    }
    $checked = true;
    try {
        db_exec("CREATE TABLE IF NOT EXISTS `achievements` (
            `id` INT UNSIGNED AUTO_INCREMENT PRIMARY KEY,
            `user_id` INT UNSIGNED NOT NULL,
            `badge_key` VARCHAR(50) NOT NULL,
            `title` VARCHAR(100) NOT NULL,
            `description` VARCHAR(255) NOT NULL,
            `icon` VARCHAR(50) NOT NULL,
            `unlocked_at` TIMESTAMP NOT NULL DEFAULT CURRENT_TIMESTAMP,
            KEY `idx_ach_user` (`user_id`)
        ) ENGINE=InnoDB DEFAULT CHARSET=utf8mb4");

        $cols = db_all("SHOW COLUMNS FROM achievements");
        $fields = array_column($cols, 'Field');
        if (!in_array('badge_key', $fields, true)) {
            try { db_exec("ALTER TABLE achievements ADD COLUMN badge_key VARCHAR(50) NULL AFTER user_id"); } catch (Throwable $e) {}
        }
        if (!in_array('unlocked_at', $fields, true)) {
            try { db_exec("ALTER TABLE achievements ADD COLUMN unlocked_at TIMESTAMP NOT NULL DEFAULT CURRENT_TIMESTAMP"); } catch (Throwable $e) {}
        }
    } catch (Throwable $e) {
        // Abaikan jika database belum siap
    }
}

function get_all_badge_definitions(): array
{
    return [
        'pioneer' => [
            'key' => 'pioneer',
            'title' => 'Pionir Muda',
            'description' => 'Mendaftar dan melengkapi data profil akun di platform Youthkra.',
            'icon' => 'fa-rocket',
            'color' => '#3b82f6',
            'criteria' => 'Lengkapi identitas profil akunmu.',
        ],
        'first_quiz' => [
            'key' => 'first_quiz',
            'title' => 'Pembelajar Tangguh',
            'description' => 'Menyelesaikan modul belajar pertama dan lulus quiz evaluasi.',
            'icon' => 'fa-book-bookmark',
            'color' => '#10b981',
            'criteria' => 'Lulus minimal 1 kuis materi pembelajaran.',
        ],
        'digital_scholar' => [
            'key' => 'digital_scholar',
            'title' => 'Cendekia Digital',
            'description' => 'Menuntaskan seluruh kuis materi pembelajaran yang tersedia.',
            'icon' => 'fa-graduation-cap',
            'color' => '#8b5cf6',
            'criteria' => 'Lulus semua kuis materi yang tersedia.',
        ],
        'master_youthkra' => [
            'key' => 'master_youthkra',
            'title' => 'Master Youthkra',
            'description' => 'Menuntaskan seluruh kurikulum dan Tugas Akhir telah dinilai resmi oleh admin.',
            'icon' => 'fa-award',
            'color' => '#f59e0b',
            'criteria' => 'Selesaikan semua materi dan tugas akhir dinilai lulus.',
        ],
        'community_spirit' => [
            'key' => 'community_spirit',
            'title' => 'Jiwa Kolaboratif',
            'description' => 'Bergabung dan aktif menjadi anggota di komunitas pemuda Karanganyar.',
            'icon' => 'fa-users',
            'color' => '#06b6d4',
            'criteria' => 'Bergabung dengan minimal 1 komunitas.',
        ],
        'community_founder' => [
            'key' => 'community_founder',
            'title' => 'Inovator Komunitas',
            'description' => 'Mendirikan komunitas baru yang telah disetujui resmi oleh admin.',
            'icon' => 'fa-crown',
            'color' => '#ec4899',
            'criteria' => 'Mengajukan komunitas baru dan disetujui admin.',
        ],
        'creative_maker' => [
            'key' => 'creative_maker',
            'title' => 'Kreator Berbakat',
            'description' => 'Karya portofolio berhasil lolos kurasi dan terbit di Galeri Karya publik.',
            'icon' => 'fa-palette',
            'color' => '#f97316',
            'criteria' => 'Publikasikan karya dan disetujui di Galeri Karya.',
        ],
        'active_participant' => [
            'key' => 'active_participant',
            'title' => 'Pemuda Aktif',
            'description' => 'Mendaftar dan berpartisipasi dalam agenda event kepemudaan.',
            'icon' => 'fa-calendar-check',
            'color' => '#14b8a6',
            'criteria' => 'Daftar ke minimal 1 event kegiatan pemuda.',
        ],
    ];
}

/**
 * Hitung data progres kurikulum & kelayakan sertifikat pengguna
 */
function get_user_progress_data(int $userId): array
{
    $materialsTotal = (int)(db_one('SELECT COUNT(*) c FROM materials')['c'] ?? 0);
    $materialsDone = (int)(db_one(
        'SELECT COUNT(DISTINCT q.material_id) c 
         FROM quizzes q 
         JOIN quiz_attempts qa ON qa.quiz_id=q.id 
         WHERE qa.user_id=? AND qa.passed=1',
        [$userId]
    )['c'] ?? 0);

    $task = db_one('SELECT * FROM final_project_tasks WHERE is_active=1 ORDER BY id DESC LIMIT 1');
    $submission = $task ? db_one(
        'SELECT * FROM final_project_submissions WHERE task_id=? AND user_id=? ORDER BY id DESC LIMIT 1',
        [$task['id'], $userId]
    ) : null;

    $finalDone = $submission && $submission['status'] === 'graded' && $submission['score'] !== null;
    $totalUnits = $materialsTotal + ($task ? 1 : 0);
    $doneUnits = $materialsDone + ($finalDone ? 1 : 0);
    $overallPercent = $totalUnits > 0 ? (int)round(($doneUnits / $totalUnits) * 100) : 0;
    
    // User berhak atas sertifikat jika materi selesai dan tugas akhir dinilai (atau progres 100%)
    $isEligible = ($materialsTotal > 0 && $materialsDone >= $materialsTotal) && (!$task || $finalDone);

    $year = date('Y');
    $code = 'YK/' . $year . '/' . str_pad((string)$userId, 4, '0', STR_PAD_LEFT);

    return [
        'materials_total' => $materialsTotal,
        'materials_done' => $materialsDone,
        'has_task' => (bool)$task,
        'task' => $task,
        'submission' => $submission,
        'final_done' => $finalDone,
        'total_units' => $totalUnits,
        'done_units' => $doneUnits,
        'overall_percent' => $overallPercent,
        'is_eligible' => $isEligible,
        'certificate_code' => $code,
    ];
}

/**
 * Sinkronisasi otomatis lencana prestasi berdasarkan aktivitas riil pengguna
 */
function sync_user_achievements(int $userId): array
{
    ensure_gamification_schema();
    $definitions = get_all_badge_definitions();
    
    // Ambil data user
    $u = db_one('SELECT * FROM users WHERE id=?', [$userId]);
    if (!$u) {
        return ['unlocked' => [], 'all' => []];
    }

    // Ambil badge yang sudah ada di database
    $existingRows = db_all('SELECT * FROM achievements WHERE user_id=?', [$userId]);
    $existingMap = [];
    foreach ($existingRows as $row) {
        $key = !empty($row['badge_key']) ? $row['badge_key'] : $row['title'];
        $existingMap[$key] = $row;
        // Map juga by title jika badge_key belum diisi
        $existingMap[$row['title']] = $row;
    }

    // Ambil statistik aktivitas pengguna
    $passedQuizzes = (int)(db_one('SELECT COUNT(*) c FROM quiz_attempts WHERE user_id=? AND passed=1', [$userId])['c'] ?? 0);
    $progress = get_user_progress_data($userId);
    $communityCount = (int)(db_one('SELECT COUNT(*) c FROM community_members WHERE user_id=?', [$userId])['c'] ?? 0);
    $founderCount = (int)(db_one("SELECT COUNT(*) c FROM communities WHERE creator_user_id=? AND status='approved'", [$userId])['c'] ?? 0);
    $workCount = (int)(db_one("SELECT COUNT(*) c FROM works WHERE user_id=? AND moderation_status='published'", [$userId])['c'] ?? 0);
    $eventCount = (int)(db_one('SELECT COUNT(*) c FROM event_registrations WHERE user_id=?', [$userId])['c'] ?? 0);

    // Evaluasi setiap badge
    $toUnlock = [];
    
    // 1. Pioneer
    if (!empty($u['name']) && (!empty($u['bio']) || !empty($u['phone']) || !empty($u['avatar']))) {
        $toUnlock[] = 'pioneer';
    }
    // 2. First Quiz
    if ($passedQuizzes >= 1) {
        $toUnlock[] = 'first_quiz';
    }
    // 3. Digital Scholar
    if ($progress['materials_total'] > 0 && $progress['materials_done'] >= $progress['materials_total']) {
        $toUnlock[] = 'digital_scholar';
    }
    // 4. Master Youthkra
    if ($progress['is_eligible']) {
        $toUnlock[] = 'master_youthkra';
    }
    // 5. Community Spirit
    if ($communityCount >= 1) {
        $toUnlock[] = 'community_spirit';
    }
    // 6. Community Founder
    if ($founderCount >= 1) {
        $toUnlock[] = 'community_founder';
    }
    // 7. Creative Maker
    if ($workCount >= 1) {
        $toUnlock[] = 'creative_maker';
    }
    // 8. Active Participant
    if ($eventCount >= 1) {
        $toUnlock[] = 'active_participant';
    }

    // Berikan badge baru ke database
    foreach ($toUnlock as $badgeKey) {
        if (!isset($definitions[$badgeKey])) {
            continue;
        }
        $def = $definitions[$badgeKey];
        if (!isset($existingMap[$badgeKey]) && !isset($existingMap[$def['title']])) {
            try {
                db_exec(
                    'INSERT INTO achievements(user_id, badge_key, title, description, icon, unlocked_at) VALUES(?,?,?,?,?,NOW())',
                    [$userId, $badgeKey, $def['title'], $def['description'], $def['icon']]
                );
                notify(
                    $userId,
                    'Lencana Baru: ' . $def['title'],
                    'Selamat! Kamu berhasil membuka lencana "' . $def['title'] . '".',
                    'success'
                );
            } catch (Throwable $e) {}
        }
    }

    // Refresh data lencana terbaru
    $latestRows = db_all('SELECT * FROM achievements WHERE user_id=? ORDER BY id DESC', [$userId]);
    $unlockedMap = [];
    foreach ($latestRows as $r) {
        $key = !empty($r['badge_key']) ? $r['badge_key'] : null;
        if (!$key) {
            foreach ($definitions as $k => $d) {
                if ($d['title'] === $r['title']) {
                    $key = $k;
                    break;
                }
            }
        }
        if ($key) {
            $unlockedMap[$key] = $r;
        }
    }

    $allBadges = [];
    foreach ($definitions as $k => $def) {
        $isUnlocked = isset($unlockedMap[$k]);
        $unlockedRow = $isUnlocked ? $unlockedMap[$k] : null;
        $allBadges[$k] = array_merge($def, [
            'is_unlocked' => $isUnlocked,
            'unlocked_at' => $unlockedRow['unlocked_at'] ?? null,
        ]);
    }

    return [
        'unlocked' => $latestRows,
        'all' => $allBadges,
    ];
}

/**
 * Render Code 128B Linear Barcode as crisp vector SVG.
 * 100% compliant with ISO/IEC 15417 Code 128 standard.
 * Genuinely scannable by smartphone camera apps, Google Lens, and barcode scanners.
 */
function render_code128_svg(string $text, int $barHeight = 32, bool $showText = false, ?int $maxWidth = null): string
{
    static $patterns = [
        0 => '212222', 1 => '222122', 2 => '222221', 3 => '121223', 4 => '121322',
        5 => '131222', 6 => '122213', 7 => '122312', 8 => '132212', 9 => '221213',
        10 => '221312', 11 => '231212', 12 => '112232', 13 => '122132', 14 => '122231',
        15 => '113222', 16 => '123122', 17 => '123221', 18 => '223211', 19 => '221132',
        20 => '221231', 21 => '213212', 22 => '223112', 23 => '312131', 24 => '311222',
        25 => '321122', 26 => '321221', 27 => '312212', 28 => '322112', 29 => '322211',
        30 => '212123', 31 => '212321', 32 => '232121', 33 => '111323', 34 => '131123',
        35 => '131321', 36 => '112313', 37 => '132113', 38 => '132311', 39 => '211313',
        40 => '231113', 41 => '231311', 42 => '112133', 43 => '112331', 44 => '132131',
        45 => '113123', 46 => '113321', 47 => '133121', 48 => '313121', 49 => '211331',
        50 => '231131', 51 => '213113', 52 => '213311', 53 => '213131', 54 => '311123',
        55 => '311321', 56 => '331121', 57 => '312113', 58 => '312311', 59 => '332111',
        60 => '314111', 61 => '221411', 62 => '431111', 63 => '111224', 64 => '111422',
        65 => '121124', 66 => '121421', 67 => '141122', 68 => '141221', 69 => '112214',
        70 => '112412', 71 => '122114', 72 => '122411', 73 => '142112', 74 => '142211',
        75 => '241211', 76 => '221114', 77 => '413111', 78 => '241112', 79 => '134111',
        80 => '111242', 81 => '121142', 82 => '121241', 83 => '114212', 84 => '124112',
        85 => '124211', 86 => '411212', 87 => '421112', 88 => '421211', 89 => '212141',
        90 => '214121', 91 => '412121', 92 => '111143', 93 => '111341', 94 => '131141',
        95 => '114113', 96 => '114311', 97 => '411113', 98 => '411311', 99 => '113141',
        100 => '114131', 101 => '311141', 102 => '411131', 103 => '211412',
        104 => '211214', // Start Code B
        105 => '211232', // Start Code C
        106 => '2331112' // Stop Code
    ];

    $clean = '';
    $len = strlen($text);
    for ($i = 0; $i < $len; $i++) {
        $ord = ord($text[$i]);
        if ($ord >= 32 && $ord <= 126) {
            $clean .= $text[$i];
        }
    }
    if ($clean === '') {
        $clean = 'YK-0000';
    }

    $codes = [104]; // Start Code B
    $checksum = 104;
    $cleanLen = strlen($clean);
    for ($i = 0; $i < $cleanLen; $i++) {
        $val = ord($clean[$i]) - 32;
        $codes[] = $val;
        $checksum += ($i + 1) * $val;
    }
    $codes[] = $checksum % 103;
    $codes[] = 106; // Stop Code

    $quietZone = 10;
    $x = $quietZone;
    $rects = [];

    foreach ($codes as $c) {
        $pattern = $patterns[$c] ?? '212222';
        $pLen = strlen($pattern);
        for ($j = 0; $j < $pLen; $j++) {
            $w = (int)$pattern[$j];
            if ($j % 2 === 0) {
                // Black bar
                $rects[] = sprintf('<rect x="%d" y="0" width="%d" height="%d" fill="#0f172a"/>', $x, $w, $barHeight);
            }
            $x += $w;
        }
    }

    $totalWidth = $x + $quietZone;
    $totalHeight = $showText ? ($barHeight + 14) : $barHeight;

    $textElement = '';
    if ($showText) {
        $textElement = sprintf(
            '<text x="50%%" y="%d" text-anchor="middle" font-family="Courier New, monospace" font-size="9" font-weight="700" letter-spacing="1.5" fill="#334155">%s</text>',
            $barHeight + 11,
            htmlspecialchars($clean, ENT_QUOTES, 'UTF-8')
        );
    }

    $style = $maxWidth ? "max-width:{$maxWidth}px;" : '';

    return sprintf(
        '<svg xmlns="http://www.w3.org/2000/svg" viewBox="0 0 %d %d" style="%s" class="cert-barcode-svg" shape-rendering="crispEdges"><rect width="100%%" height="100%%" fill="#ffffff" rx="2"/>%s%s</svg>',
        $totalWidth,
        $totalHeight,
        $style,
        implode('', $rects),
        $textElement
    );
}

function ensure_material_comments_schema(): void
{
    static $checked = false;
    if ($checked) {
        return;
    }
    $checked = true;
    try {
        db_exec(
            'CREATE TABLE IF NOT EXISTS material_comments (
                id INT UNSIGNED AUTO_INCREMENT PRIMARY KEY,
                material_id INT UNSIGNED NOT NULL,
                user_id INT UNSIGNED NOT NULL,
                comment TEXT NOT NULL,
                created_at TIMESTAMP NOT NULL DEFAULT CURRENT_TIMESTAMP,
                KEY idx_mc_material (material_id),
                KEY idx_mc_user (user_id)
            ) ENGINE=InnoDB DEFAULT CHARSET=utf8mb4 COLLATE=utf8mb4_unicode_ci'
        );
    } catch (Throwable $e) {
        // Ignore
    }
}

function ensure_opportunities_schema(): void
{
    static $checked = false;
    if ($checked) {
        return;
    }
    $checked = true;
    try {
        db_exec(
            "CREATE TABLE IF NOT EXISTS opportunities (
                id INT UNSIGNED AUTO_INCREMENT PRIMARY KEY,
                title VARCHAR(150) NOT NULL,
                organization VARCHAR(150) NOT NULL,
                type ENUM('magang', 'beasiswa', 'volunteer', 'proyek') NOT NULL DEFAULT 'magang',
                district VARCHAR(60) NOT NULL DEFAULT 'Kabupaten Karanganyar',
                deadline DATE NULL DEFAULT NULL,
                description TEXT NOT NULL,
                apply_url VARCHAR(255) NULL DEFAULT NULL,
                is_active TINYINT(1) NOT NULL DEFAULT 1,
                created_at TIMESTAMP NOT NULL DEFAULT CURRENT_TIMESTAMP,
                KEY idx_opp_type (type),
                KEY idx_opp_active (is_active)
            ) ENGINE=InnoDB DEFAULT CHARSET=utf8mb4 COLLATE=utf8mb4_unicode_ci"
        );
    } catch (Throwable $e) {
        // Ignore
    }
}

function ensure_challenges_schema(): void
{
    static $checked = false;
    if ($checked) {
        return;
    }
    $checked = true;
    try {
        db_exec(
            'CREATE TABLE IF NOT EXISTS challenges (
                id INT UNSIGNED AUTO_INCREMENT PRIMARY KEY,
                title VARCHAR(150) NOT NULL,
                description TEXT NOT NULL,
                points INT UNSIGNED NOT NULL DEFAULT 100,
                reward VARCHAR(150) NULL DEFAULT NULL,
                deadline DATE NULL DEFAULT NULL,
                created_at TIMESTAMP NOT NULL DEFAULT CURRENT_TIMESTAMP
            ) ENGINE=InnoDB DEFAULT CHARSET=utf8mb4 COLLATE=utf8mb4_unicode_ci'
        );
        db_exec(
            "CREATE TABLE IF NOT EXISTS challenge_submissions (
                id INT UNSIGNED AUTO_INCREMENT PRIMARY KEY,
                challenge_id INT UNSIGNED NOT NULL,
                user_id INT UNSIGNED NOT NULL,
                status VARCHAR(30) NOT NULL DEFAULT 'submitted',
                submitted_at TIMESTAMP NOT NULL DEFAULT CURRENT_TIMESTAMP,
                UNIQUE KEY uk_cs_challenge_user (challenge_id, user_id),
                KEY idx_cs_user (user_id)
            ) ENGINE=InnoDB DEFAULT CHARSET=utf8mb4 COLLATE=utf8mb4_unicode_ci"
        );
        $cols = array_column(db_all('SHOW COLUMNS FROM challenges'), 'Field');
        if (!in_array('points', $cols, true)) {
            db_exec('ALTER TABLE challenges ADD COLUMN points INT UNSIGNED NOT NULL DEFAULT 100');
        }
        if (!in_array('reward', $cols, true)) {
            db_exec('ALTER TABLE challenges ADD COLUMN reward VARCHAR(150) NULL DEFAULT NULL');
        }
        if (!in_array('deadline', $cols, true)) {
            db_exec('ALTER TABLE challenges ADD COLUMN deadline DATE NULL DEFAULT NULL');
        }
        $subStatusCol = db_one("SHOW COLUMNS FROM challenge_submissions LIKE 'status'");
        $colType = strtolower((string)($subStatusCol['Type'] ?? ''));
        $isLongEnoughVarchar = preg_match('/^varchar\((\d+)\)/', $colType, $mLen) && (int)$mLen[1] >= 20;
        if ($colType !== '' && !$isLongEnoughVarchar && (!str_contains($colType, 'approved') || !str_contains($colType, 'rejected'))) {
            db_exec("ALTER TABLE challenge_submissions MODIFY COLUMN status VARCHAR(30) NOT NULL DEFAULT 'submitted'");
        }
    } catch (Throwable $e) {
        // Ignore
    }
}
