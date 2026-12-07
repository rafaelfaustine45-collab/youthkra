<?php
require_once '../includes/functions.php';
require_admin();
ensure_challenges_schema();
ensure_opportunities_schema();
$page_title = 'Dashboard Admin';

function admin_count(string $sql): int
{
    try {
        $row = db_one($sql);
        return (int)($row['c'] ?? 0);
    } catch (Throwable $e) {
        return 0;
    }
}

$counts = [
    'users' => admin_count("SELECT COUNT(*) c FROM users WHERE role='user'"),
    'events' => admin_count('SELECT COUNT(*) c FROM events'),
    'communities' => admin_count("SELECT COUNT(*) c FROM communities WHERE status='approved'"),
    'pending_communities' => admin_pending_community_count(),
    'works' => admin_count('SELECT COUNT(*) c FROM works'),
    'pending_works' => admin_pending_works_count(),
    'pending_help' => admin_pending_help_count(),
    'materials' => admin_count('SELECT COUNT(*) c FROM materials'),
    'quizzes' => admin_count('SELECT COUNT(*) c FROM quizzes'),
    'projects' => admin_count('SELECT COUNT(*) c FROM final_project_submissions'),
    'challenges' => admin_count('SELECT COUNT(*) c FROM challenges'),
];

$latest = [];
try {
    $latest = db_all("SELECT w.*, u.name author FROM works w JOIN users u ON u.id=w.user_id ORDER BY w.created_at DESC LIMIT 6");
} catch (Throwable $e) {
    $latest = [];
}

$activities = [];
try {
    $activities = db_all("SELECT 'user' type, name label, created_at FROM users UNION ALL SELECT 'event', title, created_at FROM events ORDER BY created_at DESC LIMIT 8");
} catch (Throwable $e) {
    $activities = [];
}

include '../includes/header.php'; ?>

<div class="admin-head">
    <div>
        <span class="eyebrow purple">DASHBOARD ADMIN</span>
        <h1>Selamat datang di <span>YOUTHKRA.</span></h1>
        <p class="muted">Pantau data dan aktivitas platform dari satu dashboard.</p>
    </div>
    <div class="admin-badge">
        <i class="fa-solid fa-shield-halved"></i> Administrator
    </div>
</div>

<div class="metric-grid admin-metrics">
    <div class="metric-card"><span class="metric-icon purple"><i class="fa-solid fa-users"></i></span><div><b><?= $counts['users'] ?></b><small>Pengguna</small></div></div>
    <div class="metric-card"><span class="metric-icon blue"><i class="fa-solid fa-calendar-days"></i></span><div><b><?= $counts['events'] ?></b><small>Event</small></div></div>
    <div class="metric-card"><span class="metric-icon green"><i class="fa-solid fa-people-group"></i></span><div><b><?= $counts['communities'] ?></b><small>Komunitas</small></div></div>
    <div class="metric-card"><span class="metric-icon orange"><i class="fa-solid fa-wand-magic-sparkles"></i></span><div><b><?= $counts['works'] ?></b><small>Karya</small></div></div>
</div>

<div class="metric-grid admin-metrics">
    <div class="metric-card"><span class="metric-icon blue"><i class="fa-solid fa-book-open"></i></span><div><b><?= $counts['materials'] ?></b><small>Materi</small></div></div>
    <div class="metric-card"><span class="metric-icon purple"><i class="fa-solid fa-circle-question"></i></span><div><b><?= $counts['quizzes'] ?></b><small>Quiz</small></div></div>
    <div class="metric-card"><span class="metric-icon green"><i class="fa-solid fa-graduation-cap"></i></span><div><b><?= $counts['projects'] ?></b><small>Tugas akhir</small></div></div>
    <div class="metric-card"><span class="metric-icon orange"><i class="fa-solid fa-bolt"></i></span><div><b><?= $counts['challenges'] ?></b><small>Challenge</small></div></div>
</div>

<?php if ($counts['pending_communities'] > 0): ?>
<div style="background:#fef3c7;border:1px solid #fde68a;border-radius:14px;padding:14px 18px;margin-bottom:20px;display:flex;align-items:center;justify-content:space-between;gap:12px;flex-wrap:wrap;">
    <div style="display:flex;align-items:center;gap:12px;">
        <span style="width:36px;height:36px;border-radius:50%;background:#f59e0b;color:#fff;display:inline-flex;align-items:center;justify-content:center;font-size:16px;">
            <i class="fa-solid fa-clock"></i>
        </span>
        <div>
            <b style="color:#92400e;display:block;font-size:14px;"><?= $counts['pending_communities'] ?> Pengajuan Komunitas Menunggu Persetujuan</b>
            <small style="color:#b45309;">Ada pengguna yang mengajukan pembuatan komunitas baru.</small>
        </div>
    </div>
    <a href="community_requests.php" class="btn btn-sm btn-primary" style="background:#b45309;border-color:#b45309;">
        Tinjau Sekarang →
    </a>
</div>
<?php endif; ?>

<?php if (($counts['pending_help'] ?? 0) > 0): ?>
<div style="background:#fee2e2;border:1px solid #fca5a5;border-radius:14px;padding:14px 18px;margin-bottom:20px;display:flex;align-items:center;justify-content:space-between;gap:12px;flex-wrap:wrap;">
    <div style="display:flex;align-items:center;gap:12px;">
        <span style="width:36px;height:36px;border-radius:50%;background:#ef4444;color:#fff;display:inline-flex;align-items:center;justify-content:center;font-size:16px;">
            <i class="fa-solid fa-headset"></i>
        </span>
        <div>
            <b style="color:#991b1b;display:block;font-size:14px;"><?= $counts['pending_help'] ?> Tiket Bantuan Pengguna Perlu Ditanggapi</b>
            <small style="color:#b91c1c;">Ada pengguna yang mengajukan permohonan bantuan atau pengaduan kendala.</small>
        </div>
    </div>
    <a href="help_requests.php" class="btn btn-sm btn-primary" style="background:#b91c1c;border-color:#b91c1c;">
        Buka Pusat Bantuan →
    </a>
</div>
<?php endif; ?>

<div class="admin-grid">
    <section class="panel">
        <div class="panel-head">
            <div>
                <span class="eyebrow purple">AKSES CEPAT</span>
                <h2>Menu Admin</h2>
            </div>
        </div>
        <div class="admin-links">
            <a href="users.php"><i class="fa-solid fa-users"></i><div><b>Pengguna</b><small>Data, verifikasi, blokir, dan detail pengguna</small></div><span>→</span></a>
            <a href="help_requests.php"><i class="fa-solid fa-headset"></i><div><b>Pusat Bantuan</b><small>Tanggapi pengaduan dan tiket kendala pengguna</small></div><?php if (($counts['pending_help'] ?? 0) > 0): ?><span class="pill red" style="background:#ef4444;color:#fff;"><?= $counts['pending_help'] ?></span><?php else: ?><span>→</span><?php endif; ?></a>
            <a href="events.php"><i class="fa-solid fa-calendar-days"></i><div><b>Event</b><small>Kelola event dan data pendaftar</small></div><span>→</span></a>
            <a href="communities.php"><i class="fa-solid fa-people-group"></i><div><b>Komunitas</b><small>Pantau komunitas dan percakapan</small></div><span>→</span></a>
            <a href="community_requests.php"><i class="fa-solid fa-clipboard-check"></i><div><b>Persetujuan Komunitas</b><small>Tinjau pengajuan komunitas baru dari user</small></div><?php if ($counts['pending_communities'] > 0): ?><span class="pill purple"><?= $counts['pending_communities'] ?></span><?php else: ?><span>→</span><?php endif; ?></a>
            <a href="materials.php"><i class="fa-solid fa-book-open"></i><div><b>Materi / Skill</b><small>Kelola materi pembelajaran</small></div><span>→</span></a>
            <a href="quizzes.php"><i class="fa-solid fa-circle-question"></i><div><b>Quiz & Soal</b><small>Kelola quiz pembelajaran</small></div><span>→</span></a>
            <a href="challenges.php"><i class="fa-solid fa-bolt"></i><div><b>Challenge</b><small>Kelola challenge & review peserta</small></div><span>→</span></a>
            <a href="opportunities.php"><i class="fa-solid fa-briefcase"></i><div><b>Info Peluang</b><small>Kelola magang, beasiswa, & volunteer</small></div><span>→</span></a>
            <a href="final_projects.php"><i class="fa-solid fa-graduation-cap"></i><div><b>Tugas Akhir</b><small>Periksa submission dan penilaian</small></div><span>→</span></a>
            <a href="works.php"><i class="fa-solid fa-wand-magic-sparkles"></i><div><b>Moderasi Karya</b><small>Periksa publikasi dan status karya</small></div><?php if (($counts['pending_works'] ?? 0) > 0): ?><span class="pill purple"><?= $counts['pending_works'] ?></span><?php else: ?><span>→</span><?php endif; ?></a>
        </div>
    </section>

    <section class="panel">
        <div class="panel-head">
            <div>
                <span class="eyebrow purple">AKTIVITAS</span>
                <h2>Aktivitas terbaru</h2>
            </div>
        </div>
        <div class="activity-list">
<?php foreach ($activities as $a): ?>
            <div class="activity-row">
                <span class="activity-dot <?= $a['type'] === 'user' ? 'blue' : '' ?>"></span>
                <div><b><?= e($a['label']) ?></b><small><?= e(ucfirst($a['type'])) ?> · <?= e(fmt_date($a['created_at'])) ?></small></div>
            </div>
<?php endforeach; ?>
<?php if (!$activities): ?><p class="muted">Belum ada aktivitas untuk ditampilkan.</p><?php endif; ?>
        </div>
    </section>
</div>

<section class="panel">
    <div class="panel-head">
        <div><span class="eyebrow purple">MONITORING</span><h2>Karya terbaru</h2></div>
        <a href="works.php">Kelola semua →</a>
    </div>
    <div class="table-wrap">
        <table>
            <thead><tr><th>Karya</th><th>Pemilik</th><th>Status</th><th>Views</th></tr></thead>
            <tbody>
<?php foreach ($latest as $w): ?>
                <tr><td><b><?= e($w['title']) ?></b><small><?= e($w['category']) ?></small></td><td><?= e($w['author']) ?></td><td><span class="status <?= e($w['moderation_status']) ?>"><?= e($w['moderation_status']) ?></span></td><td><?= e($w['views']) ?></td></tr>
<?php endforeach; ?>
<?php if (!$latest): ?><tr><td colspan="4">Belum ada karya.</td></tr><?php endif; ?>
            </tbody>
        </table>
    </div>
</section>

<?php include '../includes/footer.php'; ?>
