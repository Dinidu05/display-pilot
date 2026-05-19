<?php
require_once __DIR__ . '/includes/layout.php';
require_once __DIR__ . '/includes/db.php';
require_once __DIR__ . '/includes/functions.php';
layout_head('Settings');
global $_user;

if (!in_array($_user['role'], ['admin','manager'])) {
    header('Location: ' . SITE_URL . '/dashboard.php'); exit;
}

$csrf = csrfToken();
$msg  = null;

// Detect settings table schema
function getSettingsCols(): array {
    try { return db()->rows("SHOW COLUMNS FROM `settings`"); } catch (\Exception $e) { return []; }
}
function settingsColName(): array {
    $cols = array_column(getSettingsCols(), 'Field');
    if (in_array('setting_key', $cols)) return ['setting_key', 'setting_val'];
    if (in_array('k', $cols))           return ['k', 'v'];
    if (in_array('key', $cols))         return ['`key`', '`value`'];
    return ['setting_key', 'setting_val'];
}

if ($_SERVER['REQUEST_METHOD'] === 'POST') {
    if (!verifyCsrf($_POST['_csrf'] ?? '')) {
        $msg = ['type'=>'danger', 'text'=>'Security check failed.'];
    } else {
        [$kc, $vc] = settingsColName();
        foreach (['site_name','default_duration','timezone'] as $k) {
            if (isset($_POST[$k])) {
                $v = trim($_POST[$k]);
                try {
                    db()->run("INSERT INTO `settings`($kc,$vc) VALUES(?,?) ON DUPLICATE KEY UPDATE $vc=?", [$k,$v,$v]);
                } catch (\Exception $e) {}
            }
        }
        $msg = ['type'=>'success', 'text'=>'Settings saved!'];
    }
}

// Load settings — try both schemas
$cfg = [];
try {
    [$kc, $vc] = settingsColName();
    foreach (db()->rows("SELECT $kc AS sk, $vc AS sv FROM `settings`") as $r) {
        $cfg[$r['sk']] = $r['sv'];
    }
} catch (\Exception $e) {}
?>

<div class="page-hdr"><div class="page-title"><i class="fas fa-cog" style="color:var(--accent)"></i>Settings</div></div>
<?php if ($msg): ?>
<div class="alert alert-<?=$msg['type']?>"><i class="fas fa-<?=$msg['type']==='success'?'check':'exclamation'?>-circle"></i><span><?=$msg['text']?></span></div>
<?php endif; ?>

<div style="display:grid;grid-template-columns:1fr 1fr;gap:20px;align-items:start">
  <div class="card">
    <div class="card-head"><h3>General Settings</h3></div>
    <div class="card-body">
      <form method="POST">
        <input type="hidden" name="_csrf" value="<?=$csrf?>">
        <div class="form-group">
          <label class="label">Site Name</label>
          <input type="text" name="site_name" class="input" value="<?=clean($cfg['site_name']??'DisplayPilot Pro')?>">
        </div>
        <div class="form-group">
          <label class="label">Default Duration (seconds)</label>
          <input type="number" name="default_duration" class="input" value="<?=(int)($cfg['default_duration']??10)?>" min="1">
        </div>
        <div class="form-group">
          <label class="label">Timezone</label>
          <select name="timezone" class="input">
            <?php foreach (DateTimeZone::listIdentifiers() as $tz): ?>
            <option value="<?=$tz?>" <?=($cfg['timezone']??'Asia/Dubai')===$tz?'selected':''?>><?=$tz?></option>
            <?php endforeach; ?>
          </select>
        </div>
        <button type="submit" class="btn btn-primary"><i class="fas fa-save"></i>Save Settings</button>
      </form>
    </div>
  </div>

  <div>
    <div class="card" style="margin-bottom:18px">
      <div class="card-head"><h3>System Info</h3></div>
      <div class="card-body">
        <?php
        $info = ['PHP' => PHP_VERSION, 'Server' => $_SERVER['SERVER_SOFTWARE']??'Unknown',
                 'Upload Max' => ini_get('upload_max_filesize'), 'Post Max' => ini_get('post_max_size'),
                 'Max Exec' => ini_get('max_execution_time').'s', 'App Version' => APP_VERSION];
        foreach ($info as $k=>$v): ?>
        <div style="display:flex;justify-content:space-between;padding:7px 0;border-bottom:1px solid var(--border2);font-size:13px">
          <span style="color:var(--text2)"><?=$k?></span>
          <span style="font-family:'JetBrains Mono',monospace;font-size:12px"><?=clean((string)$v)?></span>
        </div>
        <?php endforeach; ?>
      </div>
    </div>

    <div class="card">
      <div class="card-head"><h3>Upload Folders</h3></div>
      <div class="card-body">
        <?php foreach (['images','videos','chunks'] as $d):
          $path = UPLOAD_PATH . $d;
          $exists = is_dir($path); $writable = is_writable($path);
        ?>
        <div style="display:flex;justify-content:space-between;padding:7px 0;border-bottom:1px solid var(--border2);font-size:13px">
          <span style="color:var(--text2)">uploads/<?=$d?>/</span>
          <span style="color:<?=$exists&&$writable?'var(--green)':'var(--red)'?>">
            <?=$exists&&$writable?'✓ OK':'✗ Check perms'?>
          </span>
        </div>
        <?php endforeach; ?>
        <div style="margin-top:12px;font-size:12px;color:var(--text2)">
          If folders show errors, set permissions to <strong>755</strong> via File Manager.
        </div>
      </div>
    </div>
  </div>
</div>
<?php layout_foot(); ?>
