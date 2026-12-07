<?php
require_once 'includes/functions.php';
require_login();
$id = (int)($_GET['id'] ?? 0);
$s = db_one(
    'SELECT s.*, u.name author, u.username, u.avatar author_avatar
     FROM stories s
     JOIN users u ON u.id = s.user_id
     WHERE s.id = ?',
    [$id]
);
if (!$s) {
    redirect('stories.php');
}

$page_title = $s['title'];
include 'includes/header.php'; ?>
<div class="single-page">
    
    <a class="back-link" href="stories.php">← Kembali ke cerita</a>

    
    <article class="story-detail panel">
        
        <span class="pill"><?= e($s['type']) ?></span>
        
        <h1>
            <?= e($s['title']) ?>
        </h1>
        <p class="lead">
            <?= e($s['excerpt']) ?>
        </p>
        <div class="author-line">
            
            <?php if (!empty($s['author_avatar'])): ?><span class="avatar has-photo"><img src="<?= e(avatar_url($s['author_avatar'])) ?>" alt="Foto <?= e($s['author']) ?>"></span><?php else: ?><span class="avatar"><?= e(initials($s['author'])) ?></span><?php endif; ?>
            
            <div>
                
                <b><?= e($s['author']) ?></b>
                <small><?= e(fmt_date($s['created_at'])) ?></small>
            
            </div>
        </div>
        <div class="story-content">
            <?= nl2br(e($s['content'])) ?>
        </div>
    </article>
</div>
<?php
include 'includes/footer.php'; ?>
