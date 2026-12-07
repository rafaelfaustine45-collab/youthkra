<?php
require_once 'includes/functions.php';
if (is_logged_in()) {
    redirect('dashboard.php');
}
$page_title = 'Register';
$error = '';
if ($_SERVER['REQUEST_METHOD'] === 'POST') {
    verify_csrf();
    try {
        $name = trim($_POST['name'] ?? '');
        $username = trim($_POST['username'] ?? '');
        $email = trim($_POST['email'] ?? '');
        $pass = $_POST['password'] ?? '';
        $confirm = $_POST['confirm'] ?? '';
        $ktp_number = preg_replace('/\D+/', '', $_POST['ktp_number'] ?? '');

        if ($name === '' || $username === '' || !filter_var($email, FILTER_VALIDATE_EMAIL) || strlen($pass) < 8) {
            throw new RuntimeException('Lengkapi data dengan benar. Password minimal 8 karakter.');
        }
        if ($pass !== $confirm) {
            throw new RuntimeException('Konfirmasi password belum sama.');
        }
        if (strlen($ktp_number) !== 16) {
            throw new RuntimeException('Nomor KTP/NIK wajib 16 digit.');
        }
        if (db_one('SELECT id FROM users WHERE email=? OR username=?', [$email, $username])) {
            throw new RuntimeException('Email atau username sudah digunakan.');
        }
        if (db_one('SELECT id FROM users WHERE ktp_number=?', [$ktp_number])) {
            throw new RuntimeException('Nomor KTP/NIK tersebut sudah terdaftar.');
        }

        $ktpPhoto = upload_image('ktp_photo', 'private_ktp', 'ktp_');
        if (!$ktpPhoto) {
            throw new RuntimeException('Foto KTP wajib diunggah.');
        }

        $otp = (string)random_int(100000, 999999);
        db_exec(
            'INSERT INTO users(name,username,email,password,role,is_verified,otp_code,otp_expires_at,ktp_number,ktp_photo) VALUES(?,?,?,?,\'user\',0,?,DATE_ADD(NOW(), INTERVAL 15 MINUTE),?,?)',
            [$name, $username, $email, password_hash($pass, PASSWORD_DEFAULT), $otp, $ktp_number, $ktpPhoto]
        );
        $id = (int)$pdo->lastInsertId();
        $_SESSION['pending_user_id'] = $id;
        if (!send_app_mail($email, 'Kode Verifikasi OTP YOUTHKRA', "Kode OTP akun YOUTHKRA kamu adalah: {$otp}\nBerlaku selama 15 menit.")) {
            $_SESSION['dev_otp'] = $otp;
        }
        redirect('verify.php');
    } catch (Throwable $e) {
        $error = $e->getMessage();
    }
}
include 'includes/header.php'; ?>
<div class="auth-page">
    <div class="auth-side">
        <div class="auth-art reg-art">
            <div class="deck-header-badge">
                <span class="badge-pill-header">
                    <i class="fa-solid fa-sparkles"></i> TALENTA PEMUDA KARANGANYAR
                </span>
            </div>

            <div class="reg-deck-container">
                <!-- Layer Card 1 (Back Layer): Event Pass -->
                <div class="showcase-card card-event">
                    <div class="card-event-header">
                        <span class="badge-tag-event"><i class="fa-solid fa-calendar-star"></i> Event Terdekat</span>
                        <span class="badge-seats-live"><i class="fa-solid fa-fire"></i> 48/50 Kursi</span>
                    </div>
                    <h4>Bootcamp UI/UX & AI 2026</h4>
                    <p class="card-event-meta"><i class="fa-regular fa-clock"></i> 24 Okt • Karanganyar Creative Hub</p>
                </div>

                <!-- Layer Card 2 (Middle Layer): Creative Portfolio -->
                <div class="showcase-card card-portfolio">
                    <div class="card-portfolio-header">
                        <span class="badge-tag-work"><i class="fa-solid fa-palette"></i> Karya Unggulan</span>
                        <span class="card-likes"><i class="fa-solid fa-heart text-danger"></i> 342 Suka</span>
                    </div>
                    <h4>Aplikasi Wisata Lereng Lawu</h4>
                    <div class="card-work-author">
                        <div class="mini-avatar">DP</div>
                        <span>Dian Pratama • <i>Web Developer</i></span>
                    </div>
                </div>

                <!-- Layer Card 3 (Foreground / Primary): Official Youth Talent Pass -->
                <div class="showcase-card card-talent-pass">
                    <div class="pass-header">
                        <div class="pass-brand">
                            <span class="pass-mark"><img src="assets/icons/logo-mark.svg" alt="Youthkra" class="brand-mark-img" style="width:20px;height:20px;"></span>
                            <div>
                                <b>YOUTHKRA</b>
                                <small>TALENT PASS</small>
                            </div>
                        </div>
                        <span class="pass-status">
                            <span class="dot-pulse"></span> Member Aktif
                        </span>
                    </div>

                    <div class="pass-profile">
                        <div class="pass-avatar">
                            <i class="fa-solid fa-user-astronaut"></i>
                        </div>
                        <div class="pass-info">
                            <h3>Bagas Wicaksono</h3>
                            <p class="pass-role"><i class="fa-solid fa-briefcase"></i> UI/UX & Creative Tech</p>
                            <span class="pass-location"><i class="fa-solid fa-location-dot"></i> Karanganyar, Jawa Tengah</span>
                        </div>
                    </div>

                    <div class="pass-tags">
                        <span><i class="fa-solid fa-code"></i> Frontend</span>
                        <span><i class="fa-solid fa-pen-ruler"></i> UI/UX</span>
                        <span><i class="fa-solid fa-bolt"></i> +3 Skill</span>
                    </div>

                    <div class="pass-metrics">
                        <div class="metric-item">
                            <b>14</b>
                            <small>Karya</small>
                        </div>
                        <div class="metric-item">
                            <b>8</b>
                            <small>Event</small>
                        </div>
                        <div class="metric-item">
                            <b>3,240</b>
                            <small>XP Point</small>
                        </div>
                    </div>

                    <div class="pass-level-track">
                        <div class="level-header">
                            <span>Level 5 • Pro Creator</span>
                            <b>86%</b>
                        </div>
                        <div class="level-bar">
                            <span style="width: 86%"></span>
                        </div>
                    </div>

                    <div class="pass-footer">
                        <span class="pass-id">ID: YTH-KRA-2026</span>
                        <span class="pass-verified"><i class="fa-solid fa-circle-check"></i> Terverifikasi</span>
                    </div>
                </div>
            </div>

            <!-- Symmetrical bottom pills -->
            <div class="deck-bottom-row">
                <span class="deck-feature-pill"><i class="fa-solid fa-certificate"></i> Sertifikat Resmi</span>
                <span class="deck-feature-pill"><i class="fa-solid fa-users"></i> 1,200+ Pemuda Aktif</span>
            </div>

            <!-- Footer tagline under the deck -->
            <div class="reg-art-footer">
                <p>Kembangkan skill, temukan jejaring komunitas, dan bangun portofolio nyatamu bersama pemuda Karanganyar.</p>
            </div>
        </div>
    </div>
    <div class="auth-form-wrap">
        <div class="auth-form">
            <span class="eyebrow">JOIN THE MOVEMENT</span>
            <h1>
                Buat akun <span>YOUTHKRA.</span>
            </h1>
            <p class="muted">
                Lengkapi identitasmu untuk membuat akun pemuda.
            </p>
<?php if ($error): ?>
<div class="alert error">
    <i class="fa-solid fa-circle-exclamation"></i><?= e($error) ?>
</div>
<?php endif; ?>
<form method="post" enctype="multipart/form-data">
    <?= csrf_field() ?>
    <label>
        Nama lengkap<input name="name" autocomplete="name" value="<?= e($_POST['name'] ?? '') ?>" required placeholder="Nama kamu">
    </label>
    <div class="two-col">
        <label>
            Username<input name="username" autocomplete="username" value="<?= e($_POST['username'] ?? '') ?>" required placeholder="username">
        </label>
        <label>
            Email<input name="email" type="email" autocomplete="email" value="<?= e($_POST['email'] ?? '') ?>" required placeholder="nama@email.com">
        </label>
    </div>
    <div class="two-col">
        <label>
            Password<input name="password" type="password" autocomplete="new-password" required placeholder="Minimal 8 karakter">
        </label>
        <label>
            Konfirmasi<input name="confirm" type="password" autocomplete="new-password" required placeholder="Ulangi password">
        </label>
    </div>
    <label>
        Nomor KTP / NIK
        <input name="ktp_number" inputmode="numeric" maxlength="16" pattern="[0-9]{16}" value="<?= e($_POST['ktp_number'] ?? '') ?>" required placeholder="16 digit NIK">
        <small class="muted">NIK wajib 16 digit dan hanya digunakan untuk verifikasi akun.</small>
    </label>
    <label>
        Foto KTP
        <input name="ktp_photo" type="file" accept="image/jpeg,image/png,image/webp" required>
        <small class="muted">Format JPG, PNG, atau WEBP. Maksimal 5 MB. Foto KTP hanya dapat dilihat oleh admin.</small>
    </label>
    <label class="check accept">
        <input type="checkbox" required> Saya siap berkembang dan berbagi karya secara positif.
    </label>
    <button class="btn btn-primary btn-block btn-lg" type="submit">
        Buat Akun <i class="fa-solid fa-arrow-right"></i>
    </button>
</form>
<div class="auth-footer">
    Sudah punya akun? <a href="login.php">Masuk sekarang</a>
</div>
</div>
</div>
</div>
<?php include 'includes/footer.php'; ?>
