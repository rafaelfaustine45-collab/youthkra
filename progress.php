<?php
require_once 'includes/functions.php';
require_login();
$me = user();
$materials = db_all("SELECT m.*,c.name category,c.icon,(SELECT COUNT(*) FROM quizzes q WHERE q.material_id=m.id AND EXISTS (SELECT 1 FROM quiz_questions qq WHERE qq.quiz_id=q.id)) quiz_count,(SELECT COUNT(*) FROM quizzes q WHERE q.material_id=m.id AND EXISTS (SELECT 1 FROM quiz_questions qq WHERE qq.quiz_id=q.id) AND EXISTS (SELECT 1 FROM quiz_attempts qa WHERE qa.quiz_id=q.id AND qa.user_id=? AND qa.passed=1)) passed_quiz_count,(SELECT MAX(qa.score) FROM quizzes q JOIN quiz_attempts qa ON qa.quiz_id=q.id WHERE q.material_id=m.id AND qa.user_id=?) best_score FROM materials m JOIN skill_categories c ON c.id=m.category_id ORDER BY m.id", [$me['id'],$me['id']]);
foreach ($materials as &$material) {
    $material['percent'] = (int)$material['quiz_count']
        ? (int)round((int)$material['passed_quiz_count'] / (int)$material['quiz_count'] * 100)
        : 0;
}
unset($material);
$totalMaterials = count($materials);
$completedMaterials = 0;
foreach ($materials as $m) if ((int)$m['percent'] === 100) $completedMaterials++;
$task = db_one('SELECT * FROM final_project_tasks WHERE is_active=1 ORDER BY id DESC LIMIT 1');
$submission = $task ? db_one('SELECT * FROM final_project_submissions WHERE task_id=? AND user_id=? ORDER BY id DESC LIMIT 1', [$task['id'],$me['id']]) : null;
$finalDone = $submission && $submission['status'] === 'graded' && $submission['score'] !== null;
$totalUnits = $totalMaterials + ($task ? 1 : 0);
$doneUnits = $completedMaterials + ($finalDone ? 1 : 0);
$overall = $totalUnits ? (int)round(($doneUnits / $totalUnits) * 100) : 0;
$events = db_all("SELECT e.*,er.status FROM event_registrations er JOIN events e ON e.id=er.event_id WHERE er.user_id=? ORDER BY e.event_date DESC", [$me['id']]);
$ports = db_all('SELECT * FROM portfolios WHERE user_id=? ORDER BY id DESC', [$me['id']]);
$badgesData = sync_user_achievements((int)$me['id']);
$ach = $badgesData['unlocked'];
$allBadges = $badgesData['all'];
$unlockedCount = count($ach);
$totalBadgesCount = count($allBadges);
$page_title = 'Perkembangan Saya';
include 'includes/header.php'; ?>
<div class="page-head"><div><span class="eyebrow">YOUR JOURNEY</span><h1>Perkembangan <span>Saya.</span></h1><p class="muted">Progress dihitung otomatis dari quiz yang lulus dan tugas akhir yang sudah dinilai admin.</p></div></div>

<?php if ($overall >= 100): ?>
<div class="cert-gold-banner reveal">
    <div class="cert-gold-left">
        <div class="cert-gold-icon"><i class="fa-solid fa-graduation-cap"></i></div>
        <div>
            <span class="eyebrow" style="color:#b45309;font-size:10px;">PROGRAM LENGKAP · KELULUSAN RESMI</span>
            <h3 style="margin:2px 0 4px;font-size:1.15rem;font-weight:800;color:#78350f;">E-Sertifikat Kelulusan Siap Diunduh!</h3>
            <p style="margin:0;font-size:12.5px;color:#92400e;">Selamat! Kamu telah menyelesaikan seluruh kurikulum materi dan tugas akhir. Klaim dan simpan sertifikat resmimu.</p>
        </div>
    </div>
    <a href="certificate.php" class="btn btn-primary cert-banner-btn">
        <i class="fa-solid fa-award"></i> Buka E-Sertifikat →
    </a>
</div>
<?php else: ?>
<div class="cert-mini-banner">
    <div>
        <i class="fa-solid fa-graduation-cap"></i>
        <span>Selesaikan seluruh materi & tugas akhir untuk mengklaim <b>E-Sertifikat Kelulusan Resmi YOUTHKRA</b>.</span>
    </div>
    <a href="certificate.php" class="cert-mini-link">Cek Status Sertifikat →</a>
</div>
<?php endif; ?>

<section class="progress-summary panel">
    <div class="progress-ring large" style="--value:<?= $overall ?>"><div><b><?= $overall ?>%</b><small>overall</small></div></div>
    <div><span class="eyebrow">KEEP GOING</span><h2><?= $overall >= 100 ? 'Semua tahapan selesai.' : 'Lanjutkan perjalananmu.' ?></h2><p><?= $completedMaterials ?> dari <?= $totalMaterials ?> materi selesai<?= $task ? ', dan '.($finalDone ? 'tugas akhir sudah dinilai.' : 'tugas akhir belum selesai.') : '.' ?></p><div class="summary-stats"><span><b><?= $completedMaterials ?></b> materi selesai</span><span><b><?= count($events) ?></b> event</span><span><b><?= count($ports) ?></b> portfolio</span><span><b><?= $unlockedCount ?>/<?= $totalBadgesCount ?></b> badge</span></div></div>
</section>
<section class="panel"><div class="panel-head"><div><span class="eyebrow">SKILL SAYA</span><h2>Materi dan progres</h2></div></div><div class="skill-list">
<?php foreach ($materials as $m): ?><a class="skill-row" href="learn.php?id=<?= (int)$m['id'] ?>"><span class="skill-icon"><i class="fa-solid <?= e($m['icon']) ?>"></i></span><div><b><?= e($m['title']) ?></b><small><?= e($m['category']) ?> · <?= e($m['level']) ?> · <?= (int)$m['quiz_count'] ?> quiz · <?= (int)$m['passed_quiz_count'] ?> lulus<?= $m['best_score'] !== null ? ' · Nilai terbaik '.(int)$m['best_score'] : '' ?></small><div class="bar"><i style="width:<?= (int)$m['percent'] ?>%"></i></div></div><strong><?= (int)$m['percent'] ?>%</strong></a><?php endforeach; ?>
</div></section>
<?php if ($task): ?><section class="panel final-progress-card"><div class="panel-head"><div><span class="eyebrow">TUGAS AKHIR</span><h2><?= e($task['title']) ?></h2></div><span class="pill <?= $finalDone ? 'accent' : '' ?>"><?= $finalDone ? 'DINILAI' : ($submission ? 'DIKIRIM' : 'BELUM') ?></span></div><p><?= e($task['description']) ?></p><?php if ($submission): ?><div class="submission-meta"><span>Status: <b><?= e($submission['status']) ?></b></span><?php if ($submission['score'] !== null): ?><span>Nilai: <b><?= (int)$submission['score'] ?></b></span><?php endif; ?></div><?php endif; ?><a class="btn btn-primary" href="final-project.php">Buka Tugas Akhir →</a></section><?php endif; ?>
<div class="two-panels"><section class="panel"><div class="panel-head"><div><span class="eyebrow">EVENT YANG DIIKUTI</span><h2>Riwayat</h2></div></div><?php foreach ($events as $e): ?><div class="history-row"><span class="date-box mini"><b><?= date('d', strtotime($e['event_date'])) ?></b><small><?= date('M', strtotime($e['event_date'])) ?></small></span><div><b><?= e($e['title']) ?></b><small><?= e($e['status']) ?></small></div></div><?php endforeach; ?></section><section class="panel"><div class="panel-head"><div><span class="eyebrow">PENCAPAIAN</span><h2>Lencana & Badge (<?= $unlockedCount ?>/<?= $totalBadgesCount ?>)</h2></div></div><div class="badge-grid">
<?php foreach ($allBadges as $b): ?>
    <div class="badge-card <?= $b['is_unlocked'] ? 'unlocked' : 'locked' ?>" title="<?= e($b['description']) ?>">
        <div style="<?= $b['is_unlocked'] ? 'background:' . e($b['color']) . '20; color:' . e($b['color']) . ';' : 'background:rgba(148,163,184,0.12); color:#94a3b8;' ?>">
            <i class="fa-solid <?= $b['is_unlocked'] ? e($b['icon']) : 'fa-lock' ?>"></i>
        </div>
        <b><?= e($b['title']) ?></b>
        <small><?= e($b['description']) ?></small>
        <span class="badge-status-tag <?= $b['is_unlocked'] ? 'unlocked' : 'locked' ?>">
            <?php if ($b['is_unlocked']): ?>
                <i class="fa-solid fa-check"></i> Terbuka
            <?php else: ?>
                <i class="fa-solid fa-lock"></i> <?= e($b['criteria']) ?>
            <?php endif; ?>
        </span>
    </div>
<?php endforeach; ?>
</div></section></div>
<section class="panel"><div class="panel-head"><div><span class="eyebrow">PORTOFOLIO</span><h2>Kumpulan karya</h2></div><a href="profile.php">Kelola →</a></div><div class="portfolio-list"><?php foreach ($ports as $p): ?><div class="portfolio-row"><span class="portfolio-mark"><i class="fa-solid fa-link"></i></span><div><b><?= e($p['title']) ?></b><small><?= e($p['description']) ?></small></div><a href="<?= e($p['url']) ?>" target="_blank">Buka ↗</a></div><?php endforeach; ?></div></section>
<?php include 'includes/footer.php'; ?>
