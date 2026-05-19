<?php
// ════════════════════════════════════════════════════════
// DisplayPilot Pro — Configuration
// ════════════════════════════════════════════════════════
define('DB_HOST', 'localhost');
define('DB_NAME', 'u669508638_displaypilot');
define('DB_USER', 'u669508638_dpilot');
define('DB_PASS', 'v9xZh>jmI5;');
define('SITE_URL',  'https://ivory-mosquito-875959.hostingersite.com'); // NO trailing slash
define('SITE_NAME', 'DisplayPilot Pro');
define('UPLOAD_PATH', __DIR__ . '/public/uploads/');
define('UPLOAD_URL',  SITE_URL . '/public/uploads/');
define('MAX_UPLOAD_MB',   500);
define('MAX_UPLOAD_SIZE', MAX_UPLOAD_MB * 1024 * 1024);
define('SESSION_LIFETIME', 7200);
define('APP_VERSION', '3.1');

// ── Timezone ─────────────────────────────────────────────
date_default_timezone_set('Asia/Dubai');

// ── Security: hide errors from users, log to file ────────
error_reporting(0);
@ini_set('display_errors', '0');
@ini_set('display_startup_errors', '0');
@ini_set('log_errors', '1');

// ── Security headers ─────────────────────────────────────
if (!headers_sent()) {
    header('X-Frame-Options: SAMEORIGIN');
    header('X-Content-Type-Options: nosniff');
    header('X-XSS-Protection: 1; mode=block');
    header('Referrer-Policy: strict-origin-when-cross-origin');
    header('Permissions-Policy: camera=(), microphone=(), geolocation=()');
    // Remove PHP version from headers
    header_remove('X-Powered-By');
}
