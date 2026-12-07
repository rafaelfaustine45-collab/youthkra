<?php
require_once 'includes/functions.php';
require_login();
ensure_challenges_schema();
$page_title = 'Eksplorasi';
$cats = db_all('SELECT * FROM skill_categories ORDER BY id');
$materials = db_all('SELECT m.*,c.name category,c.icon FROM materials m JOIN skill_categories c ON c.id=m.category_id ORDER BY m.id');
$challenges = db_all('SELECT * FROM challenges WHERE deadline IS NULL OR deadline >= CURDATE() ORDER BY (deadline IS NULL) ASC, deadline ASC');
include 'includes/header.php'; ?>
<div class="page-head">
    <div>
        <span class="eyebrow">DISCOVER MORE</span>
        <h1>
            Eksplorasi <span>peluang.</span>
        </h1>
        <p class="muted">
            Pilih jalur yang bikin kamu penasaran. Tidak harus semuanya.
        </p>
    </div>
</div>
<div class="category-strip">
<?php
foreach ($cats as $c): ?>
<button class="category-chip" onclick="filterCards('<?= e($c['name']) ?>',this)">
    <i class="fa-solid <?= e($c['icon']) ?>"></i><?= e($c['name']) ?>
</button>
<?php
endforeach; ?>
<button class="category-chip" onclick="filterCards('all',this)">
    <i class="fa-solid fa-layer-group"></i>Semua
</button>
</div>
<section class="panel">
    <div class="panel-head">
        <div>
            <span class="eyebrow">SKILL & BELAJAR</span>
            <h2>
                Materi yang bisa kamu mulai hari ini
            </h2>
        </div>
        <span class="muted">Klik kartu untuk mulai.</span>
    </div>
    <div class="material-grid" id="materialGrid">
<?php
foreach ($materials as $m): ?>
<article class="material-card" data-cat="<?= e($m['category']) ?>">
    <div class="material-icon">
        <i class="fa-solid <?= e($m['icon']) ?>"></i>
    </div>
    <span class="pill"><?= e($m['level']) ?></span>
    <h3>
        <?= e($m['title']) ?>
    </h3>
    <p>
        <?= e($m['description']) ?>
    </p>
    <div class="material-foot">
        <span><i class="fa-regular fa-clock"></i> <?= e($m['duration']) ?></span><a href="learn.php?id=<?= $m['id'] ?>">Mulai →</a>
    </div>
</article>
<?php
endforeach; ?>
</div>
</section>
<section class="panel challenge-panel">
    <div class="panel-head">
        <div>
            <span class="eyebrow">CHALLENGE</span>
            <h2>
                Jadikan belajar lebih seru.
            </h2>
        </div>
        <span class="pill accent">COMPETE</span>
    </div>
    <?php if (empty($challenges)): ?>
        <div class="empty-state">
            <i class="fa-solid fa-bolt"></i>
            <h3>Belum ada challenge aktif saat ini.</h3>
            <p>Nantikan tantangan terbaru dari admin YOUTHKRA.</p>
        </div>
    <?php else: ?>
    <div class="challenge-grid">
<?php
foreach ($challenges as $c): ?>
<article class="challenge-card">
    <div class="challenge-top">
        <span class="challenge-no">#<?= str_pad((string)$c['id'], 2, '0', STR_PAD_LEFT) ?></span><span class="pill"><?= e(!empty($c['reward']) ? $c['reward'] : ('+' . (int)($c['points'] ?? 100) . ' XP')) ?></span>
    </div>
    <h3>
        <?= e($c['title']) ?>
    </h3>
    <p>
        <?= e($c['description']) ?>
    </p>
    <div class="challenge-bottom">
        <span><?= !empty($c['deadline']) ? 'Deadline ' . e(fmt_date($c['deadline'])) : 'Deadline Fleksibel' ?></span><a href="challenge.php?id=<?= $c['id'] ?>" class="btn btn-dark btn-sm">Lihat challenge</a>
    </div>
</article>
<?php
endforeach; ?>
</div>
    <?php endif; ?>
</section>
<?php
include 'includes/footer.php'; ?>
