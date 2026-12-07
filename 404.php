<?php
http_response_code(404);
require_once 'includes/functions.php';
$page_title = 'Halaman Tidak Ditemukan';
include 'includes/header.php'; ?>
<div class="auth-page single">
    <div class="verify-card" style="text-align:center;">
        <div class="verify-icon">
            <i class="fa-solid fa-compass"></i>
        </div>
        <span class="eyebrow">ERROR 404</span>
        <h1>Halaman <span>tidak ditemukan.</span></h1>
        <p class="muted">Maaf, halaman yang kamu cari tidak tersedia atau sudah dipindahkan.</p>
        <a class="btn btn-primary btn-block btn-lg" href="<?= is_logged_in() ? (is_admin() ? 'admin/index.php' : 'dashboard.php') : 'index.php' ?>">
            Kembali ke Beranda <i class="fa-solid fa-house"></i>
        </a>
    </div>
</div>
<?php
include 'includes/footer.php'; ?>
