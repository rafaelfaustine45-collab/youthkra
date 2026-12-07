<?php
$basePrefix = $basePrefix ?? ((basename(dirname($_SERVER['SCRIPT_FILENAME'])) === 'admin') ? '..' : '.');
$me = $me ?? user();
?>
<aside class="sidebar">
<?php if (is_admin()) { ?>
    <div class="side-label">ADMIN</div>
    <a class="side-link <?= active('index.php') && basename(dirname($_SERVER['PHP_SELF'])) === 'admin' ? 'active' : '' ?>" href="<?= $basePrefix ?>/admin/index.php"><i class="fa-solid fa-chart-pie"></i><span>Dashboard Admin</span></a>
    <a class="side-link <?= basename($_SERVER['PHP_SELF']) === 'users.php' ? 'active' : '' ?>" href="<?= $basePrefix ?>/admin/users.php"><i class="fa-solid fa-users"></i><span>Pengguna</span></a>
    <a class="side-link <?= basename($_SERVER['PHP_SELF']) === 'events.php' ? 'active' : '' ?>" href="<?= $basePrefix ?>/admin/events.php"><i class="fa-solid fa-calendar-days"></i><span>Event</span></a>
    <a class="side-link <?= basename($_SERVER['PHP_SELF']) === 'communities.php' || basename($_SERVER['PHP_SELF']) === 'community_chat.php' ? 'active' : '' ?>" href="<?= $basePrefix ?>/admin/communities.php"><i class="fa-solid fa-people-group"></i><span>Komunitas</span></a>
    <?php $pendingCommCount = admin_pending_community_count(); ?>
    <a class="side-link <?= basename($_SERVER['PHP_SELF']) === 'community_requests.php' ? 'active' : '' ?>" href="<?= $basePrefix ?>/admin/community_requests.php"><i class="fa-solid fa-clipboard-check"></i><span>Persetujuan Komunitas</span><?= $pendingCommCount > 0 ? '<span class="pill purple" style="font-size:10px;padding:2px 7px;margin-left:auto;">' . $pendingCommCount . '</span>' : '' ?></a>
    <a class="side-link <?= basename($_SERVER['PHP_SELF']) === 'materials.php' ? 'active' : '' ?>" href="<?= $basePrefix ?>/admin/materials.php"><i class="fa-solid fa-book-open"></i><span>Materi / Skill</span></a>
    <a class="side-link <?= basename($_SERVER['PHP_SELF']) === 'quizzes.php' ? 'active' : '' ?>" href="<?= $basePrefix ?>/admin/quizzes.php"><i class="fa-solid fa-circle-question"></i><span>Quiz & Soal</span></a>
    <a class="side-link <?= basename($_SERVER['PHP_SELF']) === 'final_projects.php' ? 'active' : '' ?>" href="<?= $basePrefix ?>/admin/final_projects.php"><i class="fa-solid fa-graduation-cap"></i><span>Tugas Akhir</span></a>
    <a class="side-link <?= basename($_SERVER['PHP_SELF']) === 'challenges.php' ? 'active' : '' ?>" href="<?= $basePrefix ?>/admin/challenges.php"><i class="fa-solid fa-bolt"></i><span>Challenge</span></a>
    <a class="side-link <?= basename($_SERVER['PHP_SELF']) === 'opportunities.php' ? 'active' : '' ?>" href="<?= $basePrefix ?>/admin/opportunities.php"><i class="fa-solid fa-briefcase"></i><span>Info Peluang</span></a>
    <?php $pendingWorksCount = admin_pending_works_count(); ?>
    <a class="side-link <?= basename($_SERVER['PHP_SELF']) === 'works.php' ? 'active' : '' ?>" href="<?= $basePrefix ?>/admin/works.php"><i class="fa-solid fa-wand-magic-sparkles"></i><span>Moderasi Karya</span><?= $pendingWorksCount > 0 ? '<span class="pill purple" style="font-size:10px;padding:2px 7px;margin-left:auto;">' . $pendingWorksCount . '</span>' : '' ?></a>
    <?php $pendingHelpCount = admin_pending_help_count(); ?>
    <a class="side-link <?= basename($_SERVER['PHP_SELF']) === 'help_requests.php' ? 'active' : '' ?>" href="<?= $basePrefix ?>/admin/help_requests.php"><i class="fa-solid fa-headset"></i><span>Pusat Bantuan</span><?= $pendingHelpCount > 0 ? '<span class="pill red" style="font-size:10px;padding:2px 7px;margin-left:auto;">' . $pendingHelpCount . '</span>' : '' ?></a>
    <div class="side-label">AKUN</div>
    <a class="side-link <?= basename($_SERVER['PHP_SELF']) === 'profile.php' ? 'active' : '' ?>" href="<?= $basePrefix ?>/profile.php"><i class="fa-regular fa-user"></i><span>Profil</span></a>
    <button class="side-link theme-toggle-side" type="button" data-theme-toggle style="width:100%;text-align:left;background:transparent;border:none;cursor:pointer;font:inherit;">
        <i class="fa-solid fa-moon"></i><span class="theme-text">Mode Tampilan</span>
    </button>
    <form method="post" action="<?= $basePrefix ?>/logout.php" style="margin:0;" data-yk-confirm="Apakah kamu yakin ingin keluar dari akunmu? Kamu perlu masuk kembali untuk mengakses akun." data-yk-title="Konfirmasi Keluar" data-yk-type="logout" data-yk-ok="Ya, Keluar">
        <?= csrf_field() ?>
        <button type="submit" class="side-link" style="width:100%;text-align:left;background:transparent;border:none;cursor:pointer;font:inherit;"><i class="fa-solid fa-arrow-right-from-bracket"></i><span>Keluar</span></button>
    </form>
<?php }else{ ?>
    <div class="side-label">MENU UTAMA</div>
    <a class="side-link <?= active('dashboard.php') ?>" href="<?= $basePrefix ?>/dashboard.php"><i class="fa-solid fa-house"></i><span>Beranda</span></a>
    <a class="side-link <?= active('progress.php') ?>" href="<?= $basePrefix ?>/progress.php"><i class="fa-solid fa-chart-line"></i><span>Perkembangan Saya</span></a>
    <a class="side-link <?= active('leaderboard.php') ?>" href="<?= $basePrefix ?>/leaderboard.php"><i class="fa-solid fa-trophy"></i><span>Leaderboard</span></a>
    <a class="side-link <?= active('opportunities.php') ?>" href="<?= $basePrefix ?>/opportunities.php"><i class="fa-solid fa-briefcase"></i><span>Info Peluang</span></a>
    <a class="side-link <?= active('certificate.php') ?>" href="<?= $basePrefix ?>/certificate.php"><i class="fa-solid fa-graduation-cap"></i><span>E-Sertifikat</span></a>
    <a class="side-link <?= active('works.php') ?>" href="<?= $basePrefix ?>/works.php"><i class="fa-solid fa-wand-magic-sparkles"></i><span>Karya Pemuda</span></a>
    <a class="side-link <?= active('stories.php') ?>" href="<?= $basePrefix ?>/stories.php"><i class="fa-solid fa-book-open"></i><span>Cerita Pemuda</span></a>
    <a class="side-link <?= active('explore.php') ?>" href="<?= $basePrefix ?>/explore.php"><i class="fa-solid fa-compass"></i><span>Eksplorasi</span></a>
    <a class="side-link <?= active('events.php') ?>" href="<?= $basePrefix ?>/events.php"><i class="fa-solid fa-calendar-days"></i><span>Event</span></a>
    <a class="side-link <?= active('communities.php') ?>" href="<?= $basePrefix ?>/communities.php"><i class="fa-solid fa-people-group"></i><span>Komunitas</span></a>
    <a class="side-link <?= active('people.php') ?>" href="<?= $basePrefix ?>/people.php"><i class="fa-solid fa-user-group"></i><span>Cari Pemuda</span></a>
    <div class="side-label">AKUN & BANTUAN</div>
    <a class="side-link <?= active('profile.php') ?>" href="<?= $basePrefix ?>/profile.php"><i class="fa-regular fa-user"></i><span>Profil</span></a>
    <a class="side-link <?= active('notifications.php') ?>" href="<?= $basePrefix ?>/notifications.php"><i class="fa-regular fa-bell"></i><span>Notifikasi</span></a>
    <?php $myActiveHelpCount = user_active_help_count((int)($me['id'] ?? 0)); ?>
    <a class="side-link <?= active('help.php') ?>" href="<?= $basePrefix ?>/help.php"><i class="fa-solid fa-headset"></i><span>Pusat Bantuan</span><?= $myActiveHelpCount > 0 ? '<span class="pill purple" style="font-size:10px;padding:2px 7px;margin-left:auto;">' . $myActiveHelpCount . '</span>' : '' ?></a>
    <a class="side-link <?= active('settings.php') ?>" href="<?= $basePrefix ?>/settings.php"><i class="fa-solid fa-sliders"></i><span>Pengaturan</span></a>
    <button class="side-link theme-toggle-side" type="button" data-theme-toggle style="width:100%;text-align:left;background:transparent;border:none;cursor:pointer;font:inherit;">
        <i class="fa-solid fa-moon"></i><span class="theme-text">Mode Tampilan</span>
    </button>
    <form method="post" action="<?= $basePrefix ?>/logout.php" style="margin:0;" data-yk-confirm="Apakah kamu yakin ingin keluar dari akunmu? Kamu perlu masuk kembali untuk mengakses akun." data-yk-title="Konfirmasi Keluar" data-yk-type="logout" data-yk-ok="Ya, Keluar">
        <?= csrf_field() ?>
        <button type="submit" class="side-link" style="width:100%;text-align:left;background:transparent;border:none;cursor:pointer;font:inherit;"><i class="fa-solid fa-arrow-right-from-bracket"></i><span>Keluar</span></button>
    </form>
<?php } ?>
</aside>
