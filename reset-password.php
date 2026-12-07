<?php
require_once 'includes/functions.php';

$page_title = 'Reset Password';
$uid = (int)($_SESSION['reset_user_id'] ?? 0);
if (!$uid) {
    redirect('forgot-password.php');
}

$msg = '';
if ($_SERVER['REQUEST_METHOD'] === 'POST') {
    verify_csrf();
    $rateKey = client_ip() . ':' . $uid;
    $retryAfter = rate_limit_check('reset_password', $rateKey, 5, 300);

    if ($retryAfter > 0) {
        $msg = 'Terlalu banyak percobaan reset. Coba lagi dalam ' . ceil($retryAfter / 60) . ' menit.';
    } else {
        $code = trim($_POST['code'] ?? '');
        $new = $_POST['password'] ?? '';
        $confirm = $_POST['confirm'] ?? '';
        $expected = (string)($_SESSION['reset_demo'] ?? '');

        if (empty($expected) || $code === '' || !hash_equals($expected, $code)) {
            rate_limit_hit('reset_password', $rateKey, 300);
            $msg = 'Kode reset salah.';
        } elseif (strlen($new) < 8) {
            $msg = 'Password minimal 8 karakter.';
        } elseif ($new !== $confirm) {
            $msg = 'Konfirmasi password berbeda.';
        } else {
            rate_limit_clear('reset_password', $rateKey);
            db_exec('UPDATE users SET password=? WHERE id=?', [password_hash($new, PASSWORD_DEFAULT), $uid]);
            unset($_SESSION['reset_user_id'], $_SESSION['reset_demo']);
            flash('success', 'Password baru berhasil disimpan.');
            redirect('login.php');
        }
    }
}

include 'includes/header.php'; ?>
<div class="auth-page single">
    <div class="verify-card">
        <div class="verify-icon">
            <i class="fa-solid fa-lock"></i>
        </div>
        <span class="eyebrow">RESET ACCOUNT</span>
        <h1>
            Buat password <span>baru.</span>
        </h1>
        <p>
            Masukkan kode reset demo dan password barumu.
        </p>
<?php
if ($msg): ?>
<div class="alert error">
    <?= e($msg) ?>
</div>
<?php
endif; ?>
<form method="post">
    <?= csrf_field() ?><input class="input-lg" name="code" autocomplete="one-time-code" placeholder="Kode reset"><input class="input-lg" name="password" type="password" autocomplete="new-password"
    placeholder="Password baru"><input class="input-lg" name="confirm" type="password" autocomplete="new-password" placeholder="Konfirmasi password">
    <button class="btn btn-primary btn-block btn-lg">
        Simpan password <i class="fa-solid fa-check"></i>
    </button>
</form>
</div>
</div>
<?php
include 'includes/footer.php'; ?>
