<?php
require_once 'includes/functions.php';
require_login();
ensure_opportunities_schema();

$page_title = 'Info Peluang Pemuda';
$type = trim($_GET['type'] ?? '');
$district = trim($_GET['district'] ?? '');
$q = trim($_GET['q'] ?? '');
$districts = array_merge(['Kabupaten Karanganyar'], get_karanganyar_districts());

$sql = 'SELECT * FROM opportunities WHERE is_active = 1';
$params = [];
if ($type !== '' && in_array($type, ['magang', 'beasiswa', 'volunteer', 'proyek'], true)) {
    $sql .= ' AND type = ?';
    $params[] = $type;
}
if ($district !== '') {
    $sql .= ' AND district = ?';
    $params[] = $district;
}
if ($q !== '') {
    $sql .= ' AND (title LIKE ? OR organization LIKE ? OR description LIKE ?)';
    $params[] = "%{$q}%";
    $params[] = "%{$q}%";
    $params[] = "%{$q}%";
}
$sql .= ' ORDER BY created_at DESC';
$items = db_all($sql, $params);

include 'includes/header.php'; ?>
<div class="page-head">
    <div>
        <span class="eyebrow">CAREER & COLLABORATION</span>
        <h1>Peluang <span>Pemuda.</span></h1>
        <p class="muted">Info magang, beasiswa, proyek kolaborasi, dan volunteer di Karanganyar.</p>
    </div>
    <div class="head-actions">
        <form class="yk-filter-bar" method="get" action="opportunities.php">
            <div class="search-form">
                <i class="fa-solid fa-magnifying-glass"></i>
                <input name="q" value="<?= e($q) ?>" placeholder="Cari peluang atau mitra...">
            </div>
            <select class="yk-filter-select" name="type" onchange="this.form.submit()">
                <option value="">Semua Tipe</option>
                <?php foreach (['magang' => 'Magang', 'beasiswa' => 'Beasiswa', 'volunteer' => 'Volunteer', 'proyek' => 'Proyek'] as $val => $label): ?>
                    <option value="<?= e($val) ?>" <?= $type === $val ? 'selected' : '' ?>><?= e($label) ?></option>
                <?php endforeach; ?>
            </select>
            <select class="yk-filter-select" name="district" onchange="this.form.submit()">
                <option value="">Semua Wilayah</option>
                <?php foreach ($districts as $d): ?>
                    <option value="<?= e($d) ?>" <?= $district === $d ? 'selected' : '' ?>><?= e($d) ?></option>
                <?php endforeach; ?>
            </select>
            <button class="btn btn-primary btn-sm" type="submit">Cari</button>
        </form>
    </div>
</div>

<?php if (empty($items)): ?>
    <div class="panel empty-state" style="text-align:center;padding:40px 20px;">
        <i class="fa-solid fa-briefcase" style="font-size:32px;opacity:.45;margin-bottom:10px;"></i>
        <h3>Belum ada peluang yang sesuai filter</h3>
        <p class="muted">Coba ubah kata kunci atau filter wilayah untuk melihat peluang lainnya.</p>
    </div>
<?php else: ?>
    <div class="card-grid">
        <?php foreach ($items as $o): ?>
            <article class="panel opportunity-card">
                <div class="opportunity-card-top">
                    <span class="pill purple"><?= e(ucfirst($o['type'])) ?></span>
                    <small class="muted"><?= !empty($o['deadline']) ? 'Tutup: ' . e(fmt_date($o['deadline'])) : 'Pendaftaran Terbuka' ?></small>
                </div>
                <div>
                    <h3 style="margin:0 0 4px;"><?= e($o['title']) ?></h3>
                    <small class="muted"><i class="fa-solid fa-building"></i> <?= e($o['organization']) ?> · <i class="fa-solid fa-location-dot"></i> <?= e($o['district']) ?></small>
                </div>
                <p class="opportunity-card-desc"><?= nl2br(e($o['description'])) ?></p>
                <?php if (!empty($o['apply_url'])): ?>
                    <a class="btn btn-primary btn-sm" href="<?= e($o['apply_url']) ?>" target="_blank" rel="noopener noreferrer">
                        Daftar / Info Lengkap <i class="fa-solid fa-arrow-up-right-from-square"></i>
                    </a>
                <?php else: ?>
                    <span class="pill">Hubungi penyelenggara</span>
                <?php endif; ?>
            </article>
        <?php endforeach; ?>
    </div>
<?php endif; ?>
<?php include 'includes/footer.php'; ?>
