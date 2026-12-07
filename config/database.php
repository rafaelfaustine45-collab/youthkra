<?php

require_once __DIR__ . '/config.php';

$DB_HOST = getenv('DB_HOST') ?: '127.0.0.1';
$DB_NAME = getenv('DB_NAME') ?: 'youthkra';
$DB_USER = getenv('DB_USER') ?: 'root';
$DB_PASS = getenv('DB_PASS') !== false ? (string)getenv('DB_PASS') : '';

$localDbConfig = __DIR__ . '/database.local.php';
if (is_file($localDbConfig)) {
    $override = require $localDbConfig;
    if (is_array($override)) {
        $DB_HOST = $override['host'] ?? $DB_HOST;
        $DB_NAME = $override['name'] ?? $DB_NAME;
        $DB_USER = $override['user'] ?? $DB_USER;
        $DB_PASS = $override['pass'] ?? $DB_PASS;
    }
}

try {
    $pdo = new PDO(
        "mysql:host={$DB_HOST};dbname={$DB_NAME};charset=utf8mb4",
        $DB_USER,
        $DB_PASS,
        [
            PDO::ATTR_ERRMODE => PDO::ERRMODE_EXCEPTION,
            PDO::ATTR_DEFAULT_FETCH_MODE => PDO::FETCH_ASSOC,
            PDO::ATTR_EMULATE_PREPARES => false,
        ]
    );

} catch (PDOException $e) {
    http_response_code(500);
    $detail = (defined('APP_DEBUG') && APP_DEBUG) ? '<small>' . htmlspecialchars($e->getMessage(), ENT_QUOTES, 'UTF-8') . '</small>' : '';
    die('<div style="font-family:system-ui;padding:40px"><h2>Database belum terhubung</h2><p>Buat database <b>youthkra</b> lalu import <b>database/schema.sql</b>. Setelah itu cek config/database.php atau config/database.local.php.</p>' . $detail . '</div>');
}
