<?php
require_once __DIR__ . '/includes/layout.php';
require_once __DIR__ . '/includes/db.php';
require_once __DIR__ . '/includes/functions.php';
layout_head('Screens');
global $_user;

$msg  = null;
$csrf = csrfToken();

// ── Ensure columns exist ──────────────────────────────────
try { db()->exec("ALTER TABLE screens ADD COLUMN IF NOT EXISTS pair_code varchar(10) DEFAULT NULL"); } catch(\Exception $e){}
try { db()->exec("ALTER TABLE screens ADD COLUMN IF NOT EXISTS is_stopped tinyint(1) DEFAULT 0"); } catch(\Exception $e){}
try { db()->exec("UPDATE screens SET pair_code=UPPER(SUBSTRING(HEX(RAND()*16777215),1,6)) WHERE pair_code IS NULL OR pair_code=''"); } catch(\Exception $e){}

// ── Handle POST ───────────────────────────────────────────
if ($_SERVER['REQUEST_METHOD'] === 'POST') {
    $act = $_POST['act'] ?? '';
    if (!verifyCsrf($_POST['_csrf'] ?? '')) {
        $msg = ['type'=>'danger','text'=>'Security check failed.'];
    } elseif ($act === 'add') {
        $name   = trim($_POST['name'] ?? '');
        $orient = in_array($_POST['orient']??'', ['landscape','portrait']) ? $_POST['orient'] : 'landscape';
        $loc    = trim($_POST['location'] ?? '');
        $desc   = trim($_POST['description'] ?? '');
        if (!$name) { $msg = ['type'=>'danger','text'=>'Screen name is required.']; }
        else {
            $key  = makeKey(16);
            $code = pairCode();
            db()->insert("INSERT INTO screens(name,description,screen_key,pair_code,orientation,location,created_by) VALUES(?,?,?,?,?,?,?)",
                [$name,$desc,$key,$code,$orient,$loc,$_user['id']]);
            actLog('screen_add','screen',null,"Added: $name");
            $msg = ['type'=>'success','text'=>"Screen '<strong>$name</strong>' created! Pairing code: <span class='pair-code'>$code</span>"];
        }
    } elseif ($act === 'edit') {
        $id   = (int)($_POST['id'] ?? 0);
        $name = trim($_POST['name'] ?? '');
        $loc  = trim($_POST['location'] ?? '');
        $o    = in_array($_POST['orient']??'',['landscape','portrait']) ? $_POST['orient'] : 'landscape';
        if ($id && $name) { db()->run("UPDATE screens SET name=?,orientation=?,location=? WHERE id=?",[$name,$o,$loc,$id]); $msg=['type'=>'success','text'=>'Screen updated.']; }
    } elseif ($act === 'delete') {
        $id = (int)($_POST['id'] ?? 0);
        $s  = db()->row("SELECT name FROM screens WHERE id=?",[$id]);
        if ($s) {
            db()->run("DELETE FROM screens WHERE id=?",[$id]);
            db()->run("DELETE FROM screen_commands WHERE screen_id=?",[$id]);
            db()->run("UPDATE schedules SET status='inactive' WHERE screen_id=?",[$id]);
            actLog('screen_delete','screen',$id,"Deleted: {$s['name']}");
            $msg = ['type'=>'success','text'=>"Screen '{$s['name']}' deleted."];
        }
    } elseif ($act === 'assign') {
        $id  = (int)($_POST['id'] ?? 0);
        $mid = (int)($_POST['media_id'] ?? 0);
        $pid = (int)($_POST['playlist_id'] ?? 0);
        if ($pid) {
            db()->run("UPDATE screens SET current_playlist_id=?,current_media_id=NULL WHERE id=?",[$pid,$id]);
            db()->insert("INSERT INTO screen_commands(screen_id,command,payload) VALUES(?,?,?)",[$id,'update_content',json_encode(['playlist_id'=>$pid])]);
            $pname = db()->row("SELECT name FROM playlists WHERE id=?",[$pid])['name']??'playlist';
            $msg = ['type'=>'success','text'=>"Playlist '$pname' assigned — screen will update shortly."];
        } elseif ($mid) {
            db()->run("UPDATE screens SET current_media_id=?,current_playlist_id=NULL WHERE id=?",[$mid,$id]);
            db()->insert("INSERT INTO screen_commands(screen_id,command,payload) VALUES(?,?,?)",[$id,'update_content',json_encode(['media_id'=>$mid])]);
            $mname = db()->row("SELECT name FROM media WHERE id=?",[$mid])['name']??'media';
            $msg = ['type'=>'success','text'=>"'$mname' assigned — screen will update shortly."];
        } else {
            db()->run("UPDATE screens SET current_media_id=NULL,current_playlist_id=NULL WHERE id=?",[$id]);
            db()->insert("INSERT INTO screen_commands(screen_id,command) VALUES(?,'update_content')",[$id]);
            $msg = ['type'=>'success','text'=>'Screen content cleared.'];
        }
    } elseif ($act === 'reload') {
        $id = (int)($_POST['id'] ?? 0);
        if ($id) { db()->insert("INSERT INTO screen_commands(screen_id,command) VALUES(?,'reload')",[$id]); $msg=['type'=>'success','text'=>'Reload command sent.']; }
    } elseif ($act === 'stop') {
        $id = (int)($_POST['id'] ?? 0);
        if ($id) { db()->run("UPDATE screens SET is_stopped=1,status='stopped' WHERE id=?",[$id]); db()->insert("INSERT INTO screen_commands(screen_id,command) VALUES(?,'stop')",[$id]); $msg=['type'=>'success','text'=>'Screen stopped.']; }
    } elseif ($act === 'resume') {
        $id = (int)($_POST['id'] ?? 0);
        if ($id) { db()->run("UPDATE screens SET is_stopped=0,status='offline' WHERE id=?",[$id]); db()->insert("INSERT INTO screen_commands(screen_id,command) VALUES(?,'resume')",[$id]); $msg=['type'=>'success','text'=>'Screen resumed.']; }
    } elseif ($act === 'stop_all') {
        db()->exec("UPDATE screens SET is_stopped=1,status='stopped'");
        foreach (db()->rows("SELECT id FROM screens") as $sc) db()->insert("INSERT INTO screen_commands(screen_id,command) VALUES(?,'stop')",[$sc['id']]);
        $msg = ['type'=>'success','text'=>'All screens stopped.'];
    } elseif ($act === 'resume_all') {
        db()->exec("UPDATE screens SET is_stopped=0,status='offline'");
        foreach (db()->rows("SELECT id FROM screens") as $sc) db()->insert("INSERT INTO screen_commands(screen_id,command) VALUES(?,'resume')",[$sc['id']]);
        $msg = ['type'=>'success','text'=>'All screens resumed.'];
    }
}

$screens   = db()->rows("SELECT s.*,m.name AS mname,p.name AS pname FROM screens s LEFT JOIN media m ON s.current_media_id=m.id LEFT JOIN playlists p ON s.current_playlist_id=p.id ORDER BY s.created_at DESC");
$allMedia  = db()->rows("SELECT id,name,type FROM media ORDER BY name");
$allPl     = db()->rows("SELECT id,name FROM playlists ORDER BY name");
?>

<div class="page-hdr">
  <div>
    <div class="page-title"><i class="fas fa-desktop" style="color:var(--accent)"></i>Screens</div>
    <div style="font-size:12px;color:var(--text2);margin-top:2px"><?= count($screens) ?> display<?= count($screens)!=1?'s':'' ?> registered</div>
  </div>
  <div class="page-actions">
    <button class="btn btn-secondary" onclick="showModal('pairModal')"><i class="fas fa-keyboard"></i>Enter Code</button>
    <button class="btn btn-secondary btn-sm" onclick="location.reload()"><i class="fas fa-sync"></i></button>
    <button class="btn btn-primary" onclick="showModal('addModal')"><i class="fas fa-plus"></i>Add Screen</button>
  </div>
</div>

<?php if ($msg): ?>
<div class="alert alert-<?= $msg['type'] ?>"><i class="fas fa-<?= $msg['type']==='success'?'check':'exclamation' ?>-circle"></i><span><?= $msg['text'] ?></span></div>
<?php endif; ?>

<!-- How-to banner -->
<div style="background:rgba(59,130,246,.07);border:1px solid rgba(59,130,246,.2);border-radius:8px;padding:12px 16px;margin-bottom:18px;display:flex;align-items:center;gap:12px;flex-wrap:wrap">
  <i class="fas fa-info-circle" style="color:var(--blue);font-size:18px;flex-shrink:0"></i>
  <div style="flex:1;font-size:13px">
    <strong>Connect any Android TV, Fire TV, Samsung, LG, TCL:</strong>
    Open <code style="background:var(--bg2);padding:1px 6px;border-radius:3px"><?= SITE_URL ?>/player.php</code> in the TV browser → Enter the 6-digit pairing code → Done!
  </div>
  <a href="<?= SITE_URL ?>/player.php" target="_blank" class="btn btn-secondary btn-sm"><i class="fas fa-external-link-alt"></i>Open Player</a>
</div>

<!-- Emergency controls -->
<div style="display:flex;gap:10px;margin-bottom:18px;flex-wrap:wrap">
  <form method="POST" style="display:inline" onsubmit="return confirm('Stop ALL screens?')">
    <input type="hidden" name="act" value="stop_all"><input type="hidden" name="_csrf" value="<?= $csrf ?>">
    <button type="submit" class="btn btn-danger"><i class="fas fa-stop-circle"></i>Stop ALL Screens</button>
  </form>
  <form method="POST" style="display:inline">
    <input type="hidden" name="act" value="resume_all"><input type="hidden" name="_csrf" value="<?= $csrf ?>">
    <button type="submit" class="btn btn-success"><i class="fas fa-play-circle"></i>Resume ALL Screens</button>
  </form>
</div>

<!-- Search & filter -->
<div class="filters">
  <div class="search-wrap"><i class="fas fa-search"></i><input class="input" id="sSearch" placeholder="Search screens…" style="width:220px;padding-left:34px"></div>
  <select class="input" id="sFilter" style="width:130px" onchange="filterScreens()">
    <option value="">All Status</option><option>online</option><option>offline</option><option>stopped</option>
  </select>
</div>

<?php if (empty($screens)): ?>
<div class="card"><div class="empty"><div class="empty-icon"><i class="fas fa-desktop"></i></div><div class="empty-title">No screens yet</div><div class="empty-sub">Add your first TV display to get started</div><br><button class="btn btn-primary" style="margin-top:14px" onclick="showModal('addModal')">Add First Screen</button></div></div>
<?php else: ?>
<div class="card">
  <div class="card-head"><h3>All Displays (<?= count($screens) ?>)</h3></div>
  <div class="tbl-wrap">
    <table id="sTbl">
      <thead><tr>
        <th>Screen</th><th>Status</th><th>Current Content</th><th>Last Seen</th><th>Location</th><th>Pair Code</th><th style="width:50px">Action</th>
      </tr></thead>
      <tbody>
      <?php foreach ($screens as $s):
        $stopped = (bool)($s['is_stopped'] ?? 0);
        $status  = $stopped ? 'stopped' : ($s['status'] ?? 'offline');
      ?>
      <tr data-status="<?= $status ?>">
        <td>
          <div style="display:flex;align-items:center;gap:10px">
            <div class="scr-thumb"><i class="fas fa-tv"></i></div>
            <div>
              <div style="font-weight:600;color:var(--text)"><?= clean($s['name']) ?></div>
              <div style="font-size:11px;color:var(--text2)"><?= clean($s['orientation']??'landscape') ?> · <?= clean($s['resolution']??'1920x1080') ?></div>
            </div>
          </div>
        </td>
        <td>
          <?php if ($stopped): ?>
          <span class="badge badge-stopped"><i class="fas fa-stop-circle"></i> STOPPED</span>
          <?php else: ?>
          <span class="badge badge-<?= $status ?>"><?= strtoupper($status) ?></span>
          <?php endif; ?>
        </td>
        <td style="font-size:12px">
          <?php if ($s['pname']): ?><i class="fas fa-list-ul" style="color:var(--blue)"></i> <?= clean($s['pname']) ?>
          <?php elseif ($s['mname']): ?><i class="fas fa-photo-film" style="color:var(--accent)"></i> <?= clean($s['mname']) ?>
          <?php else: ?><span style="color:var(--text3)">No content</span><?php endif; ?>
        </td>
        <td style="font-size:12px;color:var(--text2)"><?= $s['last_ping'] ? ago($s['last_ping']) : 'Never' ?></td>
        <td style="font-size:12px;color:var(--text2)"><?= $s['location'] ? clean($s['location']) : '—' ?></td>
        <td>
          <span class="pair-code" onclick="copyText('<?= clean($s['pair_code']??'') ?>','Code')" title="Click to copy"><?= clean($s['pair_code'] ?? '------') ?></span>
        </td>
        <td>
          <button class="btn-icon" onclick='openScMenu(this,<?= json_encode([
            "id"=>(int)$s["id"],"name"=>$s["name"],"key"=>$s["screen_key"],
            "location"=>$s["location"]??"","orient"=>$s["orientation"]??"landscape","stopped"=>$stopped
          ]) ?>)'><i class="fas fa-ellipsis-v"></i></button>
        </td>
      </tr>
      <?php endforeach; ?>
      </tbody>
    </table>
  </div>
</div>
<?php endif; ?>

<!-- Add Screen Modal -->
<div class="overlay" id="addModal">
  <div class="modal">
    <div class="modal-hdr"><h2><i class="fas fa-plus"></i> Add New Screen</h2><button class="modal-x" onclick="hideModal('addModal')">&times;</button></div>
    <form method="POST">
      <input type="hidden" name="act" value="add"><input type="hidden" name="_csrf" value="<?= $csrf ?>">
      <div class="modal-body">
        <div class="form-group"><label class="label">Screen Name *</label><input type="text" name="name" class="input" placeholder="e.g. Reception TV, Lobby Display" required autofocus></div>
        <div class="form-group"><label class="label">Description</label><textarea name="description" class="input" rows="2" placeholder="Optional"></textarea></div>
        <div class="form-row">
          <div class="form-group"><label class="label">Orientation</label><select name="orient" class="input"><option value="landscape">Landscape (16:9)</option><option value="portrait">Portrait (9:16)</option></select></div>
          <div class="form-group"><label class="label">Location</label><input type="text" name="location" class="input" placeholder="e.g. Floor 2, Lobby"></div>
        </div>
        <div class="alert alert-info"><i class="fas fa-tv"></i><span>A <strong>6-digit pairing code</strong> will be generated. Enter it on your TV at <strong><?= SITE_URL ?>/player.php</strong></span></div>
      </div>
      <div class="modal-foot"><button type="button" class="btn btn-secondary" onclick="hideModal('addModal')">Cancel</button><button type="submit" class="btn btn-primary"><i class="fas fa-save"></i>Create Screen</button></div>
    </form>
  </div>
</div>

<!-- Pair by Code Modal -->
<div class="overlay" id="pairModal">
  <div class="modal">
    <div class="modal-hdr"><h2><i class="fas fa-tv"></i> Connect Your TV</h2><button class="modal-x" onclick="hideModal('pairModal')">&times;</button></div>
    <div class="modal-body">
      <div class="pair-steps">
        <div class="pair-step"><div class="ps-num">1</div><div class="ps-text">Add a screen here to get a pairing code</div></div>
        <div class="pair-step"><div class="ps-num">2</div><div class="ps-text">On your TV, open browser → go to <strong><?= SITE_URL ?>/player.php</strong></div></div>
        <div class="pair-step"><div class="ps-num">3</div><div class="ps-text">Enter the 6-digit code shown on the screen card</div></div>
      </div>
      <div style="margin-top:16px;padding:12px;background:var(--bg2);border-radius:8px;font-size:12px;color:var(--text2)">
        <strong style="color:var(--text)">Works on:</strong> Android TV, Amazon Fire TV, Samsung Tizen, LG webOS, TCL, Roku, Chrome browser on any device
      </div>
    </div>
    <div class="modal-foot"><button class="btn btn-secondary" onclick="hideModal('pairModal')">Close</button><a href="<?= SITE_URL ?>/player.php" target="_blank" class="btn btn-primary"><i class="fas fa-external-link-alt"></i>Open Player Page</a></div>
  </div>
</div>

<!-- Assign Content Modal -->
<div class="overlay" id="assignModal">
  <div class="modal modal-lg">
    <div class="modal-hdr"><h2><i class="fas fa-link" style="color:var(--accent)"></i> Assign Content — <span id="aScName" style="color:var(--accent)"></span></h2><button class="modal-x" onclick="hideModal('assignModal')">&times;</button></div>
    <form method="POST">
      <input type="hidden" name="act" value="assign"><input type="hidden" name="_csrf" value="<?= $csrf ?>">
      <input type="hidden" name="id" id="aId">
      <div class="modal-body">
        <div class="alert alert-info"><i class="fas fa-info-circle"></i><span>Choose a <strong>Playlist</strong> (loops multiple items) OR a single <strong>Media File</strong>. Leave both empty to clear the screen.</span></div>
        <div class="form-group">
          <label class="label"><i class="fas fa-list-ul" style="color:var(--blue)"></i> Assign Playlist</label>
          <select name="playlist_id" id="aPl" class="input">
            <option value="">— No Playlist —</option>
            <?php foreach ($allPl as $p): ?><option value="<?= $p['id'] ?>"><?= clean($p['name']) ?></option><?php endforeach; ?>
          </select>
        </div>
        <div style="text-align:center;color:var(--text2);font-size:12px;padding:4px 0">— OR —</div>
        <div class="form-group">
          <label class="label"><i class="fas fa-photo-film" style="color:var(--accent)"></i> Assign Single Media File</label>
          <select name="media_id" id="aMd" class="input">
            <option value="">— No Media —</option>
            <?php foreach ($allMedia as $m): ?><option value="<?= $m['id'] ?>">[<?= strtoupper($m['type']) ?>] <?= clean($m['name']) ?></option><?php endforeach; ?>
          </select>
        </div>
      </div>
      <div class="modal-foot">
        <button type="button" class="btn btn-secondary" onclick="hideModal('assignModal')">Cancel</button>
        <button type="submit" class="btn btn-primary"><i class="fas fa-paper-plane"></i>Assign &amp; Push Live</button>
      </div>
    </form>
  </div>
</div>

<!-- Edit Modal -->
<div class="overlay" id="editModal">
  <div class="modal">
    <div class="modal-hdr"><h2><i class="fas fa-edit"></i> Edit Screen</h2><button class="modal-x" onclick="hideModal('editModal')">&times;</button></div>
    <form method="POST">
      <input type="hidden" name="act" value="edit"><input type="hidden" name="_csrf" value="<?= $csrf ?>"><input type="hidden" name="id" id="eId">
      <div class="modal-body">
        <div class="form-group"><label class="label">Name *</label><input type="text" name="name" id="eName" class="input" required></div>
        <div class="form-row">
          <div class="form-group"><label class="label">Orientation</label><select name="orient" id="eOrient" class="input"><option value="landscape">Landscape</option><option value="portrait">Portrait</option></select></div>
          <div class="form-group"><label class="label">Location</label><input type="text" name="location" id="eLoc" class="input"></div>
        </div>
      </div>
      <div class="modal-foot"><button type="button" class="btn btn-secondary" onclick="hideModal('editModal')">Cancel</button><button type="submit" class="btn btn-primary">Save</button></div>
    </form>
  </div>
</div>

<!-- Hidden action forms -->
<form id="actForm" method="POST" style="display:none">
  <input type="hidden" name="act" id="actType">
  <input type="hidden" name="_csrf" value="<?= $csrf ?>">
  <input type="hidden" name="id" id="actId">
</form>

<script>
initSearch('sSearch','sTbl');

function filterScreens(){
  const f=document.getElementById('sFilter').value;
  document.querySelectorAll('#sTbl tbody tr').forEach(r=>r.style.display=!f||r.dataset.status===f?'':'none');
}

function openScMenu(btn, s){
  showMenu(btn,[
    {icon:'fa-play',label:'Open Player',href:'player.php?key='+encodeURIComponent(s.key),blank:true},
    {icon:'fa-link',label:'Assign Content', fn:()=>{ document.getElementById('aId').value=s.id; document.getElementById('aScName').textContent=s.name; showModal('assignModal'); }},
    {icon:'fa-edit',label:'Edit Screen',  fn:()=>{ document.getElementById('eId').value=s.id; document.getElementById('eName').value=s.name; document.getElementById('eLoc').value=s.location; document.getElementById('eOrient').value=s.orient; showModal('editModal'); }},
    {icon:'fa-copy',label:'Copy Player URL', fn:()=>copyText('<?= SITE_URL ?>/player.php?key='+s.key,'Player URL')},
    '-',
    s.stopped
      ? {icon:'fa-play',label:'Resume Screen', fn:()=>submit('resume',s.id)}
      : {icon:'fa-stop',label:'Stop Screen',   fn:()=>{ if(confirm('Stop "'+s.name+'"?')) submit('stop',s.id); }},
    {icon:'fa-sync',label:'Reload Screen', fn:()=>submit('reload',s.id)},
    '-',
    {icon:'fa-trash',label:'Delete Screen',danger:true, fn:()=>{ if(confirm('Delete "'+s.name+'"? Cannot be undone.')) submit('delete',s.id); }}
  ]);
}

function submit(act, id){
  document.getElementById('actType').value=act;
  document.getElementById('actId').value=id;
  document.getElementById('actForm').submit();
}
</script>
<?php layout_foot(); ?>
