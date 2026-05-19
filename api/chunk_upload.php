<?php
require_once dirname(__DIR__).'/config.php';
require_once dirname(__DIR__).'/includes/db.php';
require_once dirname(__DIR__).'/includes/functions.php';
header('Content-Type: application/json');
ses();
if (!loggedIn()) { echo json_encode(['error'=>'Unauthorized']); exit; }
$uid = authUser()['id'];
$action = $_POST['action'] ?? $_GET['action'] ?? '';

if ($action === 'init') {
    $sid = bin2hex(random_bytes(16));
    $fn  = preg_replace('/[^a-zA-Z0-9._-]/','_', $_POST['filename'] ?? 'video.mp4');
    $tot = max(1,(int)($_POST['total_chunks'] ?? 1));
    $sz  = (int)($_POST['file_size'] ?? 0);
    $tp  = $_POST['media_type'] ?? 'video';
    $dir = UPLOAD_PATH.'chunks/'.$sid;
    if (!mkdir($dir,0755,true) && !is_dir($dir)) { echo json_encode(['error'=>'Cannot create temp dir']); exit; }
    db()->insert("INSERT INTO upload_sessions(id,filename,total_chunks,file_size,media_type,created_by) VALUES(?,?,?,?,?,?)",[$sid,$fn,$tot,$sz,$tp,$uid]);
    echo json_encode(['ok'=>true,'session_id'=>$sid,'total_chunks'=>$tot]);
    exit;
}

if ($action === 'chunk') {
    $sid = $_POST['session_id'] ?? '';
    $idx = (int)($_POST['chunk_index'] ?? 0);
    $sess = db()->row("SELECT * FROM upload_sessions WHERE id=?",[$sid]);
    if (!$sess) { echo json_encode(['error'=>'Invalid session']); exit; }
    if (!isset($_FILES['chunk']) || $_FILES['chunk']['error'] !== 0) { echo json_encode(['error'=>'Chunk error: '.($_FILES['chunk']['error']??'no file')]); exit; }
    $dir = UPLOAD_PATH.'chunks/'.$sid;
    if (!is_dir($dir)) { echo json_encode(['error'=>'Session expired']); exit; }
    move_uploaded_file($_FILES['chunk']['tmp_name'], $dir.'/c'.$idx);
    db()->run("UPDATE upload_sessions SET uploaded_chunks=uploaded_chunks+1 WHERE id=?",[$sid]);
    $up = db()->row("SELECT uploaded_chunks,total_chunks FROM upload_sessions WHERE id=?",[$sid]);
    echo json_encode(['ok'=>true,'uploaded'=>(int)$up['uploaded_chunks'],'total'=>(int)$up['total_chunks']]);
    exit;
}

if ($action === 'complete') {
    $sid  = $_POST['session_id'] ?? '';
    $name = trim($_POST['name'] ?? '');
    $dur  = max(1,(int)($_POST['duration'] ?? 30));
    $sess = db()->row("SELECT * FROM upload_sessions WHERE id=?",[$sid]);
    if (!$sess) { echo json_encode(['error'=>'Invalid session']); exit; }
    $dir  = UPLOAD_PATH.'chunks/'.$sid;
    $ext  = strtolower(pathinfo($sess['filename'], PATHINFO_EXTENSION));
    if (!in_array($ext,['mp4','webm','mov','avi','mkv','m4v','wmv','flv'])) $ext='mp4';
    $outname = uniqid('',true).'.'.$ext;
    $outdir  = UPLOAD_PATH.'videos/';
    if (!is_dir($outdir)) mkdir($outdir,0755,true);
    $out = fopen($outdir.$outname,'wb');
    if (!$out) { echo json_encode(['error'=>'Cannot write output file. Check folder permissions.']); exit; }
    for ($i=0; $i<$sess['total_chunks']; $i++) {
        $cf = $dir.'/c'.$i;
        if (!file_exists($cf)) { fclose($out); echo json_encode(['error'=>"Missing chunk $i"]); exit; }
        fwrite($out, file_get_contents($cf));
        unlink($cf);
    }
    fclose($out);
    @rmdir($dir);
    if (!$name) $name = pathinfo($sess['filename'], PATHINFO_FILENAME);
    $size = filesize($outdir.$outname);
    $id = db()->insert("INSERT INTO media(name,type,filename,file_size,duration,created_by) VALUES(?,?,?,?,?,?)",[$name,'video','videos/'.$outname,$size,$dur,$uid]);
    db()->run("DELETE FROM upload_sessions WHERE id=?",[$sid]);
    $szFmt = $size>=1048576 ? round($size/1048576,1).'MB' : round($size/1024,1).'KB';
    echo json_encode(['ok'=>true,'media_id'=>(int)$id,'name'=>$name,'size'=>$szFmt]);
    exit;
}

echo json_encode(['error'=>'Unknown action']);
