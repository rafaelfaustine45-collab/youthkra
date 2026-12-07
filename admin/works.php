<?php
$page_title = 'Moderasi Karya';
require_once '../includes/functions.php';
require_admin();
ensure_works_moderation_schema();

$statusFilter = $_GET['status'] ?? 'all';
$q = trim($_GET['q'] ?? '');

if ($_SERVER['REQUEST_METHOD'] === 'POST') {
    verify_csrf();
    $id = (int)($_POST['id'] ?? 0);
    $action = $_POST['action'] ?? '';

    if ($action === 'approve' && $id > 0) {
        $w = db_one('SELECT w.*, u.name author FROM works w JOIN users u ON u.id=w.user_id WHERE w.id=?', [$id]);
        if ($w) {
            db_exec("UPDATE works SET moderation_status='published', rejection_reason=NULL WHERE id=?", [$id]);
            sync_user_achievements((int)$w['user_id']);
            notify(
                (int)$w['user_id'],
                'Karyamu Disetujui & Dipublikasikan!',
                'Selamat! Karya "' . $w['title'] . '" telah disetujui oleh admin dan kini tayang di Galeri Karya publik.',
                'success'
            );
            flash('success', 'Karya "' . $w['title'] . '" berhasil disetujui dan dipublikasikan.');
        }
    } elseif ($action === 'reject' && $id > 0) {
        $reason = trim($_POST['rejection_reason'] ?? '');
        if ($reason === '') {
            $reason = 'Karya tidak memenuhi standar pedoman konten platform.';
        }
        $w = db_one('SELECT w.*, u.name author FROM works w JOIN users u ON u.id=w.user_id WHERE w.id=?', [$id]);
        if ($w) {
            db_exec("UPDATE works SET moderation_status='rejected', rejection_reason=? WHERE id=?", [$reason, $id]);
            notify(
                (int)$w['user_id'],
                'Karya Belum Disetujui',
                'Mohon maaf, karya "' . $w['title'] . '" belum dapat dipublikasikan. Alasan: ' . $reason,
                'warning'
            );
            flash('warning', 'Karya "' . $w['title'] . '" telah ditolak.');
        }
    } elseif ($action === 'set_pending' && $id > 0) {
        $w = db_one('SELECT * FROM works WHERE id=?', [$id]);
        if ($w) {
            db_exec("UPDATE works SET moderation_status='pending' WHERE id=?", [$id]);
            flash('info', 'Status karya "' . $w['title'] . '" dikembalikan ke pending.');
        }
    } elseif ($action === 'delete' && $id > 0) {
        $w = db_one('SELECT * FROM works WHERE id=?', [$id]);
        if ($w) {
            if (!empty($w['image'])) {
                $filePath = UPLOAD_DIR . ltrim($w['image'], '/\\');
                if (is_file($filePath)) {
                    @unlink($filePath);
                }
            }
            db_exec('DELETE FROM likes WHERE work_id=?', [$id]);
            db_exec('DELETE FROM comments WHERE work_id=?', [$id]);
            db_exec('DELETE FROM works WHERE id=?', [$id]);
            flash('success', 'Karya berhasil dihapus.');
        }
    }

    $redirectUrl = 'works.php' . ($statusFilter !== 'all' ? '?status=' . urlencode($statusFilter) : '');
    redirect($redirectUrl);
}

// Menghitung statistik kurasi karya
$stats = [
    'all' => (int)(db_one('SELECT COUNT(*) c FROM works')['c'] ?? 0),
    'pending' => (int)(db_one("SELECT COUNT(*) c FROM works WHERE moderation_status='pending'")['c'] ?? 0),
    'published' => (int)(db_one("SELECT COUNT(*) c FROM works WHERE moderation_status='published'")['c'] ?? 0),
    'rejected' => (int)(db_one("SELECT COUNT(*) c FROM works WHERE moderation_status='rejected'")['c'] ?? 0),
];

// Query data karya sesuai filter
$sql = "SELECT w.*, u.name author, u.username, (SELECT COUNT(*) FROM likes l WHERE l.work_id=w.id) likes_count FROM works w JOIN users u ON u.id=w.user_id WHERE 1=1";
$params = [];

if (in_array($statusFilter, ['pending', 'published', 'rejected'], true)) {
    $sql .= " AND w.moderation_status = ?";
    $params[] = $statusFilter;
}

if ($q !== '') {
    $sql .= " AND (w.title LIKE ? OR w.description LIKE ? OR u.name LIKE ?)";
    $params[] = "%$q%";
    $params[] = "%$q%";
    $params[] = "%$q%";
}

$sql .= " ORDER BY CASE WHEN w.moderation_status='pending' THEN 0 ELSE 1 END, w.created_at DESC";
$worksList = db_all($sql, $params);

include '_head.php'; ?>

<div class="admin-page-head">
    <div>
        <span class="eyebrow purple">CONTENT MODERATION</span>
        <h1>Moderasi & Kurasi Karya</h1>
        <p class="muted">Periksa karya yang dikirim oleh pemuda Karanganyar sebelum resmi dipublikasikan secara publik.</p>
    </div>
    <div style="display:flex;gap:10px;align-items:center;">
        <a class="btn btn-outline" href="../works.php" target="_blank"><i class="fa-solid fa-arrow-up-right-from-square"></i> Lihat Galeri Publik</a>
    </div>
</div>

<!-- Kartu Ringkasan Status Karya -->
<div class="admin-stats-grid" style="display:grid;grid-template-columns:repeat(auto-fit, minmax(200px, 1fr));gap:16px;margin-bottom:24px;">
    <a href="works.php" class="stat-card" style="text-decoration:none;background:var(--yk-surface,#fff);border:1px solid var(--yk-border,#e2e8f0);border-radius:14px;padding:16px 20px;display:flex;align-items:center;justify-content:space-between;color:inherit;">
        <div>
            <span style="font-size:12px;font-weight:700;color:#64748b;text-transform:uppercase;">Total Karya</span>
            <h2 style="margin:4px 0 0;font-size:24px;font-weight:800;"><?= $stats['all'] ?></h2>
        </div>
        <div style="width:42px;height:42px;border-radius:12px;background:#eef2ff;color:#4f46e5;display:flex;align-items:center;justify-content:center;font-size:18px;">
            <i class="fa-solid fa-wand-magic-sparkles"></i>
        </div>
    </a>

    <a href="works.php?status=pending" class="stat-card" style="text-decoration:none;background:var(--yk-surface,#fff);border:1px solid <?= $stats['pending'] > 0 ? '#fde68a' : 'var(--yk-border,#e2e8f0)' ?>;border-radius:14px;padding:16px 20px;display:flex;align-items:center;justify-content:space-between;color:inherit;<?= $stats['pending'] > 0 ? 'background:#fffbeb;' : '' ?>">
        <div>
            <span style="font-size:12px;font-weight:700;color:#b45309;text-transform:uppercase;">Menunggu Review</span>
            <h2 style="margin:4px 0 0;font-size:24px;font-weight:800;color:#d97706;"><?= $stats['pending'] ?></h2>
        </div>
        <div style="width:42px;height:42px;border-radius:12px;background:#fef3c7;color:#d97706;display:flex;align-items:center;justify-content:center;font-size:18px;">
            <i class="fa-solid fa-clock"></i>
        </div>
    </a>

    <a href="works.php?status=published" class="stat-card" style="text-decoration:none;background:var(--yk-surface,#fff);border:1px solid var(--yk-border,#e2e8f0);border-radius:14px;padding:16px 20px;display:flex;align-items:center;justify-content:space-between;color:inherit;">
        <div>
            <span style="font-size:12px;font-weight:700;color:#059669;text-transform:uppercase;">Dipublikasikan</span>
            <h2 style="margin:4px 0 0;font-size:24px;font-weight:800;color:#059669;"><?= $stats['published'] ?></h2>
        </div>
        <div style="width:42px;height:42px;border-radius:12px;background:#ecfdf5;color:#059669;display:flex;align-items:center;justify-content:center;font-size:18px;">
            <i class="fa-solid fa-circle-check"></i>
        </div>
    </a>

    <a href="works.php?status=rejected" class="stat-card" style="text-decoration:none;background:var(--yk-surface,#fff);border:1px solid var(--yk-border,#e2e8f0);border-radius:14px;padding:16px 20px;display:flex;align-items:center;justify-content:space-between;color:inherit;">
        <div>
            <span style="font-size:12px;font-weight:700;color:#dc2626;text-transform:uppercase;">Ditolak</span>
            <h2 style="margin:4px 0 0;font-size:24px;font-weight:800;color:#dc2626;"><?= $stats['rejected'] ?></h2>
        </div>
        <div style="width:42px;height:42px;border-radius:12px;background:#fee2e2;color:#dc2626;display:flex;align-items:center;justify-content:center;font-size:18px;">
            <i class="fa-solid fa-circle-xmark"></i>
        </div>
    </a>
</div>

<!-- Filter Bar & Search -->
<div class="filter-row" style="display:flex;justify-content:space-between;align-items:center;flex-wrap:wrap;gap:12px;margin-bottom:18px;">
    <div style="display:flex;gap:8px;flex-wrap:wrap;">
        <a class="pill <?= $statusFilter === 'all' ? 'selected' : '' ?>" href="works.php">
            Semua (<?= $stats['all'] ?>)
        </a>
        <a class="pill <?= $statusFilter === 'pending' ? 'selected' : '' ?>" href="works.php?status=pending" style="<?= $stats['pending'] > 0 ? 'background:#fef3c7;color:#b45309;font-weight:700;' : '' ?>">
            <i class="fa-solid fa-clock"></i> Menunggu Review (<?= $stats['pending'] ?>)
        </a>
        <a class="pill <?= $statusFilter === 'published' ? 'selected' : '' ?>" href="works.php?status=published">
            <i class="fa-solid fa-circle-check"></i> Dipublikasikan (<?= $stats['published'] ?>)
        </a>
        <a class="pill <?= $statusFilter === 'rejected' ? 'selected' : '' ?>" href="works.php?status=rejected">
            <i class="fa-solid fa-circle-xmark"></i> Ditolak (<?= $stats['rejected'] ?>)
        </a>
    </div>

    <form method="get" class="search-form" style="margin:0;">
        <?php if ($statusFilter !== 'all'): ?><input type="hidden" name="status" value="<?= e($statusFilter) ?>"><?php endif; ?>
        <i class="fa-solid fa-magnifying-glass"></i>
        <input name="q" value="<?= e($q) ?>" placeholder="Cari judul/author...">
        <button class="btn btn-sm" type="submit">Cari</button>
    </form>
</div>

<!-- Tabel Moderasi Karya -->
<section class="panel">
    <div class="table-wrap">
        <table>
            <thead>
                <tr>
                    <th style="width:70px;">Media</th>
                    <th>Judul & Kategori</th>
                    <th>Pengunggah</th>
                    <th>Tanggal Kirim</th>
                    <th>Status</th>
                    <th style="min-width:180px;">Aksi Moderasi</th>
                </tr>
            </thead>
            <tbody>
                <?php foreach ($worksList as $w): ?>
                    <tr>
                        <td>
                            <?php if (!empty($w['image'])): ?>
                                <a href="<?= e(UPLOAD_URL . $w['image']) ?>" target="_blank" title="Klik untuk perbesar gambar">
                                    <img src="<?= e(UPLOAD_URL . $w['image']) ?>" alt="<?= e($w['title']) ?>" style="width:54px;height:54px;object-fit:cover;border-radius:10px;border:1px solid var(--yk-border,#e2e8f0);">
                                </a>
                            <?php else: ?>
                                <div style="width:54px;height:54px;border-radius:10px;background:#f1f5f9;display:flex;align-items:center;justify-content:center;color:#94a3b8;font-size:18px;">
                                    <i class="fa-regular fa-image"></i>
                                </div>
                            <?php endif; ?>
                        </td>
                        <td>
                            <b style="font-size:14px;"><?= e($w['title']) ?></b>
                            <div style="display:flex;gap:6px;align-items:center;margin-top:2px;">
                                <span class="pill" style="font-size:10px;padding:2px 7px;"><?= e($w['category']) ?></span>
                                <small class="text-muted"><i class="fa-regular fa-eye"></i> <?= e($w['views']) ?> views</small>
                            </div>
                            <p style="font-size:12px;color:#64748b;margin:4px 0 0;max-width:380px;">
                                <?= e(mb_strimwidth($w['description'], 0, 100, '…')) ?>
                            </p>
                        </td>
                        <td>
                            <b><?= e($w['author']) ?></b>
                            <small class="text-muted" style="display:block;">@<?= e($w['username']) ?></small>
                        </td>
                        <td>
                            <small><?= e(date('d M Y, H:i', strtotime($w['created_at']))) ?></small>
                        </td>
                        <td>
                            <?php if ($w['moderation_status'] === 'published'): ?>
                                <span class="status approved"><i class="fa-solid fa-circle-check"></i> Published</span>
                            <?php elseif ($w['moderation_status'] === 'rejected'): ?>
                                <span class="status rejected"><i class="fa-solid fa-circle-xmark"></i> Ditolak</span>
                                <?php if (!empty($w['rejection_reason'])): ?>
                                    <small style="display:block;color:#991b1b;font-size:11px;margin-top:3px;max-width:180px;">
                                        <?= e($w['rejection_reason']) ?>
                                    </small>
                                <?php endif; ?>
                            <?php else: ?>
                                <span class="status pending" style="background:#fef3c7;color:#b45309;border:1px solid #fde68a;font-weight:700;">
                                    <i class="fa-solid fa-clock"></i> Pending
                                </span>
                            <?php endif; ?>
                        </td>
                        <td>
                            <div style="display:flex;gap:6px;align-items:center;flex-wrap:wrap;">
                                <a href="../work.php?id=<?= (int)$w['id'] ?>&ref=admin" class="btn btn-outline btn-sm" title="Pratinjau Karya">
                                    <i class="fa-solid fa-eye"></i> Lihat
                                </a>

                                <?php if ($w['moderation_status'] !== 'published'): ?>
                                    <form method="post" style="display:inline;" onsubmit="return confirm('Apakah karya ini aman dan layak untuk dipublikasikan secara publik?')">
                                        <?= csrf_field() ?>
                                        <input type="hidden" name="action" value="approve">
                                        <input type="hidden" name="id" value="<?= (int)$w['id'] ?>">
                                        <button class="btn btn-primary btn-sm" type="submit" style="background:#059669;border-color:#059669;font-weight:700;">
                                            <i class="fa-solid fa-check"></i> Publish
                                        </button>
                                    </form>
                                <?php endif; ?>

                                <?php if ($w['moderation_status'] !== 'rejected'): ?>
                                    <button type="button" class="btn btn-outline btn-sm" style="color:#dc2626;border-color:#fca5a5;" onclick="openRejectDialog(<?= (int)$w['id'] ?>, '<?= e(addslashes($w['title'])) ?>')">
                                        <i class="fa-solid fa-ban"></i> Tolak
                                    </button>
                                <?php endif; ?>

                                <?php if ($w['moderation_status'] === 'published'): ?>
                                    <form method="post" style="display:inline;" onsubmit="return confirm('Kembalikan karya ini ke status Pending (sembunyikan dari publik)?')">
                                        <?= csrf_field() ?>
                                        <input type="hidden" name="action" value="set_pending">
                                        <input type="hidden" name="id" value="<?= (int)$w['id'] ?>">
                                        <button class="btn btn-outline btn-sm" type="submit" title="Tarik Publikasi / Jadikan Pending">
                                            <i class="fa-solid fa-rotate-left"></i> Unpublish
                                        </button>
                                    </form>
                                <?php endif; ?>

                                <form method="post" style="display:inline;" onsubmit="return confirm('Hapus karya ini secara permanen?')">
                                    <?= csrf_field() ?>
                                    <input type="hidden" name="action" value="delete">
                                    <input type="hidden" name="id" value="<?= (int)$w['id'] ?>">
                                    <button class="btn btn-outline btn-sm" type="submit" title="Hapus Karya" style="color:#94a3b8;">
                                        <i class="fa-solid fa-trash"></i>
                                    </button>
                                </form>
                            </div>
                        </td>
                    </tr>
                <?php endforeach; ?>
                <?php if (!$worksList): ?>
                    <tr>
                        <td colspan="6" style="text-align:center;padding:32px 16px;">
                            <i class="fa-solid fa-box-open" style="font-size:36px;color:#cbd5e1;margin-bottom:8px;display:block;"></i>
                            <b>Tidak ada karya yang sesuai dengan filter ini.</b>
                        </td>
                    </tr>
                <?php endif; ?>
            </tbody>
        </table>
    </div>
</section>

<!-- Modal Penolakan Karya -->
<div class="modal" id="rejectWorkModal">
    <div class="modal-card">
        <button type="button" class="modal-close" onclick="closeModal('rejectWorkModal')">×</button>
        <span class="eyebrow" style="color:#ef4444;"><i class="fa-solid fa-triangle-exclamation"></i> TOLAK PUBLIKASI KARYA</span>
        <h2>Tolak Karya</h2>
        <p class="muted" id="rejectWorkNameText">Berikan alasan penolakan agar pembuat karya mendapatkan feedback perbaikan yang jelas.</p>

        <form method="post">
            <?= csrf_field() ?>
            <input type="hidden" name="action" value="reject">
            <input type="hidden" name="id" id="rejectWorkId">

            <label>
                Alasan Penolakan <span style="color:#ef4444;">*</span>
                <textarea name="rejection_reason" rows="3" required placeholder="Contoh: Gambar mengandung konten sensitif / tidak pantas, deskripsi tidak sesuai, atau hak cipta tidak jelas."></textarea>
            </label>

            <div style="display:flex;gap:10px;justify-content:flex-end;margin-top:16px;">
                <button type="button" class="btn btn-outline" onclick="closeModal('rejectWorkModal')">Batal</button>
                <button type="submit" class="btn" style="background:#ef4444;color:#fff;font-weight:700;">Konfirmasi Tolak</button>
            </div>
        </form>
    </div>
</div>

<script>
function openRejectDialog(id, title) {
    document.getElementById('rejectWorkId').value = id;
    document.getElementById('rejectWorkNameText').textContent = 'Karya "' + title + '" akan ditolak dan pengguna akan menerima notifikasi penjelasan.';
    openModal('rejectWorkModal');
}
</script>

<?php include '../includes/footer.php'; ?>
