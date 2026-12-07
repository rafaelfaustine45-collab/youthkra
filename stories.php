<?php
require_once 'includes/functions.php';
require_login();
$type = trim($_GET['type'] ?? '');
$showUpload = isset($_GET['upload']);
if ($_SERVER['REQUEST_METHOD'] === 'POST') {
    verify_csrf();
    $title = trim($_POST['title'] ?? '');
    $storyType = $_POST['type'] ?? 'Inspiratif';
    $excerpt = trim($_POST['excerpt'] ?? '');
    $content = trim($_POST['content'] ?? '');
    $allowedTypes = ['Inspiratif', 'Prestasi'];

    if ($title === '' || $excerpt === '' || $content === '' || !in_array($storyType, $allowedTypes, true)) {
        flash('error', 'Lengkapi semua bagian cerita dengan benar.');
    } else {
        db_exec('INSERT INTO stories(user_id,title,type,excerpt,content) VALUES(?,?,?,?,?)', [user()['id'], $title, $storyType, $excerpt, $content]);
        flash('success', 'Cerita berhasil dipublikasikan.');
    }
    redirect('stories.php');
}
$sql = 'SELECT s.*,u.name author,u.avatar author_avatar FROM stories s JOIN users u ON u.id=s.user_id';
$params = [];
if ($type !== '') {
    $sql .= ' WHERE s.type=?';
$params[] = $type;
}$sql .= ' ORDER BY s.created_at DESC';
$stories = db_all($sql, $params);
include 'includes/header.php'; ?>
<div class="page-head">
    <div>
        <span class="eyebrow">PEOPLE BEHIND THE PROGRESS</span>
        <h1>
            Cerita <span>pemuda.</span>
        </h1>
        <p class="muted">
            Cerita inspiratif dan prestasi dari orang-orang yang sedang bertumbuh.
        </p>
    </div>
    <div class="head-actions">
        <button class="btn btn-primary" onclick="openModal('storyModal')">
            + Tulis Cerita
        </button>
    </div>
</div>
<div class="filter-row">
    <a class="pill <?= !$type ? 'selected' : '' ?>" href="stories.php">Semua</a><a class="pill <?= $type === 'Inspiratif' ? 'selected' : '' ?>" href="?type=Inspiratif">Inspiratif</a><a class="pill
    <?= $type === 'Prestasi' ? 'selected' : '' ?>" href="?type=Prestasi">Prestasi</a>
</div>
<div class="story-grid">
<?php
foreach ($stories as $s): ?>
<article class="story-card panel reveal">
    <div class="story-label">
        <span class="pill"><?= e($s['type']) ?></span><span><?= e(fmt_date($s['created_at'])) ?></span>
    </div>
    <h2>
        <?= e($s['title']) ?>
    </h2>
    <p>
        <?= e($s['excerpt']) ?>
    </p>
    <div class="story-foot">
        <?php if (!empty($s['author_avatar'])): ?><span class="avatar has-photo"><img src="<?= e(avatar_url($s['author_avatar'])) ?>" alt="Foto <?= e($s['author']) ?>"></span><?php else: ?><span class="avatar"><?= e(initials($s['author'])) ?></span><?php endif; ?><b><?= e($s['author']) ?></b><a href="story.php?id=<?= $s['id'] ?>">Baca cerita →</a>
    </div>
</article>
<?php
endforeach; ?>
</div>
<div class="modal" id="storyModal">
    <div class="modal-card">
        <button class="modal-close" onclick="closeModal('storyModal')">×</button>
        <span class="eyebrow">SHARE YOUR JOURNEY</span>
        <h2>Tulis cerita</h2>
        <form method="post">
            <?= csrf_field() ?>
            <label>Judul cerita<input name="title" required maxlength="160" placeholder="Misalnya: Dari ragu menjadi berani tampil"></label>
            <label>Jenis cerita<select name="type"><option>Inspiratif</option><option>Prestasi</option></select></label>
            <label>Ringkasan<textarea name="excerpt" rows="3" required maxlength="300" placeholder="Ceritakan singkat isi ceritamu..."></textarea></label>
            <label>Isi cerita<textarea name="content" rows="7" required placeholder="Bagikan pengalaman dan prosesmu..."></textarea></label>
            <button class="btn btn-primary btn-block">Publikasikan cerita <i class="fa-solid fa-paper-plane"></i></button>
        </form>
    </div>
</div>
<?php if ($showUpload): ?>
<script>
    document.addEventListener('DOMContentLoaded',()=>openModal('storyModal'));
</script>
<?php endif; ?>
<?php
include 'includes/footer.php'; ?>
