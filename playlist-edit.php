<?php
require_once __DIR__ . '/includes/header.php';
$id = (int)($_GET['id'] ?? 0);
if (!$id) { header('Location: playlists.php'); exit; }
$playlist = db()->row("SELECT * FROM `playlists` WHERE `id`=?",[$id]);
if (!$playlist) { header('Location: playlists.php'); exit; }
$items = db()->rows("SELECT pi.*,m.name,m.type,m.filename,m.url FROM `playlist_items` pi JOIN `media` m ON pi.media_id=m.id WHERE pi.playlist_id=? ORDER BY pi.sort_order",[$id]);
$all_media = db()->rows("SELECT `id`,`name`,`type`,`duration` FROM `media` ORDER BY `name`");
$msg = '';

if ($_SERVER['REQUEST_METHOD'] === 'POST') {
    if (!verifyCsrf($_POST['_csrf'] ??'')) { $msg=['type'=>'danger','text'=>'Invalid']; }
    else {
        $act = $_POST['action']??'';
        if ($act==='add_item') {
            $mid=(int)$_POST['media_id'];
            $dur=(int)($_POST['duration']??10);
            $order=count($items);
            db()->insert("INSERT INTO `playlist_items` (`playlist_id`,`media_id`,`sort_order`,`duration`) VALUES (?,?,?,?)",[$id,$mid,$order,$dur]);
            header("Location: playlist-edit.php?id=$id&saved=1"); exit;
        } elseif ($act==='remove_item') {
            $iid=(int)$_POST['item_id'];
            db()->run("DELETE FROM `playlist_items` WHERE `id`=? AND `playlist_id`=?",[$iid,$id]);
            header("Location: playlist-edit.php?id=$id&saved=1"); exit;
        }
    }
}
if (isset($_GET['saved'])) $msg=['type'=>'success','text'=>'Playlist updated!'];
?>
<div class="page-header">
  <div>
    <div class="page-title"><i class="fas fa-edit" style="color:var(--accent)"></i> Edit Playlist</div>
    <div style="font-size:13px;color:var(--text2)"><?= clean($playlist['name']) ?></div>
  </div>
  <a href="playlists.php" class="btn btn-secondary"><i class="fas fa-arrow-left"></i> Back</a>
</div>
<?php if ($msg): ?>
<div class="alert alert-<?= $msg['type'] ?>"><?= $msg['text'] ?></div>
<?php endif; ?>
<div style="display:grid;grid-template-columns:1fr 1fr;gap:20px;align-items:start;">
  <div class="card">
    <div class="card-header"><h3>Items (<?= count($items) ?>)</h3></div>
    <?php if (empty($items)): ?>
    <div class="empty-state" style="padding:30px"><div class="empty-icon"><i class="fas fa-list"></i></div><div class="empty-title">No items yet</div></div>
    <?php else: ?>
    <?php foreach ($items as $item): ?>
    <div class="playlist-item-row">
      <div style="font-size:16px;color:<?= $item['type']==='video'?'#8b5cf6':'var(--accent)' ?>">
        <i class="fas fa-<?= $item['type']==='image'?'image':($item['type']==='video'?'video':'globe') ?>"></i>
      </div>
      <div style="flex:1">
        <div style="font-weight:500;font-size:13px;color:var(--text)"><?= clean($item['name']) ?></div>
        <div style="font-size:11px;color:var(--text2)"><?= $item['duration'] ?>s &middot; <?= strtoupper($item['type']) ?></div>
      </div>
      <form method="post" onsubmit="return confirm('Remove?')">
        <input type="hidden" name="action" value="remove_item">
        <input type="hidden" name="item_id" value="<?= $item['id'] ?>">
        <input type="hidden" name="_csrf" value="<?= csrfToken() ?>">
        <button type="submit" class="btn-icon"><i class="fas fa-times" style="color:var(--red)"></i></button>
      </form>
    </div>
    <?php endforeach; ?>
    <?php endif; ?>
  </div>
  <div class="card">
    <div class="card-header"><h3>Add Media</h3></div>
    <div class="card-body">
      <form method="post">
        <input type="hidden" name="action" value="add_item">
        <input type="hidden" name="_csrf" value="<?= csrfToken() ?>">
        <div class="form-group">
          <label class="form-label">Media File</label>
          <select name="media_id" class="form-control" required>
            <option value="">-- Select --</option>
            <?php foreach ($all_media as $m): ?>
            <option value="<?= $m['id'] ?>">[<?= strtoupper($m['type']) ?>] <?= clean($m['name']) ?></option>
            <?php endforeach; ?>
          </select>
        </div>
        <div class="form-group">
          <label class="form-label">Duration (seconds)</label>
          <input type="number" name="duration" class="form-control" value="10" min="1">
        </div>
        <button type="submit" class="btn btn-primary" style="width:100%;justify-content:center;"><i class="fas fa-plus"></i> Add to Playlist</button>
      </form>
    </div>
  </div>
</div>
<?php layout_foot(); ?>
