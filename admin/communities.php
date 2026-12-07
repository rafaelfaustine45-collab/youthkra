<?php
$page_title = 'Manajemen Komunitas';
require_once '../includes/functions.php';
require_admin();
ensure_community_approval_schema();

if ($_SERVER['REQUEST_METHOD'] === 'POST') {
    verify_csrf();
    $action = $_POST['action'];
    if ($action === 'save') {
        $category = trim($_POST['category'] ?? '');
        $allowed = get_community_categories();
        if (!in_array($category, $allowed, true)) {
            flash('error', 'Pilih kategori komunitas yang valid.');
            redirect('communities.php');
        }
        $photo = upload_image('community_photo', 'communities', 'community_');
        db_exec(
            'INSERT INTO communities(name,category,description,location,member_count,photo,creator_user_id,status) VALUES(?,?,?,?,0,?,?, \'approved\')',
            [trim($_POST['name']), $category, trim($_POST['description']), trim($_POST['location']), $photo, (int)user()['id']]
        );
        flash('success', 'Komunitas ditambahkan dan aktif.');
    } elseif ($action === 'delete') {
        db_exec('DELETE FROM communities WHERE id=?', [(int)$_POST['id']]);
        flash('success', 'Komunitas dihapus.');
    }
    redirect('communities.php');
}
$cs = db_all("SELECT c.*, (SELECT COUNT(*) FROM community_members cm WHERE cm.community_id=c.id) real_members FROM communities c WHERE c.status='approved' ORDER BY c.member_count DESC");
$pendingCount = admin_pending_community_count();
$communityCategories = get_community_categories();
include '_head.php'; ?>
<div class="admin-page-head">
    <div>
        <span class="eyebrow purple">COMMUNITY MANAGEMENT</span>
        <h1>Komunitas Aktif</h1>
        <p class="muted">Daftar komunitas yang telah disetujui dan aktif di platform.</p>
    </div>
    <div style="display:flex;gap:10px;align-items:center;">
        <a class="btn btn-outline" href="community_requests.php">
            <i class="fa-solid fa-clipboard-check"></i> Persetujuan Komunitas
            <?php if ($pendingCount > 0): ?>
                <span class="pill purple" style="font-size:10px;padding:2px 7px;"><?= $pendingCount ?></span>
            <?php endif; ?>
        </a>
        <button class="btn btn-primary" onclick="openModal('communityModal')">
            <i class="fa-solid fa-plus"></i> Tambah Komunitas
        </button>
    </div>
</div>
<section class="panel">
    <div class="table-wrap">
        <table>
            <thead>
                <tr>
                    <th>
                        Komunitas
                    </th>
                    <th>
                        Kategori
                    </th>
                    <th>
                        Lokasi
                    </th>
                    <th>
                        Anggota
                    </th>
                    <th>
                        Aksi
                    </th>
                </tr>
            </thead>
            <tbody>
<?php
foreach ($cs as $c): ?>
<tr>
    <td>
        <span class="admin-community-name"><?php if (!empty($c['photo'])): ?><img src="<?= e(avatar_url($c['photo'])) ?>" alt="Foto <?= e($c['name']) ?>"><?php else: ?><span class="admin-community-fallback"><i class="fa-solid fa-people-group"></i></span><?php endif; ?><span><b><?= e($c['name']) ?></b><small><?= e($c['description']) ?></small></span></span>
    </td>
    <td>
        <span class="pill"><?= e($c['category']) ?></span>
    </td>
    <td>
        <?= e($c['location']) ?>
    </td>
    <td>
        <?= e($c['real_members'] ?: $c['member_count']) ?>
    </td>
    <td>
        <a class="btn btn-outline" href="community_chat.php?community_id=<?= (int)$c['id'] ?>"><i class="fa-solid fa-comments"></i> Pantau Chat</a>
        <form method="post" onsubmit="return confirm('Hapus komunitas ini?')">
            <?= csrf_field() ?><input type="hidden" name="action" value="delete"><input type="hidden" name="id" value="<?= $c['id'] ?>">
            <button class="icon-danger">
                <i class="fa-solid fa-trash"></i>
            </button>
        </form>
    </td>
</tr>
<?php
endforeach; ?>
</tbody>
</table>
</div>
</section>
<div class="modal" id="communityModal">
    <div class="modal-card community-modal-card">
        <button type="button" class="modal-close" onclick="closeModal('communityModal')" aria-label="Tutup">×</button>
        <div class="community-modal-header">
            <span class="eyebrow" style="font-size:10.5px; margin-bottom:4px; display:inline-block;">KOMUNITAS</span>
            <h2 class="comm-modal-title">Tambah Komunitas Baru</h2>
            <p class="comm-modal-desc">Buat komunitas resmi langsung aktif tanpa proses persetujuan.</p>
        </div>
        <form method="post" enctype="multipart/form-data" class="community-form">
            <?= csrf_field() ?>
            <input type="hidden" name="action" value="save">
            
            <div class="form-group">
                <label class="form-label" for="adminCommName">
                    <span>Nama Komunitas <span class="req">*</span></span>
                    <small class="form-hint">Maks. 100 karakter</small>
                </label>
                <input id="adminCommName" name="name" class="form-control" required placeholder="Contoh: Pemuda Kreatif Karanganyar" maxlength="100">
            </div>

            <div class="community-form-row">
                <div class="form-group">
                    <label class="form-label" for="adminCommCat">
                        <span>Kategori <span class="req">*</span></span>
                    </label>
                    <select id="adminCommCat" name="category" class="form-control" required>
                        <option value="" disabled selected>Pilih Kategori</option>
                        <?php foreach ($communityCategories as $catOption): ?>
                            <option value="<?= e($catOption) ?>"><?= e($catOption) ?></option>
                        <?php endforeach; ?>
                    </select>
                </div>
                <div class="form-group">
                    <label class="form-label" for="adminCommLoc">
                        <span>Lokasi / Jangkauan <span class="req">*</span></span>
                    </label>
                    <input id="adminCommLoc" name="location" class="form-control" required value="Karanganyar" maxlength="100">
                </div>
            </div>

            <div class="form-group">
                <label class="form-label" for="adminCommDesc">
                    <span>Deskripsi Komunitas <span class="req">*</span></span>
                </label>
                <textarea id="adminCommDesc" name="description" class="form-control" rows="2" required placeholder="Jelaskan tujuan dan deskripsi komunitas..." maxlength="500"></textarea>
            </div>

            <div class="form-group">
                <label class="form-label" for="adminCommPhoto">
                    <span>Foto / Logo Komunitas</span>
                    <small class="form-hint">Opsional (Maks. 5 MB)</small>
                </label>
                <input type="file" id="adminCommPhoto" name="community_photo" class="form-control file-input" accept="image/jpeg,image/png,image/webp">
            </div>

            <div class="community-modal-actions">
                <button type="button" class="btn btn-outline" onclick="closeModal('communityModal')">Batal</button>
                <button type="submit" class="btn btn-primary comm-btn-submit">
                    <i class="fa-solid fa-check"></i> Simpan Komunitas
                </button>
            </div>
        </form>
    </div>
</div>
<?php
include '../includes/footer.php'; ?>
