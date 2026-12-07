<?php
$page_title = 'Manajemen Pengguna';
require_once '../includes/functions.php';
require_admin();

$edit = (int)($_GET['edit'] ?? 0);
$editing = $edit ? db_one('SELECT * FROM users WHERE id=?', [$edit]) : null;
$error = '';

if ($_SERVER['REQUEST_METHOD'] === 'POST') {
    verify_csrf();
    $action = $_POST['action'] ?? '';
    $id = (int)($_POST['id'] ?? 0);

    if ($action === 'save') {
        $name = trim($_POST['name'] ?? '');
        $username = trim($_POST['username'] ?? '');
        $email = trim($_POST['email'] ?? '');
        $role = $_POST['role'] ?? 'user';
        $password = $_POST['password'] ?? '';
        $is_active = isset($_POST['is_active']) ? 1 : 0;
        $ktp_number = preg_replace('/\D+/', '', $_POST['ktp_number'] ?? '');

        if ($name === '' || $username === '' || !filter_var($email, FILTER_VALIDATE_EMAIL) || !in_array($role, ['user', 'admin'], true)) {
            $error = 'Lengkapi data pengguna dengan benar.';
        } elseif ($ktp_number !== '' && strlen($ktp_number) !== 16) {
            $error = 'Nomor KTP/NIK harus 16 digit.';
        } elseif ($id === (int)(user()['id'] ?? 0) && ($role !== 'admin' || !$is_active)) {
            $error = 'Akun admin yang sedang digunakan tidak boleh dinonaktifkan atau diturunkan role-nya.';
        } elseif (!$id && strlen($password) < 8) {
            $error = 'Password pengguna baru minimal 8 karakter.';
        } elseif ($password !== '' && strlen($password) < 8) {
            $error = 'Password minimal 8 karakter.';
        } elseif (db_one('SELECT id FROM users WHERE (email=? OR username=?) AND id<>?', [$email, $username, $id])) {
            $error = 'Email atau username sudah digunakan.';
        } else {
            $ktpPhoto = null;
            try {
                $ktpPhoto = upload_image('ktp_photo', 'private_ktp', 'ktp_');
            } catch (Throwable $e) {
                $error = $e->getMessage();
            }

            if ($error === '' && $id) {
                $sql = 'UPDATE users SET name=?,username=?,email=?,role=?,is_active=?,ktp_number=?';
                $params = [$name, $username, $email, $role, $is_active, $ktp_number !== '' ? $ktp_number : null];
                if ($ktpPhoto) {
                    $sql .= ',ktp_photo=?';
                    $params[] = $ktpPhoto;
                }
                if ($password !== '') {
                    $sql .= ',password=?';
                    $params[] = password_hash($password, PASSWORD_DEFAULT);
                }
                $sql .= ' WHERE id=?';
                $params[] = $id;
                db_exec($sql, $params);
                if ($id === (int)(user()['id'] ?? 0)) {
                    $_SESSION['user'] = db_one('SELECT * FROM users WHERE id=?', [$id]);
                }
                flash('success', 'Data pengguna diperbarui.');
            } elseif ($error === '') {
                db_exec(
                    'INSERT INTO users(name,username,email,password,role,is_active,is_verified,ktp_number,ktp_photo) VALUES(?,?,?,?,?,?,1,?,?)',
                    [$name, $username, $email, password_hash($password, PASSWORD_DEFAULT), $role, $is_active, $ktp_number !== '' ? $ktp_number : null, $ktpPhoto]
                );
                flash('success', 'Pengguna ditambahkan.');
            }

            if ($error === '') {
                redirect('users.php');
            }
        }
    } elseif ($action === 'toggle_ban') {
        if ($id === (int)(user()['id'] ?? 0)) {
            $error = 'Akun admin yang sedang digunakan tidak boleh diban.';
        } elseif (db_one('SELECT id FROM users WHERE id=? AND role=\'admin\'', [$id])) {
            $error = 'Akun admin tidak boleh diban.';
        } else {
            $targetUser = db_one('SELECT is_active, name FROM users WHERE id=?', [$id]);
            if ($targetUser) {
                $newStatus = $targetUser['is_active'] ? 0 : 1;
                db_exec('UPDATE users SET is_active=? WHERE id=?', [$newStatus, $id]);
                if ($newStatus === 1) {
                    db_exec('DELETE FROM community_chat_bans WHERE user_id=?', [$id]);
                    flash('success', 'Akun ' . $targetUser['name'] . ' berhasil dibuka bannya (aktif & unban chat).');
                } else {
                    flash('success', 'Akun ' . $targetUser['name'] . ' berhasil diban (dinonaktifkan).');
                }
            }
        }
        redirect('users.php');
    }
}
$users = db_all("SELECT u.*, (SELECT COUNT(*) FROM works w WHERE w.user_id=u.id) works,(SELECT COUNT(*) FROM event_registrations er WHERE er.user_id=u.id) events, (SELECT COUNT(*) FROM community_chat_bans cb WHERE cb.user_id=u.id) chat_bans FROM users u ORDER BY u.created_at DESC");
include '_head.php'; ?>
<div class="admin-page-head">
    <div>
        <span class="eyebrow purple">USER MANAGEMENT</span>
        <h1>
            Pengguna
        </h1>
    </div>
    <div style="display:flex;gap:8px;flex-wrap:wrap;">
        <a class="btn btn-outline" href="export.php?type=users"><i class="fa-solid fa-file-csv"></i> Export CSV</a>
        <a class="btn btn-primary" href="?new=1">+ Tambah pengguna</a>
    </div>
</div>
<?php
if ($error): ?>
<div class="alert error">
    <i class="fa-solid fa-circle-exclamation"></i><?= e($error) ?>
</div>
<?php
endif; ?>
<section class="panel">
    <div class="table-wrap">
        <table>
            <thead>
                <tr>
                    <th>
                        Pengguna
                    </th>
                    <th>
                        Email
                    </th>
                    <th>KTP / NIK</th>
                    <th>
                        Role
                    </th>
                    <th>
                        Aktivitas
                    </th>
                    <th>
                        Status
                    </th>
                    <th>
                        Aksi
                    </th>
                </tr>
            </thead>
            <tbody>
<?php
foreach ($users as $u): ?>
<tr>
    <td>
        <div class="table-user">
            <span class="avatar"><?= e(initials($u['name'])) ?></span>
            <div>
                <b><?= e($u['name']) ?></b><small>@<?= e($u['username']) ?></small>
            </div>
        </div>
    </td>
    <td>
        <?= e($u['email']) ?>
    </td>
    <td><?= !empty($u['ktp_number']) ? e($u['ktp_number']) : '-' ?><?php if (!empty($u['ktp_photo'])): ?> <a href="ktp.php?id=<?= (int)$u['id'] ?>" target="_blank" title="Lihat foto KTP"><i class="fa-regular fa-id-card"></i></a><?php endif; ?></td>
    <td>
        <span class="pill <?= $u['role'] === 'admin' ? 'accent' : '' ?>"><?= e($u['role']) ?></span>
    </td>
    <td>
        <?= e($u['works']) ?> karya · <?= e($u['events']) ?> event
    </td>
    <td>
        <span class="status <?= $u['is_active'] ? 'published' : 'rejected' ?>"><?= $u['is_active'] ? 'aktif' : 'banned' ?></span>
        <?php if (!empty($u['chat_bans'])): ?>
            <span class="status rejected" style="font-size:10px;display:block;margin-top:4px;" title="Dibatasi di <?= (int)$u['chat_bans'] ?> chat komunitas"><i class="fa-solid fa-comment-slash"></i> Chat Banned</span>
        <?php endif; ?>
    </td>
    <td>
        <div class="action-row">
            <a href="?edit=<?= $u['id'] ?>" title="Edit" class="btn btn-outline btn-sm"><i class="fa-regular fa-pen-to-square"></i></a>
            <?php if ($u['role'] !== 'admin'): ?>
                <form method="post" style="display:inline;" onsubmit="return confirm('<?= $u['is_active'] ? 'Ban / nonaktifkan pengguna ini?' : 'Buka ban / aktifkan kembali pengguna ini?' ?>')">
                    <?= csrf_field() ?>
                    <input type="hidden" name="action" value="toggle_ban">
                    <input type="hidden" name="id" value="<?= $u['id'] ?>">
                    <?php if ($u['is_active']): ?>
                        <button class="btn btn-outline btn-sm" type="submit" title="Ban akun pengguna ini" style="color:#ef4444;border-color:#fca5a5;">
                            <i class="fa-solid fa-ban"></i> Ban
                        </button>
                    <?php else: ?>
                        <button class="btn btn-primary btn-sm" type="submit" title="Buka ban pengguna ini" style="background:#059669;border-color:#059669;font-weight:700;">
                            <i class="fa-solid fa-user-check"></i> Buka ban
                        </button>
                    <?php endif; ?>
                </form>
                <form method="post" style="display:inline;" onsubmit="return confirm('Hapus pengguna ini secara permanen?')">
                    <?= csrf_field() ?><input type="hidden" name="action" value="delete"><input type="hidden" name="id" value="<?= $u['id'] ?>">
                    <button class="btn btn-outline btn-sm" title="Hapus" style="color:#64748b;">
                        <i class="fa-solid fa-trash"></i>
                    </button>
                </form>
            <?php endif; ?>
        </div>
    </td>
</tr>
<?php
endforeach; ?>
</tbody>
</table>
</div>
</section>
<?php
$showForm = $editing || isset($_GET['new']) || $error; ?>
<div class="modal <?= $showForm ? 'open' : '' ?>" id="userModal">
    <div class="modal-card wide">
        <a class="modal-close" href="users.php">×</a><span class="eyebrow purple">USER FORM</span>
        <h2>
            <?= $editing ? 'Edit pengguna' : 'Tambah pengguna' ?>
        </h2>
        <form method="post" enctype="multipart/form-data">
            <?= csrf_field() ?><input type="hidden" name="action" value="save"><input type="hidden" name="id" value="<?= e($editing['id'] ?? 0) ?>">
            <div class="two-col">
                <label>
                    Nama lengkap<input name="name" autocomplete="name" required value="<?= e($editing['name'] ?? ($_POST['name'] ?? '')) ?>">
                </label>
                <label>
                    Username<input name="username" autocomplete="username" required value="<?= e($editing['username'] ?? ($_POST['username'] ?? '')) ?>">
                </label>
            </div>
            <div class="two-col">
                <label>
                    Email<input type="email" name="email" autocomplete="email" required value="<?= e($editing['email'] ?? ($_POST['email'] ?? '')) ?>">
                </label>
                <label>
                    Role
                    <select name="role">
                        <option value="user" <?= ($editing['role'] ?? ($_POST['role'] ?? 'user')) === 'user' ? 'selected' : '' ?>>
                            User
                        </option>
                        <option value="admin" <?= ($editing['role'] ?? ($_POST['role'] ?? '')) === 'admin' ? 'selected' : '' ?>>
                            Admin
                        </option>
                    </select>
                </label>
            </div>
            <div class="two-col">
                <label>Nomor KTP / NIK<input name="ktp_number" maxlength="16" inputmode="numeric" value="<?= e($editing['ktp_number'] ?? ($_POST['ktp_number'] ?? '')) ?>"></label>
                <label>Foto KTP <input type="file" name="ktp_photo" accept="image/jpeg,image/png,image/webp"></label>
            </div>
            <label>
                Password<input type="password" name="password" autocomplete="new-password" minlength="8" placeholder="<?= $editing ? 'Kosongkan jika tidak diubah' : 'Minimal 8 karakter' ?>">
            </label>
<?php
$activeValue = $editing['is_active'] ?? ($_POST['is_active'] ?? 1); ?>
<label class="check accept">
    <input type="checkbox" name="is_active" value="1" <?= $activeValue ? 'checked' : '' ?>> Akun aktif
</label>
<button class="btn btn-primary" type="submit">
    Simpan pengguna
</button>
</form>
</div>
</div>
<?php
include '../includes/footer.php'; ?>
