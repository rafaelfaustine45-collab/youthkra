<?php
require_once 'includes/functions.php';
$page_title = 'Verifikasi';
$id = $_SESSION['pending_user_id'] ?? 0;
$u = $id ? db_one('SELECT * FROM users WHERE id=?', [$id]) : null;
if (!$u) {
    redirect('register.php');
}

$error = '';
$info = '';
if ($_SERVER['REQUEST_METHOD'] === 'POST') {
    verify_csrf();
    $action = $_POST['action'] ?? 'verify';
    $rateKey = client_ip() . ':' . $u['id'];

    if ($action === 'resend') {
        $retryAfter = rate_limit_check('otp_resend', $rateKey, 3, 180);
        if ($retryAfter > 0) {
            $error = 'Tunggu ' . $retryAfter . ' detik sebelum mengirim ulang OTP.';
        } else {
            rate_limit_hit('otp_resend', $rateKey, 180);
            $newOtp = (string)random_int(100000, 999999);
            db_exec('UPDATE users SET otp_code=?, otp_expires_at=DATE_ADD(NOW(), INTERVAL 15 MINUTE) WHERE id=?', [$newOtp, $u['id']]);
            if (!send_app_mail($u['email'], 'Kode Verifikasi OTP Baru YOUTHKRA', "Kode OTP baru akun YOUTHKRA kamu adalah: {$newOtp}\nBerlaku selama 15 menit.")) {
                $_SESSION['dev_otp'] = $newOtp;
            } else {
                unset($_SESSION['dev_otp']);
            }
            $u['otp_code'] = $newOtp;
            $u['otp_expires_at'] = date('Y-m-d H:i:s', time() + 900);
            $info = 'Kode OTP baru telah dibuat (berlaku 15 menit).';
        }
    } else {
        $retryAfter = rate_limit_check('otp_verify', $rateKey, 5, 300);
        if ($retryAfter > 0) {
            $error = 'Terlalu banyak percobaan OTP. Coba lagi dalam ' . ceil($retryAfter / 60) . ' menit.';
        } else {
            $code = trim($_POST['otp'] ?? '');
            $isExpired = !empty($u['otp_expires_at']) && strtotime($u['otp_expires_at']) < time();
            if ($isExpired) {
                $error = 'Kode OTP sudah kedaluwarsa. Silakan kirim ulang kode OTP.';
            } elseif (!empty($u['otp_code']) && strlen($code) === 6 && hash_equals((string)$u['otp_code'], $code)) {
                rate_limit_clear('otp_verify', $rateKey);
                db_exec('UPDATE users SET is_verified=1, otp_code=NULL, otp_expires_at=NULL WHERE id=?', [$u['id']]);
                unset($_SESSION['pending_user_id'], $_SESSION['dev_otp']);
                session_regenerate_id(true);
                $_SESSION['user'] = normalize_user(db_one('SELECT * FROM users WHERE id=?', [$u['id']]));
                flash('success', 'Email berhasil diverifikasi. Selamat datang!');
                redirect('dashboard.php');
            } else {
                rate_limit_hit('otp_verify', $rateKey, 300);
                $error = 'Kode OTP salah.';
            }
        }
    }
}

include 'includes/header.php'; ?>
<div class="auth-page single">
    <div class="verify-card">
        <div class="verify-icon">
            
            <i class="fa-solid fa-shield-heart"></i>
        
        </div>
        

        <span class="eyebrow">SECURE YOUR ACCOUNT</span>
        
        <h1>
            Verifikasi <span>OTP.</span>
        </h1>
        <p>
            Masukkan kode 6 digit yang dikirim ke <b><?= e($u['email']) ?></b>.
        </p>
<?php
if ($error): ?>
<div class="alert error">
    <?= e($error) ?>
</div>
<?php
endif; ?>
<?php
if ($info): ?>
<div class="alert info">
    <?= e($info) ?>
</div>
<?php
endif; ?>
<form method="post">
    
            <?= csrf_field() ?>
            <input type="hidden" name="action" value="verify">
            <input
                class="otp-input"
                name="otp"
                maxlength="6"
                inputmode="numeric"
                autocomplete="one-time-code"
                placeholder="••••••"
            >
            
    <button class="btn btn-primary btn-block btn-lg">
        
                Verifikasi <i class="fa-solid fa-check"></i>
            
    </button>
</form>
<form method="post" style="margin-top:10px;">
    <?= csrf_field() ?>
    <input type="hidden" name="action" value="resend">
    <button class="btn btn-outline btn-block" type="submit">
        Kirim ulang kode OTP <i class="fa-solid fa-rotate-right"></i>
    </button>
</form>
<?php if (!defined('MAIL_ENABLED') || !MAIL_ENABLED): ?>
<div class="demo-box">
    <b>Mode lokal</b>
    <span>Kode OTP: <?= e($_SESSION['dev_otp'] ?? $u['otp_code']) ?></span>
</div>
<?php endif; ?>
</div>
</div>
<?php
include 'includes/footer.php'; ?>
