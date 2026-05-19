<?php
require_once dirname(__DIR__).'/config.php';
require_once dirname(__DIR__).'/includes/db.php';
require_once dirname(__DIR__).'/includes/functions.php';
header('Content-Type: application/json');
// Only AJAX requests from logged-in users
if (($_SERVER['HTTP_X_REQUESTED_WITH']??'')!=='XMLHttpRequest'||!loggedIn()) {
    http_response_code(403); echo json_encode(['error'=>'Forbidden']); exit;
}
try { echo json_encode(dashStats()); }
catch(\Exception $e) { http_response_code(500); echo json_encode(['error'=>'Server error']); }
