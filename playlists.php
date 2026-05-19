<?php
require_once __DIR__ . '/includes/header.php';
$msg = '';

if ($_SERVER['REQUEST_METHOD'] === 'POST') {
    if (!verifyCsrf($_POST['_csrf'] ?? '')) { $msg = ['type'=>'danger','text'=>'Invalid request']; }
    else {
        $act = $_POST['action'] ?? '';
        if ($act === 'create') {
            $name = trim($_POST['name'] ?? '');
            $desc = trim($_POST['description'] ?? '');
            $loop_val = isset($_POST['loop_playlist']) ? 1 : 0;
            $shuffle = isset($_POST['shuffle']) ? 1 : 0;
            if ($name) {
                $pid = db()->insert(
                    "INSERT INTO `playlists` (`name`, `description`, `loop_pl`, `shuffle`, `created_by`) VALUES (?,?,?,?,?)",
                    [$name, $desc, $loop_val, $shuffle, $_user['id']]
                );
                $items = json_decode($_POST['items'] ?? '[]', true);
                foreach ($items as $i => $item) {
                    if (!empty($item['media_id'])) {
                        db()->insert(
                            "INSERT INTO `playlist_items` (`playlist_id`, `media_id`, `sort_order`, `duration`) VALUES (?,?,?,?)",
                            [$pid, $item['media_id'], $i, $item['duration'] ?? 10]
                        );
                    }
                }
                actLog('playlist_created', 'playlist', $pid, "Created: $name");
                $msg = ['type'=>'success','text'=>"Playlist '$name' created!"];
            } else { $msg = ['type'=>'danger','text'=>'Name required']; }
        } elseif ($act === 'delete') {
            $id = (int)$_POST['id'];
            db()->run("DELETE FROM `playlists` WHERE `id`=?", [$id]);
            $msg = ['type'=>'success','text'=>'Playlist deleted'];
        }
    }
}

$playlists = db()->rows("SELECT p.*, COUNT(pi.id) as item_count FROM `playlists` p LEFT JOIN `playlist_items` pi ON p.id = pi.playlist_id GROUP BY p.id ORDER BY p.created_at DESC");
$all_media = db()->rows("SELECT `id`, `name`, `type`, `duration` FROM `media` ORDER BY `name`");
?>

<div class="page-header">
  <div class="page-title"><i class="fas fa-list-ul" style="color:var(--accent)"></i> Playlists</div>
  <button class="btn btn-primary" onclick="showModal('createPlaylistModal')"><i class="fas fa-plus"></i> Create Playlist</button>
</div>

<?php if ($msg): ?>
<div class="alert alert-<?= $msg['type'] ?>"><i class="fas fa-info-circle"></i> <?= clean($msg['text']) ?></div>
<?php endif; ?>

<?php if (empty($playlists)): ?>
<div class="card">
  <div class="empty-state">
    <div class="empty-icon"><i class="fas fa-list-ul"></i></div>
    <div class="empty-title">No playlists yet</div>
    <div class="empty-text">Create a playlist to group your media content</div>
    <br><button class="btn btn-primary" onclick="showModal('createPlaylistModal')">Create Playlist</button>
  </div>
</div>
<?php else: ?>
<div class="card">
  <div class="table-wrap">
    <table>
      <thead><tr><th>Name</th><th>Items</th><th>Loop</th><th>Shuffle</th><th>Created</th><th>Action</th></tr></thead>
      <tbody>
      <?php foreach ($playlists as $p): ?>
      <tr>
        <td>
          <div style="font-weight:600;color:var(--text)"><?= clean($p['name']) ?></div>
          <?php if ($p['description']): ?><div style="font-size:11px;color:var(--text2)"><?= clean($p['description']) ?></div><?php endif; ?>
        </td>
        <td><span style="background:rgba(249,115,22,0.1);color:var(--accent);padding:3px 10px;border-radius:12px;font-size:12px;font-weight:600;"><?= $p['item_count'] ?> items</span></td>
        <td><?= $p['loop_pl'] ? '<i class="fas fa-check" style="color:var(--green)"></i>' : '<i class="fas fa-times" style="color:var(--text2)"></i>' ?></td>
        <td><?= $p['shuffle'] ? '<i class="fas fa-check" style="color:var(--green)"></i>' : '<i class="fas fa-times" style="color:var(--text2)"></i>' ?></td>
        <td style="font-size:12px;color:var(--text2)"><?= date('d M Y', strtotime($p['created_at'])) ?></td>
        <td>
          <div class="action-menu">
            <button class="action-menu-btn" onclick="toggleActionMenu(this)"><i class="fas fa-ellipsis-v"></i></button>
            <div class="action-dropdown">
              <a href="playlist-edit.php?id=<?= $p['id'] ?>"><i class="fas fa-edit"></i> Edit Items</a>
              <form method="post" style="display:contents" onsubmit="return confirm('Delete this playlist?')">
                <input type="hidden" name="action" value="delete">
                <input type="hidden" name="id" value="<?= $p['id'] ?>">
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

<!-- Create Modal -->
<div class="overlay" id="createPlaylistModal">
  <div class="modal modal-lg">
    <div class="modal-hdr">
      <div class="modal-title-old"><i class="fas fa-plus"></i> Create Playlist</div>
      <button class="modal-x" onclick="hideModal('createPlaylistModal')">&times;</button>
    </div>
    <form method="post" id="playlistForm">
      <input type="hidden" name="action" value="create">
      <input type="hidden" name="_csrf" value="<?= csrfToken() ?>">
      <input type="hidden" name="items" id="playlistItemsJson" value="[]">
      <div class="modal-body">
        <div class="form-row">
          <div class="form-group">
            <label class="form-label">Playlist Name *</label>
            <input type="text" name="name" class="form-control" placeholder="e.g. Morning Content" required>
          </div>
          <div class="form-group">
            <label class="form-label">Options</label>
            <div style="display:flex;gap:16px;margin-top:8px;">
              <label class="checkbox-wrap"><input type="checkbox" name="loop_playlist" checked> Loop</label>
              <label class="checkbox-wrap"><input type="checkbox" name="shuffle"> Shuffle</label>
            </div>
          </div>
        </div>
        <div class="form-group">
          <label class="form-label">Description</label>
          <input type="text" name="description" class="form-control" placeholder="Optional">
        </div>
        <div class="form-group">
          <label class="form-label">Add Media</label>
          <div style="display:flex;gap:8px;margin-bottom:10px;">
            <select class="form-control" id="mediaSelect">
              <option value="">-- Select Media --</option>
              <?php foreach ($all_media as $m): ?>
              <option value="<?= $m['id'] ?>" data-name="<?= clean($m['name']) ?>" data-type="<?= $m['type'] ?>" data-dur="<?= $m['duration'] ?>">
                [<?= strtoupper($m['type']) ?>] <?= clean($m['name']) ?>
              </option>
              <?php endforeach; ?>
            </select>
            <button type="button" class="btn btn-secondary" onclick="addToPlaylist()"><i class="fas fa-plus"></i> Add</button>
          </div>
          <div class="playlist-items-list" id="playlistItems">
            <div style="text-align:center;padding:20px;color:var(--text2);font-size:13px;">No items yet</div>
          </div>
        </div>
      </div>
      <div class="modal-foot">
        <button type="button" class="btn btn-secondary" onclick="hideModal('createPlaylistModal')">Cancel</button>
        <button type="submit" class="btn btn-primary"><i class="fas fa-save"></i> Create</button>
      </div>
    </form>
  </div>
</div>

<script>
let playlistItems = [];
function addToPlaylist() {
  const sel = document.getElementById('mediaSelect');
  const opt = sel.options[sel.selectedIndex];
  if (!opt.value) { showToast('Select a media file','error'); return; }
  playlistItems.push({ media_id: opt.value, name: opt.dataset.name, type: opt.dataset.type, duration: parseInt(opt.dataset.dur)||10 });
  renderPlaylistItems();
  sel.selectedIndex = 0;
}
function removePlaylistItem(i) { playlistItems.splice(i,1); renderPlaylistItems(); }
function renderPlaylistItems() {
  const c = document.getElementById('playlistItems');
  if (!playlistItems.length) { c.innerHTML='<div style="text-align:center;padding:20px;color:var(--text2);">No items yet</div>'; return; }
  const icons={image:'fa-image',video:'fa-video',webpage:'fa-globe'};
  const colors={image:'var(--accent)',video:'#8b5cf6',webpage:'var(--green)'};
  c.innerHTML = playlistItems.map((item,i) => `
    <div class="playlist-item-row">
      <span style="color:${colors[item.type]||'var(--accent)'}"><i class="fas ${icons[item.type]||'fa-file'}"></i></span>
      <div style="flex:1"><div style="font-size:13px;font-weight:500;color:var(--text)">${item.name}</div></div>
      <input type="number" value="${item.duration}" min="1" style="width:70px;padding:4px 8px;background:var(--bg2);border:1px solid var(--border);border-radius:4px;color:var(--text);font-size:12px;" onchange="playlistItems[${i}].duration=parseInt(this.value)||10">
      <span style="font-size:11px;color:var(--text2)">sec</span>
      <button type="button" onclick="removePlaylistItem(${i})" style="background:none;border:none;color:var(--red);cursor:pointer;"><i class="fas fa-times"></i></button>
    </div>`).join('');
  document.getElementById('playlistItemsJson').value = JSON.stringify(playlistItems);
}
document.getElementById('playlistForm').addEventListener('submit', function() {
  document.getElementById('playlistItemsJson').value = JSON.stringify(playlistItems);
});
</script>
<?php layout_foot(); ?>
