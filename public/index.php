<?php
require __DIR__ . '/../vendor/autoload.php';

// Behind Cloudflare: the web server sets CF_EDGE only when the peer address (from PROXY
// protocol or the TCP connection) is a Cloudflare edge range, so the header can be trusted.
if ((getenv('CF_EDGE') ?: ($_SERVER['CF_EDGE'] ?? $_SERVER['REDIRECT_CF_EDGE'] ?? '')) === '1'
    && filter_var($_SERVER['HTTP_CF_CONNECTING_IP'] ?? '', FILTER_VALIDATE_IP)
) {
    $_SERVER['REMOTE_ADDR'] = $_SERVER['HTTP_CF_CONNECTING_IP'];
}

// DB timestamps are stored and read as UTC; display timezone is handled by DateTimeBuilder.
date_default_timezone_set('UTC');
header('Content-Type: text/html; charset=UTF-8');

session_start([
    'cookie_httponly' => true,
    'cookie_samesite' => 'Lax',
    'use_strict_mode' => true,
]);
$application = include __DIR__ . '/../bootstrap/Application.php';
if ($application instanceof \Tunacan\Core\Application) {
    $application->run();
}
session_write_close();
