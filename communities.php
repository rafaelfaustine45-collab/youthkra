<?php
require_once 'includes/functions.php';
require_login();
$page_title = 'Komunitas';
ensure_community_approval_schema();

// Handle form submission: Buat / Ajukan Komunitas dari User
if ($_SERVER['REQUEST_METHOD'] === 'POST') {
    verify_csrf();
    $action = $_POST['action'] ?? '';

    if ($action === 'request_community') {
        $name = trim($_POST['name'] ?? '');
        $category = trim($_POST['category'] ?? '');
        $location = trim($_POST['location'] ?? '');
        $description = trim($_POST['description'] ?? '');

        if ($name === '' || $category === '' || $location === '' || $description === '') {
            flash('error', 'Semua kolom bertanda wajib harus diisi.');
            redirect('communities.php');
        }

        $allowedCategories = get_community_categories();
        if (!in_array($category, $allowedCategories, true)) {
            flash('error', 'Kategori komunitas tidak valid. Harap pilih dari daftar yang tersedia.');
            redirect('communities.php');
        }

        $photo = null;
        if (!empty($_FILES['community_photo']['name'])) {
            try {
                $photo = upload_image('community_photo', 'communities', 'community_');
            } catch (Throwable $e) {
                flash('error', 'Gagal mengunggah foto: ' . $e->getMessage());
                redirect('communities.php');
            }
        }

        db_exec(
            'INSERT INTO communities(name, category, description, location, member_count, photo, creator_user_id, status, created_at) VALUES(?,?,?,?,0,?,?, \'pending\', NOW())',
            [$name, $category, $description, $location, $photo, (int)user()['id']]
        );

        flash('success', 'Pengajuan komunitas "' . $name . '" berhasil dikirim! Menunggu peninjauan dan persetujuan dari admin.');
        redirect('communities.php?tab=my_requests');
    }
}

$tab = $_GET['tab'] ?? 'all';
$q = trim($_GET['q'] ?? '');
$kecamatan = trim($_GET['kecamatan'] ?? '');
$districts = get_karanganyar_districts();

// Komunitas yang disetujui / aktif
$sql = "SELECT * FROM communities WHERE status='approved'";
$params = [];
if ($q !== '') {
    $sql .= ' AND (name LIKE ? OR category LIKE ? OR description LIKE ?)';
    $params[] = "%$q%";
    $params[] = "%$q%";
    $params[] = "%$q%";
}
if ($kecamatan !== '') {
    $sql .= ' AND (location LIKE ? OR name LIKE ? OR description LIKE ?)';
    $params[] = "%$kecamatan%";
    $params[] = "%$kecamatan%";
    $params[] = "%$kecamatan%";
}
$sql .= ' ORDER BY member_count DESC';
$communities = db_all($sql, $params);

// Pengajuan milik pengguna yang sedang login
$myRequests = db_all(
    'SELECT * FROM communities WHERE creator_user_id=? ORDER BY id DESC',
    [(int)user()['id']]
);
$myPendingCount = 0;
foreach ($myRequests as $mr) {
    if ($mr['status'] === 'pending') {
        $myPendingCount++;
    }
}

$communityCategories = get_community_categories();

function community_filter_url($new_kec = null) {
    global $kecamatan, $q, $tab;
    $params = [];
    if ($tab === 'my_requests') $params['tab'] = 'my_requests';
    if ($q !== '') $params['q'] = $q;
    $k = ($new_kec !== null) ? $new_kec : $kecamatan;
    if ($k !== '') $params['kecamatan'] = $k;
    return 'communities.php' . ($params ? ('?' . http_build_query($params)) : '');
}

include 'includes/header.php'; ?>

<div class="page-head">
    <div>
        <span class="eyebrow">FIND YOUR PEOPLE</span>
        <h1>Komunitas <span>pemuda.</span></h1>
        <p class="muted">Tumbuh lebih cepat ketika kamu punya ruang untuk berbagi dan berkarya bersama di 17 Kecamatan Karanganyar.</p>
    </div>
    <div class="head-actions" style="display:flex;gap:10px;align-items:center;flex-wrap:wrap;">
        <form class="search-form" method="get" action="communities.php">
            <i class="fa-solid fa-magnifying-glass"></i>
            <input name="q" value="<?= e($q) ?>" placeholder="Cari komunitas...">
            <?php if ($tab === 'my_requests'): ?><input type="hidden" name="tab" value="my_requests"><?php endif; ?>
            <?php if ($kecamatan !== ''): ?><input type="hidden" name="kecamatan" value="<?= e($kecamatan) ?>"><?php endif; ?>
            <button class="btn btn-sm" type="submit">Cari</button>
        </form>
        <button type="button" class="btn btn-primary" onclick="openModal('requestCommunityModal')">
            <i class="fa-solid fa-plus"></i> Buat Komunitas
        </button>
    </div>
</div>

<!-- Tabs Navigasi Komunitas -->
<div class="community-tabs-wrap">
    <div class="community-tabs">
        <a href="communities.php" class="community-tab-item <?= $tab !== 'my_requests' ? 'is-active' : '' ?>">
            <i class="fa-solid fa-earth-asia"></i>
            <span>Jelajahi Komunitas</span>
            <span class="community-tab-badge"><?= count($communities) ?></span>
        </a>
        <a href="communities.php?tab=my_requests" class="community-tab-item <?= $tab === 'my_requests' ? 'is-active' : '' ?>">
            <i class="fa-solid fa-clock-rotate-left"></i>
            <span>Pengajuan Saya</span>
            <?php if (!empty($myRequests)): ?>
                <span class="community-tab-badge <?= $myPendingCount > 0 ? 'has-pending' : '' ?>">
                    <?= count($myRequests) ?><?= $myPendingCount > 0 ? " ($myPendingCount Menunggu)" : '' ?>
                </span>
            <?php endif; ?>
        </a>
    </div>
</div>

<?php if ($tab !== 'my_requests'): ?>
    <!-- 17 Kecamatan Karanganyar Filter Bar -->
    <div class="district-filter-section">
        <div class="district-filter-header">
            <span class="district-badge">
                <i class="fa-solid fa-map-location-dot"></i> Wilayah Karanganyar (17 Kecamatan)
            </span>
            <?php if ($kecamatan !== ''): ?>
                <a href="<?= community_filter_url('') ?>" class="district-reset-link">
                    <i class="fa-solid fa-xmark"></i> Hapus Filter: <?= e($kecamatan) ?>
                </a>
            <?php else: ?>
                <span class="text-muted" style="font-size: 11px; font-weight: 500;">Geser untuk filter per kecamatan &rarr;</span>
            <?php endif; ?>
        </div>
        <div class="district-chips-scroller">
            <a class="district-chip <?= $kecamatan === '' ? 'active' : '' ?>" href="<?= community_filter_url('') ?>">
                <i class="fa-solid <?= $kecamatan === '' ? 'fa-circle-check' : 'fa-globe' ?>"></i> Semua Wilayah
            </a>
            <?php foreach ($districts as $d): ?>
                <a class="district-chip <?= $kecamatan === $d ? 'active' : '' ?>" href="<?= community_filter_url($d) ?>">
                    <i class="fa-solid <?= $kecamatan === $d ? 'fa-circle-check' : 'fa-location-dot' ?>"></i> <?= e($d) ?>
                </a>
            <?php endforeach; ?>
        </div>
    </div>
<?php endif; ?>

<?php if ($tab === 'my_requests'): ?>
    <!-- Halaman Riwayat Pengajuan Komunitas Milik User -->
    <div style="margin-bottom:20px;">
        <h2>Pengajuan Komunitas Saya</h2>
        <p class="muted">Pantau status persetujuan permohonan komunitas yang telah kamu ajukan kepada admin.</p>
    </div>

    <?php if (empty($myRequests)): ?>
        <div class="empty-state">
            <i class="fa-solid fa-people-group" style="font-size:42px;color:var(--yk-primary);margin-bottom:12px;"></i>
            <h3>Belum ada pengajuan komunitas.</h3>
            <p>Punya ide wadah komunitas baru untuk pemuda Karanganyar? Ajukan sekarang ke admin.</p>
            <button type="button" class="btn btn-primary" style="margin-top:14px;" onclick="openModal('requestCommunityModal')">
                <i class="fa-solid fa-plus"></i> Ajukan Komunitas Baru
            </button>
        </div>
    <?php else: ?>
        <div class="community-grid spacious">
            <?php foreach ($myRequests as $c): ?>
                <article class="community-card panel reveal" style="position:relative;">
                    <div class="community-top">
                        <div class="avatar-xl gradient-avatar <?= !empty($c['photo']) ? 'has-photo' : '' ?>">
                            <?php if (!empty($c['photo'])): ?>
                                <img src="<?= e(avatar_url($c['photo'])) ?>" alt="Foto <?= e($c['name']) ?>">
                            <?php else: ?>
                                <i class="fa-solid fa-people-group"></i>
                            <?php endif; ?>
                        </div>
                        <div>
                            <?php if ($c['status'] === 'approved'): ?>
                                <span class="status approved"><i class="fa-solid fa-circle-check"></i> Disetujui</span>
                            <?php elseif ($c['status'] === 'rejected'): ?>
                                <span class="status rejected"><i class="fa-solid fa-circle-xmark"></i> Ditolak</span>
                            <?php else: ?>
                                <span class="status pending" style="background:#fef3c7;color:#b45309;border:1px solid #fde68a;font-weight:700;font-size:11px;">
                                    <i class="fa-solid fa-clock"></i> Menunggu Persetujuan
                                </span>
                            <?php endif; ?>
                        </div>
                    </div>

                    <h2><?= e($c['name']) ?></h2>
                    <p><?= e($c['description']) ?></p>

                    <?php if ($c['status'] === 'rejected' && !empty($c['rejection_reason'])): ?>
                        <div style="background:#fee2e2;border:1px solid #fca5a5;border-radius:10px;padding:8px 12px;margin:8px 0;font-size:12px;color:#991b1b;">
                            <b>Alasan Penolakan:</b> <?= e($c['rejection_reason']) ?>
                        </div>
                    <?php elseif ($c['status'] === 'pending'): ?>
                        <div style="background:#fef3c7;border:1px solid #fde68a;border-radius:10px;padding:8px 12px;margin:8px 0;font-size:12px;color:#92400e;">
                            <i class="fa-solid fa-circle-info"></i> Komunitas ini sedang dalam antrean peninjauan oleh tim admin.
                        </div>
                    <?php endif; ?>

                    <div class="community-bottom">
                        <span><i class="fa-solid fa-location-dot"></i> <?= e($c['location']) ?></span>
                        <span class="pill" style="font-size:11px;"><?= e($c['category']) ?></span>
                    </div>

                    <?php if ($c['status'] === 'approved'): ?>
                        <a class="btn btn-primary btn-block" href="community.php?id=<?= $c['id'] ?>">
                            Buka Komunitas →
                        </a>
                    <?php else: ?>
                        <button type="button" class="btn btn-outline btn-block" disabled style="opacity:0.6;cursor:not-allowed;">
                            <?= $c['status'] === 'pending' ? 'Menunggu Persetujuan Admin' : 'Tidak Disetujui' ?>
                        </button>
                    <?php endif; ?>
                </article>
            <?php endforeach; ?>
        </div>
    <?php endif; ?>

<?php else: ?>
    <!-- Daftar Semua Komunitas Aktif -->
    <div class="community-grid spacious">
        <?php foreach ($communities as $c): ?>
            <article class="community-card panel reveal">
                <div class="community-top">
                    <div class="avatar-xl gradient-avatar <?= !empty($c['photo']) ? 'has-photo' : '' ?>">
                        <?php if (!empty($c['photo'])): ?>
                            <img src="<?= e(avatar_url($c['photo'])) ?>" alt="Foto <?= e($c['name']) ?>">
                        <?php else: ?>
                            <i class="fa-solid fa-people-group"></i>
                        <?php endif; ?>
                    </div>
                    <span class="pill"><?= e($c['category']) ?></span>
                </div>
                <h2><?= e($c['name']) ?></h2>
                <p><?= e($c['description']) ?></p>
                <div class="community-bottom">
                    <span><i class="fa-solid fa-location-dot"></i> <?= e($c['location']) ?></span>
                    <span><i class="fa-solid fa-user-group"></i> <?= e($c['member_count']) ?></span>
                </div>
                <a class="btn btn-outline btn-block" href="community.php?id=<?= $c['id'] ?>">
                    Lihat komunitas
                </a>
            </article>
        <?php endforeach; ?>

        <?php if (!$communities): ?>
            <div class="empty-state" style="grid-column: 1 / -1;">
                <i class="fa-solid fa-people-group" style="font-size:42px;margin-bottom:12px;color:var(--yk-primary);"></i>
                <h3>Tidak ada komunitas yang cocok.</h3>
                <p>
                    <?= $kecamatan !== '' ? 'Belum ada komunitas terdaftar di wilayah <b>' . e($kecamatan) . '</b>.' : 'Coba gunakan kata kunci pencarian lain atau ajukan pembuatan komunitas baru.' ?>
                </p>
                <div style="display:flex;gap:10px;justify-content:center;margin-top:14px;flex-wrap:wrap;">
                    <?php if ($kecamatan !== '' || $q !== ''): ?>
                        <a href="communities.php" class="btn btn-outline">
                            <i class="fa-solid fa-arrows-rotate"></i> Reset Filter
                        </a>
                    <?php endif; ?>
                    <button type="button" class="btn btn-primary" onclick="openModal('requestCommunityModal')">
                        <i class="fa-solid fa-plus"></i> Ajukan Komunitas Baru
                    </button>
                </div>
            </div>
        <?php endif; ?>
    </div>
<?php endif; ?>

<!-- Modal Buat / Ajukan Komunitas Baru -->
<div class="modal" id="requestCommunityModal">
    <div class="modal-card community-modal-card">
        <button type="button" class="modal-close" onclick="closeModal('requestCommunityModal')" aria-label="Tutup Modal">×</button>
        
        <div class="community-modal-header">
            <span class="eyebrow" style="font-size:10.5px; margin-bottom:4px; display:inline-block;">KOMUNITAS</span>
            <h2 class="comm-modal-title">Buat Komunitas Baru</h2>
            <p class="comm-modal-desc">
                Ajukan komunitas baru untuk pemuda Karanganyar. Pengajuan akan ditinjau admin sebelum aktif secara publik.
            </p>
        </div>

        <form method="post" enctype="multipart/form-data" class="community-form">
            <?= csrf_field() ?>
            <input type="hidden" name="action" value="request_community">

            <div class="form-group">
                <label class="form-label" for="commName">
                    <span>Nama Komunitas <span class="req">*</span></span>
                    <small class="form-hint">Maks. 100 karakter</small>
                </label>
                <input id="commName" name="name" class="form-control" required placeholder="Contoh: Pemuda Kreatif Karanganyar" maxlength="100">
            </div>

            <div class="community-form-row">
                <div class="form-group">
                    <label class="form-label" for="commCat">
                        <span>Kategori <span class="req">*</span></span>
                    </label>
                    <select id="commCat" name="category" class="form-control" required>
                        <option value="" disabled selected>Pilih Kategori</option>
                        <?php foreach ($communityCategories as $catOption): ?>
                            <option value="<?= e($catOption) ?>"><?= e($catOption) ?></option>
                        <?php endforeach; ?>
                    </select>
                </div>
                <div class="form-group">
                    <label class="form-label" for="commLoc">
                        <span>Lokasi / Jangkauan <span class="req">*</span></span>
                    </label>
                    <input id="commLoc" name="location" list="karanganyarKecamatanList" class="form-control" required placeholder="Pilih kecamatan atau ketik lokasi..." maxlength="100" value="Karanganyar">
                    <datalist id="karanganyarKecamatanList">
                        <option value="Kabupaten Karanganyar (Semua Wilayah)"></option>
                        <option value="Online / Daring"></option>
                        <?php foreach ($districts as $d): ?>
                            <option value="Kecamatan <?= e($d) ?>, Karanganyar"></option>
                        <?php endforeach; ?>
                    </datalist>
                </div>
            </div>

            <div class="form-group">
                <label class="form-label" for="commDesc">
                    <span>Deskripsi Komunitas <span class="req">*</span></span>
                </label>
                <textarea id="commDesc" name="description" class="form-control" rows="2" required placeholder="Ceritakan tujuan dan kegiatan komunitas..." maxlength="500"></textarea>
            </div>

            <div class="form-group">
                <label class="form-label" for="commPhotoInput">
                    <span>Foto / Logo Komunitas</span>
                    <small class="form-hint">Opsional (Maks. 3 MB)</small>
                </label>
                <input type="file" id="commPhotoInput" name="community_photo" class="form-control file-input" accept="image/jpeg,image/png,image/webp">
            </div>

            <div class="community-modal-actions">
                <button type="button" class="btn btn-outline" onclick="closeModal('requestCommunityModal')">Batal</button>
                <button type="submit" class="btn btn-primary comm-btn-submit">
                    <i class="fa-solid fa-paper-plane"></i> Kirim Pengajuan
                </button>
            </div>
        </form>
    </div>
</div>

<?php include 'includes/footer.php'; ?>
