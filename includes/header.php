<?php
require_once __DIR__ . '/functions.php';
$me = user();
$flashes = pull_flashes();
$basePrefix = (basename(dirname($_SERVER['SCRIPT_FILENAME'])) === 'admin') ? '..' : '.'; ?>
<!doctype html>
<html lang="id">
    <head>
        <meta charset="utf-8">
        <meta name="viewport" content="width=device-width, initial-scale=1">
        <meta name="color-scheme" content="light dark">
        <title>
            <?= e($page_title ?? APP_NAME) ?> · <?= APP_NAME ?>
        </title>
        <link rel="preconnect" href="https://fonts.googleapis.com">
        <link rel="preconnect" href="https://fonts.gstatic.com" crossorigin>
        <link
            href="https://fonts.googleapis.com/css2?family=DM+Sans:wght@400;500;600;700&family=Outfit:wght@400;500;600;700;800&family=Plus+Jakarta+Sans:wght@400;500;600;700;800&family=Space+Grotesk:wght@500;600;700&display=swap"
            rel="stylesheet">
        <link rel="icon" type="image/svg+xml" href="<?= $basePrefix ?>/assets/icons/logo-icon.svg">
        <link rel="manifest" href="<?= $basePrefix ?>/manifest.json">
        <meta name="theme-color" content="#2563eb">
        <link rel="stylesheet" href="https://cdnjs.cloudflare.com/ajax/libs/font-awesome/6.5.2/css/all.min.css">
        <link rel="stylesheet" href="<?= $basePrefix ?>/assets/css/bootstrap.min.css">
        <link rel="stylesheet" href="<?= $basePrefix ?>/assets/css/style.css">
        <link rel="stylesheet" href="<?= $basePrefix ?>/assets/css/bootstrap-theme.css">
        <script>
  (function () {
    const savedTheme = localStorage.getItem('yk-theme');
    const prefersDark = window.matchMedia &&
            window.matchMedia('(prefers-color-scheme: dark)').matches;
    const initialTheme = savedTheme || (prefersDark ? 'dark' : 'light');
    document.documentElement.dataset.theme = initialTheme;
    document.documentElement.style.colorScheme = initialTheme;

    // Sinkronisasi dinamis jika pengguna mengubah tema di pengaturan HP
    if (window.matchMedia) {
      window.matchMedia('(prefers-color-scheme: dark)').addEventListener('change', function(e) {
        if (!localStorage.getItem('yk-theme')) {
          const t = e.matches ? 'dark' : 'light';
          document.documentElement.dataset.theme = t;
          document.documentElement.style.colorScheme = t;
          if (window.setTheme) window.setTheme(t);
        }
      });
    }
  }());
  window.YK={base:'<?= e(BASE_URL) ?>',root:'<?= e($basePrefix) ?>'};
        </script>
    </head>
    <body>
        <div class="ambient ambient-a">
        </div>
        <div class="ambient ambient-b">
        </div>
<?php
foreach ($flashes as $f): ?>
<div class="toast toast-<?= e($f['type']) ?>">
    <i class="fa-solid <?= $f['type'] === 'success' ? 'fa-circle-check' : ($f['type'] === 'error' ? 'fa-circle-exclamation' : 'fa-circle-info') ?>"></i><?= e($f['message']) ?>
</div>
<?php
endforeach; ?>
<?php
if ($me):
    $unreadCount = db_one('SELECT COUNT(*) c FROM notifications WHERE user_id=? AND is_read=0', [$me['id']])['c'];
    $meAvatar = user_avatar_path($me);
?>
<header class="topbar">
    
  <a class="brand" href="<?= is_admin() ? $basePrefix . '/admin/index.php' : $basePrefix . '/dashboard.php' ?>"><span class="brand-mark"><img src="<?= $basePrefix ?>/assets/icons/logo-mark.svg" alt="Youthkra" class="brand-mark-img"></span><span><b>YOUTHKRA</b><small>Young. Driven.
    Connected.</small></span></a>
  
    <div class="top-actions">
        <button class="icon-btn theme-toggle" type="button" data-theme-toggle aria-label="Aktifkan mode gelap" title="Mode gelap">
            <i class="fa-solid fa-moon"></i>
        </button>
        
    <a class="icon-btn" href="<?= $basePrefix ?>/notifications.php" aria-label="Notifikasi"><i class="fa-regular fa-bell"></i><?php if ($unreadCount > 0): ?><span class="notif-dot"></span><?php endif; ?></a>
        <a class="icon-btn" href="<?= is_admin() ? $basePrefix . '/admin/help_requests.php' : $basePrefix . '/help.php' ?>" title="Pusat Bantuan" aria-label="Pusat Bantuan"><i class="fa-solid fa-headset"></i></a>
        
        <a class="profile-mini" href="<?= $basePrefix ?>/profile.php" title="Lihat Profil Saya" style="text-decoration:none;color:inherit;">
            <?php if (!empty($meAvatar)): ?><span class="avatar has-photo"><img src="<?= e(avatar_url($meAvatar)) ?>" alt="Foto profil"></span><?php else: ?><span class="avatar"><?= e(initials($me['name'])) ?></span><?php endif; ?>
            <div>
                <b><?= e($me['name']) ?></b><small><?= e(ucfirst($me['role'])) ?></small>
            </div>
        </a>
        
    <form method="post" action="<?= $basePrefix ?>/logout.php" style="display:inline;margin:0;" data-yk-confirm="Apakah kamu yakin ingin keluar dari akunmu? Kamu perlu masuk kembali untuk mengakses akun." data-yk-title="Konfirmasi Keluar" data-yk-type="logout" data-yk-ok="Ya, Keluar">
        <?= csrf_field() ?>
        <button type="submit" class="icon-btn" title="Keluar" aria-label="Keluar"><i class="fa-solid fa-arrow-right-from-bracket"></i></button>
    </form>
  
    </div>
</header>
<div class="shell">
<?php
include __DIR__.'/sidebar.php'; ?>
<main class="main-content">
<?php
else: ?>
<header class="public-nav">
    <a class="brand" href="<?= $basePrefix ?>/index.php"><span class="brand-mark"><img src="<?= $basePrefix ?>/assets/icons/logo-mark.svg" alt="Youthkra" class="brand-mark-img"></span><span><b>YOUTHKRA</b><small><?= APP_TAGLINE ?></small></span></a>
    <nav class="public-menu" aria-label="Navigasi utama">
        <a class="nav-link" href="index.php#fitur">Fitur</a><a class="nav-link" href="index.php#event">Event</a><a class="nav-link"
        href="index.php#komunitas">Komunitas</a>
        <button class="nav-placeholder" type="button" data-placeholder-menu aria-label="Menu lainnya segera hadir">
            <i class="fa-solid fa-ellipsis"></i><span>Menu lainnya</span>
        </button>
        <button class="icon-btn theme-toggle" type="button" data-theme-toggle aria-label="Aktifkan mode gelap" title="Mode gelap">
            <i class="fa-solid fa-moon"></i>
        </button>
        <a class="btn btn-sm" href="<?= $basePrefix ?>/login.php">Masuk</a>
    </nav>
</header>
<main class="public-main">
<?php
endif; ?>
