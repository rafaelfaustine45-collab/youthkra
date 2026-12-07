<?php
require_once 'includes/functions.php';
require_login();
$id = (int)($_GET['id'] ?? 0);
ensure_works_moderation_schema();
$w = db_one("SELECT w.*,u.name author,u.username,u.avatar author_avatar FROM works w JOIN users u ON u.id=w.user_id WHERE w.id=?", [$id]);
if (!$w || ($w['moderation_status'] !== 'published' && !is_admin() && (int)$w['user_id'] !== (int)user()['id'])) {
    redirect('works.php');
}
if ($w['moderation_status'] === 'published') {
    db_exec('UPDATE works SET views=views+1 WHERE id=?', [$id]);
}
$liked = (bool)db_one('SELECT id FROM likes WHERE work_id=? AND user_id=?', [$id,user()['id']]);
$comments = db_all('SELECT c.*,u.name author,u.username,COALESCE(u.avatar,u.photo) author_avatar FROM comments c JOIN users u ON u.id=c.user_id WHERE c.work_id=? ORDER BY c.created_at DESC', [$id]);
$ref = trim($_GET['ref'] ?? '');
$referer = $_SERVER['HTTP_REFERER'] ?? '';

if ($_SERVER['REQUEST_METHOD'] === 'POST') {
    verify_csrf();
    $action = $_POST['action'] ?? '';
    if ($action === 'like') {
        if ($liked) {
            db_exec('DELETE FROM likes WHERE work_id=? AND user_id=?', [$id,user()['id']]);
        } else {
            db_exec('INSERT INTO likes(work_id,user_id) VALUES(?,?)', [$id,user()['id']]);
        }
    } elseif ($action === 'comment' && trim($_POST['comment'] ?? '')) {
        db_exec('INSERT INTO comments(work_id,user_id,comment) VALUES(?,?,?)', [$id,user()['id'],trim($_POST['comment'])]);
        if ($w['user_id'] != user()['id']) {
            notify($w['user_id'], 'Ada komentar baru', 'Seseorang mengomentari karya "'.$w['title'].'".', 'info');
        }
    }
    $redir = 'work.php?id='.$id . ($ref !== '' ? '&ref='.urlencode($ref) : '');
    redirect($redir);
}
$likes = db_one('SELECT COUNT(*) c FROM likes WHERE work_id=?', [$id])['c'] ?? 0;

// Menentukan tujuan tombol kembali berdasarkan konteks kunjungan
$isFromAdmin = is_admin() && (
    $ref === 'admin'
    || str_contains($referer, 'admin/works.php')
    || $w['moderation_status'] !== 'published'
);

if ($isFromAdmin) {
    $backUrl = 'admin/works.php';
    $backLabel = '← Kembali ke Moderasi Karya';
} elseif ($ref === 'my') {
    $backUrl = 'works.php?tab=my';
    $backLabel = '← Kembali ke Karya Saya';
} elseif ($ref === 'profile') {
    $backUrl = 'profile.php';
    $backLabel = '← Kembali ke Profil';
} else {
    $backUrl = 'works.php';
    $backLabel = '← Kembali ke karya';
}

$page_title = $w['title'];
include 'includes/header.php'; ?>
<div class="single-page">
    <div style="display:flex;align-items:center;justify-content:space-between;gap:12px;margin-bottom:16px;flex-wrap:wrap;">
        <a class="back-link" href="<?= e($backUrl) ?>" style="margin-bottom:0;">
            <?= e($backLabel) ?>
        </a>
        <?php if ($isFromAdmin): ?>
            <span style="display:inline-flex;align-items:center;gap:6px;background:rgba(99,102,241,0.12);color:var(--primary,#4f46e5);border:1px solid rgba(99,102,241,0.25);font-size:12px;padding:4px 10px;border-radius:999px;font-weight:600;">
                <i class="fa-solid fa-shield-halved"></i> Mode Pratinjau Admin
            </span>
        <?php endif; ?>
    </div>

    <?php if ($w['moderation_status'] === 'pending'): ?>
        <div style="background:#fef3c7;border:1px solid #fde68a;border-radius:12px;padding:12px 18px;margin-bottom:18px;color:#92400e;display:flex;align-items:center;justify-content:space-between;gap:12px;flex-wrap:wrap;">
            <div style="display:flex;align-items:center;gap:12px;">
                <i class="fa-solid fa-clock" style="font-size:22px;color:#d97706;"></i>
                <div>
                    <b style="display:block;">Karya ini masih berstatus PENDING (Menunggu Persetujuan Admin).</b>
                    <small style="color:#b45309;">Karya ini belum dapat dilihat oleh publik sampai ditinjau dan disetujui oleh admin.</small>
                </div>
            </div>
            <?php if (is_admin()): ?>
                <div style="display:flex;gap:8px;align-items:center;">
                    <form method="post" action="admin/works.php" style="display:inline;margin:0;" data-yk-confirm="Apakah karya ini aman dan layak untuk dipublikasikan secara publik?" data-yk-title="Setujui & Publikasikan Karya" data-yk-type="success" data-yk-ok="Ya, Setujui & Terbitkan">
                        <?= csrf_field() ?>
                        <input type="hidden" name="action" value="approve">
                        <input type="hidden" name="id" value="<?= (int)$w['id'] ?>">
                        <button class="btn btn-primary btn-sm" type="submit" style="background:#059669;border-color:#059669;font-weight:700;">
                            <i class="fa-solid fa-check"></i> Setujui & Publish
                        </button>
                    </form>
                    <a href="admin/works.php" class="btn btn-outline btn-sm">
                        <i class="fa-solid fa-sliders"></i> Panel Moderasi
                    </a>
                </div>
            <?php endif; ?>
        </div>
    <?php elseif ($w['moderation_status'] === 'rejected'): ?>
        <div style="background:#fee2e2;border:1px solid #fca5a5;border-radius:12px;padding:12px 18px;margin-bottom:18px;color:#991b1b;display:flex;align-items:center;justify-content:space-between;gap:12px;flex-wrap:wrap;">
            <div style="display:flex;align-items:center;gap:12px;">
                <i class="fa-solid fa-circle-xmark" style="font-size:22px;color:#dc2626;"></i>
                <div>
                    <b style="display:block;">Karya ini TIDAK DISETUJUI oleh admin.</b>
                    <small style="color:#b91c1c;">Alasan: <?= e($w['rejection_reason'] ?: 'Tidak memenuhi standar pedoman karya platform.') ?></small>
                </div>
            </div>
            <?php if (is_admin()): ?>
                <div>
                    <a href="admin/works.php" class="btn btn-outline btn-sm">
                        <i class="fa-solid fa-sliders"></i> Kelola di Moderasi
                    </a>
                </div>
            <?php endif; ?>
        </div>
    <?php endif; ?>
    <div class="work-detail">
        <div class="work-detail-art art-<?= $w['id'] % 4 ?>" <?= $w['image'] ? 'style="background-image:url(\''.e(UPLOAD_URL.$w['image']).'\')"' : '' ?>>
        </div>
        <section class="panel work-detail-copy">
            <div class="detail-top">
                <span class="pill"><?= e($w['category']) ?></span><span class="muted"><i class="fa-regular fa-eye"></i> <?= e($w['views'] + 1) ?></span>
            </div>
            <h1>
                <?= e($w['title']) ?>
            </h1>
            <p class="lead">
                <?= e($w['description']) ?>
            </p>
            <a href="<?= (int)$w['user_id'] === (int)user()['id'] ? 'profile.php' : 'user.php?id='.(int)$w['user_id'] ?>" class="author-line" style="text-decoration:none; color:inherit;">
                <?php if (!empty($w['author_avatar'])): ?><span class="avatar has-photo"><img src="<?= e(avatar_url($w['author_avatar'])) ?>" alt="Foto <?= e($w['author']) ?>"></span><?php else: ?><span class="avatar"><?= e(initials($w['author'])) ?></span><?php endif; ?>
                <div>
                    <b><?= e($w['author']) ?></b><small>@<?= e($w['username']) ?></small>
                </div>
            </a>
            <div class="work-actions">
                <form method="post">
                    <?= csrf_field() ?><input type="hidden" name="action" value="like">
                    <button class="btn <?= $liked ? 'btn-primary' : 'btn-outline' ?>">
                        <i class="fa-regular fa-heart"></i> <?= e($likes) ?>
                    </button>
                </form>
            </div>
            <hr>
            <h2>
                Komentar
            </h2>
            <form method="post" class="comment-form">
                <?= csrf_field() ?><input type="hidden" name="action" value="comment">
                <textarea name="comment" rows="3" placeholder="Tulis apresiasi atau feedback...">
                </textarea>
                <button class="btn btn-dark">
                    Kirim komentar <i class="fa-solid fa-paper-plane"></i>
                </button>
            </form>
            <div class="comments">
<?php if (!$comments): ?>
    <div style="padding:16px 0; color:var(--muted,#64748b); font-size:13px;">Belum ada komentar. Jadilah yang pertama memberikan apresiasi!</div>
<?php else: foreach ($comments as $c): ?>
<div class="comment">
    <a href="<?= (int)$c['user_id'] === (int)user()['id'] ? 'profile.php' : 'user.php?id='.(int)$c['user_id'] ?>" style="text-decoration:none; color:inherit;">
        <?php if (!empty($c['author_avatar'])): ?><span class="avatar has-photo"><img src="<?= e(avatar_url($c['author_avatar'])) ?>" alt="Foto <?= e($c['author']) ?>"></span><?php else: ?><span class="avatar"><?= e(initials($c['author'])) ?></span><?php endif; ?>
    </a>
    <div style="flex:1;">
        <a href="<?= (int)$c['user_id'] === (int)user()['id'] ? 'profile.php' : 'user.php?id='.(int)$c['user_id'] ?>" style="text-decoration:none; color:inherit;"><b><?= e($c['author']) ?></b></a>
        <p>
            <?= e($c['comment']) ?>
        </p>
        <small><?= e(fmt_date($c['created_at'])) ?></small>
    </div>
</div>
<?php endforeach; endif; ?>
</div>
</section>
</div>
</div>
<?php
include 'includes/footer.php'; ?>
