<?php
require_once dirname(__DIR__).'/config.php';
require_once dirname(__DIR__).'/includes/db.php';
header('Content-Type: application/json');
header('Cache-Control: no-store');
$sid=(int)($_GET['screen_id']??0);
if(!$sid){echo json_encode(['command'=>null]);exit;}
$cmd=db()->row("SELECT * FROM screen_commands WHERE screen_id=? AND status='pending' ORDER BY created_at ASC LIMIT 1",[$sid]);
if($cmd){
    db()->run("UPDATE screen_commands SET status='executed' WHERE id=?",[$cmd['id']]);
    echo json_encode(['command'=>$cmd['command'],'payload'=>json_decode($cmd['payload']??'null')]);
}else echo json_encode(['command'=>null]);
