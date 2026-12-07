<?php
require_once 'includes/functions.php';
require_login();
$q = trim($_GET['q'] ?? '');
if ($q !== '') {
    $like = '%' . $q . '%';
    $people = db_all("SELECT id,name,username,bio,COALESCE(avatar, photo) AS avatar,role,is_verified FROM users WHERE role='user' AND is_active=1 AND (name LIKE ? OR username LIKE ?) ORDER BY name LIMIT 50", [$like,$like]);
} else {
    $people = db_all("SELECT id,name,username,bio,COALESCE(avatar, photo) AS avatar,role,is_verified FROM users WHERE role='user' AND is_active=1 ORDER BY created_at DESC LIMIT 50");
}
$page_title = 'Cari Pemuda';
include 'includes/header.php'; ?>
<div class="page-head"><div><span class="eyebrow">COMMUNITY</span><h1>Cari <span>pemuda.</span></h1><p class="muted">Temukan profil pemuda lain di YOUTHKRA. Profil orang lain hanya untuk dilihat.</p></div></div>
<section class="panel">
<form class="search-user-form" method="get"><div class="search-user-wrap"><i class="fa-solid fa-magnifying-glass"></i><input name="q" value="<?= e($q) ?>" placeholder="Cari nama atau username..."><button class="btn btn-primary" type="submit">Cari</button></div></form>
<div class="people-grid">
<?php if (!$people): ?><div class="empty-state"><i class="fa-solid fa-user-slash"></i><h3>Pemuda tidak ditemukan</h3><p>Coba gunakan nama atau username lain.</p></div><?php endif; ?>
<?php foreach ($people as $p): ?><a class="person-card" href="user.php?id=<?= (int)$p['id'] ?>"><div class="person-avatar <?= !empty($p['avatar']) ? 'has-photo' : '' ?>"><?php if (!empty($p['avatar'])): ?><img src="<?= e(avatar_url($p['avatar'])) ?>" alt="Foto <?= e($p['name']) ?>"><?php else: ?><?= e(initials($p['name'])) ?><?php endif; ?></div><div class="person-info"><h3><?= e($p['name']) ?> <?php if ($p['is_verified']): ?><i class="fa-solid fa-circle-check verified-icon"></i><?php endif; ?></h3><span>@<?= e($p['username']) ?></span><p><?= e($p['bio'] ?: 'Belum menambahkan bio.') ?></p></div><i class="fa-solid fa-chevron-right person-arrow"></i></a><?php endforeach; ?>
</div></section>
<?php include 'includes/footer.php'; ?>