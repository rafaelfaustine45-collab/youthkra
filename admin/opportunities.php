<?php
$page_title = 'Info Peluang Pemuda';
require_once '../includes/functions.php';
require_admin();
ensure_opportunities_schema();

$edit = (int)($_GET['edit'] ?? 0);
$editing = $edit ? db_one('SELECT * FROM opportunities WHERE id=?', [$edit]) : null;
$error = '';
$districts = array_merge(['Kabupaten Karanganyar'], get_karanganyar_districts());

if ($_SERVER['REQUEST_METHOD'] === 'POST') {
    verify_csrf();
    $action = $_POST['action'] ?? '';

    if ($action === 'save') {
        $id = (int)($_POST['id'] ?? 0);
        $title = trim($_POST['title'] ?? '');
        $org = trim($_POST['organization'] ?? '');
        $type = $_POST['type'] ?? 'magang';
        $district = trim($_POST['district'] ?? 'Kabupaten Karanganyar');
        $deadline = trim($_POST['deadline'] ?? '') ?: null;
        $applyUrl = trim($_POST['apply_url'] ?? '') ?: null;
        $desc = trim($_POST['description'] ?? '');
        $isActive = isset($_POST['is_active']) ? 1 : 0;

        if ($title === '' || $org === '' || $desc === '' || !in_array($type, ['magang', 'beasiswa', 'volunteer', 'proyek'], true)) {
            $error = 'Lengkapi judul, penyelenggara, tipe, dan deskripsi peluang.';
        } elseif ($applyUrl !== null && !filter_var($applyUrl, FILTER_VALIDATE_URL)) {
            $error = 'URL pendaftaran tidak valid (harus diawali http:// atau https://).';
        } elseif ($id) {
            db_exec(
                'UPDATE opportunities SET title=?, organization=?, type=?, district=?, deadline=?, description=?, apply_url=?, is_active=? WHERE id=?',
                [$title, $org, $type, $district, $deadline, $desc, $applyUrl, $isActive, $id]
            );
            flash('success', 'Info peluang diperbarui.');
            redirect('opportunities.php');
        } else {
            db_exec(
                'INSERT INTO opportunities(title, organization, type, district, deadline, description, apply_url, is_active) VALUES(?,?,?,?,?,?,?,?)',
                [$title, $org, $type, $district, $deadline, $desc, $applyUrl, $isActive]
            );
            flash('success', 'Info peluang ditambahkan.');
            redirect('opportunities.php');
        }
    } elseif ($action === 'delete') {
        db_exec('DELETE FROM opportunities WHERE id=?', [(int)($_POST['id'] ?? 0)]);
        flash('success', 'Info peluang dihapus.');
        redirect('opportunities.php');
    }
}

$items = db_all('SELECT * FROM opportunities ORDER BY created_at DESC');
include '_head.php'; ?>
<div class="admin-page-head">
    <div>
        <span class="eyebrow purple">OPPORTUNITY BOARD</span>
        <h1>Info Peluang Pemuda</h1>
        <p class="muted">Kelola informasi magang, beasiswa, volunteer, dan proyek lokal Karanganyar.</p>
    </div>
    <button class="btn btn-primary" onclick="openModal('oppModal')">+ Tambah peluang</button>
</div>

<?php if ($error): ?>
    <div class="alert error"><i class="fa-solid fa-circle-exclamation"></i> <?= e($error) ?></div>
<?php endif; ?>

<section class="panel">
    <div class="table-wrap">
        <table>
            <thead>
                <tr>
                    <th>Judul & Mitra</th>
                    <th>Tipe</th>
                    <th>Wilayah</th>
                    <th>Deadline</th>
                    <th>Status</th>
                    <th>Aksi</th>
                </tr>
            </thead>
            <tbody>
                <?php if (empty($items)): ?>
                    <tr><td colspan="6" style="text-align:center;padding:24px;" class="muted">Belum ada info peluang.</td></tr>
                <?php else: ?>
                    <?php foreach ($items as $o): ?>
                        <tr>
                            <td><b><?= e($o['title']) ?></b><small><?= e($o['organization']) ?></small></td>
                            <td><span class="pill"><?= e(ucfirst($o['type'])) ?></span></td>
                            <td><?= e($o['district']) ?></td>
                            <td><?= !empty($o['deadline']) ? e(fmt_date($o['deadline'])) : 'Terbuka' ?></td>
                            <td><span class="status <?= $o['is_active'] ? 'published' : 'rejected' ?>"><?= $o['is_active'] ? 'Aktif' : 'Nonaktif' ?></span></td>
                            <td>
                                <div class="table-actions">
                                    <a href="?edit=<?= (int)$o['id'] ?>" title="Edit"><i class="fa-regular fa-pen-to-square"></i></a>
                                    <form method="post" onsubmit="return confirm('Hapus info peluang ini?')">
                                        <?= csrf_field() ?>
                                        <input type="hidden" name="action" value="delete">
                                        <input type="hidden" name="id" value="<?= (int)$o['id'] ?>">
                                        <button type="submit"><i class="fa-solid fa-trash"></i></button>
                                    </form>
                                </div>
                            </td>
                        </tr>
                    <?php endforeach; ?>
                <?php endif; ?>
            </tbody>
        </table>
    </div>
</section>

<div class="modal <?= $editing ? 'open' : '' ?>" id="oppModal">
    <div class="modal-card wide">
        <button class="modal-close" onclick="closeModal('oppModal')">×</button>
        <span class="eyebrow purple">OPPORTUNITY FORM</span>
        <h2><?= $editing ? 'Edit info peluang' : 'Tambah info peluang' ?></h2>
        <form method="post">
            <?= csrf_field() ?>
            <input type="hidden" name="action" value="save">
            <input type="hidden" name="id" value="<?= (int)($editing['id'] ?? 0) ?>">
            <div class="two-col">
                <label>Judul Peluang
                    <input name="title" required value="<?= e($editing['title'] ?? '') ?>">
                </label>
                <label>Penyelenggara / Mitra
                    <input name="organization" autocomplete="organization" required value="<?= e($editing['organization'] ?? '') ?>">
                </label>
            </div>
            <div class="two-col">
                <label>Kategori
                    <select name="type">
                        <?php foreach (['magang' => 'Magang', 'beasiswa' => 'Beasiswa', 'volunteer' => 'Volunteer', 'proyek' => 'Proyek Kolaborasi'] as $val => $label): ?>
                            <option value="<?= e($val) ?>" <?= ($editing['type'] ?? 'magang') === $val ? 'selected' : '' ?>><?= e($label) ?></option>
                        <?php endforeach; ?>
                    </select>
                </label>
                <label>Wilayah
                    <select name="district">
                        <?php foreach ($districts as $d): ?>
                            <option <?= ($editing['district'] ?? 'Kabupaten Karanganyar') === $d ? 'selected' : '' ?>><?= e($d) ?></option>
                        <?php endforeach; ?>
                    </select>
                </label>
            </div>
            <div class="two-col">
                <label>Batas Pendaftaran (Opsional)
                    <input type="date" name="deadline" value="<?= e($editing['deadline'] ?? '') ?>">
                </label>
                <label>Link Pendaftaran (Opsional)
                    <input type="url" name="apply_url" autocomplete="url" placeholder="https://..." value="<?= e($editing['apply_url'] ?? '') ?>">
                </label>
            </div>
            <label>Deskripsi & Syarat
                <textarea name="description" rows="4" required><?= e($editing['description'] ?? '') ?></textarea>
            </label>
            <label class="check-row" style="margin-bottom:14px;">
                <input type="checkbox" name="is_active" <?= !isset($editing['is_active']) || $editing['is_active'] ? 'checked' : '' ?>>
                <span>Publikasikan peluang ini</span>
            </label>
            <button class="btn btn-primary" type="submit">Simpan peluang</button>
        </form>
    </div>
</div>
<?php include '../includes/footer.php'; ?>
