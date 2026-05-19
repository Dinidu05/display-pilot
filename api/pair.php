<?php
require_once dirname(__DIR__).'/config.php';
require_once dirname(__DIR__).'/includes/db.php';
header('Content-Type: application/json');
header('Cache-Control: no-store');
header('Access-Control-Allow-Origin: *');
// Validate code - 6 chars alphanumeric uppercase only
$code = strtoupper(preg_replace('/[^A-Z0-9]/', '', trim($_GET['code']??'')));
if (strlen($code) < 4 || strlen($code) > 10) {
    echo json_encode(['error'=>'Invalid code format']); exit;
}
// Simple rate limiting via session
session_start();
$rlKey = 'pair_attempts_'.md5($_SERVER['REMOTE_ADDR']??'');
if (!isset($_SESSION[$rlKey])) $_SESSION[$rlKey]=['count'=>0,'reset'=>time()+300];
if (time() > $_SESSION[$rlKey]['reset']) $_SESSION[$rlKey]=['count'=>0,'reset'=>time()+300];
$_SESSION[$rlKey]['count']++;
if ($_SESSION[$rlKey]['count'] > 20) {
    http_response_code(429);
    echo json_encode(['error'=>'Too many attempts. Try again in 5 minutes.']); exit;
}
try {
    // Add column if missing
    try { db()->run("ALTER TABLE screens ADD COLUMN IF NOT EXISTS pair_code varchar(10) DEFAULT NULL"); } catch(\Exception $e){}
    $sc = db()->row("SELECT id,screen_key,name,is_stopped FROM screens WHERE pair_code=?", [$code]);
    if (!$sc) { echo json_encode(['error'=>"Code '$code' not found. Check your dashboard."]); exit; }
    $ip = substr($_SERVER['REMOTE_ADDR']??'', 0, 45);
    db()->run("UPDATE screens SET last_ping=NOW(),ip_address=?,status='online' WHERE id=?", [$ip,$sc['id']]);
    echo json_encode(['ok'=>true,'key'=>$sc['screen_key'],'name'=>$sc['name']]);
} catch(\Exception $e) {
    echo json_encode(['error'=>'Server error']);
}
