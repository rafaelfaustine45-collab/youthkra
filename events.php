<?php
require_once 'includes/functions.php';
require_login();
ensure_event_photo_schema();
$page_title = 'Event';
$q = trim($_GET['q'] ?? '');
$cat = trim($_GET['cat'] ?? '');
$kecamatan = trim($_GET['kecamatan'] ?? '');
$districts = get_karanganyar_districts();

$sql = "
    SELECT e.*,
           (SELECT COUNT(*) FROM event_registrations er WHERE er.event_id = e.id) joined
    FROM events e
    WHERE e.event_date >= NOW()
";
$params = [];
if ($q !== '') {
    $sql .= ' AND (e.title LIKE ? OR e.description LIKE ?)';
    $params[] = "%$q%";
    $params[] = "%$q%";
}

if ($cat !== '') {
    $sql .= ' AND e.category = ?';
    $params[] = $cat;
}

if ($kecamatan !== '') {
    $sql .= ' AND (e.location LIKE ? OR e.title LIKE ? OR e.description LIKE ?)';
    $params[] = "%$kecamatan%";
    $params[] = "%$kecamatan%";
    $params[] = "%$kecamatan%";
}

$sql .= ' ORDER BY e.event_date';
$events = db_all($sql, $params);

function event_filter_url($new_cat = null, $new_kec = null) {
    global $cat, $kecamatan, $q;
    $params = [];
    if ($q !== '') $params['q'] = $q;
    $c = ($new_cat !== null) ? $new_cat : $cat;
    if ($c !== '') $params['cat'] = $c;
    $k = ($new_kec !== null) ? $new_kec : $kecamatan;
    if ($k !== '') $params['kecamatan'] = $k;
    return 'events.php' . ($params ? ('?' . http_build_query($params)) : '');
}

include 'includes/header.php'; ?>
<div class="page-head">
    <div>
        <span class="eyebrow">EXPLORE & JOIN</span>
        <h1>
            Event <span>YOUTHKRA.</span>
        </h1>
        <p class="muted">
            Seminar, pelatihan, kompetisi, dan kegiatan sosial di 17 Kecamatan Karanganyar.
        </p>
    </div>
    <div class="head-actions">
        <form class="search-form" method="get" action="events.php">
            <i class="fa-solid fa-magnifying-glass"></i>
            <input name="q" value="<?= e($q) ?>" placeholder="Cari event...">
            <?php if ($cat !== ''): ?><input type="hidden" name="cat" value="<?= e($cat) ?>"><?php endif; ?>
            <?php if ($kecamatan !== ''): ?><input type="hidden" name="kecamatan" value="<?= e($kecamatan) ?>"><?php endif; ?>
            <button class="btn btn-primary btn-sm" type="submit">
                Cari
            </button>
        </form>
    </div>
</div>

<div class="filter-row" style="margin-bottom: 14px;">
    <a class="pill <?= !$cat ? 'selected' : '' ?>" href="<?= event_filter_url('', null) ?>">Semua Kategori</a>
    <?php foreach (['Seminar', 'Pelatihan', 'Kompetisi', 'Kegiatan Sosial'] as $c): ?>
        <a class="pill <?= $cat === $c ? 'selected' : '' ?>" href="<?= event_filter_url($c, null) ?>">
            <?= e($c) ?>
        </a>
    <?php endforeach; ?>
</div>

<!-- 17 Kecamatan Karanganyar Filter Bar -->
<div class="district-filter-section">
    <div class="district-filter-header">
        <span class="district-badge">
            <i class="fa-solid fa-map-location-dot"></i> Wilayah Karanganyar (17 Kecamatan)
        </span>
        <?php if ($kecamatan !== ''): ?>
            <a href="<?= event_filter_url(null, '') ?>" class="district-reset-link">
                <i class="fa-solid fa-xmark"></i> Hapus Filter: <?= e($kecamatan) ?>
            </a>
        <?php else: ?>
            <span class="text-muted" style="font-size: 11px; font-weight: 500;">Geser untuk filter per kecamatan &rarr;</span>
        <?php endif; ?>
    </div>
    <div class="district-chips-scroller">
        <a class="district-chip <?= $kecamatan === '' ? 'active' : '' ?>" href="<?= event_filter_url(null, '') ?>">
            <i class="fa-solid <?= $kecamatan === '' ? 'fa-circle-check' : 'fa-globe' ?>"></i> Semua Wilayah
        </a>
        <?php foreach ($districts as $d): ?>
            <a class="district-chip <?= $kecamatan === $d ? 'active' : '' ?>" href="<?= event_filter_url(null, $d) ?>">
                <i class="fa-solid <?= $kecamatan === $d ? 'fa-circle-check' : 'fa-location-dot' ?>"></i> <?= e($d) ?>
            </a>
        <?php endforeach; ?>
    </div>
</div>
<div class="event-list">
<?php
foreach ($events as $e): ?>
<article class="event-row panel reveal">
    <div class="event-date-large">
        
                <b><?= date('d', strtotime($e['event_date'])) ?></b>
                <span><?= date('M Y', strtotime($e['event_date'])) ?></span>
            
    </div>
    <div class="event-row-content">
        <?php $evPhotoUrl = event_photo_url($e); ?>
        <div style="display:flex;gap:14px;align-items:flex-start;">
            <?php if ($evPhotoUrl): ?>
                <img src="<?= e($evPhotoUrl) ?>" alt="Foto <?= e($e['title']) ?>" style="width:76px;height:76px;border-radius:14px;object-fit:cover;flex-shrink:0;border:1px solid rgba(148,163,184,.25);">
            <?php endif; ?>
            <div style="min-width:0;flex:1;">
                <span class="pill"><?= e($e['category']) ?></span>
                <h2><?= e($e['title']) ?></h2>
                <p><?= e(mb_strimwidth($e['description'], 0, 160, '…')) ?></p>
                <div class="event-meta">
                    <span><i class="fa-regular fa-clock"></i><?= e(date('H:i', strtotime($e['event_date']))) ?></span>
                    <span><i class="fa-solid fa-location-dot"></i><?= e($e['location']) ?></span>
                    <span><i class="fa-solid fa-user-group"></i><?= e($e['joined']) ?>/<?= e($e['quota']) ?></span>
                </div>
            </div>
        </div>
    </div>
    

            <a class="btn btn-outline" href="event.php?id=<?= $e['id'] ?>">
                Detail <i class="fa-solid fa-arrow-right"></i>
              </a>
        
</article>
<?php
endforeach; ?>
<?php
if (!$events): ?>
<div class="empty-state">
    <i class="fa-regular fa-calendar-xmark"></i>
    <h3>Tidak ada event yang cocok.</h3>
    <p>
        <?= $kecamatan !== '' ? 'Belum ada event mendatang yang terdaftar di wilayah <b>' . e($kecamatan) . '</b>.' : 'Coba kata kunci atau kategori lain.' ?>
    </p>
    <?php if ($kecamatan !== '' || $cat !== '' || $q !== ''): ?>
        <div style="margin-top: 14px;">
            <a href="events.php" class="btn btn-outline btn-sm">
                <i class="fa-solid fa-arrows-rotate"></i> Reset Semua Filter
            </a>
        </div>
    <?php endif; ?>
</div>
<?php
endif; ?>
</div>
<?php
include 'includes/footer.php'; ?>
