<?php
require_once 'includes/functions.php';
require_login();
$me = user();
$u = db_one('SELECT * FROM users WHERE id=?', [$me['id']]);
$ports = db_all('SELECT * FROM portfolios WHERE user_id=?', [$me['id']]);
$myWorks = db_all('SELECT * FROM works WHERE user_id=? ORDER BY created_at DESC', [$me['id']]);
$progress = get_user_progress_data((int)$me['id']);
$badgesData = sync_user_achievements((int)$me['id']);
$ach = $badgesData['unlocked'];
$allBadges = $badgesData['all'];
$error = '';
if ($_SERVER['REQUEST_METHOD'] === 'POST') {
    verify_csrf();
    $action = $_POST['action'] ?? '';
    if ($action === 'profile') {
        try {
            $name = trim($_POST['name'] ?? '');
            $phone = trim($_POST['phone'] ?? '');
            $bio = trim($_POST['bio'] ?? '');
            if ($name === '') throw new RuntimeException('Nama lengkap wajib diisi.');
            $profilePhoto = upload_image('profile_photo', 'profiles', 'profile_');
            $newPassword = $_POST['new_password'] ?? '';
            $oldPassword = $_POST['old_password'] ?? '';
            $params = [$name, $phone, $bio];
            $sql = 'UPDATE users SET name=?,phone=?,bio=?';
            if ($profilePhoto) { $sql .= ',avatar=?,photo=?'; $params[] = $profilePhoto; $params[] = $profilePhoto; }
            if ($newPassword !== '') {
                if (!password_verify($oldPassword, $u['password'])) throw new RuntimeException('Password lama salah.');
                if (strlen($newPassword) < 8) throw new RuntimeException('Password baru minimal 8 karakter.');
                if ($newPassword !== ($_POST['confirm_password'] ?? '')) throw new RuntimeException('Konfirmasi password berbeda.');
                $sql .= ',password=?'; $params[] = password_hash($newPassword, PASSWORD_DEFAULT);
            }
            $sql .= ' WHERE id=?'; $params[] = $me['id'];
            db_exec($sql, $params);
            $_SESSION['user'] = normalize_user(db_one('SELECT * FROM users WHERE id=?', [$me['id']]));
            flash('success', 'Profil berhasil diperbarui.');
        } catch (Throwable $e) { $error = $e->getMessage(); }
    } elseif ($action === 'portfolio') {
        db_exec('INSERT INTO portfolios(user_id,title,url,description) VALUES(?,?,?,?)', [$me['id'], trim($_POST['title']), trim($_POST['url']), trim($_POST['description'])]);
        flash('success', 'Portofolio ditambahkan.');
    }
    if ($error === '') redirect('profile.php');
    $u = db_one('SELECT * FROM users WHERE id=?', [$me['id']]);
}
$page_title = 'Profil';
include 'includes/header.php'; ?>
<div class="profile-hero panel">
    <div class="avatar-profile <?= !empty($u['avatar']) ? 'has-photo' : '' ?>">
        <?php if (!empty($u['avatar'])): ?><img src="<?= e(avatar_url($u['avatar'])) ?>" alt="Foto profil"><?php else: ?><?= e(initials($u['name'])) ?><?php endif; ?>
    </div>
    <div><span class="eyebrow">YOUR PROFILE</span><h1><?= e($u['name']) ?></h1><p>@<?= e($u['username']) ?> · <?= e($u['email']) ?></p><div class="profile-pills"><span class="pill <?= $u['role'] === 'admin' ? 'accent' : '' ?>"><?= e($u['role'] === 'admin' ? 'Admin' : 'Pemuda') ?></span><span class="pill success-pill">✓ Terverifikasi</span><?php if ($progress['is_eligible']): ?><a href="certificate.php" class="pill" style="background:#fef3c7;color:#b45309;font-weight:700;text-decoration:none;"><i class="fa-solid fa-graduation-cap"></i> E-Sertifikat Tersedia</a><?php endif; ?></div></div>
    <button class="btn btn-outline" onclick="document.getElementById('name').focus()"><i class="fa-regular fa-pen-to-square"></i> Edit profil</button>
</div>
<?php if ($error): ?><div class="alert error"><i class="fa-solid fa-circle-exclamation"></i><?= e($error) ?></div><?php endif; ?>
<div class="profile-grid">
<section class="panel">
<div class="panel-head"><div><span class="eyebrow">DATA DIRI</span><h2>Edit profil</h2></div></div>
<form method="post" class="form-grid" enctype="multipart/form-data">
<?= csrf_field() ?><input type="hidden" name="action" value="profile">
<label>Foto profil<input type="file" name="profile_photo" accept="image/jpeg,image/png,image/webp"></label>
<label>Nama lengkap<input id="name" name="name" value="<?= e($u['name']) ?>" required></label>
<label>Nomor telepon<input name="phone" value="<?= e($u['phone']) ?>" placeholder="08xxxxxxxxxx"></label>
<label class="full">Bio<textarea name="bio" rows="5" placeholder="Skill, minat, atau targetmu..."><?= e($u['bio']) ?></textarea></label>
<hr class="full">
<div class="full"><span class="eyebrow">GANTI PASSWORD (OPSIONAL)</span></div>
<label>Password lama<input type="password" name="old_password" placeholder="Wajib jika mengganti password"></label>
<label>Password baru<input type="password" name="new_password" minlength="8" placeholder="Kosongkan jika tidak diubah"></label>
<label>Konfirmasi password<input type="password" name="confirm_password" minlength="8" placeholder="Ulangi password baru"></label>
<button class="btn btn-primary">Simpan perubahan <i class="fa-solid fa-check"></i></button>
</form>
</section>
<section class="panel"><div class="panel-head"><div><span class="eyebrow">PENCAPAIAN</span><h2>Lencana & Badge</h2></div><a href="progress.php" style="font-size:12px;font-weight:700;">Semua Badge →</a></div><div class="badge-grid">
<?php foreach ($allBadges as $b): ?>
    <div class="badge-card <?= $b['is_unlocked'] ? 'unlocked' : 'locked' ?>" title="<?= e($b['description']) ?>">
        <div style="<?= $b['is_unlocked'] ? 'background:' . e($b['color']) . '20; color:' . e($b['color']) . ';' : 'background:rgba(148,163,184,0.12); color:#94a3b8;' ?>">
            <i class="fa-solid <?= $b['is_unlocked'] ? e($b['icon']) : 'fa-lock' ?>"></i>
        </div>
        <b><?= e($b['title']) ?></b>
        <small><?= e($b['description']) ?></small>
        <span class="badge-status-tag <?= $b['is_unlocked'] ? 'unlocked' : 'locked' ?>">
            <?php if ($b['is_unlocked']): ?>
                <i class="fa-solid fa-check"></i> Terbuka
            <?php else: ?>
                <i class="fa-solid fa-lock"></i> Terkunci
            <?php endif; ?>
        </span>
    </div>
<?php endforeach; ?>
</div></section></div>
<section class="panel" style="margin-top: 20px;">
    <div class="panel-head">
        <div>
            <span class="eyebrow">PORTOFOLIO</span>
            <h2>Karya yang kamu simpan</h2>
        </div>
        <button class="btn btn-primary btn-sm" onclick="openModal('portfolioModal')">+ Tambah</button>
    </div>
    <div class="portfolio-list">
        <?php foreach ($ports as $p): ?>
            <div class="portfolio-row">
                <span class="portfolio-mark"><i class="fa-solid fa-link"></i></span>
                <div><b><?= e($p['title']) ?></b><small><?= e($p['description']) ?></small></div>
                <a href="<?= e($p['url']) ?>" target="_blank">Buka ↗</a>
            </div>
        <?php endforeach; ?>
        <?php if (!$ports): ?>
            <p class="muted">Belum ada portofolio tersimpan.</p>
        <?php endif; ?>
    </div>
</section>

<section class="panel panel-karya-spaced" style="margin-top: 28px;">
    <div class="panel-head">
        <div>
            <span class="eyebrow">KARYA</span>
            <h2>Karya yang kamu buat (<?= count($myWorks) ?>)</h2>
        </div>
        <a href="works.php" class="btn btn-primary btn-sm">+ Upload Karya</a>
    </div>
    <div class="material-grid">
        <?php foreach ($myWorks as $w): ?>
            <article class="material-card">
                <div style="display:flex;justify-content:space-between;align-items:center;margin-bottom:6px;gap:6px;flex-wrap:wrap;">
                    <span class="pill"><?= e($w['category']) ?></span>
                    <?php if ($w['moderation_status'] === 'published'): ?>
                        <span class="status approved" style="font-size:10.5px;padding:2px 7px;"><i class="fa-solid fa-circle-check"></i> Published</span>
                    <?php elseif ($w['moderation_status'] === 'rejected'): ?>
                        <span class="status rejected" style="font-size:10.5px;padding:2px 7px;"><i class="fa-solid fa-circle-xmark"></i> Ditolak</span>
                    <?php else: ?>
                        <span class="status pending" style="background:#fef3c7;color:#b45309;font-weight:700;font-size:10.5px;padding:2px 7px;border:1px solid #fde68a;"><i class="fa-solid fa-clock"></i> Pending</span>
                    <?php endif; ?>
                </div>
                <h3><?= e($w['title']) ?></h3>
                <p><?= e(mb_strimwidth($w['description'], 0, 120, '…')) ?></p>
                <div class="material-foot">
                    <span>
                        <i class="fa-regular fa-eye"></i>
                        <?= e((string)$w['views']) ?>
                    </span>
                    <a href="work.php?id=<?= (int)$w['id'] ?>&ref=profile">Lihat →</a>
                </div>
            </article>
        <?php endforeach; ?>
        <?php if (!$myWorks): ?>
            <p class="muted" style="grid-column: 1 / -1; padding: 10px 0;">Belum ada karya yang diunggah. <a href="works.php">Upload karya barumu di sini →</a></p>
        <?php endif; ?>
    </div>
</section>
<div class="modal" id="portfolioModal"><div class="modal-card"><button class="modal-close" onclick="closeModal('portfolioModal')">×</button><span class="eyebrow">PORTFOLIO</span><h2>Tambah portofolio</h2><form method="post"><?= csrf_field() ?><input type="hidden" name="action" value="portfolio"><label>Judul<input name="title" required></label><label>URL<input name="url" type="url" placeholder="https://..."></label><label>Deskripsi<textarea name="description" rows="3"></textarea></label><button class="btn btn-primary btn-block">Simpan portfolio</button></form></div></div>
<?php include 'includes/footer.php'; ?>