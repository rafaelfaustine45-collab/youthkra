<?php
/**
 * YOUTHKRA CLI Smoke Test
 * Jalankan: php tests/smoke_test.php
 */
if (PHP_SAPI !== 'cli') {
    http_response_code(403);
    exit('CLI only.');
}

$root = dirname(__DIR__);
$failures = 0;
$checks = 0;

function assert_true(bool $cond, string $label): void
{
    global $failures, $checks;
    $checks++;
    if (!$cond) {
        $failures++;
        fwrite(STDERR, "[FAIL] {$label}\n");
    }
}

// 1. Cek sintaks seluruh file PHP
$it = new RecursiveIteratorIterator(new RecursiveDirectoryIterator($root));
$phpFiles = [];
foreach ($it as $file) {
    if ($file->isFile() && strtolower($file->getExtension()) === 'php') {
        $path = $file->getPathname();
        if (str_contains($path, DIRECTORY_SEPARATOR . 'vendor' . DIRECTORY_SEPARATOR)) {
            continue;
        }
        $phpFiles[] = $path;
    }
}
foreach ($phpFiles as $file) {
    $cmd = 'php -l ' . escapeshellarg($file) . ' 2>&1';
    exec($cmd, $out, $code);
    assert_true($code === 0, 'PHP syntax: ' . str_replace($root . DIRECTORY_SEPARATOR, '', $file));
}

// 2. Cek proteksi .htaccess direktori sensitif
foreach ([
    'config/.htaccess',
    'includes/.htaccess',
    'uploads/.htaccess',
    'uploads/private_ktp/.htaccess',
    'uploads/private_projects/.htaccess',
    'storage/sessions/.htaccess',
] as $ht) {
    assert_true(is_file($root . '/' . $ht), 'Security .htaccess exists: ' . $ht);
}

// 3. Cek fungsi helper & rate limiter tanpa koneksi DB
require_once $root . '/includes/core/helpers.php';
require_once $root . '/includes/core/auth.php';

assert_true(e('<script>"x"') === '&lt;script&gt;&quot;x&quot;', 'Helper e() escapes HTML');
assert_true(fmt_date(null) === '-', 'Helper fmt_date() handles null safely');
assert_true(fmt_filesize(1024) === '1 KB', 'Helper fmt_filesize()');
assert_true(fmt_duration(65) === '1:05', 'Helper fmt_duration()');
assert_true(initials('Budi Santoso') === 'BS', 'Helper initials()');

$testKey = 'smoke_test_' . bin2hex(random_bytes(4));
rate_limit_clear('smoke', $testKey);
assert_true(rate_limit_check('smoke', $testKey, 2, 60) === 0, 'Rate limiter initially allows');
rate_limit_hit('smoke', $testKey, 60);
rate_limit_hit('smoke', $testKey, 60);
assert_true(rate_limit_check('smoke', $testKey, 2, 60) > 0, 'Rate limiter blocks after max attempts');
rate_limit_clear('smoke', $testKey);
assert_true(rate_limit_check('smoke', $testKey, 2, 60) === 0, 'Rate limiter clears properly');

echo "Checks: {$checks}, Failures: {$failures}\n";
exit($failures > 0 ? 1 : 0);
