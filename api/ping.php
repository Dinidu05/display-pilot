<?php
require_once dirname(__DIR__).'/config.php';
require_once dirname(__DIR__).'/includes/db.php';
header('Content-Type: application/json');
header('Cache-Control: no-store');
// Validate key - alphanumeric only, length 32
$key = trim($_GET['key'] ?? '');
if (!$key || !preg_match('/^[a-f0-9]{32}$/', $key)) {
    http_response_code(400);
    echo json_encode(['ok'=>false,'error'=>'Invalid key format']);
    exit;
}
try {
    $sc = db()->row("SELECT id,is_stopped FROM screens WHERE screen_key=?", [$key]);
    if ($sc) {
        $st = $sc['is_stopped'] ? 'stopped' : 'online';
        $ip = substr($_SERVER['REMOTE_ADDR']??'', 0, 45);
        db()->run("UPDATE screens SET status=?,last_ping=NOW(),ip_address=? WHERE id=?", [$st,$ip,$sc['id']]);
        echo json_encode(['ok'=>true,'ts'=>time()]);
    } else {
        http_response_code(404);
        echo json_encode(['ok'=>false]);
    }
} catch(\Exception $e) {
    http_response_code(500);
    echo json_encode(['ok'=>false]);
}
