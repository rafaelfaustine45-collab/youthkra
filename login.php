<?php
require_once 'includes/functions.php';

if (is_logged_in()) {
    redirect('dashboard.php');
}

$page_title = 'Masuk';
$error = '';

if ($_SERVER['REQUEST_METHOD'] === 'POST') {
    verify_csrf();
    $login = trim($_POST['login'] ?? '');
    $pass = $_POST['password'] ?? '';
    $remember = isset($_POST['remember']);
    $rateKey = client_ip() . ':' . strtolower($login);
    $retryAfter = rate_limit_check('login', $rateKey, 5, 300);

    if ($retryAfter > 0) {
        $error = 'Terlalu banyak percobaan login. Coba lagi dalam ' . ceil($retryAfter / 60) . ' menit.';
    } else {
        $u = db_one('SELECT * FROM users WHERE email=? OR username=? LIMIT 1', [$login, $login]);
        if ($u && $u['is_active'] && password_verify($pass, $u['password'])) {
            rate_limit_clear('login', $rateKey);
            if (!$u['is_verified']) {
                $_SESSION['pending_user_id'] = $u['id'];
                redirect('verify.php');
            }
            session_regenerate_id(true);
            $_SESSION['user'] = normalize_user($u);
            if ($remember) {
                remember_user($u);
            } else {
                clear_remember_cookie();
            }
            flash('success', 'Selamat datang kembali, ' . $u['name'] . '!');
            redirect($u['role'] === 'admin' ? 'admin/index.php' : 'dashboard.php');
        }
        rate_limit_hit('login', $rateKey, 300);
        $error = 'Username/email atau password tidak cocok.';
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
    <div class="auth-form auth-form-login" data-login-card>
            <div class="auth-brand">
                <div class="brand-mark"><img src="assets/icons/logo-mark.svg" alt="Youthkra" class="brand-mark-img"></div>
                <div>
                    <strong>YOUTHKRA</strong>
                    <small>Learning Community</small>
                </div>
            </div>
            <span class="eyebrow">WELCOME BACK</span>
            <h1>
                Masuk ke <span>YOUTHKRA.</span>
            </h1>
            <p class="muted">
                Lanjutkan perjalanan pengembangan potensimu.
            </p>
<?php
if ($error): ?>
<div class="alert error">
    <i class="fa-solid fa-circle-exclamation"></i><?= e($error) ?>
</div>
<?php
endif; ?>
<form method="post" autocomplete="off">
    <?= csrf_field() ?>
    <label>
        Username atau Email<input name="login" value="" required autocomplete="off" autocapitalize="none" spellcheck="false" placeholder="raka atau nama@email.com">
    </label>
    <label>
        Password
        <div class="password-wrap">
            <input id="password" type="password" name="password" value="" required autocomplete="off" placeholder="••••••••">
            <button type="button" onclick="togglePass('password')">
                <i class="fa-regular fa-eye"></i>
            </button>
        </div>
    </label>
    <div class="form-row">
        <label class="check">
            <input type="checkbox" name="remember" value="1"> Ingat saya
        </label>
        <a href="forgot-password.php">Lupa password?</a>
    </div>
    <button class="btn btn-primary btn-block btn-lg" type="submit">
        Masuk <i class="fa-solid fa-arrow-right"></i>
    </button>
</form>
<div class="auth-footer">
    Belum punya akun? <a href="register.php">Buat akun</a>
</div>
</div>
</div>
<?php
include 'includes/footer.php'; ?>
