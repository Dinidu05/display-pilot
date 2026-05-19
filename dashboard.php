<?php
require_once __DIR__.'/includes/layout.php';
require_once __DIR__.'/includes/db.php';
require_once __DIR__.'/includes/functions.php';
layout_head('Dashboard');
global $_user;
$s=dashStats();
$scr=db()->rows("SELECT * FROM screens ORDER BY updated_at DESC LIMIT 6");
$med=db()->rows("SELECT * FROM media ORDER BY created_at DESC LIMIT 5");
$log=db()->rows("SELECT l.*,u.name AS uname FROM activity_logs l LEFT JOIN users u ON l.user_id=u.id ORDER BY l.created_at DESC LIMIT 10");
$alr=db()->rows("SELECT * FROM alerts WHERE status='active' ORDER BY created_at DESC LIMIT 3");
?>
<div class="page-hdr">
  <div><div class="page-title">Dashboard</div><div style="font-size:12px;color:var(--text2);margin-top:2px">Welcome back, <strong><?=clean($_user['name'])?></strong> · <?=date('l, d M Y')?></div></div>
  <div class="page-actions"><a href="alerts.php" class="btn btn-danger btn-sm"><i class="fas fa-bullhorn"></i>Send Alert</a><a href="screens.php" class="btn btn-primary"><i class="fas fa-plus"></i>Add Screen</a></div>
</div>
<?php if(!empty($alr)):?>
<div style="background:rgba(239,68,68,.08);border:1px solid rgba(239,68,68,.3);border-radius:8px;padding:12px 16px;margin-bottom:18px;display:flex;align-items:center;gap:12px;flex-wrap:wrap">
  <i class="fas fa-bell" style="color:var(--red);font-size:18px;animation:pulse 1.5s infinite;flex-shrink:0"></i>
  <div style="flex:1;font-size:13px"><strong style="color:var(--red)"><?=count($alr)?> Active Alert<?=count($alr)>1?'s':''?>:</strong>
  <?php foreach($alr as $i=>$a):?><?=$i?', ':''?><?=clean($a['title'])?><?php endforeach;?></div>
  <a href="alerts.php" class="btn btn-danger btn-sm">Manage</a>
</div>
<?php endif;?>
<div class="stats">
  <div class="stat green"><div class="stat-label"><i class="fas fa-desktop"></i> Online</div><div class="stat-val" data-s="screens_online"><?=$s['screens_online']?></div><div class="stat-sub">of <?=$s['screens_total']?> screens</div></div>
  <div class="stat red"><div class="stat-label"><i class="fas fa-times-circle"></i> Offline</div><div class="stat-val" data-s="screens_offline"><?=$s['screens_offline']?></div></div>
  <div class="stat yellow"><div class="stat-label"><i class="fas fa-pause-circle"></i> Stopped</div><div class="stat-val" data-s="screens_stopped"><?=$s['screens_stopped']?></div></div>
  <div class="stat blue"><div class="stat-label"><i class="fas fa-images"></i> Media</div><div class="stat-val" data-s="media_total"><?=$s['media_total']?></div><div class="stat-sub"><?=$s['media_images']?> img · <?=$s['media_videos']?> vid</div></div>
  <div class="stat"><div class="stat-label"><i class="fas fa-list-ul"></i> Playlists</div><div class="stat-val" data-s="playlists"><?=$s['playlists']?></div></div>
  <div class="stat purple"><div class="stat-label"><i class="fas fa-bell"></i> Alerts</div><div class="stat-val" data-s="alerts_active" style="color:<?=$s['alerts_active']>0?'var(--red)':'inherit'?>"><?=$s['alerts_active']?></div></div>
</div>
<div class="dash-grid">
<div>
  <div class="card" style="margin-bottom:18px">
    <div class="card-head"><h3><i class="fas fa-desktop" style="color:var(--accent)"></i> Screen Status</h3><a href="screens.php" class="btn btn-secondary btn-sm">View All</a></div>
    <?php if(empty($scr)):?>
    <div class="empty"><div class="empty-icon"><i class="fas fa-desktop"></i></div><div class="empty-title">No screens yet</div><a href="screens.php" class="btn btn-primary btn-sm" style="margin-top:12px">Add Screen</a></div>
    <?php else:?>
    <div class="tbl-wrap"><table><thead><tr><th>Screen</th><th>Status</th><th>Content</th><th>Last Ping</th></tr></thead><tbody>
    <?php foreach($scr as $sc): $st=($sc['is_stopped']??0)?'stopped':($sc['status']??'offline');?>
    <tr><td><div style="display:flex;align-items:center;gap:8px"><div class="scr-thumb"><i class="fas fa-tv"></i></div><div><div style="font-weight:600;color:var(--text)"><?=clean($sc['name'])?></div><div style="font-size:11px;color:var(--text2)"><?=clean($sc['resolution']??'1920x1080')?></div></div></div></td>
    <td><?php if($sc['is_stopped']??0):?><span class="badge badge-stopped">STOPPED</span><?php else:?><span class="badge badge-<?=$st?>"><?=strtoupper($st)?></span><?php endif;?></td>
    <td style="font-size:12px;color:var(--text2)"><?=(!empty($sc['current_media_id'])||!empty($sc['current_playlist_id']))?'Playing':'Idle'?></td>
    <td style="font-size:12px;color:var(--text2)"><?=$sc['last_ping']?ago($sc['last_ping']):'Never'?></td></tr>
    <?php endforeach;?>
    </tbody></table></div>
    <?php endif;?>
  </div>
  <div class="card">
    <div class="card-head"><h3><i class="fas fa-photo-film" style="color:var(--accent)"></i> Recent Media</h3><a href="media.php" class="btn btn-secondary btn-sm">View All</a></div>
    <?php if(empty($med)):?>
    <div class="empty"><div class="empty-icon"><i class="fas fa-images"></i></div><div class="empty-title">No media yet</div><a href="media.php" class="btn btn-primary btn-sm" style="margin-top:10px">Upload Media</a></div>
    <?php else:?>
    <div class="tbl-wrap"><table><thead><tr><th>Name</th><th>Type</th><th>Duration</th><th>Uploaded</th></tr></thead><tbody>
    <?php foreach($med as $m):?><tr><td style="font-weight:500;color:var(--text)"><?=clean($m['name'])?></td><td><span class="badge badge-<?=$m['type']?>"><?=strtoupper($m['type'])?></span></td><td style="font-size:12px;color:var(--text2)"><?=$m['duration']?>s</td><td style="font-size:12px;color:var(--text2)"><?=date('d M, H:i',strtotime($m['created_at']))?></td></tr><?php endforeach;?>
    </tbody></table></div>
    <?php endif;?>
  </div>
</div>
<div>
  <div class="card" style="margin-bottom:18px">
    <div class="card-head"><h3>Display Overview</h3></div>
    <div class="donut-wrap"><canvas id="dChart" style="width:130px;height:130px"></canvas>
    <div class="donut-legend">
      <div class="dl-item"><div class="dl-dot" style="background:var(--green)"></div>Online <strong data-s="screens_online"><?=$s['screens_online']?></strong></div>
      <div class="dl-item"><div class="dl-dot" style="background:var(--red)"></div>Offline <strong data-s="screens_offline"><?=$s['screens_offline']?></strong></div>
      <div class="dl-item"><div class="dl-dot" style="background:var(--yellow)"></div>Stopped <strong data-s="screens_stopped"><?=$s['screens_stopped']?></strong></div>
    </div></div>
  </div>
  <div class="card" style="margin-bottom:18px">
    <div class="card-head"><h3><i class="fas fa-bolt" style="color:var(--yellow)"></i> Quick Actions</h3></div>
    <div class="card-body" style="display:flex;flex-direction:column;gap:8px">
      <a href="alerts.php" class="btn btn-danger" style="justify-content:center"><i class="fas fa-bullhorn"></i>Emergency Alert</a>
      <a href="media.php" class="btn btn-secondary" style="justify-content:center"><i class="fas fa-upload"></i>Upload Media</a>
      <a href="playlists.php" class="btn btn-secondary" style="justify-content:center"><i class="fas fa-list-ul"></i>Create Playlist</a>
      <a href="schedules.php" class="btn btn-secondary" style="justify-content:center"><i class="fas fa-calendar-plus"></i>Add Schedule</a>
      <a href="<?=SITE_URL?>/player.php" target="_blank" class="btn btn-secondary" style="justify-content:center"><i class="fas fa-tv"></i>Open TV Player</a>
    </div>
  </div>
  <div class="card">
    <div class="card-head"><h3><i class="fas fa-history" style="color:var(--accent)"></i> Activity</h3></div>
    <div style="max-height:220px;overflow-y:auto">
    <?php if(empty($log)):?><div class="empty" style="padding:24px">No activity yet</div>
    <?php else: foreach($log as $l):?>
    <div style="padding:9px 16px;border-bottom:1px solid var(--border2);display:flex;gap:10px;align-items:flex-start">
      <div style="width:26px;height:26px;background:rgba(249,115,22,.12);border-radius:50%;display:flex;align-items:center;justify-content:center;font-size:11px;color:var(--accent);flex-shrink:0"><i class="fas fa-bolt"></i></div>
      <div style="flex:1;min-width:0"><div style="font-size:12px;color:var(--text);white-space:nowrap;overflow:hidden;text-overflow:ellipsis"><?=clean($l['details']??$l['action'])?></div><div style="font-size:10px;color:var(--text2)"><?=clean($l['uname']??'System')?> · <?=ago($l['created_at'])?></div></div>
    </div>
    <?php endforeach; endif;?>
    </div>
  </div>
</div>
</div>
<script>document.addEventListener('DOMContentLoaded',()=>{drawDonut('dChart',[<?=$s['screens_online']?>,<?=$s['screens_offline']?>,<?=$s['screens_stopped']?>],['#22c55e','#ef4444','#f59e0b']);});</script>
<?php layout_foot();?>
