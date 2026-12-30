<?php
/**
 * CLI page renderer for SEO tests (not web accessible - see .htaccess).
 * Usage: php render.php <page.php> [query-string]
 * Prints JSON: {status, headers, body}. Uses the bundled SQLite fallback copy; never writes to MySQL.
 */
if (PHP_SAPI !== 'cli') { http_response_code(404); exit; }

$root = dirname(__DIR__, 2);
$page = $argv[1] ?? 'index.php';
parse_str($argv[2] ?? '', $_GET);
$_REQUEST = $_GET;
$_SERVER['REQUEST_METHOD'] = 'GET';
$_SERVER['HTTP_HOST'] = 'denonbay.com';
$_SERVER['HTTPS'] = 'on';
$_SERVER['PHP_SELF'] = '/' . $page;
$_SERVER['SCRIPT_NAME'] = '/' . $page;
$_SERVER['SCRIPT_FILENAME'] = $root . '/' . $page;
$_SERVER['REQUEST_URI'] = '/' . $page . ($argv[2] ?? '' ? '?' . $argv[2] : '');
// Force the bundled SQLite fallback so no production MySQL is touched
putenv('DB_HOST=127.0.0.1'); putenv('DB_PORT=1');

ini_set('display_errors', '1');
ini_set('log_errors', '0');
ini_set('error_log', (stripos(PHP_OS, 'WIN') === 0 ? 'NUL' : '/dev/null'));
error_reporting(E_ALL);
$errors = [];
set_error_handler(function ($no, $str, $file, $line) use (&$errors) {
    $errors[] = "$str @ " . basename($file) . ":$line";
    return true;
});

chdir($root);
ob_start();
register_shutdown_function(function () use (&$errors) {
    $body = '';
    while (ob_get_level()) { $body = ob_get_clean() . $body; }
    $hdrs = headers_list();
    $status = http_response_code();
    $last = error_get_last();
    if ($last && in_array($last['type'], [E_ERROR, E_PARSE, E_CORE_ERROR, E_COMPILE_ERROR], true)) {
        $errors[] = 'FATAL: ' . $last['message'] . ' @ ' . basename($last['file']) . ':' . $last['line'];
    }
    echo "\n@@JSON@@" . json_encode(['status' => $status ?: 200, 'headers' => $hdrs, 'errors' => $errors, 'body' => $body], JSON_INVALID_UTF8_SUBSTITUTE);
});
include $root . '/' . $page;
