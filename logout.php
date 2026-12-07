<?php

require_once 'includes/functions.php';

if ($_SERVER['REQUEST_METHOD'] !== 'POST') {
    redirect(is_logged_in() ? (is_admin() ? 'admin/index.php' : 'dashboard.php') : 'index.php');
}

verify_csrf();

$userId = (int)($_SESSION['user']['id'] ?? 0);
if ($userId > 0) {
    db_exec('UPDATE users SET remember_token_hash=NULL, remember_token_expires=NULL WHERE id=?', [$userId]);
}

clear_remember_cookie();
session_unset();
session_destroy();

header('Location: index.php');
exit;
