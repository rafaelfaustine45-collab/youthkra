<?php
$page_title = 'Manajemen Materi';
require_once '../includes/functions.php';
require_admin();
if ($_SERVER['REQUEST_METHOD'] === 'POST') {
    verify_csrf();
$action = $_POST['action'];
if ($action === 'save') {
        db_exec('INSERT INTO materials(category_id,title,description,level,duration) VALUES(?,?,?,?,?)', [(int)$_POST['category_id'],trim($_POST['title']),trim($_POST['description']),$_POST['level'],trim($_POST['duration'])]);
flash('success', 'Materi ditambahkan.');
} elseif ($action === 'delete') {
        db_exec('DELETE FROM materials WHERE id=?', [(int)$_POST['id']]);
flash('success', 'Materi dihapus.');
}redirect('materials.php');
}
$cats = db_all('SELECT * FROM skill_categories ORDER BY id');
$ms = db_all('SELECT m.*,c.name category FROM materials m JOIN skill_categories c ON c.id=m.category_id ORDER BY m.id DESC');
include '_head.php'; ?>
<div class="admin-page-head">
    <div>
        <span class="eyebrow purple">LEARNING MANAGEMENT</span>
        <h1>
            Materi & Skill
        </h1>
    </div>
    <button class="btn btn-primary" onclick="openModal('materialModal')">
        + Tambah materi
    </button>
</div>
<section class="panel">
    <div class="table-wrap">
        <table>
            <thead>
                <tr>
                    <th>
                        Materi
                    </th>
                    <th>
                        Kategori
                    </th>
                    <th>
                        Level
                    </th>
                    <th>
                        Durasi
                    </th>
                    <th>
                        Aksi
                    </th>
                </tr>
            </thead>
            <tbody>
<?php
foreach ($ms as $m): ?>
<tr>
    <td>
        <b><?= e($m['title']) ?></b><small><?= e($m['description']) ?></small>
    </td>
    <td>
        <?= e($m['category']) ?>
    </td>
    <td>
        <span class="pill"><?= e($m['level']) ?></span>
    </td>
    <td>
        <?= e($m['duration']) ?>
    </td>
    <td>
        <form method="post">
            <?= csrf_field() ?><input type="hidden" name="action" value="delete"><input type="hidden" name="id" value="<?= $m['id'] ?>">
            <button class="icon-danger" onclick="return confirm('Hapus materi?')">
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
<div class="modal" id="materialModal">
    <div class="modal-card">
        <button class="modal-close" onclick="closeModal('materialModal')">
            ×
        </button>
        <span class="eyebrow purple">MATERIAL</span>
        <h2>
            Tambah materi
        </h2>
        <form method="post">
            <?= csrf_field() ?><input type="hidden" name="action" value="save">
            <label>
                Kategori
                <select name="category_id">
<?php
foreach ($cats as $c): ?>
<option value="<?= $c['id'] ?>">
    <?= e($c['name']) ?>
</option>
<?php
endforeach; ?>
</select>
</label>
<label>
    Judul<input name="title" required>
</label>
<label>
    Deskripsi
    <textarea name="description" rows="3">
    </textarea>
</label>
<div class="two-col">
    <label>
        Level
        <select name="level">
            <option>
                Pemula
            </option>
            <option>
                Menengah
            </option>
            <option>
                Lanjutan
            </option>
        </select>
    </label>
    <label>
        Durasi<input name="duration" value="30 menit">
    </label>
</div>
<button class="btn btn-primary btn-block">
    Simpan materi
</button>
</form>
</div>
</div>
<?php
include '../includes/footer.php'; ?>
