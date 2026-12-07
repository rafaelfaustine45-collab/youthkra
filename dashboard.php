<?php
require_once 'includes/functions.php';
require_login();
$page_title = 'Dashboard';
$me = user();
$stats = [
 'events' => db_one('SELECT COUNT(*) c FROM event_registrations WHERE user_id=?', [$me['id']])['c'],
 'works' => db_one("SELECT COUNT(*) c FROM works WHERE user_id=? AND moderation_status='published'", [$me['id']])['c'],
 'communities' => db_one('SELECT COUNT(*) c FROM community_members WHERE user_id=?', [$me['id']])['c'],
 'skills' => db_one('SELECT COUNT(*) c FROM progress WHERE user_id=? AND percent>0', [$me['id']])['c']
];
$upcoming = db_all("SELECT e.*, er.status FROM events e LEFT JOIN event_registrations er ON er.event_id=e.id AND er.user_id=? WHERE e.event_date>=NOW() ORDER BY e.event_date LIMIT 3", [$me['id']]);
$latest = db_all("SELECT w.*,u.name author,(SELECT COUNT(*) FROM likes l WHERE l.work_id=w.id) likes FROM works w JOIN users u ON u.id=w.user_id WHERE w.moderation_status='published' ORDER BY w.created_at DESC LIMIT 4");
$materials = db_all("SELECT m.id,m.title,c.name category,(SELECT COUNT(*) FROM quizzes q WHERE q.material_id=m.id AND EXISTS (SELECT 1 FROM quiz_questions qq WHERE qq.quiz_id=q.id)) quiz_count,(SELECT COUNT(*) FROM quizzes q WHERE q.material_id=m.id AND EXISTS (SELECT 1 FROM quiz_questions qq WHERE qq.quiz_id=q.id) AND EXISTS (SELECT 1 FROM quiz_attempts qa WHERE qa.quiz_id=q.id AND qa.user_id=? AND qa.passed=1)) passed_quiz_count FROM materials m JOIN skill_categories c ON c.id=m.category_id", [$me['id']]);
foreach ($materials as &$material) {
    $material['percent'] = (int)$material['quiz_count']
        ? (int)round((int)$material['passed_quiz_count'] / (int)$material['quiz_count'] * 100)
        : 0;
}
unset($material);
$progress = $materials;
usort($progress, fn($a, $b) => (int)$b['percent'] <=> (int)$a['percent']);
$progress = array_slice($progress, 0, 4);
$task = db_one('SELECT * FROM final_project_tasks WHERE is_active=1 ORDER BY id DESC LIMIT 1');
$submission = $task ? db_one('SELECT * FROM final_project_submissions WHERE task_id=? AND user_id=? ORDER BY id DESC LIMIT 1', [$task['id'],$me['id']]) : null;
$finalDone = $submission && $submission['status'] === 'graded' && $submission['score'] !== null;
$totalUnits = count($materials) + ($task ? 1 : 0);
$doneUnits = count(array_filter($materials, fn($material) => (int)$material['percent'] === 100) ) + ($finalDone ? 1 : 0);
$overall = $totalUnits ? (int)round(($doneUnits / $totalUnits) * 100) : 0;
sync_user_achievements((int)$me['id']);
include 'includes/header.php'; ?>
<div class="page-head reveal">
    <div>
        <div class="dashboard-brand" aria-label="YOUTHKRA">
            <span class="brand-mark"><img src="assets/icons/logo-mark.svg" alt="Youthkra" class="brand-mark-img"></span>
            <span><b>YOUTHKRA</b><small>Young. Driven. Connected.</small></span>
        </div>
        <span class="eyebrow">PERSONAL SPACE</span>
        <h1 class="dashboard-greeting">
            <span class="greeting-label">Halo,</span> <span class="greeting-name"><?= e(explode(' ', $me['name'])[0]) ?>.</span>
        </h1>
        <p class="muted">
            Ini ruangmu untuk melihat progres, peluang, dan karya terbaru.
        </p>
    </div>
    <div class="head-actions">
        <a class="btn btn-outline" href="profile.php"><i class="fa-regular fa-user"></i> Profil</a><a class="btn btn-primary"
        href="explore.php">Eksplorasi <i class="fa-solid fa-arrow-right"></i></a>
    </div>
</div>
<?php if (!$stats['events'] && !$stats['works'] && !$stats['communities'] && !$stats['skills']): ?>
<section class="panel onboarding-panel" aria-labelledby="start-here-title">
    <div class="onboarding-heading">
        <span class="onboarding-icon"><i class="fa-solid fa-compass" aria-hidden="true"></i></span>
        <div>
            <span class="eyebrow">MULAI DI SINI</span>
            <h2 id="start-here-title">Langkah pertama perjalananmu</h2>
            <p class="muted">Pilih satu aktivitas untuk mulai membangun skill dan terhubung dengan pemuda lain.</p>
        </div>
    </div>
    <div class="onboarding-actions">
        <a class="onboarding-step" href="explore.php"><span>1</span><b>Jelajahi skill</b><small>Pilih materi yang ingin dipelajari</small><i class="fa-solid fa-arrow-right" aria-hidden="true"></i></a>
        <a class="onboarding-step" href="events.php"><span>2</span><b>Ikuti event</b><small>Temukan kegiatan terdekat</small><i class="fa-solid fa-arrow-right" aria-hidden="true"></i></a>
        <a class="onboarding-step" href="communities.php"><span>3</span><b>Gabung komunitas</b><small>Kenalan dengan teman satu minat</small><i class="fa-solid fa-arrow-right" aria-hidden="true"></i></a>
    </div>
</section>
<?php endif; ?>
<div class="metric-grid">
    <div class="metric-card">
        <span class="metric-icon blue"><i class="fa-solid fa-calendar-check"></i></span>
        <div>
            <b><?= $stats['events'] ?></b><small>Event diikuti</small>
        </div>
        <span class="metric-trend">total</span>
    </div>
    <div class="metric-card">
        <span class="metric-icon purple"><i class="fa-solid fa-wand-magic-sparkles"></i></span>
        <div>
            <b><?= $stats['works'] ?></b><small>Karya dipublikasikan</small>
        </div>
        <span class="metric-trend">total</span>
    </div>
    <div class="metric-card">
        <span class="metric-icon orange"><i class="fa-solid fa-users"></i></span>
        <div>
            <b><?= $stats['communities'] ?></b><small>Komunitas</small>
        </div>
        <span class="metric-trend">total</span>
    </div>
    <div class="metric-card">
        <span class="metric-icon green"><i class="fa-solid fa-bolt"></i></span>
        <div>
            <b><?= $stats['skills'] ?></b><small>Skill dimulai</small>
        </div>
        <span class="metric-trend">dimulai</span>
    </div>
</div>
<div class="dashboard-grid">
    <section class="panel large">
        <div class="panel-head">
            <div>
                <span class="eyebrow">YOUR PROGRESS</span>
                <h2>
                    Perjalanan minggu ini
                </h2>
            </div>
            <a href="progress.php">Detail →</a>
        </div>
        <div class="progress-hero">
            <div class="progress-ring" style="--value:<?= $overall ?>">
                <div>
                    <b><?= $overall ?>%</b><small>overall</small>
                </div>
            </div>
            <div class="progress-copy">
                <h3>
                    <?= $overall >= 100 ? '🎉 Selamat! Program Selesai.' : 'Pelan, tapi konsisten.' ?>
                </h3>
                <p>
                    <?= $overall >= 100 ? 'Kamu telah menyelesaikan semua materi dan tugas akhir. E-Sertifikat kelulusan resmimu siap diunduh.' : 'Beberapa langkah lagi menuju profil yang lebih lengkap. Selesaikan materi yang sedang berjalan dan ikut satu event baru.' ?>
                </p>
                <?php if ($overall >= 100): ?>
                    <div style="margin: 8px 0 12px;">
                        <a href="certificate.php" class="btn btn-sm btn-primary" style="background:#b45309;border:none;">
                            <i class="fa-solid fa-award"></i> Unduh E-Sertifikat
                        </a>
                    </div>
                <?php endif; ?>
                <div class="progress-list">
<?php
foreach ($progress as $p): ?>
<div>
    <div class="row-between">
        <span><?= e($p['title']) ?></span><b><?= e($p['percent']) ?>%</b>
    </div>
    <div class="bar">
        <i style="width:<?= e($p['percent']) ?>%"></i>
    </div>
</div>
<?php
endforeach; ?>
<?php if (!$progress): ?>
<div class="dashboard-empty compact-empty">
    <p>Belum ada materi yang dimulai.</p>
    <a class="text-link" href="explore.php">Pilih skill untuk dipelajari <i class="fa-solid fa-arrow-right" aria-hidden="true"></i></a>
</div>
<?php endif; ?>
</div>
</div>
</div>
</section>
<section class="panel">
    <div class="panel-head">
        <div>
            <span class="eyebrow">UP NEXT</span>
            <h2>
                Event terdekat
            </h2>
        </div>
        <a href="events.php">Semua →</a>
    </div>
<?php
foreach ($upcoming as $e): ?>
<?php $evPhotoUrl = event_photo_url($e); ?>
<a class="compact-event" href="event.php?id=<?= $e['id'] ?>">
<?php if ($evPhotoUrl): ?>
<img src="<?= e($evPhotoUrl) ?>" alt="Foto <?= e($e['title']) ?>" style="width:46px;height:46px;border-radius:12px;object-fit:cover;flex-shrink:0;">
<?php else: ?>
<div class="date-box">
    <b><?= date('d', strtotime($e['event_date'])) ?></b><small><?= date('M', strtotime($e['event_date'])) ?></small>
</div>
<?php endif; ?>
<div>
    <b><?= e($e['title']) ?></b><small><?= e($e['category']) ?> · <?= e($e['location']) ?></small>
</div>
<span><?= $e['status'] ? '✓' : '→' ?></span></a>
<?php
endforeach; ?>
<?php if (!$upcoming): ?>
<div class="dashboard-empty">
    <i class="fa-regular fa-calendar" aria-hidden="true"></i>
    <p>Belum ada event mendatang.</p>
    <a class="text-link" href="events.php">Jelajahi semua event <i class="fa-solid fa-arrow-right" aria-hidden="true"></i></a>
</div>
<?php endif; ?>
</section>
</div>
<section class="panel">
    <div class="panel-head">
        <div>
            <span class="eyebrow">COMMUNITY FEED</span>
            <h2>
                Karya yang baru muncul
            </h2>
        </div>
        <a href="works.php">Lihat semua →</a>
    </div>
    <div class="work-grid dashboard-works">
<?php
foreach ($latest as $w): ?>
<a class="work-card compact reveal" href="work.php?id=<?= $w['id'] ?>">
    <div class="work-art art-<?= $w['id'] % 4 ?>" <?= $w['image'] ? 'style="background-image:url(\''.e(UPLOAD_URL.$w['image']).'\')"' : '' ?>>
    </div>
    <div class="work-content">
        <span class="pill"><?= e($w['category']) ?></span>
        <h3>
            <?= e($w['title']) ?>
        </h3>
        <div class="work-foot">
            <span><i class="fa-regular fa-heart"></i> <?= e($w['likes']) ?></span><span><?= e($w['author']) ?></span>
        </div>
    </div>
</a>
<?php
endforeach; ?>
</div>
<?php if (!$latest): ?>
<div class="dashboard-empty">
    <i class="fa-solid fa-wand-magic-sparkles" aria-hidden="true"></i>
    <p>Belum ada karya yang dipublikasikan.</p>
    <a class="text-link" href="works.php">Lihat ruang karya pemuda <i class="fa-solid fa-arrow-right" aria-hidden="true"></i></a>
</div>
<?php endif; ?>
</section>

<!-- Pusat Bantuan Banner -->
<section class="panel reveal" style="margin-top:24px;background:linear-gradient(135deg,rgba(79,70,229,0.06),rgba(6,182,212,0.06));border:1px solid rgba(79,70,229,0.18);display:flex;align-items:center;justify-content:space-between;gap:20px;flex-wrap:wrap;padding:24px;border-radius:20px;">
    <div style="display:flex;gap:18px;align-items:center;">
        <div style="width:52px;height:52px;border-radius:16px;background:linear-gradient(135deg,var(--yk-primary),#7c3aed);display:flex;align-items:center;justify-content:center;color:#fff;font-size:22px;box-shadow:0 8px 20px rgba(79,70,229,0.25);flex-shrink:0;">
            <i class="fa-solid fa-headset"></i>
        </div>
        <div>
            <span class="eyebrow purple" style="font-size:10.5px;">LAYANAN DUKUNGAN PEMUDA</span>
            <h3 style="margin:2px 0 4px;font-size:18px;">Pusat Bantuan & Pengaduan ke Admin</h3>
            <p class="muted" style="margin:0;font-size:13.5px;">Punya kendala sertifikat, akun, kuis, atau butuh panduan resmi? Tim admin Disparpora YOUTHKRA siap membantumu.</p>
        </div>
    </div>
    <div style="display:flex;gap:10px;align-items:center;">
        <a class="btn btn-primary" href="help.php">
            <i class="fa-solid fa-paper-plane"></i> Buka Pusat Bantuan
        </a>
    </div>
</section>

<?php
include 'includes/footer.php'; ?>
