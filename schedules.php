<?php
require_once __DIR__ . '/includes/header.php';
$msg = '';

if ($_SERVER['REQUEST_METHOD'] === 'POST') {
    if (!verifyCsrf($_POST['_csrf'] ?? '')) { $msg = ['type'=>'danger','text'=>'Invalid request']; }
    else {
        $act = $_POST['action'] ?? '';
        if ($act === 'create') {
            $name        = trim($_POST['name'] ?? '');
            $screen_id   = (int)$_POST['screen_id'];
            $ctype       = safeEnum($_POST['content_type']??'',['media','playlist'],'media');
            $media_id    = $ctype==='media' ? (int)$_POST['media_id'] : null;
            $playlist_id = $ctype==='playlist' ? (int)$_POST['playlist_id'] : null;
            $start_date  = preg_match('/^\d{4}-\d{2}-\d{2}$/',$_POST['start_date']??'')?$_POST['start_date']:date('Y-m-d');
            $end_date    = $_POST['end_date'] ?: null;
            $start_time  = $_POST['start_time'] ?? '00:00';
            $end_time    = $_POST['end_time'] ?? '23:59';
            $repeat_type = $_POST['repeat_type'] ?? 'none';
            $priority    = (int)($_POST['priority'] ?? 0);

            if (!$name || !$screen_id) {
                $msg = ['type'=>'danger','text'=>'Name and screen are required'];
            } else {
                $id = db()->insert(
                    "INSERT INTO `schedules` (`name`,`screen_id`,`content_type`,`media_id`,`playlist_id`,`start_date`,`end_date`,`start_time`,`end_time`,`repeat_type`,`priority`,`created_by`) VALUES (?,?,?,?,?,?,?,?,?,?,?,?)",
                    [$name,$screen_id,$ctype,$media_id,$playlist_id,$start_date,$end_date,$start_time,$end_time,$repeat_type,$priority,$_user['id']]
                );
                actLog('schedule_created','schedule',$id,"Created: $name");
                $msg = ['type'=>'success','text'=>"Schedule '$name' created!"];
            }
        } elseif ($act === 'delete') {
            $id = (int)$_POST['id'];
            db()->run("DELETE FROM `schedules` WHERE `id`=?",[$id]);
            $msg = ['type'=>'success','text'=>'Schedule deleted'];
        } elseif ($act === 'toggle') {
            $id = (int)$_POST['id'];
            db()->run("UPDATE `schedules` SET `status`=IF(`status`='active','inactive','active') WHERE `id`=?",[$id]);
            $msg = ['type'=>'success','text'=>'Status updated'];
        }
    }
}

$schedules   = db()->rows("SELECT s.*,sc.name as screen_name,m.name as media_name,p.name as playlist_name FROM `schedules` s LEFT JOIN `screens` sc ON s.screen_id=sc.id LEFT JOIN `media` m ON s.media_id=m.id LEFT JOIN `playlists` p ON s.playlist_id=p.id ORDER BY s.created_at DESC");
$all_screens  = db()->rows("SELECT `id`,`name` FROM `screens` ORDER BY `name`");
$all_media    = db()->rows("SELECT `id`,`name`,`type` FROM `media` ORDER BY `name`");
$all_playlists= db()->rows("SELECT `id`,`name` FROM `playlists` ORDER BY `name`");
$today = date('Y-m-d');
?>

<div class="page-header">
  <div class="page-title"><i class="fas fa-calendar-alt" style="color:var(--accent)"></i> Schedules</div>
  <button class="btn btn-primary" onclick="showModal('scheduleModal')"><i class="fas fa-plus"></i> New Schedule</button>
</div>

<?php if ($msg): ?>
<div class="alert alert-<?= $msg['type'] ?>"><i class="fas fa-info-circle"></i> <?= clean($msg['text']) ?></div>
<?php endif; ?>

<?php if (empty($schedules)): ?>
<div class="card">
  <div class="empty-state">
    <div class="empty-icon"><i class="fas fa-calendar-alt"></i></div>
    <div class="empty-title">No schedules yet</div>
    <div class="empty-text">Schedule content to play automatically on your screens</div>
    <br><button class="btn btn-primary" onclick="showModal('scheduleModal')">Create Schedule</button>
  </div>
</div>
<?php else: ?>
<div class="card">
  <div class="table-wrap">
    <table>
      <thead>
        <tr><th>Name</th><th>Screen</th><th>Content</th><th>Date Range (Dubai)</th><th>Time</th><th>Repeat</th><th>Status</th><th>Action</th></tr>
      </thead>
      <tbody>
      <?php foreach ($schedules as $s): ?>
      <tr>
        <td style="font-weight:600;color:var(--text)"><?= clean($s['name']) ?></td>
        <td style="font-size:12px"><?= $s['screen_name'] ? clean($s['screen_name']) : '<span style="color:var(--red)">Deleted</span>' ?></td>
        <td>
          <?php if ($s['content_type']==='media'): ?>
          <span class="badge badge-image"><?= $s['media_name'] ? clean($s['media_name']) : 'N/A' ?></span>
          <?php else: ?>
          <span class="badge badge-active"><?= $s['playlist_name'] ? clean($s['playlist_name']) : 'N/A' ?></span>
          <?php endif; ?>
        </td>
        <td style="font-size:12px;color:var(--text2)">
          <?= date('d M Y', strtotime($s['start_date'])) ?>
          <?= $s['end_date'] ? ' → '.date('d M Y',strtotime($s['end_date'])) : '' ?>
        </td>
        <td style="font-size:12px;color:var(--text2)"><?= substr($s['start_time'],0,5) ?> – <?= substr($s['end_time'],0,5) ?></td>
        <td style="font-size:12px;text-transform:capitalize;"><?= $s['repeat_type'] ?></td>
        <td>
          <form method="post" style="display:inline">
            <input type="hidden" name="action" value="toggle">
            <input type="hidden" name="id" value="<?= $s['id'] ?>">
            <input type="hidden" name="_csrf" value="<?= csrfToken() ?>">
            <button type="submit" class="badge badge-<?= $s['status']==='active'?'active':'inactive' ?>" style="border:none;cursor:pointer;"><?= strtoupper($s['status']) ?></button>
          </form>
        </td>
        <td>
          <div class="action-menu">
            <button class="action-menu-btn" onclick="toggleActionMenu(this)"><i class="fas fa-ellipsis-v"></i></button>
            <div class="action-dropdown">
              <form method="post" style="display:contents" onsubmit="return confirm('Delete?')">
                <input type="hidden" name="action" value="delete">
                <input type="hidden" name="id" value="<?= $s['id'] ?>">
                <input type="hidden" name="_csrf" value="<?= csrfToken() ?>">
                <button type="submit" class="danger"><i class="fas fa-trash"></i> Delete</button>
              </form>
            </div>
          </div>
        </td>
      </tr>
      <?php endforeach; ?>
      </tbody>
    </table>
  </div>
</div>
<?php endif; ?>

<!-- Schedule Modal -->
<div class="overlay" id="scheduleModal">
  <div class="modal modal-lg">
    <div class="modal-hdr">
      <div class="modal-title-old"><i class="fas fa-calendar-plus"></i> New Schedule</div>
      <button class="modal-x" onclick="hideModal('scheduleModal')">&times;</button>
    </div>
    <form method="post">
      <input type="hidden" name="action" value="create">
      <input type="hidden" name="_csrf" value="<?= csrfToken() ?>">
      <div class="modal-body">
        <div class="form-row">
          <div class="form-group">
            <label class="form-label">Schedule Name *</label>
            <input type="text" name="name" class="form-control" placeholder="e.g. Morning Ads" required>
          </div>
          <div class="form-group">
            <label class="form-label">Target Screen *</label>
            <select name="screen_id" class="form-control" required>
              <option value="">-- Select Screen --</option>
              <?php foreach ($all_screens as $sc): ?>
              <option value="<?= $sc['id'] ?>"><?= clean($sc['name']) ?></option>
              <?php endforeach; ?>
            </select>
          </div>
        </div>
        <div class="form-group">
          <label class="form-label">Content Type</label>
          <div style="display:flex;gap:20px;">
            <label class="checkbox-wrap"><input type="radio" name="content_type" value="media" checked onchange="toggleContent('media')"> Single Media File</label>
            <label class="checkbox-wrap"><input type="radio" name="content_type" value="playlist" onchange="toggleContent('playlist')"> Playlist</label>
          </div>
        </div>
        <div id="mediaDiv" class="form-group">
          <label class="form-label">Select Media</label>
          <select name="media_id" class="form-control">
            <option value="">-- Select Media --</option>
            <?php foreach ($all_media as $m): ?>
            <option value="<?= $m['id'] ?>">[<?= strtoupper($m['type']) ?>] <?= clean($m['name']) ?></option>
            <?php endforeach; ?>
          </select>
        </div>
        <div id="playlistDiv" class="form-group" style="display:none;">
          <label class="form-label">Select Playlist</label>
          <select name="playlist_id" class="form-control">
            <option value="">-- Select Playlist --</option>
            <?php foreach ($all_playlists as $p): ?>
            <option value="<?= $p['id'] ?>"><?= clean($p['name']) ?></option>
            <?php endforeach; ?>
          </select>
        </div>
        <div class="form-row">
          <div class="form-group">
            <label class="form-label">Start Date (Dubai)</label>
            <input type="date" name="start_date" class="form-control" value="<?= $today ?>" required>
          </div>
          <div class="form-group">
            <label class="form-label">End Date (optional)</label>
            <input type="date" name="end_date" class="form-control">
          </div>
        </div>
        <div class="form-row">
          <div class="form-group">
            <label class="form-label">Start Time</label>
            <input type="time" name="start_time" class="form-control" value="00:00">
          </div>
          <div class="form-group">
            <label class="form-label">End Time</label>
            <input type="time" name="end_time" class="form-control" value="23:59">
          </div>
        </div>
        <div class="form-row">
          <div class="form-group">
            <label class="form-label">Repeat</label>
            <select name="repeat_type" class="form-control">
              <option value="none">No Repeat</option>
              <option value="daily">Daily</option>
              <option value="weekly">Weekly</option>
              <option value="monthly">Monthly</option>
            </select>
          </div>
          <div class="form-group">
            <label class="form-label">Priority (higher = preferred)</label>
            <input type="number" name="priority" class="form-control" value="0" min="0" max="100">
          </div>
        </div>
      </div>
      <div class="modal-foot">
        <button type="button" class="btn btn-secondary" onclick="hideModal('scheduleModal')">Cancel</button>
        <button type="submit" class="btn btn-primary"><i class="fas fa-save"></i> Create Schedule</button>
      </div>
    </form>
  </div>
</div>
<script>
function toggleContent(type) {
  document.getElementById('mediaDiv').style.display    = type==='media'    ? 'block' : 'none';
  document.getElementById('playlistDiv').style.display = type==='playlist' ? 'block' : 'none';
}
</script>
<?php layout_foot(); ?>
