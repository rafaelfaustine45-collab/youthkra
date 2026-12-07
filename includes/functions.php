<?php
/**
 * YOUTHKRA Core Application Bootstrap
 * ------------------------------------------------------------------
 * Memuat seluruh modul arsitektur inti dan modul fitur Youthkra.
 * File ini bertindak sebagai master entrypoint / facade sehingga semua
 * file yang memanggil includes/functions.php tetap berjalan 100% normal.
 */

// 1. Modul Inti (Database, Utilitas, Autentikasi & CSRF)
require_once __DIR__ . '/core/db.php';
require_once __DIR__ . '/core/helpers.php';
require_once __DIR__ . '/core/auth.php';

// 2. Modul Fitur & Domain
require_once __DIR__ . '/modules/community.php';
require_once __DIR__ . '/modules/works.php';
require_once __DIR__ . '/modules/help.php';
require_once __DIR__ . '/modules/events.php';
require_once __DIR__ . '/modules/learning.php';

