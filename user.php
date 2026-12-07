<?php
require_once 'includes/functions.php';
require_login();
$id = (int)($_GET['id'] ?? 0);
$u = db_one(
    "SELECT id, name, username, email, phone, bio,
            COALESCE(avatar, photo) AS avatar, role, is_verified, created_at
     FROM users
     WHERE id = ? AND role = 'user' AND is_active = 1",
    [$id]
);
if (!$u) {
    flash('error', 'Profil pemuda tidak ditemukan.');
    redirect('people.php');
}

$ports = db_all('SELECT * FROM portfolios WHERE user_id=? ORDER BY id DESC', [$id]);
$progress = get_user_progress_data($id);
$badgesData = sync_user_achievements($id);
$ach = $badgesData['unlocked'];
$works = db_all(
    "SELECT * FROM works
     WHERE user_id = ? AND moderation_status = 'published'
     ORDER BY created_at DESC",
    [$id]
);
$page_title = 'Profil ' . $u['name'];
include 'includes/header.php';
?>
<div class="profile-hero panel public-profile-hero">
    <div class="avatar-profile <?= !empty($u['avatar']) ? 'has-photo' : '' ?>">
        <?php if (!empty($u['avatar'])): ?>
            <img
                src="<?= e(avatar_url($u['avatar'])) ?>"
                alt="Foto <?= e($u['name']) ?>"
            >
        <?php else: ?>
            <?= e(initials($u['name'])) ?>
        <?php endif; ?>
    </div>
    <div>
        <span class="eyebrow">PROFIL PEMUDA</span>
        <h1>
            <?= e($u['name']) ?>
            <?php if ($u['is_verified']): ?>
                <i class="fa-solid fa-circle-check verified-icon"></i>
            <?php endif; ?>
        </h1>
        <p>@<?= e($u['username']) ?></p>
        <div class="profile-pills">
            <span class="pill">Pemuda</span>
            <span class="pill">Profil publik</span>
            <?php if ($progress['is_eligible']): ?>
                <a href="certificate.php?u=<?= (int)$u['id'] ?>" class="pill" style="background:#fef3c7;color:#b45309;font-weight:700;text-decoration:none;" title="Lihat sertifikat kelulusan resmi">
                    <i class="fa-solid fa-graduation-cap"></i> Lulusan Tersertifikasi
                </a>
            <?php endif; ?>
        </div>
    </div>
    <div class="no-print" style="display:flex;gap:8px;align-items:center;flex-wrap:wrap;margin-left:auto;">
        <button type="button" class="btn btn-outline btn-sm" onclick="window.print()" title="Cetak atau simpan sebagai PDF">
            <i class="fa-solid fa-print"></i> Cetak / PDF
        </button>
        <button type="button" class="btn btn-outline btn-sm" onclick="if (navigator.clipboard) { navigator.clipboard.writeText(window.location.href).then(() => { const b = this; const old = b.innerHTML; b.innerHTML = '<i class=\'fa-solid fa-check\'></i> Tersalin!'; setTimeout(() => { b.innerHTML = old; }, 1800); }); }">
            <i class="fa-solid fa-share-nodes"></i> Bagikan
        </button>
        <span class="view-only-badge">
            <i class="fa-solid fa-eye"></i> Hanya lihat
        </span>
    </div>
</div>

<div class="profile-grid">
    <section class="panel">
        <div class="panel-head">
            <div>
                <span class="eyebrow">TENTANG</span>
                <h2>Tentang <?= e($u['name']) ?></h2>
            </div>
        </div>
        <p class="profile-bio-view">
            <?= nl2br(e($u['bio'] ?: 'Belum menambahkan bio.')) ?>
        </p>
    </section>

    <section class="panel">
        <div class="panel-head">
            <div>
                <span class="eyebrow">PENCAPAIAN</span>
                <h2>Lencana & Badge (<?= count($ach) ?>)</h2>
            </div>
        </div>
        <div class="badge-grid">
            <?php foreach ($ach as $a): ?>
                <div class="badge-card unlocked">
                    <div>
                        <i class="fa-solid <?= e($a['icon']) ?>"></i>
                    </div>
                    <b><?= e($a['title']) ?></b>
                    <small><?= e($a['description']) ?></small>
                    <span class="badge-status-tag unlocked">
                        <i class="fa-solid fa-check"></i> Terbuka
                    </span>
                </div>
            <?php endforeach; ?>
            <?php if (!$ach): ?>
                <p class="muted" style="padding: 10px 0;">Belum ada lencana yang dibuka.</p>
            <?php endif; ?>
        </div>
    </section>
</div>

<section class="panel" style="margin-top: 20px;">
    <div class="panel-head">
        <div>
            <span class="eyebrow">PORTOFOLIO</span>
            <h2>Karya yang dibagikan</h2>
        </div>
    </div>
    <div class="portfolio-list">
        <?php foreach ($ports as $p): ?>
            <div class="portfolio-row">
                <span class="portfolio-mark">
                    <i class="fa-solid fa-link"></i>
                </span>
                <div>
                    <b><?= e($p['title']) ?></b>
                    <small><?= e($p['description']) ?></small>
                </div>
                <?php if ($p['url']): ?>
                    <a
                        href="<?= e($p['url']) ?>"
                        target="_blank"
                        rel="noopener"
                    >Buka ↗</a>
                <?php endif; ?>
            </div>
        <?php endforeach; ?>
        <?php if (!$ports): ?>
            <p class="muted">Belum ada portofolio.</p>
        <?php endif; ?>
    </div>
</section>

<section class="panel panel-karya-spaced" style="margin-top: 28px;">
    <div class="panel-head">
        <div>
            <span class="eyebrow">KARYA</span>
            <h2>Karya publik</h2>
        </div>
    </div>
    <div class="material-grid">
        <?php foreach ($works as $w): ?>
            <article class="material-card">
                <span class="pill"><?= e($w['category']) ?></span>
                <h3><?= e($w['title']) ?></h3>
                <p><?= e($w['description']) ?></p>
                <div class="material-foot">
                    <span>
                        <i class="fa-regular fa-eye"></i>
                        <?= e((string)$w['views']) ?>
                    </span>
                    <a href="work.php?id=<?= (int)$w['id'] ?>">Lihat →</a>
                </div>
            </article>
        <?php endforeach; ?>
        <?php if (!$works): ?>
            <p class="muted">Belum ada karya publik.</p>
        <?php endif; ?>
    </div>
</section>

<?php include 'includes/footer.php'; ?>