<?php
require_once 'includes/functions.php';
require_login();

$me = user();
if ($_SERVER['REQUEST_METHOD'] === 'POST') {
    verify_csrf();
    db_exec('UPDATE notifications SET is_read=1 WHERE user_id=?', [$me['id']]);
    flash('success', 'Semua notifikasi ditandai sudah dibaca.');
    redirect('notifications.php');
}

$perPage = 20;
$page = max(1, (int)($_GET['page'] ?? 1));
$totalRow = db_one('SELECT COUNT(*) c FROM notifications WHERE user_id=?', [$me['id']]);
$total = (int)($totalRow['c'] ?? 0);
$totalPages = max(1, (int)ceil($total / $perPage));
if ($page > $totalPages) {
    $page = $totalPages;
}
$offset = ($page - 1) * $perPage;
$items = db_all('SELECT * FROM notifications WHERE user_id=? ORDER BY created_at DESC LIMIT ? OFFSET ?', [$me['id'], $perPage, $offset]);
$page_title = 'Notifikasi';

include 'includes/header.php'; ?>
<div class="page-head">
    <div>
        <span class="eyebrow">STAY UPDATED</span>
        <h1>
            Notifikasi <span>masuk.</span>
        </h1>
        <p class="muted">
            Info event, komunitas, karya, dan aktivitas akunmu.
        </p>
    </div>
    <div class="head-actions">
        <form method="post">
            <?= csrf_field() ?>
            <button class="btn btn-outline">
                <i class="fa-solid fa-check-double"></i> Tandai sudah dibaca
            </button>
        </form>
    </div>
</div>
<div class="notification-list">
<?php if (empty($items)): ?>
<div class="panel" style="text-align:center;padding:36px 20px;">
    <i class="fa-regular fa-bell-slash" style="font-size:32px;opacity:.45;margin-bottom:10px;"></i>
    <h3 style="margin:0 0 6px;">Belum ada notifikasi</h3>
    <p class="muted" style="margin:0;">Semua pembaruan event, komunitas, dan aktivitas akunmu akan muncul di sini.</p>
</div>
<?php else: ?>
<?php
foreach ($items as $n): ?>
<article class="notification panel <?= !$n['is_read'] ? 'unread' : '' ?>">
    <div class="notif-icon <?= e($n['type']) ?>">
        <i class="fa-solid <?= $n['type'] === 'success' ? 'fa-circle-check' : ($n['type'] === 'warning' ? 'fa-triangle-exclamation' : 'fa-bell') ?>"></i>
    </div>
    <div>
        <b><?= e($n['title']) ?></b>
        <p>
            <?= e($n['message']) ?>
        </p>
        <small><?= e(fmt_date($n['created_at'])) ?></small>
    </div>
<?php
if (!$n['is_read']): ?>
<span class="unread-dot"></span>
<?php
endif; ?>
</article>
<?php
endforeach; ?>
<?php endif; ?>
</div>
<?php if ($totalPages > 1): ?>
<div style="display:flex;justify-content:center;gap:8px;margin-top:20px;flex-wrap:wrap;">
    <?php if ($page > 1): ?>
        <a class="btn btn-outline btn-sm" href="?page=<?= $page - 1 ?>">← Sebelumnya</a>
    <?php endif; ?>
    <span class="btn btn-sm" style="pointer-events:none;opacity:.75;">Halaman <?= $page ?> / <?= $totalPages ?></span>
    <?php if ($page < $totalPages): ?>
        <a class="btn btn-outline btn-sm" href="?page=<?= $page + 1 ?>">Berikutnya →</a>
    <?php endif; ?>
</div>
<?php endif; ?>
<?php
include 'includes/footer.php'; ?>
