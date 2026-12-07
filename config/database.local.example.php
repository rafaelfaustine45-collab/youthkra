<?php
/**
 * Salin file ini menjadi config/database.local.php untuk override kredensial DB lokal/produksi.
 * File database.local.php otomatis diabaikan oleh Git (.gitignore).
 */
return [
    'host' => '127.0.0.1',
    'name' => 'youthkra',
    'user' => 'root',
    'pass' => '',
];
