<?php
require_once 'includes/functions.php';
require_login();
$page_title = 'Karya Pemuda';
ensure_works_moderation_schema();

$tab = $_GET['tab'] ?? 'all';
$cat = trim($_GET['cat'] ?? '');
$q = trim($_GET['q'] ?? '');

if ($_SERVER['REQUEST_METHOD'] === 'POST') {
    verify_csrf();
    $title = trim($_POST['title'] ?? '');
    $category = trim($_POST['category'] ?? '');
    $description = trim($_POST['description'] ?? '');

    if ($title === '' || $category === '' || $description === '') {
        flash('error', 'Semua kolom bertanda wajib harus diisi.');
        redirect('works.php');
    }

    $image = null;
    if (!empty($_FILES['image']['name'])) {
        try {
            $image = upload_image('image');
        } catch (Throwable $e) {
            flash('error', 'Gagal mengunggah gambar: ' . $e->getMessage());
            redirect('works.php');
        }
    }

    db_exec(
        'INSERT INTO works(user_id,title,category,description,image,moderation_status,created_at) VALUES(?,?,?,?,?,\'pending\',NOW())',
        [user()['id'], $title, $category, $description, $image]
    );

    flash('success', 'Karyamu "' . $title . '" berhasil dikirim! Menunggu peninjauan dan persetujuan dari admin sebelum dipublikasikan.');
    redirect('works.php?tab=my_works');
}

// Karya publik yang sudah disetujui
$sql = "SELECT w.*,u.name author,u.avatar author_avatar,(SELECT COUNT(*) FROM likes l WHERE l.work_id=w.id) likes FROM works w JOIN users u ON u.id=w.user_id WHERE w.moderation_status='published'";
$params = [];
if ($q !== '') {
    $sql .= ' AND (w.title LIKE ? OR w.description LIKE ?)';
    $params = ["%$q%", "%$q%"];
}
if ($cat !== '') {
    $sql .= ' AND w.category=?';
    $params[] = $cat;
}
$sql .= ' ORDER BY w.created_at DESC';
$works = db_all($sql, $params);
$cats = db_all('SELECT DISTINCT category FROM works WHERE moderation_status=\'published\' ORDER BY category');

// Karya yang dikirim oleh pengguna saat ini (termasuk pending & rejected)
$myWorks = db_all(
    "SELECT w.*, (SELECT COUNT(*) FROM likes l WHERE l.work_id=w.id) likes FROM works w WHERE w.user_id=? ORDER BY w.created_at DESC",
    [(int)user()['id']]
);
$myPendingCount = 0;
foreach ($myWorks as $mw) {
    if ($mw['moderation_status'] === 'pending') {
        $myPendingCount++;
    }
}

$showUpload = isset($_GET['upload']);

include 'includes/header.php'; ?>
<div class="page-head">
    <div>
        <span class="eyebrow">SHOW YOUR WORK</span>
        <h1>
            Karya <span>pemuda.</span>
        </h1>
        <p class="muted">
            Tempat untuk menunjukkan apa yang kamu bangun, gambar, dan pelajari.
        </p>
    </div>
    <div class="head-actions">
        <form class="search-form compact-search" method="get" action="works.php">
            <i class="fa-solid fa-magnifying-glass"></i>
            <input name="q" value="<?= e($q) ?>" placeholder="Cari karya...">
            <?php if ($cat !== ''): ?><input type="hidden" name="cat" value="<?= e($cat) ?>"><?php endif; ?>
            <button class="btn btn-sm" type="submit">
                Cari
            </button>
        </form>
        <button class="btn btn-primary" onclick="openModal('uploadModal')">
            <i class="fa-solid fa-plus"></i> Upload Karya
        </button>
    </div>
</div>

<!-- Tabs Navigasi Karya -->
<div class="community-tabs-wrap" style="margin-bottom: 22px;">
    <div class="community-tabs">
        <a href="works.php" class="community-tab-item <?= $tab !== 'my_works' ? 'is-active' : '' ?>">
            <i class="fa-solid fa-earth-asia"></i>
            <span>Jelajahi Galeri</span>
            <span class="community-tab-badge"><?= count($works) ?></span>
        </a>
        <a href="works.php?tab=my_works" class="community-tab-item <?= $tab === 'my_works' ? 'is-active' : '' ?>">
            <i class="fa-solid fa-user-pen"></i>
            <span>Karya Saya</span>
            <?php if (!empty($myWorks)): ?>
                <span class="community-tab-badge <?= $myPendingCount > 0 ? 'has-pending' : '' ?>">
                    <?= count($myWorks) ?><?= $myPendingCount > 0 ? " ($myPendingCount Menunggu)" : '' ?>
                </span>
            <?php endif; ?>
        </a>
    </div>
</div>

<?php if ($tab === 'my_works'): ?>
    <!-- Halaman Karya Milik Pengguna -->
    <div style="margin-bottom: 20px;">
        <h2>Karya yang Kamu Unggah</h2>
        <p class="muted">Pantau status kurasi dan persetujuan karya yang telah kamu kirimkan kepada tim admin.</p>
    </div>

    <?php if (!$myWorks): ?>
        <div class="empty-state">
            <i class="fa-solid fa-wand-magic-sparkles" style="font-size:42px;margin-bottom:12px;color:var(--yk-primary);"></i>
            <h3>Kamu belum mengunggah karya.</h3>
            <p>Punya project, ilustrasi, tulisan, atau ide kreatif? Bagikan dan bangun portofoliomu sekarang!</p>
            <button class="btn btn-primary" style="margin-top:14px;" onclick="openModal('uploadModal')">
                <i class="fa-solid fa-plus"></i> Unggah Karya Pertamamu
            </button>
        </div>
    <?php else: ?>
        <div class="work-grid gallery">
            <?php foreach ($myWorks as $w): ?>
                <article class="work-card reveal" style="display:flex;flex-direction:column;justify-content:space-between;">
                    <div>
                        <a href="work.php?id=<?= $w['id'] ?>&ref=my" class="work-art art-<?= $w['id'] % 4 ?>" <?= $w['image'] ? 'style="background-image:url(\''.e(UPLOAD_URL.$w['image']).'\')"' : '' ?>>
                            <?php if ($w['image']): ?>
                                <img class="work-art-image" src="<?= e(UPLOAD_URL.$w['image']) ?>" alt="Gambar <?= e($w['title']) ?>">
                            <?php endif; ?>
                            <i class="fa-solid fa-up-right-and-down-left-from-center"></i>
                        </a>
                        <div class="work-content">
                            <div style="display:flex;justify-content:space-between;align-items:center;margin-bottom:6px;gap:6px;flex-wrap:wrap;">
                                <span class="pill"><?= e($w['category']) ?></span>
                                <?php if ($w['moderation_status'] === 'published'): ?>
                                    <span class="status approved" style="font-size:11px;padding:3px 8px;"><i class="fa-solid fa-circle-check"></i> Disetujui</span>
                                <?php elseif ($w['moderation_status'] === 'rejected'): ?>
                                    <span class="status rejected" style="font-size:11px;padding:3px 8px;"><i class="fa-solid fa-circle-xmark"></i> Ditolak</span>
                                <?php else: ?>
                                    <span class="status pending" style="background:#fef3c7;color:#b45309;border:1px solid #fde68a;font-weight:700;font-size:11px;padding:3px 8px;">
                                        <i class="fa-solid fa-clock"></i> Menunggu Admin
                                    </span>
                                <?php endif; ?>
                            </div>
                            <h3><?= e($w['title']) ?></h3>
                            <p><?= e(mb_strimwidth($w['description'], 0, 110, '…')) ?></p>

                            <?php if ($w['moderation_status'] === 'rejected' && !empty($w['rejection_reason'])): ?>
                                <div style="background:#fee2e2;border:1px solid #fca5a5;border-radius:8px;padding:6px 10px;margin-top:8px;font-size:11.5px;color:#991b1b;">
                                    <b>Alasan Penolakan:</b> <?= e($w['rejection_reason']) ?>
                                </div>
                            <?php elseif ($w['moderation_status'] === 'pending'): ?>
                                <div style="background:#fef3c7;border:1px solid #fde68a;border-radius:8px;padding:6px 10px;margin-top:8px;font-size:11.5px;color:#92400e;">
                                    <i class="fa-solid fa-circle-info"></i> Karya sedang dalam antrean kurasi admin sebelum tayang publik.
                                </div>
                            <?php endif; ?>
                        </div>
                    </div>
                    <div style="padding:12px 16px 16px;">
                        <a href="work.php?id=<?= $w['id'] ?>&ref=my" class="btn btn-outline btn-block btn-sm">
                            Pratinjau Karya <i class="fa-solid fa-arrow-right"></i>
                        </a>
                    </div>
                </article>
            <?php endforeach; ?>
        </div>
    <?php endif; ?>

<?php else: ?>
    <!-- Halaman Jelajahi Karya Publik -->
    <div class="filter-row">
        <a class="pill <?= !$cat ? 'selected' : '' ?>" href="works.php">Semua</a>
        <?php foreach ($cats as $c): ?>
            <a class="pill <?= $cat === $c['category'] ? 'selected' : '' ?>" href="?cat=<?= urlencode($c['category']) ?>"><?= e($c['category']) ?></a>
        <?php endforeach; ?>
    </div>

    <div class="work-grid gallery">
        <?php foreach ($works as $w): ?>
            <article class="work-card reveal">
                <a href="work.php?id=<?= $w['id'] ?>" class="work-art art-<?= $w['id'] % 4 ?>" <?= $w['image'] ? 'style="background-image:url(\''.e(UPLOAD_URL.$w['image']).'\')"' : '' ?>>
                    <?php if ($w['image']): ?>
                        <img class="work-art-image" src="<?= e(UPLOAD_URL.$w['image']) ?>" alt="Gambar <?= e($w['title']) ?>">
                    <?php endif; ?>
                    <i class="fa-solid fa-up-right-and-down-left-from-center"></i>
                </a>
                <div class="work-content">
                    <span class="pill"><?= e($w['category']) ?></span>
                    <h3><?= e($w['title']) ?></h3>
                    <p><?= e(mb_strimwidth($w['description'], 0, 92, '…')) ?></p>
                    <div class="work-foot">
                        <span><i class="fa-regular fa-heart"></i> <?= e($w['likes']) ?></span>
                        <span class="work-author">
                            <?php if (!empty($w['author_avatar'])): ?>
                                <span class="avatar has-photo"><img src="<?= e(avatar_url($w['author_avatar'])) ?>" alt="Foto <?= e($w['author']) ?>"></span>
                            <?php else: ?>
                                <span class="avatar"><?= e(initials($w['author'])) ?></span>
                            <?php endif; ?>
                            <?= e($w['author']) ?>
                        </span>
                    </div>
                </div>
            </article>
        <?php endforeach; ?>
    </div>

    <?php if (!$works): ?>
        <div class="empty-state">
            <i class="fa-regular fa-image" style="font-size:42px;margin-bottom:12px;color:var(--yk-primary);"></i>
            <h3>Tidak ada karya yang cocok.</h3>
            <p>Coba kata kunci atau kategori lain, atau jadilah yang pertama membagikan karya!</p>
            <button class="btn btn-primary" style="margin-top:14px;" onclick="openModal('uploadModal')">
                <i class="fa-solid fa-plus"></i> Upload Karya
            </button>
        </div>
    <?php endif; ?>
<?php endif; ?>

<div class="modal" id="uploadModal">
    <div class="modal-card">
        <button class="modal-close" onclick="closeModal('uploadModal')">×</button>
        <span class="eyebrow">SHARE YOUR CREATION</span>
        <h2>Upload karya</h2>
        
        <div style="background:#eef2ff;border:1px solid #c7d2fe;border-radius:12px;padding:12px 14px;margin-bottom:16px;color:#3730a3;font-size:12.5px;display:flex;gap:10px;align-items:flex-start;">
            <i class="fa-solid fa-shield-halved" style="font-size:16px;color:#4f46e5;margin-top:2px;"></i>
            <div>
                <b style="display:block;margin-bottom:2px;">Perizinan & Kurasi Admin</b>
                <span>Karya yang kamu kirim akan otomatis berstatus <strong>Pending</strong> untuk ditinjau oleh admin terlebih dahulu sebelum dipublikasikan secara publik guna menjaga keamanan komunitas.</span>
            </div>
        </div>

        <form method="post" enctype="multipart/form-data">
            <?= csrf_field() ?>
            <label>
                Judul karya <span style="color:#ef4444;">*</span>
                <input name="title" required placeholder="Misalnya: Website Portofolio RPL" maxlength="100">
            </label>
            <label>
                Kategori <span style="color:#ef4444;">*</span>
                <select name="category" required>
                    <option value="" disabled selected>Pilih Kategori</option>
                    <option>Programming</option>
                    <option>Design</option>
                    <option>Public Speaking</option>
                    <option>Entrepreneurship</option>
                    <option>Digital Skill</option>
                </select>
            </label>
            <label>
                Deskripsi <span style="color:#ef4444;">*</span>
                <textarea name="description" rows="4" required placeholder="Ceritakan singkat tentang karya ini, proses pembuatan, atau latar belakangnya..." maxlength="1000"></textarea>
            </label>
            <label>
                Foto / Gambar Karya (opsional)
                <input type="file" name="image" accept="image/jpeg,image/png,image/webp">
                <small class="form-hint">Maks. 3 MB (JPG, PNG, WEBP)</small>
            </label>
            <button class="btn btn-primary btn-block" style="margin-top:14px;">
                <i class="fa-solid fa-paper-plane"></i> Kirim untuk Ditinjau Admin
            </button>
        </form>
    </div>
</div>
<?php if ($showUpload): ?>
<script>
    document.addEventListener('DOMContentLoaded',()=>openModal('uploadModal'));
</script>
<?php endif; ?>
<?php include 'includes/footer.php'; ?>
