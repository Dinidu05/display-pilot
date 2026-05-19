<?php
if (!defined('DB_HOST')) require_once dirname(__DIR__) . '/config.php';

function ses(): void {
    if (session_status() !== PHP_SESSION_ACTIVE) {
        $secure = (!empty($_SERVER['HTTPS']) && $_SERVER['HTTPS'] !== 'off');
        ini_set('session.gc_maxlifetime', SESSION_LIFETIME);
        ini_set('session.use_strict_mode', 1);
        ini_set('session.cookie_httponly', 1);
        ini_set('session.cookie_samesite', 'Lax');
        session_set_cookie_params(['lifetime'=>SESSION_LIFETIME,'path'=>'/','httponly'=>true,'secure'=>$secure,'samesite'=>'Lax']);
        session_start();
        if (!isset($_SESSION['_last_regen'])) { $_SESSION['_last_regen']=time(); }
        elseif (time()-$_SESSION['_last_regen']>1800) { session_regenerate_id(true); $_SESSION['_last_regen']=time(); }
    }
}

function loggedIn(): bool { ses(); return !empty($_SESSION['uid']); }
function authUser(): ?array {
    ses();
    if (empty($_SESSION['uid'])) return null;
    return ['id'=>(int)$_SESSION['uid'],'name'=>$_SESSION['uname']??'','email'=>$_SESSION['uemail']??'','role'=>$_SESSION['urole']??'viewer'];
}
function requireAuth(): array {
    if (!loggedIn()) { header('Location:'.SITE_URL.'/login.php'); exit; }
    return authUser();
}
function requireRole(string $role): void {
    $u=requireAuth();
    if ($u['role']!==$role&&!($role==='manager'&&$u['role']==='admin')) { header('Location:'.SITE_URL.'/dashboard.php'); exit; }
}

function doLogin(string $email, string $pass): bool {
    ses();
    $email=strtolower(trim($email));
    if (!$email||!$pass||!filter_var($email,FILTER_VALIDATE_EMAIL)) return false;
    try { $u=db()->row("SELECT * FROM users WHERE email=? AND status='active'",[$email]); } catch(\Exception $e){ return false; }
    // Always verify hash (timing attack prevention)
    $hash=$u['password']??'$2y$10$invalidhashXXXXXXXXXXXXXXXXXXXXXXXXXXXXXXXXXXXXXXXXX';
    if (!password_verify($pass,$hash)||!$u) return false;
    session_regenerate_id(true);
    $_SESSION['uid']=(int)$u['id']; $_SESSION['uname']=$u['name']; $_SESSION['uemail']=$u['email']; $_SESSION['urole']=$u['role'];
    $_SESSION['_last_regen']=time(); $_SESSION['_login_time']=time();
    try { db()->run("UPDATE users SET last_login=NOW() WHERE id=?",[$u['id']]); } catch(\Exception $e){}
    actLog('login','user',$u['id'],'Login from '.($_SERVER['REMOTE_ADDR']??'unknown'));
    return true;
}

function doLogout(): void {
    ses();
    $uid=$_SESSION['uid']??null;
    if ($uid) actLog('logout','user',$uid,'Logged out');
    $_SESSION=[];
    if (ini_get('session.use_cookies')) { $p=session_get_cookie_params(); setcookie(session_name(),'',time()-3600,$p['path'],$p['domain'],$p['secure'],$p['httponly']); }
    session_destroy();
}

function csrfToken(): string { ses(); if (empty($_SESSION['csrf'])) $_SESSION['csrf']=bin2hex(random_bytes(32)); return $_SESSION['csrf']; }
function verifyCsrf(?string $t): bool { ses(); return !empty($_SESSION['csrf'])&&!empty($t)&&hash_equals($_SESSION['csrf'],$t); }

function e(string $s): string { return htmlspecialchars($s,ENT_QUOTES|ENT_SUBSTITUTE,'UTF-8'); }
function clean(mixed $v): string { return htmlspecialchars(trim((string)$v),ENT_QUOTES|ENT_SUBSTITUTE,'UTF-8'); }

function safeInt(mixed $v,int $default=0): int { $i=filter_var($v,FILTER_VALIDATE_INT); return $i===false?$default:(int)$i; }
function safeStr(mixed $v,int $maxLen=500): string { return mb_substr(trim((string)($v??'')),0,$maxLen); }
function safeEnum(mixed $v,array $allowed,string $default=''): string { $s=trim((string)($v??'')); return in_array($s,$allowed,true)?$s:$default; }
function safeColor(mixed $v,string $default='#000000'): string { $s=trim((string)($v??'')); return preg_match('/^#[0-9a-fA-F]{6}$/',$s)?$s:$default; }
function safeUrl(mixed $v): string {
    $s=trim((string)($v??''));
    if (!$s||!preg_match('/^https?:\/\//i',$s)) return '';
    $host=strtolower(parse_url($s,PHP_URL_HOST)?:'');
    foreach (['localhost','127.','0.0.0.0','::1','169.254.','10.','192.168.','172.16.','172.17.','172.18.','172.19.','172.20.','172.21.','172.22.','172.23.','172.24.','172.25.','172.26.','172.27.','172.28.','172.29.','172.30.','172.31.'] as $b) { if (str_starts_with($host,$b)) return ''; }
    return filter_var($s,FILTER_SANITIZE_URL)?:'';
}

function uploadFile(array $file, string $type): array {
    $imgExts=['jpg','jpeg','png','gif','webp','bmp']; $vidExts=['mp4','webm','mov','m4v'];
    $imgMimes=['image/jpeg','image/png','image/gif','image/webp','image/bmp'];
    $vidMimes=['video/mp4','video/webm','video/quicktime','video/x-m4v'];
    if (!isset($file['error'])||$file['error']!==UPLOAD_ERR_OK) {
        $em=[1=>'File too large. Use Large Video tab.',2=>'File too large.',3=>'Upload interrupted.',4=>'No file selected.',6=>'Server error.',7=>'Write error.'];
        return ['ok'=>false,'error'=>$em[$file['error']]??'Upload failed.'];
    }
    $origName=basename($file['name']??''); $size=(int)($file['size']??0); $tmpPath=$file['tmp_name']??'';
    if (!$tmpPath||!is_uploaded_file($tmpPath)) return ['ok'=>false,'error'=>'Invalid upload.'];
    if ($size>MAX_UPLOAD_SIZE) return ['ok'=>false,'error'=>"Too large (".fmtBytes($size)."). Max: ".MAX_UPLOAD_MB."MB."];
    // Dangerous extension check
    $dangerous=['php','php3','php4','php5','php7','phtml','phar','asp','aspx','exe','sh','cgi','bat','cmd','py','rb','pl','js','html','htm','svg'];
    $allParts=explode('.',$origName);
    foreach ($allParts as $p) { if (in_array(strtolower($p),$dangerous)) return ['ok'=>false,'error'=>'File type not allowed.']; }
    $ext=strtolower(end($allParts));
    if ($type==='image'&&!in_array($ext,$imgExts)) return ['ok'=>false,'error'=>"Invalid image type.$ext"];
    if ($type==='video'&&!in_array($ext,$vidExts)) return ['ok'=>false,'error'=>"Invalid video type.$ext. Allowed: ".implode(',',$vidExts)];
    // MIME validation
    if (function_exists('finfo_open')) {
        $fi=finfo_open(FILEINFO_MIME_TYPE); $mime=finfo_file($fi,$tmpPath); finfo_close($fi);
        $allowed=$type==='image'?$imgMimes:$vidMimes;
        if (!in_array($mime,$allowed)) return ['ok'=>false,'error'=>"File content mismatch (MIME:$mime)."];
    }
    $dir=UPLOAD_PATH.$type.'s/';
    if (!is_dir($dir)&&!mkdir($dir,0755,true)) return ['ok'=>false,'error'=>'Cannot create folder.'];
    // Random filename - never use user-supplied name
    $fname=bin2hex(random_bytes(16)).'.'.$ext;
    if (!move_uploaded_file($tmpPath,$dir.$fname)) return ['ok'=>false,'error'=>'Move failed. Check permissions.'];
    // Protect upload dir from PHP execution
    $ht=$dir.'.htaccess';
    if (!file_exists($ht)) file_put_contents($ht,"Options -ExecCGI\nRemoveHandler .php .php3 .php5 .phtml .phar\nphp_flag engine off\n");
    return ['ok'=>true,'filename'=>$type.'s/'.$fname,'size'=>$size,'ext'=>$ext];
}

function fmtBytes(int $b): string { if ($b<=0) return '0 B'; $u=['B','KB','MB','GB'];$i=0; while($b>=1024&&$i<3){$b/=1024;$i++;} return round($b,$i?1:0).' '.$u[$i]; }
function ago(string $dt): string { $t=time()-strtotime($dt); if($t<60) return 'just now'; if($t<3600) return floor($t/60).'m ago'; if($t<86400) return floor($t/3600).'h ago'; return floor($t/86400).'d ago'; }
function makeKey(int $bytes=16): string { return bin2hex(random_bytes($bytes)); }
function pairCode(): string { return strtoupper(bin2hex(random_bytes(3))); }

function actLog(string $action,?string $etype=null,mixed $eid=null,?string $detail=null): void {
    try { ses(); $detail=$detail?preg_replace('/[\x00-\x1f\x7f]/','',mb_substr($detail,0,500)):null;
        db()->run("INSERT INTO activity_logs(user_id,action,entity_type,entity_id,details,ip) VALUES(?,?,?,?,?,?)",[$_SESSION['uid']??null,$action,$etype,$eid,$detail,$_SERVER['REMOTE_ADDR']??null]); }
    catch(\Exception $e){}
}

function dashStats(): array {
    try { db()->run("UPDATE screens SET status='offline' WHERE last_ping<DATE_SUB(NOW(),INTERVAL 2 MINUTE) AND is_stopped=0 AND last_ping IS NOT NULL"); } catch(\Exception $e){}
    $q=fn($s,$p=[])=>(int)(db()->row($s,$p)['c']??0);
    return [
        'screens_total'  =>$q("SELECT COUNT(*) c FROM screens"),
        'screens_online' =>$q("SELECT COUNT(*) c FROM screens WHERE status='online' AND is_stopped=0"),
        'screens_offline'=>$q("SELECT COUNT(*) c FROM screens WHERE status='offline' AND is_stopped=0"),
        'screens_stopped'=>$q("SELECT COUNT(*) c FROM screens WHERE is_stopped=1"),
        'media_total'    =>$q("SELECT COUNT(*) c FROM media"),
        'media_images'   =>$q("SELECT COUNT(*) c FROM media WHERE type='image'"),
        'media_videos'   =>$q("SELECT COUNT(*) c FROM media WHERE type='video'"),
        'playlists'      =>$q("SELECT COUNT(*) c FROM playlists"),
        'schedules'      =>$q("SELECT COUNT(*) c FROM schedules WHERE status='active'"),
        'alerts_active'  =>$q("SELECT COUNT(*) c FROM alerts WHERE status='active'"),
        'users_total'    =>$q("SELECT COUNT(*) c FROM users"),
        'users_active'   =>$q("SELECT COUNT(*) c FROM users WHERE status='active'"),
        'users_inactive' =>$q("SELECT COUNT(*) c FROM users WHERE status='inactive'"),
    ];
}
