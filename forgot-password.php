<?php
require_once 'includes/functions.php';

$page_title = 'Lupa Password';
$message = '';

if ($_SERVER['REQUEST_METHOD'] === 'POST') {
    verify_csrf();
    $email = trim($_POST['email'] ?? '');
    $u = db_one('SELECT id, email FROM users WHERE email=?', [$email]);

    if ($u) {
        $_SESSION['reset_user_id'] = $u['id'];
        $resetCode = bin2hex(random_bytes(3));
        $_SESSION['reset_demo'] = $resetCode;

        if (send_app_mail($u['email'], 'Kode Reset Password YOUTHKRA', "Kode reset password kamu adalah: {$resetCode}")) {
            $message = 'Instruksi dan kode reset password telah dikirim ke email kamu.';
        } else {
            $message = 'Mode lokal: kode reset demo adalah ' . $resetCode;
        }
    } else {
        $message = 'Jika email terdaftar, instruksi reset akan tersedia.';
    }
}

include 'includes/header.php'; ?>
<div class="auth-page single">
    <div class="verify-card">
        <div class="verify-icon">
            <i class="fa-solid fa-key"></i>
        </div>
        <span class="eyebrow">ACCOUNT RECOVERY</span>
        <h1>
            Lupa <span>password?</span>
        </h1>
        <p>
            Masukkan email akunmu untuk membuat password baru.
        </p>
<?php
if ($message): ?>
<div class="alert info">
    <?= e($message) ?>
    <?php if (!empty($_SESSION['reset_user_id'])): ?>
        <div style="margin-top:8px;"><a href="reset-password.php">Lanjut ke halaman Reset Password →</a></div>
    <?php endif; ?>
</div>
<?php
endif; ?>
<form method="post">
    <?= csrf_field() ?><input class="input-lg" type="email" name="email" autocomplete="email" required placeholder="nama@email.com">
    <button class="btn btn-primary btn-block btn-lg">
        Kirim instruksi <i class="fa-solid fa-paper-plane"></i>
    </button>
</form>
<a class="back-link" href="login.php">← Kembali ke login</a>
</div>
</div>
<?php
include 'includes/footer.php'; ?>
