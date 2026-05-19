<?php
require_once __DIR__.'/includes/header.php'; global $_user;
$msg='';

function affectedAlertScreens($alert){
    if(!$alert)return [];
    if(($alert['target']??'all')==='all')return db()->rows("SELECT `id` FROM `screens`");
    $ids=array_filter(array_map('intval', explode(',', (string)($alert['screen_ids']??''))));
    if(!$ids)return [];
    $placeholders=implode(',', array_fill(0,count($ids),'?'));
    return db()->rows("SELECT `id` FROM `screens` WHERE `id` IN ($placeholders)", $ids);
}
function notifyScreensContentUpdate($screens){
    foreach($screens as $sc){
        db()->insert("INSERT INTO `screen_commands`(`screen_id`,`command`) VALUES(?,'update_content')",[$sc['id']]);
    }
}
if($_SERVER['REQUEST_METHOD']==='POST'){
    if(!verifyCsrf($_POST['_csrf'] ??''))$msg=['type'=>'danger','text'=>'Invalid request'];
    else{
        $act=$_POST['action']??'';
        if($act==='create'){
            $title=trim($_POST['title']??'');
            $message=trim($_POST['message']??'');
            $type=safeEnum($_POST['alert_type']??'',['emergency','warning','info','ticker','fullscreen'],'emergency');
            $bg=safeColor($_POST['bg_color']??'','#dc2626');
            $tc=safeColor($_POST['text_color']??'','#ffffff');
            $target=safeEnum($_POST['target']??'',['all','selected'],'all');
            $sids=implode(',',array_filter(array_map('intval',(array)($_POST['screen_ids']??[]))));
            $dur=max(5,(int)($_POST['duration']??30));
            $mins=(int)($_POST['show_minutes']??0);
            $until=$mins>0?date('Y-m-d H:i:s',time()+$mins*60):null;
            if(!$title||!$message){$msg=['type'=>'danger','text'=>'Title and message required'];}
            else{
                $id=db()->insert("INSERT INTO `alerts`(`title`,`message`,`type`,`bg_color`,`text_color`,`target`,`screen_ids`,`duration`,`status`,`show_until`,`created_by`) VALUES(?,?,?,?,?,?,?,?,'active',?,?)",
                    [$title,$message,$type,$bg,$tc,$target,$sids,$dur,$until,$_user['id']]);
                // Push command
                $screens=$target==='all'?db()->rows("SELECT `id` FROM `screens`"):($sids?db()->rows("SELECT `id` FROM `screens` WHERE FIND_IN_SET(`id`,?)",[$sids]):[]);
                foreach($screens as $sc)db()->insert("INSERT INTO `screen_commands`(`screen_id`,`command`,`payload`) VALUES(?,?,?)",[$sc['id'],'alert',json_encode(['alert_id'=>$id])]);
                actLog('alert_sent','alert',$id,"Alert: $title → $target");
                $msg=['type'=>'success','text'=>"Alert sent to ".count($screens)." screen(s)!"];
            }
        }elseif($act==='stop_alert'){
            $id=(int)$_POST['id'];
            $alert=db()->row("SELECT * FROM `alerts` WHERE `id`=?",[$id]);
            db()->run("UPDATE `alerts` SET `status`='inactive' WHERE `id`=?",[$id]);
            notifyScreensContentUpdate(affectedAlertScreens($alert));
            $msg=['type'=>'success','text'=>'Alert stopped and screens notified'];
        }elseif($act==='delete_alert'){
            $id=(int)$_POST['id'];
            $alert=db()->row("SELECT * FROM `alerts` WHERE `id`=?",[$id]);
            db()->run("DELETE FROM `alerts` WHERE `id`=?",[$id]);
            notifyScreensContentUpdate(affectedAlertScreens($alert));
            $msg=['type'=>'success','text'=>'Alert deleted and screens notified'];
        }elseif($act==='stop_screen'){
            $sid=(int)$_POST['screen_id'];
            db()->run("UPDATE `screens` SET `is_stopped`=1,`status`='stopped' WHERE `id`=?",[$sid]);
            db()->insert("INSERT INTO `screen_commands`(`screen_id`,`command`) VALUES(?,'stop')",[$sid]);
            $n=db()->row("SELECT `name` FROM `screens` WHERE `id`=?",[$sid])['name']??'';
            actLog('screen_stopped','screen',$sid,"Stopped: $n");
            $msg=['type'=>'success','text'=>"Screen '$n' stopped"];
        }elseif($act==='resume_screen'){
            $sid=(int)$_POST['screen_id'];
            db()->run("UPDATE `screens` SET `is_stopped`=0,`status`='offline' WHERE `id`=?",[$sid]);
            db()->insert("INSERT INTO `screen_commands`(`screen_id`,`command`) VALUES(?,'resume')",[$sid]);
            $n=db()->row("SELECT `name` FROM `screens` WHERE `id`=?",[$sid])['name']??'';
            actLog('screen_resumed','screen',$sid,"Resumed: $n");
            $msg=['type'=>'success','text'=>"Screen '$n' resumed"];
        }elseif($act==='stop_all'){
            db()->exec("UPDATE `screens` SET `is_stopped`=1,`status`='stopped'");
            foreach(db()->rows("SELECT `id` FROM `screens`") as $sc)
                db()->insert("INSERT INTO `screen_commands`(`screen_id`,`command`) VALUES(?,'stop')",[$sc['id']]);
            actLog('screens_all_stopped',null,null,'All screens stopped');
            $msg=['type'=>'success','text'=>'⛔ ALL screens stopped immediately!'];
        }elseif($act==='resume_all'){
            db()->exec("UPDATE `screens` SET `is_stopped`=0,`status`='offline'");
            foreach(db()->rows("SELECT `id` FROM `screens`") as $sc)
                db()->insert("INSERT INTO `screen_commands`(`screen_id`,`command`) VALUES(?,'resume')",[$sc['id']]);
            actLog('screens_all_resumed',null,null,'All screens resumed');
            $msg=['type'=>'success','text'=>'✅ ALL screens resumed!'];
        }
    }
}
$alerts=db()->rows("SELECT a.*,u.name as sender FROM `alerts` a LEFT JOIN `users` u ON a.created_by=u.id ORDER BY a.created_at DESC LIMIT 60");
$screens=db()->rows("SELECT * FROM `screens` ORDER BY `name`");
$active_count=db()->row("SELECT COUNT(*) as c FROM `alerts` WHERE `status`='active'")['c'];
?>
<div class="page-header">
  <div>
    <div class="page-title"><i class="fas fa-bell" style="color:var(--red)"></i> Alerts & Screen Control</div>
    <div style="font-size:12px;color:var(--text2);margin-top:2px">Send emergency alerts, broadcast messages &amp; control any screen instantly</div>
  </div>
  <button class="btn btn-danger" onclick="showModal('alertModal')"><i class="fas fa-bullhorn"></i> Send Alert / Message</button>
</div>
<?php if($msg):?><div class="alert alert-<?=$msg['type']?>"><i class="fas fa-<?=$msg['type']==='success'?'check':'exclamation'?>-circle"></i><?=clean($msg['text'])?></div><?php endif;?>

<!-- Emergency Stop All -->
<div class="card" style="margin-bottom:18px;border-color:rgba(239,68,68,.35);background:rgba(239,68,68,.04)">
  <div class="card-header"><h3 style="color:var(--red)"><i class="fas fa-power-off"></i> Emergency Screen Control — ALL SCREENS</h3></div>
  <div class="card-body" style="display:flex;gap:12px;flex-wrap:wrap;align-items:center">
    <form method="post" style="display:inline" onsubmit="return confirm('⛔ STOP ALL screens now?')">
      <input type="hidden" name="action" value="stop_all"><input type="hidden" name="_csrf" value="<?=csrfToken()?>">
      <button type="submit" class="btn btn-danger" style="font-size:15px;padding:10px 22px"><i class="fas fa-stop-circle"></i> STOP ALL SCREENS</button>
    </form>
    <form method="post" style="display:inline" onsubmit="return confirm('▶️ Resume ALL screens?')">
      <input type="hidden" name="action" value="resume_all"><input type="hidden" name="_csrf" value="<?=csrfToken()?>">
      <button type="submit" class="btn btn-success" style="font-size:15px;padding:10px 22px"><i class="fas fa-play-circle"></i> RESUME ALL SCREENS</button>
    </form>
    <span style="font-size:12px;color:var(--text2);padding:8px 12px;background:var(--bg2);border-radius:6px;border:1px solid var(--border)">
      <?=array_sum(array_column($screens,'is_stopped'))?> stopped / <?=count($screens)?> total screens
    </span>
  </div>
</div>

<!-- Per Screen Control -->
<div class="card" style="margin-bottom:18px">
  <div class="card-header"><h3><i class="fas fa-desktop"></i> Individual Screen Control</h3></div>
  <div class="table-wrap">
    <table>
      <thead><tr><th>Screen</th><th>Status</th><th>Location</th><th>Last Seen</th><th>Stop / Resume</th></tr></thead>
      <tbody>
      <?php foreach($screens as $sc):?>
      <tr>
        <td style="font-weight:600;color:var(--text)"><?=clean($sc['name'])?></td>
        <td>
          <?php if($sc['is_stopped']):?>
          <span class="screen-stopped-badge"><i class="fas fa-stop-circle"></i> STOPPED</span>
          <?php else:?>
          <span class="badge badge-<?=$sc['status']?>"><?=strtoupper($sc['status'])?></span>
          <?php endif;?>
        </td>
        <td style="font-size:12px;color:var(--text2)"><?=$sc['location']?clean($sc['location']):'-'?></td>
        <td style="font-size:12px;color:var(--text2)"><?=$sc['last_ping']?ago($sc['last_ping']):'Never'?></td>
        <td style="display:flex;gap:6px">
          <?php if(!$sc['is_stopped']):?>
          <form method="post" onsubmit="return confirm('Stop this screen?')">
            <input type="hidden" name="action" value="stop_screen"><input type="hidden" name="screen_id" value="<?=$sc['id']?>"><input type="hidden" name="_csrf" value="<?=csrfToken()?>">
            <button type="submit" class="btn btn-danger btn-sm"><i class="fas fa-stop"></i> Stop</button>
          </form>
          <?php else:?>
          <form method="post">
            <input type="hidden" name="action" value="resume_screen"><input type="hidden" name="screen_id" value="<?=$sc['id']?>"><input type="hidden" name="_csrf" value="<?=csrfToken()?>">
            <button type="submit" class="btn btn-success btn-sm"><i class="fas fa-play"></i> Resume</button>
          </form>
          <?php endif;?>
          <a href="<?=SITE_URL?>/alerts.php?quick_alert=<?=$sc['id']?>" class="btn btn-warning btn-sm" onclick="openAlertForScreen(<?=$sc['id']?>,'<?=clean($sc['name'])?>');return false"><i class="fas fa-bell"></i> Alert</a>
        </td>
      </tr>
      <?php endforeach;?>
      </tbody>
    </table>
  </div>
</div>

<!-- Alert History -->
<div class="card">
  <div class="card-header">
    <h3><i class="fas fa-history"></i> Alert History</h3>
    <?php if($active_count>0):?>
    <span style="background:rgba(239,68,68,.15);color:var(--red);padding:3px 12px;border-radius:12px;font-size:12px;font-weight:700;animation:pulse 1.5s infinite"><?=$active_count?> ACTIVE</span>
    <?php endif;?>
  </div>
  <?php if(empty($alerts)):?>
  <div class="empty-state"><div class="empty-icon"><i class="fas fa-bell-slash"></i></div><div class="empty-title">No alerts sent yet</div></div>
  <?php else:?>
  <div class="table-wrap">
    <table>
      <thead><tr><th>Alert / Message</th><th>Type</th><th>Target</th><th>Duration</th><th>Expires</th><th>Sent By</th><th>Status</th><th>Action</th></tr></thead>
      <tbody>
      <?php foreach($alerts as $a):
        $ticons=['emergency'=>'fa-exclamation-triangle','warning'=>'fa-exclamation-circle','info'=>'fa-info-circle','ticker'=>'fa-newspaper','fullscreen'=>'fa-expand'];
        $tcolors=['emergency'=>'var(--red)','warning'=>'var(--yellow)','info'=>'var(--blue)','ticker'=>'var(--purple)','fullscreen'=>'var(--accent)'];
        $icon=$ticons[$a['type']]??'fa-bell'; $color=$tcolors[$a['type']]??'var(--text2)';
      ?>
      <tr>
        <td>
          <div style="display:flex;align-items:center;gap:8px">
            <div style="width:10px;height:10px;border-radius:2px;background:<?=clean($a['bg_color'])?>;flex-shrink:0"></div>
            <div>
              <div style="font-weight:600;color:var(--text)"><?=clean($a['title'])?></div>
              <div style="font-size:11px;color:var(--text2);max-width:220px;overflow:hidden;text-overflow:ellipsis;white-space:nowrap"><?=clean($a['message'])?></div>
            </div>
          </div>
        </td>
        <td><span style="color:<?=$color?>;font-size:12px"><i class="fas <?=$icon?>"></i> <?=ucfirst($a['type'])?></span></td>
        <td style="font-size:12px"><?=$a['target']==='all'?'<span style="color:var(--accent)"><i class="fas fa-broadcast-tower"></i> All</span>':'<span style="color:var(--blue)">Selected</span>'?></td>
        <td style="font-size:12px;color:var(--text2)"><?=$a['duration']?>s</td>
        <td style="font-size:12px;color:var(--text2)"><?=$a['show_until']?date('d M H:i',strtotime($a['show_until'])):'Manual'?></td>
        <td style="font-size:12px;color:var(--text2)"><?=clean($a['sender']??'System')?></td>
        <td>
          <?php if($a['status']==='active'):?>
          <span class="badge badge-online" style="animation:pulse 1.5s infinite">ACTIVE</span>
          <?php else:?>
          <span class="badge badge-inactive"><?=strtoupper($a['status'])?></span>
          <?php endif;?>
        </td>
        <td>
          <div class="action-menu">
            <button class="action-menu-btn" onclick="toggleActionMenu(this)"><i class="fas fa-ellipsis-v"></i></button>
            <div class="action-dropdown">
              <?php if($a['status']==='active'):?>
              <form method="post" style="display:contents">
                <input type="hidden" name="action" value="stop_alert"><input type="hidden" name="id" value="<?=$a['id']?>"><input type="hidden" name="_csrf" value="<?=csrfToken()?>">
                <button type="submit"><i class="fas fa-stop"></i> Stop Alert</button>
              </form>
              <?php endif;?>
              <form method="post" style="display:contents" onsubmit="return confirm('Delete?')">
                <input type="hidden" name="action" value="delete_alert"><input type="hidden" name="id" value="<?=$a['id']?>"><input type="hidden" name="_csrf" value="<?=csrfToken()?>">
                <button type="submit" class="danger"><i class="fas fa-trash"></i> Delete</button>
              </form>
            </div>
          </div>
        </td>
      </tr>
      <?php endforeach;?>
      </tbody>
    </table>
  </div>
  <?php endif;?>
</div>

<!-- Send Alert Modal -->
<div class="overlay" id="alertModal">
  <div class="modal modal-lg">
    <div class="modal-hdr">
      <div class="modal-title-old"><i class="fas fa-bullhorn" style="color:var(--red)"></i> Send Alert / Broadcast Message</div>
      <button class="modal-x" onclick="hideModal('alertModal')">&times;</button>
    </div>
    <form method="post">
      <input type="hidden" name="action" value="create"><input type="hidden" name="_csrf" value="<?=csrfToken()?>">
      <div class="modal-body">
        <!-- Alert Type -->
        <div class="form-group">
          <label class="form-label">Alert Type</label>
          <div style="display:grid;grid-template-columns:repeat(5,1fr);gap:8px">
            <?php foreach(['emergency'=>['🚨','Emergency','#dc2626'],'warning'=>['⚠️','Warning','#d97706'],'info'=>['ℹ️','Info','#2563eb'],'ticker'=>['📰','Ticker','#7c3aed'],'fullscreen'=>['📺','Fullscreen','#ea580c']] as $k=>$v):?>
            <label style="cursor:pointer">
              <input type="radio" name="alert_type" value="<?=$k?>" <?=$k==='emergency'?'checked':''?> style="display:none" onchange="setAlertStyle('<?=$k?>','<?=$v[2]?>')">
              <div class="alert-type-btn alert-type-<?=$k?>" id="atype-<?=$k?>" style="padding:10px 6px;text-align:center;border-radius:8px;border:2px solid transparent;transition:all .2s;cursor:pointer;<?=$k==='emergency'?'border-color:'.$v[2].';background:rgba(220,38,38,.1)':''?>">
                <div style="font-size:22px;margin-bottom:4px"><?=$v[0]?></div>
                <div style="font-size:11px;font-weight:600"><?=$v[1]?></div>
              </div>
            </label>
            <?php endforeach;?>
          </div>
          <div style="font-size:11px;color:var(--text2);margin-top:8px" id="type-hint">
            🚨 <strong>Emergency</strong>: Full screen takeover with red background
          </div>
        </div>
        <div class="form-row">
          <div class="form-group">
            <label class="form-label">Title *</label>
            <input type="text" name="title" class="form-control" placeholder="e.g. FIRE DRILL" required>
          </div>
          <div class="form-group">
            <label class="form-label">Display Duration (seconds)</label>
            <input type="number" name="duration" class="form-control" value="30" min="5" max="3600">
          </div>
        </div>
        <div class="form-group">
          <label class="form-label">Message *</label>
          <textarea name="message" class="form-control" rows="3" placeholder="Your message here..." required></textarea>
        </div>
        <div class="form-row">
          <div class="form-group">
            <label class="form-label">Background Color</label>
            <div style="display:flex;align-items:center;gap:8px">
              <input type="color" name="bg_color" id="bgColor" value="#dc2626" class="form-control" style="width:60px;height:38px;padding:2px;cursor:pointer">
              <input type="text" id="bgColorText" value="#dc2626" class="form-control" style="flex:1" oninput="document.getElementById('bgColor').value=this.value">
            </div>
          </div>
          <div class="form-group">
            <label class="form-label">Text Color</label>
            <div style="display:flex;align-items:center;gap:8px">
              <input type="color" name="text_color" id="txtColor" value="#ffffff" class="form-control" style="width:60px;height:38px;padding:2px;cursor:pointer">
              <input type="text" id="txtColorText" value="#ffffff" class="form-control" style="flex:1" oninput="document.getElementById('txtColor').value=this.value">
            </div>
          </div>
        </div>
        <div class="form-row">
          <div class="form-group">
            <label class="form-label">Auto-expire after (minutes, 0=manual)</label>
            <input type="number" name="show_minutes" class="form-control" value="0" min="0">
          </div>
          <div class="form-group">
            <label class="form-label">Target</label>
            <select name="target" class="form-control" id="targetSel" onchange="toggleScreenSelect()">
              <option value="all">All Screens (<?=count($screens)?>)</option>
              <option value="selected">Selected Screens</option>
            </select>
          </div>
        </div>
        <div class="form-group" id="screenSelectGroup" style="display:none">
          <label class="form-label">Select Screens</label>
          <div style="border:1px solid var(--border);border-radius:var(--radius-sm);max-height:160px;overflow-y:auto;padding:8px">
            <?php foreach($screens as $sc):?>
            <label style="display:flex;align-items:center;gap:8px;padding:5px;cursor:pointer;border-radius:4px" onmouseover="this.style.background='var(--bg4)'" onmouseout="this.style.background=''">
              <input type="checkbox" name="screen_ids[]" value="<?=$sc['id']?>">
              <span style="font-size:13px"><?=clean($sc['name'])?></span>
              <span class="badge badge-<?=$sc['status']?>" style="margin-left:auto"><?=$sc['status']?></span>
            </label>
            <?php endforeach;?>
          </div>
        </div>
        <!-- Preview -->
        <div id="alertPreview" style="border:1px solid var(--border);border-radius:8px;padding:16px;margin-top:10px;text-align:center;background:#dc2626;color:#fff;transition:all .3s">
          <div style="font-size:28px;margin-bottom:8px">🚨</div>
          <div id="prev-title" style="font-size:18px;font-weight:700">Alert Title</div>
          <div id="prev-msg" style="font-size:13px;margin-top:6px;opacity:.9">Your message will appear here</div>
        </div>
      </div>
      <div class="modal-foot">
        <button type="button" class="btn btn-secondary" onclick="hideModal('alertModal')">Cancel</button>
        <button type="submit" class="btn btn-danger"><i class="fas fa-paper-plane"></i> Send Alert Now</button>
      </div>
    </form>
  </div>
</div>

<script>
function toggleScreenSelect(){
  document.getElementById('screenSelectGroup').style.display=document.getElementById('targetSel').value==='selected'?'block':'none';
}
const typeHints={emergency:'🚨 <strong>Emergency</strong>: Full screen takeover',warning:'⚠️ <strong>Warning</strong>: Banner at top of screen',info:'ℹ️ <strong>Info</strong>: Info banner at top',ticker:'📰 <strong>Ticker</strong>: Scrolling text at bottom',fullscreen:'📺 <strong>Fullscreen</strong>: Full screen message'};
const typeIcons={emergency:'🚨',warning:'⚠️',info:'ℹ️',ticker:'📰',fullscreen:'📺'};
const typeBg={emergency:'#dc2626',warning:'#d97706',info:'#1d4ed8',ticker:'#7c3aed',fullscreen:'#ea580c'};
function setAlertStyle(type,color){
  document.querySelectorAll('.alert-type-btn').forEach(b=>{b.style.borderColor='transparent';b.style.background='transparent';});
  const btn=document.getElementById('atype-'+type);
  if(btn){btn.style.borderColor=color;btn.style.background=`${color}22`;}
  document.getElementById('type-hint').innerHTML=typeHints[type]||'';
  document.getElementById('alertPreview').querySelector('div').textContent=typeIcons[type]||'📢';
  document.getElementById('bgColor').value=typeBg[type]||'#dc2626';
  document.getElementById('bgColorText').value=typeBg[type]||'#dc2626';
  document.getElementById('alertPreview').style.background=typeBg[type]||'#dc2626';
  updatePreview();
}
document.querySelectorAll('.alert-type-btn').forEach(btn=>{
  btn.addEventListener('click',function(){
    const radio=this.closest('label').querySelector('input');
    radio.checked=true; radio.dispatchEvent(new Event('change'));
  });
});
document.getElementById('bgColor').addEventListener('input',function(){
  document.getElementById('bgColorText').value=this.value;
  document.getElementById('alertPreview').style.background=this.value;
});
document.getElementById('txtColor').addEventListener('input',function(){
  document.getElementById('txtColorText').value=this.value;
  document.getElementById('alertPreview').style.color=this.value;
});
document.querySelector('[name="title"]')?.addEventListener('input',function(){document.getElementById('prev-title').textContent=this.value||'Alert Title';});
document.querySelector('[name="message"]')?.addEventListener('input',function(){document.getElementById('prev-msg').textContent=this.value||'Your message will appear here';});
function updatePreview(){
  document.getElementById('alertPreview').style.background=document.getElementById('bgColor').value;
  document.getElementById('alertPreview').style.color=document.getElementById('txtColor').value;
}
function openAlertForScreen(id,name){
  showModal('alertModal');
  document.getElementById('targetSel').value='selected';
  toggleScreenSelect();
  document.querySelectorAll('[name="screen_ids[]"]').forEach(cb=>cb.checked=false);
  const cb=document.querySelector(`[name="screen_ids[]"][value="${id}"]`);
  if(cb)cb.checked=true;
}
</script>
<?php require_once __DIR__.'/includes/footer.php';?>
