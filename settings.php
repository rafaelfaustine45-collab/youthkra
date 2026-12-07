<?php
require_once 'includes/functions.php';
require_login();
$me = user();
$msg = '';
if ($_SERVER['REQUEST_METHOD'] === 'POST') {
    verify_csrf();
$old = $_POST['old'] ?? '';
$new = $_POST['new'] ?? '';
$confirm = $_POST['confirm'] ?? '';
$u = db_one('SELECT * FROM users WHERE id=?', [$me['id']]);
if (!password_verify($old, $u['password'])) {
        $msg = 'Password lama salah.';
} elseif (strlen($new) < 8) {
        $msg = 'Password baru minimal 8 karakter.';
} elseif ($new !== $confirm) {
        $msg = 'Konfirmasi password berbeda.';
} else {
        db_exec('UPDATE users SET password=? WHERE id=?', [password_hash($new, PASSWORD_DEFAULT),$me['id']]);
$msg = 'Password berhasil diubah.';
}
}$page_title = 'Pengaturan';
include 'includes/header.php'; ?>
<div class="page-head">
    <div>
        <span class="eyebrow">ACCOUNT CONTROL</span>
        <h1>
            Pengaturan <span>akun.</span>
        </h1>
        <p class="muted">
            Kelola keamanan dan preferensi akunmu.
        </p>
    </div>
</div>
<div class="settings-grid">
    <section class="panel">
        <div class="panel-head">
            <div>
                <span class="eyebrow">KEAMANAN AKUN</span>
                <h2>
                    Ubah password
                </h2>
            </div>
            <i class="fa-solid fa-shield-halved panel-symbol"></i>
        </div>
<?php
if ($msg): ?>
<div class="alert info">
    <?= e($msg) ?>
</div>
<?php
endif; ?>
<form method="post" class="form-grid">
    <?= csrf_field() ?>
    <label class="full">
        Password lama<input type="password" name="old" required>
    </label>
    <label>
        Password baru<input type="password" name="new" required>
    </label>
    <label>
        Konfirmasi<input type="password" name="confirm" required>
    </label>
    <button class="btn btn-primary">
        Simpan password <i class="fa-solid fa-key"></i>
    </button>
</form>
</section>
<section class="panel">
    <div class="panel-head">
        <div>
            <span class="eyebrow">NOTIFIKASI</span>
            <h2>
                Preferensi
            </h2>
        </div>
    </div>
    <div class="toggle-row">
        <div>
            <b>Event & challenge</b><small>Terima pengingat peluang baru.</small>
        </div>
        <label class="switch">
            <input type="checkbox" checked><span></span>
        </label>
    </div>
    <div class="toggle-row">
        <div>
            <b>Aktivitas karya</b><small>Info like dan komentar.</small>
        </div>
        <label class="switch">
            <input type="checkbox" checked><span></span>
        </label>
    </div>
    <div class="toggle-row">
        <div>
            <b>Komunitas</b><small>Update komunitas yang diikuti.</small>
        </div>
        <label class="switch">
            <input type="checkbox"><span></span>
        </label>
    </div>
</section>

<section class="panel" style="grid-column: 1 / -1;">
    <div class="panel-head">
        <div>
            <span class="eyebrow purple">BANTUAN & PENGADUAN</span>
            <h2>Pusat Bantuan Admin</h2>
        </div>
        <i class="fa-solid fa-headset panel-symbol"></i>
    </div>
    <p class="muted">
        Mengalami kendala akun, verifikasi, barcode e-sertifikat, atau ingin mengajukan keluhan resmi ke admin? Kamu dapat mengirim tiket bantuan dan memantau status penyelesaiannya secara langsung.
    </p>
    <a class="btn btn-primary" href="help.php">
        <i class="fa-solid fa-headset"></i> Kunjungi Pusat Bantuan
    </a>
</section>
</div>
<?php
include 'includes/footer.php'; ?>
