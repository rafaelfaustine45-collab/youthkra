<?php
require_once 'includes/functions.php';
$page_title = 'Beranda';
if (is_logged_in()) {
    redirect('dashboard.php');
}
$events = db_all("SELECT * FROM events WHERE event_date >= NOW() ORDER BY event_date LIMIT 3");
ensure_community_approval_schema();
$communities = db_all("SELECT * FROM communities WHERE status='approved' ORDER BY member_count DESC LIMIT 4");
$works = db_all("SELECT w.*,u.name AS author,(SELECT COUNT(*) FROM likes l WHERE l.work_id=w.id) likes FROM works w JOIN users u ON u.id=w.user_id WHERE w.moderation_status='published' ORDER BY w.created_at DESC LIMIT 3");
include 'includes/header.php'; ?>
<section class="hero-landing">
    <div class="hero-copy reveal">
        <span class="eyebrow"><i class="fa-solid fa-sparkles"></i> PLATFORM PEMUDA KARANGANYAR</span>
        <h1 class="hero-title">
            <span class="hero-line">Temukan <span class="hero-highlight-1">potensimu.</span></span>
            <span class="hero-line">Bangun <span class="hero-highlight-2">masa depanmu.</span></span>
        </h1>
        <p>
            YOUTHKRA menghubungkan pemuda dengan skill, event, komunitas, karya, dan cerita yang bikin kamu terus berkembang.
        </p>
        <div class="hero-actions">
            <a class="btn btn-primary btn-lg" href="register.php">Mulai Perjalanan <i class="fa-solid fa-arrow-right"></i></a><a class="btn btn-ghost
            btn-lg" href="login.php">Sudah punya akun?</a>
        </div>
        <div class="hero-stats">
            <div>
                <b>5+</b><span>Skill track</span>
            </div>
            <div>
                <b>24/7</b><span>Eksplorasi</span>
            </div>
            <div>
                <b>∞</b><span>Peluang</span>
            </div>
        </div>
    </div>
    <div class="hero-visual reveal delay-1">
        <div class="glow-card">
            <div class="floating-chip chip-1">
                <i class="fa-solid fa-code"></i> Coding
            </div>
            <div class="floating-chip chip-2">
                <i class="fa-solid fa-pen-nib"></i> Design
            </div>
            <div class="floating-chip chip-3">
                <i class="fa-solid fa-people-group"></i> Community
            </div>
            <div class="hero-dashboard">
                <div class="mini-top">
                    <span>Perkembangan Saya</span><span class="pulse"></span>
                </div>
                <div class="big-score">
                    78<span>%</span>
                </div>
                <div class="progress-line">
                    <i style="width:78%"></i>
                </div>
                <div class="mini-grid">
                    <div>
                        <b>12</b><small>Skill dipelajari</small>
                    </div>
                    <div>
                        <b>08</b><small>Event diikuti</small>
                    </div>
                    <div>
                        <b>04</b><small>Karya dibuat</small>
                    </div>
                </div>
            </div>
        </div>
    </div>
</section>
<section id="fitur" class="section">
    <div class="section-head">
        <div>
            <span class="eyebrow">SATU PLATFORM</span>
            <h2>
                Semua ruang untuk <span>bertumbuh.</span>
            </h2>
        </div>
        <p>
            Dirancang mengikuti alur YOUTHKRA: dari registrasi, eksplorasi sampai karya dan pencapaian.
        </p>
    </div>
    <div class="feature-grid">
<?php
$features = [['fa-compass','Eksplorasi','Temukan skill, materi, event, dan komunitas yang sesuai dengan minatmu.'],['fa-chart-line','Perkembangan Saya','Pantau progres skill, event, challenge, portofolio, dan badge.'],['fa-wand-magic-sparkles','Karya Pemuda','Unggah karya, dapatkan apresiasi, komentar, dan tampilkan portofolio.'],['fa-book-open','Cerita Pemuda','Baca kisah inspiratif dan cerita prestasi dari pemuda lain.']];
foreach ($features as $f): ?>
<article class="feature-card reveal">
    <div class="feature-icon">
        <i class="fa-solid <?= $f[0] ?>"></i>
    </div>
    <h3>
        <?= e($f[1]) ?>
    </h3>
    <p>
        <?= e($f[2]) ?>
    </p>
    <span class="feature-arrow"><i class="fa-solid fa-arrow-up-right-from-square"></i></span>
</article>
<?php
endforeach; ?>
</div>
</section>
<section id="event" class="section dark-section">
    <div class="section-head">
        <div>
            <span class="eyebrow light">UPCOMING</span>
            <h2>
                Event yang sedang <span>menunggumu.</span>
            </h2>
        </div>
        <a class="btn btn-light" href="events.php">Lihat semua <i class="fa-solid fa-arrow-right"></i></a>
    </div>
    <div class="event-grid">
<?php
foreach ($events as $event): ?>
<article class="event-card reveal">
    <?php if ($evPhotoUrl = event_photo_url($event)): ?>
        <img src="<?= e($evPhotoUrl) ?>" alt="Foto <?= e($event['title']) ?>" style="width:100%;height:150px;object-fit:cover;border-radius:12px;margin-bottom:12px;display:block;">
    <?php endif; ?>
    <div class="event-badge">
        <?= e($event['category']) ?>
    </div>
    <h3>
        <?= e($event['title']) ?>
    </h3>
    <p>
        <?= e(mb_strimwidth($event['description'], 0, 100, '…')) ?>
    </p>
    <div class="event-meta">
        <span><i class="fa-regular fa-calendar"></i><?= e(fmt_date($event['event_date'])) ?></span><span><i class="fa-solid fa-location-dot"></i><?= e($event['location']) ?></span>
    </div>
    <a href="event.php?id=<?= $event['id'] ?>" class="text-link">Lihat detail <i class="fa-solid fa-arrow-right"></i></a>
</article>
<?php
endforeach; ?>
</div>
</section>
<section id="komunitas" class="section">
    <div class="section-head">
        <div>
            <span class="eyebrow">CONNECT</span>
            <h2>
                Temukan <span>komunitasmu.</span>
            </h2>
        </div>
        <a class="btn btn-outline" href="communities.php">Jelajahi komunitas</a>
    </div>
    <div class="community-grid">
<?php
foreach ($communities as $c): ?>
<article class="community-card reveal">
    <div class="avatar-xl gradient-avatar <?= !empty($c['photo']) ? 'has-photo' : '' ?>">
        <?php if (!empty($c['photo'])): ?><img src="<?= e(avatar_url($c['photo'])) ?>" alt="Foto <?= e($c['name']) ?>"><?php else: ?><i class="fa-solid fa-people-group"></i><?php endif; ?>
    </div>
    <span class="pill"><?= e($c['category']) ?></span>
    <h3>
        <?= e($c['name']) ?>
    </h3>
    <p>
        <?= e(mb_strimwidth($c['description'], 0, 90, '…')) ?>
    </p>
    <div class="community-bottom">
        <span><i class="fa-solid fa-user-group"></i> <?= e($c['member_count']) ?> anggota</span><a href="community.php?id=<?= $c['id'] ?>">→</a>
    </div>
</article>
<?php
endforeach; ?>
</div>
</section>
<section class="section soft">
    <div class="section-head">
        <div>
            <span class="eyebrow">KARYA TERBARU</span>
            <h2>
                Lihat apa yang <span>dibuat pemuda.</span>
            </h2>
        </div>
        <a class="btn btn-outline" href="works.php">Jelajahi karya</a>
    </div>
    <div class="work-grid">
<?php
foreach ($works as $w): ?>
<article class="work-card reveal">
    <div class="work-art art-<?= $w['id'] % 4 ?>">
    </div>
    <div class="work-content">
        <span class="pill"><?= e($w['category']) ?></span>
        <h3>
            <?= e($w['title']) ?>
        </h3>
        <p>
            <?= e(mb_strimwidth($w['description'], 0, 75, '…')) ?>
        </p>
        <div class="work-foot">
            <span><i class="fa-regular fa-heart"></i> <?= e($w['likes']) ?></span><span><?= e($w['author']) ?></span>
        </div>
    </div>
</article>
<?php
endforeach; ?>
</div>
</section>
<section class="cta-banner">
    <div>
        <span class="eyebrow light">READY?</span>
        <h2>
            Satu langkah kecil. 
            <br>
            <span>Sejuta peluang.</span>
        </h2>
    </div>
    <a class="btn btn-light btn-lg" href="register.php">Gabung YOUTHKRA <i class="fa-solid fa-arrow-right"></i></a>
</section>
<?php
include 'includes/footer.php'; ?>
