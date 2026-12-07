<?php
$page_title = 'Persetujuan Komunitas';
require_once '../includes/functions.php';
require_admin();
ensure_community_approval_schema();

if ($_SERVER['REQUEST_METHOD'] === 'POST') {
    verify_csrf();
    $action = $_POST['action'] ?? '';
    $id = (int)($_POST['id'] ?? 0);

    if ($action === 'approve' && $id > 0) {
        $comm = db_one('SELECT * FROM communities WHERE id=?', [$id]);
        if ($comm) {
            db_exec("UPDATE communities SET status='approved', rejection_reason=NULL WHERE id=?", [$id]);
            
            // Otomatis masukkan pembuat komunitas sebagai anggota pertama
            if (!empty($comm['creator_user_id'])) {
                try {
                    db_exec('INSERT IGNORE INTO community_members(community_id, user_id, joined_at) VALUES(?,?,NOW())', [$id, (int)$comm['creator_user_id']]);
                } catch (Throwable $e) {
                    try {
                        db_exec('INSERT INTO community_members(community_id, user_id) VALUES(?,?)', [$id, (int)$comm['creator_user_id']]);
                    } catch (Throwable $e2) {
                        // Ignore if already member
                    }
                }
                db_exec('UPDATE communities SET member_count=(SELECT COUNT(*) FROM community_members WHERE community_id=?) WHERE id=?', [$id, $id]);
                
                sync_user_achievements((int)$comm['creator_user_id']);
                notify(
                    (int)$comm['creator_user_id'],
                    'Komunitas Disetujui!',
                    'Selamat! Pengajuan pembuatan komunitas "' . $comm['name'] . '" telah disetujui oleh admin dan sekarang aktif.',
                    'success'
                );
            }
            flash('success', 'Komunitas "' . $comm['name'] . '" berhasil disetujui dan telah aktif.');
        }
    } elseif ($action === 'reject' && $id > 0) {
        $reason = trim($_POST['rejection_reason'] ?? '');
        if ($reason === '') {
            $reason = 'Pengajuan tidak memenuhi pedoman komunitas YOUTHKRA.';
        }
        $comm = db_one('SELECT * FROM communities WHERE id=?', [$id]);
        if ($comm) {
            db_exec("UPDATE communities SET status='rejected', rejection_reason=? WHERE id=?", [$reason, $id]);
            if (!empty($comm['creator_user_id'])) {
                notify(
                    (int)$comm['creator_user_id'],
                    'Pengajuan Komunitas Belum Disetujui',
                    'Mohon maaf, pengajuan komunitas "' . $comm['name'] . '" belum dapat disetujui. Alasan: ' . $reason,
                    'warning'
                );
            }
            flash('warning', 'Pengajuan komunitas "' . $comm['name'] . '" telah ditolak.');
        }
    } elseif ($action === 'delete' && $id > 0) {
        $comm = db_one('SELECT * FROM communities WHERE id=?', [$id]);
        if ($comm) {
            db_exec('DELETE FROM communities WHERE id=?', [$id]);
            flash('success', 'Komunitas "' . $comm['name'] . '" berhasil dihapus.');
        }
    }
    
    $redirectTab = $_POST['redirect_tab'] ?? 'pending';
    redirect('community_requests.php?status=' . urlencode($redirectTab));
}

$statusFilter = $_GET['status'] ?? 'pending';
if (!in_array($statusFilter, ['pending', 'approved', 'rejected', 'all'], true)) {
    $statusFilter = 'pending';
}

$whereClause = '';
$params = [];
if ($statusFilter !== 'all') {
    $whereClause = 'WHERE c.status = ?';
    $params = [$statusFilter];
}

$requests = db_all(
    "SELECT c.*, 
            u.name AS creator_name, 
            u.username AS creator_username, 
            u.email AS creator_email, 
            u.avatar AS creator_avatar,
            (SELECT COUNT(*) FROM community_members cm WHERE cm.community_id=c.id) AS real_members
     FROM communities c 
     LEFT JOIN users u ON u.id = c.creator_user_id 
     $whereClause
     ORDER BY (c.status = 'pending') DESC, c.id DESC",
    $params
);

$countPending = (int)(db_one("SELECT COUNT(*) c FROM communities WHERE status='pending'")['c'] ?? 0);
$countApproved = (int)(db_one("SELECT COUNT(*) c FROM communities WHERE status='approved'")['c'] ?? 0);
$countRejected = (int)(db_one("SELECT COUNT(*) c FROM communities WHERE status='rejected'")['c'] ?? 0);
$countAll = (int)(db_one("SELECT COUNT(*) c FROM communities")['c'] ?? 0);

include '_head.php';
?>

<div class="admin-page-head">
    <div>
        <span class="eyebrow purple">PERSETUJUAN KOMUNITAS</span>
        <h1>Persetujuan Komunitas</h1>
        <p class="muted">Tinjau permohonan pembuatan komunitas dari pengguna sebelum dipublikasikan.</p>
    </div>
    <div style="display:flex;gap:10px;align-items:center;">
        <a class="btn btn-outline" href="communities.php">
            <i class="fa-solid fa-list-check"></i> Kelola Komunitas Aktif
        </a>
    </div>
</div>

<div class="admin-subnav" style="display:flex;gap:8px;margin-bottom:20px;flex-wrap:wrap;">
    <a href="community_requests.php?status=pending" class="<?= $statusFilter === 'pending' ? 'active' : '' ?>">
        <i class="fa-solid fa-clock"></i> Menunggu Persetujuan (<?= $countPending ?>)
    </a>
    <a href="community_requests.php?status=approved" class="<?= $statusFilter === 'approved' ? 'active' : '' ?>">
        <i class="fa-solid fa-circle-check"></i> Disetujui (<?= $countApproved ?>)
    </a>
    <a href="community_requests.php?status=rejected" class="<?= $statusFilter === 'rejected' ? 'active' : '' ?>">
        <i class="fa-solid fa-circle-xmark"></i> Ditolak (<?= $countRejected ?>)
    </a>
    <a href="community_requests.php?status=all" class="<?= $statusFilter === 'all' ? 'active' : '' ?>">
        Semua (<?= $countAll ?>)
    </a>
</div>

<section class="panel">
    <div class="table-wrap">
        <table>
            <thead>
                <tr>
                    <th>Komunitas</th>
                    <th>Pengaju</th>
                    <th>Kategori & Lokasi</th>
                    <th>Status</th>
                    <th>Waktu Pengajuan</th>
                    <th style="min-width:180px;text-align:right;">Aksi Moderasi</th>
                </tr>
            </thead>
            <tbody>
                <?php if (empty($requests)): ?>
                    <tr>
                        <td colspan="6" style="text-align:center;padding:36px;color:#64748b;">
                            <i class="fa-solid fa-inbox" style="font-size:32px;margin-bottom:8px;display:block;"></i>
                            <b>Tidak ada permohonan komunitas dengan status ini.</b>
                        </td>
                    </tr>
                <?php endif; ?>
                <?php foreach ($requests as $item): ?>
                    <tr>
                        <td>
                            <div style="display:flex;align-items:center;gap:12px;">
                                <div class="avatar-lg <?= !empty($item['photo']) ? 'has-photo' : '' ?>" style="width:44px;height:44px;border-radius:12px;overflow:hidden;flex-shrink:0;background:var(--yk-surface-alt);display:flex;align-items:center;justify-content:center;">
                                    <?php if (!empty($item['photo'])): ?>
                                        <img src="<?= e(avatar_url($item['photo'])) ?>" alt="Foto" style="width:100%;height:100%;object-fit:cover;">
                                    <?php else: ?>
                                        <i class="fa-solid fa-people-group" style="color:var(--yk-primary);"></i>
                                    <?php endif; ?>
                                </div>
                                <div>
                                    <b style="font-size:15px;display:block;"><?= e($item['name']) ?></b>
                                    <small style="color:#64748b;display:block;max-width:320px;line-height:1.4;">
                                        <?= e(mb_strimwidth($item['description'] ?? '', 0, 95, '...')) ?>
                                    </small>
                                </div>
                            </div>
                        </td>
                        <td>
                            <?php if (!empty($item['creator_name'])): ?>
                                <b><?= e($item['creator_name']) ?></b>
                                <small style="display:block;color:#64748b;">@<?= e($item['creator_username']) ?></small>
                            <?php else: ?>
                                <span class="pill" style="font-size:11px;">Admin / Sistem</span>
                            <?php endif; ?>
                        </td>
                        <td>
                            <span class="pill purple" style="font-size:11px;margin-bottom:4px;display:inline-block;"><?= e($item['category']) ?></span>
                            <small style="display:block;color:#64748b;"><i class="fa-solid fa-location-dot"></i> <?= e($item['location']) ?></small>
                        </td>
                        <td>
                            <?php if ($item['status'] === 'approved'): ?>
                                <span class="status approved"><i class="fa-solid fa-check"></i> Disetujui</span>
                            <?php elseif ($item['status'] === 'rejected'): ?>
                                <span class="status rejected"><i class="fa-solid fa-xmark"></i> Ditolak</span>
                                <?php if (!empty($item['rejection_reason'])): ?>
                                    <small style="display:block;color:#ef4444;margin-top:4px;max-width:200px;font-size:11px;">
                                        <?= e($item['rejection_reason']) ?>
                                    </small>
                                <?php endif; ?>
                            <?php else: ?>
                                <span class="status pending" style="background:#fef3c7;color:#b45309;border:1px solid #fde68a;display:inline-flex;align-items:center;gap:4px;padding:3px 8px;border-radius:999px;font-size:11px;font-weight:700;">
                                    <i class="fa-solid fa-clock"></i> Menunggu
                                </span>
                            <?php endif; ?>
                        </td>
                        <td>
                            <small style="color:#64748b;">
                                <?= !empty($item['created_at']) ? e(date('d M Y, H:i', strtotime($item['created_at']))) : '-' ?>
                            </small>
                        </td>
                        <td style="text-align:right;">
                            <div style="display:inline-flex;gap:6px;align-items:center;justify-content:flex-end;">
                                <?php if ($item['status'] === 'pending'): ?>
                                    <form method="post" style="display:inline;" onsubmit="return confirm('Setujui dan aktifkan komunitas <?= e($item['name']) ?>?')">
                                        <?= csrf_field() ?>
                                        <input type="hidden" name="action" value="approve">
                                        <input type="hidden" name="id" value="<?= (int)$item['id'] ?>">
                                        <input type="hidden" name="redirect_tab" value="<?= e($statusFilter) ?>">
                                        <button type="submit" class="btn btn-sm btn-primary" title="Setujui permohonan ini">
                                            <i class="fa-solid fa-check"></i> Setujui
                                        </button>
                                    </form>

                                    <button type="button" class="btn btn-sm btn-outline" style="color:#ef4444;border-color:#fca5a5;" 
                                            onclick="openRejectDialog(<?= (int)$item['id'] ?>, '<?= e(addslashes($item['name'])) ?>')" title="Tolak permohonan">
                                        <i class="fa-solid fa-xmark"></i> Tolak
                                    </button>
                                <?php elseif ($item['status'] === 'approved'): ?>
                                    <a href="community_chat.php?community_id=<?= (int)$item['id'] ?>" class="btn btn-sm btn-outline" title="Pantau Chat">
                                        <i class="fa-solid fa-comments"></i> Chat
                                    </a>
                                    <a href="../community.php?id=<?= (int)$item['id'] ?>" target="_blank" class="btn btn-sm btn-outline" title="Lihat Halaman">
                                        <i class="fa-solid fa-arrow-up-right-from-square"></i> Lihat
                                    </a>
                                <?php else: ?>
                                    <form method="post" style="display:inline;" onsubmit="return confirm('Setujui kembali komunitas <?= e($item['name']) ?>?')">
                                        <?= csrf_field() ?>
                                        <input type="hidden" name="action" value="approve">
                                        <input type="hidden" name="id" value="<?= (int)$item['id'] ?>">
                                        <input type="hidden" name="redirect_tab" value="<?= e($statusFilter) ?>">
                                        <button type="submit" class="btn btn-sm btn-outline" title="Buka kembali dan setujui">
                                            <i class="fa-solid fa-rotate-left"></i> Setujui
                                        </button>
                                    </form>
                                <?php endif; ?>

                                <form method="post" style="display:inline;" onsubmit="return confirm('Hapus permanen komunitas <?= e($item['name']) ?>?')">
                                    <?= csrf_field() ?>
                                    <input type="hidden" name="action" value="delete">
                                    <input type="hidden" name="id" value="<?= (int)$item['id'] ?>">
                                    <input type="hidden" name="redirect_tab" value="<?= e($statusFilter) ?>">
                                    <button type="submit" class="icon-danger" style="background:none;border:none;cursor:pointer;color:#ef4444;padding:6px;" title="Hapus permanen">
                                        <i class="fa-solid fa-trash"></i>
                                    </button>
                                </form>
                            </div>
                        </td>
                    </tr>
                <?php endforeach; ?>
            </tbody>
        </table>
    </div>
</section>

<!-- Modal Tolak Permohonan Komunitas -->
<div class="modal" id="rejectModal">
    <div class="modal-card">
        <button type="button" class="modal-close" onclick="closeModal('rejectModal')">×</button>
        <span class="eyebrow" style="color:#ef4444;"><i class="fa-solid fa-triangle-exclamation"></i> TOLAK PENGAJUAN</span>
        <h2>Tolak Permohonan Komunitas</h2>
        <p class="muted" id="rejectCommunityNameText">Berikan alasan penolakan agar pengguna dapat memperbaiki permohonannya.</p>

        <form method="post">
            <?= csrf_field() ?>
            <input type="hidden" name="action" value="reject">
            <input type="hidden" name="id" id="rejectCommunityId">
            <input type="hidden" name="redirect_tab" value="<?= e($statusFilter) ?>">

            <label>
                Alasan Penolakan
                <textarea name="rejection_reason" rows="3" required placeholder="Contoh: Nama komunitas kurang spesifik, deskripsi melanggar pedoman platform, atau topik komunitas serupa sudah tersedia."></textarea>
            </label>

            <div style="display:flex;gap:10px;justify-content:flex-end;margin-top:16px;">
                <button type="button" class="btn btn-outline" onclick="closeModal('rejectModal')">Batal</button>
                <button type="submit" class="btn" style="background:#ef4444;color:#fff;">Konfirmasi Tolak</button>
            </div>
        </form>
    </div>
</div>

<script>
function openRejectDialog(id, name) {
    document.getElementById('rejectCommunityId').value = id;
    document.getElementById('rejectCommunityNameText').textContent = 'Permohonan untuk "' + name + '" akan ditolak dan pengguna akan diberi tahu.';
    openModal('rejectModal');
}
</script>

<?php include '../includes/footer.php'; ?>
