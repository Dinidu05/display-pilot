<?php
// Backward-compat shim — new pages use layout.php directly
if (!defined('DB_HOST')) require_once dirname(__DIR__) . '/config.php';
require_once __DIR__ . '/db.php';
require_once __DIR__ . '/functions.php';
require_once __DIR__ . '/layout.php';

// Old function aliases
function requireAdmin(): void { requireRole('admin'); }
function requireManager(): void { requireRole('manager'); }
function csrf_token(): string { return csrfToken(); }
// verifyCsrf already exists in functions.php, verify_csrf is old name
function verify_csrf(?string $t): bool { return verifyCsrf($t); }
function sanitize(string $s): string { return clean($s); }
function formatBytes(int $b): string { return fmtBytes($b); }
function timeAgo(string $dt): string { return ago($dt); }
function logActivity(...$args): void { actLog(...$args); }
function generateKey(int $b = 16): string { return makeKey($b); }

// $user global for old pages
global $_user, $user;
$_user = requireAuth();
$user  = $_user;

// Old pages call layout_head themselves via the page title from $current_page
$current_page = basename($_SERVER['PHP_SELF'], '.php');
layout_head(ucfirst(str_replace('-',' ', $current_page)));
