<?php
require_once __DIR__ . '/includes/layout.php';
require_once __DIR__ . '/includes/db.php';
require_once __DIR__ . '/includes/functions.php';
layout_head('Media Library');
global $_user;

$tf  = $_GET['t'] ?? '';
$msg = null;

// ── Handle POST ──────────────────────────────────────────
if ($_SERVER['REQUEST_METHOD'] === 'POST') {
    $act = $_POST['act'] ?? '';

    if (!verifyCsrf($_POST['_csrf'] ?? '')) {
        $msg = ['type'=>'danger', 'text'=>'Security check failed. Please refresh and try again.'];
    } elseif ($act === 'upload_file') {
        // Normal file upload
        $mtype = in_array($_POST['mtype'] ?? '', ['image','video']) ? $_POST['mtype'] : 'image';
        $name  = trim($_POST['name'] ?? '');
        $dur   = max(1, (int)($_POST['duration'] ?? 10));

        if (empty($_FILES['file']['name'])) {
            $msg = ['type'=>'danger', 'text'=>'No file selected. Click the upload area and choose a file.'];
        } else {
            $res = uploadFile($_FILES['file'], $mtype);
            if (!$res['ok']) {
                $msg = ['type'=>'danger', 'text'=>$res['error']];
            } else {
                if (!$name) $name = pathinfo($_FILES['file']['name'], PATHINFO_FILENAME);
                db()->insert("INSERT INTO media(name,type,filename,file_size,duration,created_by) VALUES(?,?,?,?,?,?)",
                    [$name, $mtype, $res['filename'], $res['size'], $dur, $_user['id']]);
                actLog('media_upload', 'media', null, "Uploaded: $name (" . fmtBytes($res['size']) . ")");
                $msg = ['type'=>'success', 'text'=>"✅ '$name' uploaded successfully!"];
            }
        }
    } elseif ($act === 'add_link') {
        $url  = safeUrl($_POST['url'] ?? '');
        $name = trim($_POST['name'] ?? '');
        $dur  = max(5, (int)($_POST['duration'] ?? 30));
        if (!$url) {
            $msg = ['type'=>'danger', 'text'=>'URL is required.'];
        } else {
            if (!$name) $name = parse_url($url, PHP_URL_HOST) ?: $url;
            db()->insert("INSERT INTO media(name,type,url,duration,created_by) VALUES(?,?,?,?,?)",
                [$name, 'webpage', $url, $dur, $_user['id']]);
            $msg = ['type'=>'success', 'text'=>"Web link '$name' added!"];
        }
    } elseif ($act === 'edit') {
        $id  = (int)($_POST['id'] ?? 0);
        $n   = trim($_POST['name'] ?? '');
        $dur = max(1, (int)($_POST['duration'] ?? 10));
        if ($id && $n) {
            db()->run("UPDATE media SET name=?,duration=? WHERE id=?", [$n, $dur, $id]);
            $msg = ['type'=>'success', 'text'=>'Media updated.'];
        }
    } elseif ($act === 'delete') {
        $id = (int)($_POST['id'] ?? 0);
        $m  = db()->row("SELECT * FROM media WHERE id=?", [$id]);
        if ($m) {
            if ($m['filename'] && file_exists(UPLOAD_PATH . $m['filename'])) @unlink(UPLOAD_PATH . $m['filename']);
            db()->run("DELETE FROM media WHERE id=?", [$id]);
            db()->run("UPDATE screens SET current_media_id=NULL WHERE current_media_id=?", [$id]);
            db()->run("DELETE FROM playlist_items WHERE media_id=?", [$id]);
            $msg = ['type'=>'success', 'text'=>"'" . clean($m['name']) . "' deleted."];
        }
    } elseif ($act === 'push') {
        $mid = (int)($_POST['media_id'] ?? 0);
        $sid = (int)($_POST['screen_id'] ?? 0);
        if ($mid && $sid) {
            db()->run("UPDATE screens SET current_media_id=?,current_playlist_id=NULL WHERE id=?", [$mid,$sid]);
            db()->insert("INSERT INTO screen_commands(screen_id,command,payload) VALUES(?,?,?)",
                [$sid,'update_content',json_encode(['media_id'=>$mid])]);
            $sname = db()->row("SELECT name FROM screens WHERE id=?",[$sid])['name'] ?? 'screen';
            $msg = ['type'=>'success', 'text'=>"Pushed to '$sname' — updating live!"];
        }
    } elseif ($act === 'bulk_delete') {
        $ids = array_filter(array_map('intval', explode(',', $_POST['ids'] ?? '')));
        $cnt = 0;
        foreach ($ids as $id) {
            $m = db()->row("SELECT * FROM media WHERE id=?", [$id]);
            if ($m) {
                if ($m['filename'] && file_exists(UPLOAD_PATH . $m['filename'])) @unlink(UPLOAD_PATH . $m['filename']);
                db()->run("DELETE FROM media WHERE id=?", [$id]);
                db()->run("UPDATE screens SET current_media_id=NULL WHERE current_media_id=?", [$id]);
                db()->run("DELETE FROM playlist_items WHERE media_id=?", [$id]);
                $cnt++;
            }
        }
        $msg = ['type'=>'success', 'text'=>"$cnt item(s) deleted."];
    }
}

// ── Load data ─────────────────────────────────────────────
$where = ''; $params = [];
if ($tf && in_array($tf, ['image','video','webpage'])) { $where = "WHERE m.type=?"; $params[] = $tf; }
$media   = db()->rows("SELECT m.*,u.name AS uploader FROM media m LEFT JOIN users u ON m.created_by=u.id $where ORDER BY m.created_at DESC", $params);
$screens = db()->rows("SELECT id,name FROM screens ORDER BY name");
$csrf    = csrfToken();
?>

<div class="page-hdr">
  <div class="page-title"><i class="fas fa-photo-film" style="color:var(--accent)"></i><?= $tf ? ucfirst($tf).'s' : 'All Media' ?></div>
  <div class="page-actions">
    <button class="btn btn-danger btn-sm" id="bulkBtn" style="display:none" onclick="doBulk()"><i class="fas fa-trash"></i>Delete Selected</button>
    <button class="btn btn-primary" onclick="showModal('uploadModal')"><i class="fas fa-upload"></i>Upload / Add Media</button>
  </div>
</div>

<?php if ($msg): ?>
<div class="alert alert-<?= $msg['type'] ?>"><i class="fas fa-<?= $msg['type']==='success'?'check':'exclamation' ?>-circle"></i><span><?= $msg['text'] ?></span></div>
<?php endif; ?>

<!-- Filters -->
<div class="filters">
  <div class="search-wrap"><i class="fas fa-search"></i><input class="input" id="mSearch" placeholder="Search media…" style="width:220px;padding-left:34px"></div>
  <?php foreach ([''=>'All', 'image'=>'Images', 'video'=>'Videos', 'webpage'=>'Web Links'] as $k=>$l): ?>
  <a href="media.php<?= $k ? '?t='.$k : '' ?>" class="btn btn-sm <?= $tf===$k?'btn-primary':'btn-secondary' ?>"><?= $l ?></a>
  <?php endforeach; ?>
</div>

<!-- Table -->
<div class="card">
  <div class="card-head">
    <h3>Media Library (<?= count($media) ?> files)</h3>
    <span id="selInfo" style="font-size:12px;color:var(--text2)"></span>
  </div>
  <?php if (empty($media)): ?>
  <div class="empty"><div class="empty-icon"><i class="fas fa-images"></i></div><div class="empty-title">No media yet</div><div class="empty-sub">Upload images, videos or add web links</div><br><button class="btn btn-primary" style="margin-top:12px" onclick="showModal('uploadModal')">Upload Now</button></div>
  <?php else: ?>
  <div class="tbl-wrap">
    <table id="mTbl">
      <thead><tr>
        <th style="width:32px"><input type="checkbox" id="selAll" onchange="toggleAll(this)"></th>
        <th>Name</th><th>Type</th><th>Duration</th><th>Size</th><th>Uploaded (Dubai)</th><th style="width:50px">Action</th>
      </tr></thead>
      <tbody>
      <?php foreach ($media as $m): ?>
      <tr>
        <td><input type="checkbox" class="mck" value="<?= $m['id'] ?>" onchange="updBulk()"></td>
        <td>
          <div style="display:flex;align-items:center;gap:10px">
            <div class="media-icon">
              <?php if ($m['type']==='image' && $m['filename']): ?>
              <img src="<?= UPLOAD_URL . $m['filename'] ?>" class="media-thumb" alt="" loading="lazy" onerror="this.parentElement.innerHTML='<i class=\'fas fa-image\' style=\'color:var(--accent)\'></i>'">
              <?php elseif ($m['type']==='video'): ?>
              <i class="fas fa-video" style="color:var(--purple)"></i>
              <?php else: ?>
              <i class="fas fa-globe" style="color:var(--green)"></i>
              <?php endif; ?>
            </div>
            <div>
              <div style="font-weight:500;color:var(--text);max-width:200px;overflow:hidden;text-overflow:ellipsis;white-space:nowrap"><?= clean($m['name']) ?></div>
            </div>
          </div>
        </td>
        <td><span class="badge badge-<?= $m['type'] ?>"><?= strtoupper($m['type']) ?></span></td>
        <td style="color:var(--text2);font-size:12px"><?= $m['duration'] ?>s</td>
        <td style="color:var(--text2);font-size:12px"><?= $m['file_size'] ? fmtBytes((int)$m['file_size']) : '—' ?></td>
        <td style="color:var(--text2);font-size:12px;white-space:nowrap"><?= date('d M Y, H:i', strtotime($m['created_at'])) ?></td>
        <td>
          <button class="btn-icon" onclick='openMediaMenu(this,<?= json_encode([
            "id"=>$m["id"],"name"=>$m["name"],"type"=>$m["type"],
            "filename"=>$m["filename"]??"","url"=>$m["url"]??"","duration"=>$m["duration"]
          ]) ?>)'><i class="fas fa-ellipsis-v"></i></button>
        </td>
      </tr>
      <?php endforeach; ?>
      </tbody>
    </table>
  </div>
  <?php endif; ?>
</div>

<!-- ── UPLOAD MODAL ─────────────────────────────────────── -->
<div class="overlay" id="uploadModal">
  <div class="modal modal-lg">
    <div class="modal-hdr">
      <h2><i class="fas fa-upload" style="color:var(--accent)"></i> Upload / Add Media</h2>
      <button class="modal-x" onclick="hideModal('uploadModal')">&times;</button>
    </div>
    <div class="tab-nav">
      <button class="tab-btn active" data-tg="up" data-tab="file" onclick="switchTab('up','file')">📁 Image / Video</button>
      <button class="tab-btn" data-tg="up" data-tab="large" onclick="switchTab('up','large')">🎬 Large Video <span style="background:var(--accent);color:#fff;font-size:10px;padding:1px 5px;border-radius:4px;margin-left:4px">500MB+</span></button>
      <button class="tab-btn" data-tg="up" data-tab="web" onclick="switchTab('up','web')">🌐 Web Link</button>
    </div>

    <!-- File Tab -->
    <div class="tab-pane active" data-tp="up" data-pane="file">
      <form method="POST" enctype="multipart/form-data" id="fileForm">
        <input type="hidden" name="act" value="upload_file">
        <input type="hidden" name="_csrf" value="<?= $csrf ?>">
        <div class="modal-body">
          <div class="form-group">
            <label class="label">File Type</label>
            <div style="display:flex;gap:20px">
              <label style="display:flex;align-items:center;gap:6px;cursor:pointer">
                <input type="radio" name="mtype" value="image" id="r_img" checked onchange="setAccept(this)">
                <i class="fas fa-image" style="color:var(--accent)"></i> Image
              </label>
              <label style="display:flex;align-items:center;gap:6px;cursor:pointer">
                <input type="radio" name="mtype" value="video" id="r_vid" onchange="setAccept(this)">
                <i class="fas fa-video" style="color:var(--purple)"></i> Video
              </label>
            </div>
          </div>

          <!-- Drop zone -->
          <div class="drop-zone" id="dz" onclick="document.getElementById('fi').click()">
            <div class="dz-icon"><i class="fas fa-cloud-upload-alt"></i></div>
            <div class="dz-text">Click here or <strong>drag & drop</strong> your file</div>
            <div class="dz-hint" id="dzHint">Accepts: JPG, PNG, GIF, WebP, BMP, SVG</div>
          </div>
          <input type="file" name="file" id="fi" style="display:none" accept="image/*">
          <div id="fPrev" style="margin-top:10px;display:none"></div>

          <div class="form-row" style="margin-top:14px">
            <div class="form-group">
              <label class="label">Display Name</label>
              <input type="text" name="name" id="fName" class="input" placeholder="Auto from filename">
            </div>
            <div class="form-group">
              <label class="label">Duration (seconds)</label>
              <input type="number" name="duration" class="input" value="10" min="1" max="86400">
            </div>
          </div>
        </div>
        <div class="modal-foot">
          <button type="button" class="btn btn-secondary" onclick="hideModal('uploadModal')">Cancel</button>
          <button type="submit" class="btn btn-primary"><i class="fas fa-upload"></i>Upload</button>
        </div>
      </form>
    </div>

    <!-- Large Video Tab -->
    <div class="tab-pane" data-tp="up" data-pane="large">
      <div class="modal-body">
        <div class="alert alert-info"><i class="fas fa-info-circle"></i><span>Splits file into 2MB chunks — works for 500MB+ videos on shared hosting. <strong>Progress is shown in real time.</strong></span></div>
        <div class="drop-zone" id="dzL" onclick="document.getElementById('fiL').click()">
          <div class="dz-icon"><i class="fas fa-film"></i></div>
          <div class="dz-text">Click or <strong>drag & drop</strong> your large video file</div>
          <div class="dz-hint">MP4, WebM, MOV, AVI, MKV, M4V — any size</div>
        </div>
        <input type="file" id="fiL" style="display:none" accept="video/*,.mp4,.webm,.mov,.avi,.mkv,.m4v">
        <div id="fiLInfo" style="display:none;margin-top:10px;padding:10px 14px;background:var(--bg2);border-radius:6px;font-size:13px"></div>
        <div class="form-row" style="margin-top:14px">
          <div class="form-group"><label class="label">Video Name</label><input type="text" id="lvName" class="input" placeholder="Auto from filename"></div>
          <div class="form-group"><label class="label">Duration (seconds)</label><input type="number" id="lvDur" class="input" value="60" min="1"></div>
        </div>
        <div class="chunk-box" id="chunkBox">
          <div style="display:flex;justify-content:space-between;font-size:12px;margin-bottom:6px">
            <span id="chunkStatus">Waiting…</span>
            <strong id="chunkPct" style="color:var(--accent)">0%</strong>
          </div>
          <div class="prog-bar"><div class="prog-fill" id="chunkFill" style="width:0%"></div></div>
          <div id="chunkDetail" style="font-size:11px;color:var(--text2);margin-top:5px"></div>
        </div>
        <div id="chunkDone" class="alert alert-success" style="display:none;margin-top:12px"><i class="fas fa-check-circle"></i><span>Video uploaded! <a href="media.php?t=video" style="color:var(--green);text-decoration:underline">View videos</a></span></div>
      </div>
      <div class="modal-foot">
        <button type="button" class="btn btn-secondary" onclick="hideModal('uploadModal')">Cancel</button>
        <button type="button" class="btn btn-purple" id="chunkStartBtn" onclick="startChunk()"><i class="fas fa-upload"></i>Start Upload</button>
      </div>
    </div>

    <!-- Web Link Tab -->
    <div class="tab-pane" data-tp="up" data-pane="web">
      <form method="POST">
        <input type="hidden" name="act" value="add_link">
        <input type="hidden" name="_csrf" value="<?= $csrf ?>">
        <div class="modal-body">
          <div class="form-group"><label class="label">Web URL *</label><input type="url" name="url" class="input" placeholder="https://example.com" required></div>
          <div class="form-row">
            <div class="form-group"><label class="label">Display Name</label><input type="text" name="name" class="input" placeholder="Optional"></div>
            <div class="form-group"><label class="label">Duration (seconds)</label><input type="number" name="duration" class="input" value="30" min="5"></div>
          </div>
        </div>
        <div class="modal-foot">
          <button type="button" class="btn btn-secondary" onclick="hideModal('uploadModal')">Cancel</button>
          <button type="submit" class="btn btn-primary"><i class="fas fa-plus"></i>Add Link</button>
        </div>
      </form>
    </div>
  </div>
</div>

<!-- Edit Modal -->
<div class="overlay" id="editModal">
  <div class="modal">
    <div class="modal-hdr"><h2>Edit Media</h2><button class="modal-x" onclick="hideModal('editModal')">&times;</button></div>
    <form method="POST">
      <input type="hidden" name="act" value="edit">
      <input type="hidden" name="_csrf" value="<?= $csrf ?>">
      <input type="hidden" name="id" id="eId">
      <div class="modal-body">
        <div class="form-group"><label class="label">Name *</label><input type="text" name="name" id="eName" class="input" required></div>
        <div class="form-group"><label class="label">Duration (seconds)</label><input type="number" name="duration" id="eDur" class="input" min="1"></div>
      </div>
      <div class="modal-foot">
        <button type="button" class="btn btn-secondary" onclick="hideModal('editModal')">Cancel</button>
        <button type="submit" class="btn btn-primary"><i class="fas fa-save"></i>Save</button>
      </div>
    </form>
  </div>
</div>

<!-- Push to Screen Modal -->
<div class="overlay" id="pushModal">
  <div class="modal">
    <div class="modal-hdr"><h2><i class="fas fa-paper-plane" style="color:var(--accent)"></i> Push to TV Screen</h2><button class="modal-x" onclick="hideModal('pushModal')">&times;</button></div>
    <form method="POST">
      <input type="hidden" name="act" value="push">
      <input type="hidden" name="_csrf" value="<?= $csrf ?>">
      <input type="hidden" name="media_id" id="pushMid">
      <div class="modal-body">
        <p style="font-size:13px;color:var(--text2);margin-bottom:14px">Pushing: <strong id="pushMname" style="color:var(--text)"></strong></p>
        <div class="form-group">
          <label class="label">Select Target Screen *</label>
          <select name="screen_id" class="input" required>
            <option value="">— Choose screen —</option>
            <?php foreach ($screens as $sc): ?>
            <option value="<?= $sc['id'] ?>"><?= clean($sc['name']) ?></option>
            <?php endforeach; ?>
          </select>
        </div>
        <div class="alert alert-info"><i class="fas fa-bolt"></i><span>Screen updates live within seconds!</span></div>
      </div>
      <div class="modal-foot">
        <button type="button" class="btn btn-secondary" onclick="hideModal('pushModal')">Cancel</button>
        <button type="submit" class="btn btn-primary"><i class="fas fa-paper-plane"></i>Push Live Now</button>
      </div>
    </form>
  </div>
</div>

<!-- Delete form (hidden) -->
<form id="delForm" method="POST" style="display:none">
  <input type="hidden" name="act" value="delete">
  <input type="hidden" name="_csrf" value="<?= $csrf ?>">
  <input type="hidden" name="id" id="delId">
</form>
<form id="bulkForm" method="POST" style="display:none">
  <input type="hidden" name="act" value="bulk_delete">
  <input type="hidden" name="_csrf" value="<?= $csrf ?>">
  <input type="hidden" name="ids" id="bulkIds">
</form>

<script>
initSearch('mSearch','mTbl');

// ── Select all ──────────────────────────────────────────
function toggleAll(cb){ document.querySelectorAll('.mck').forEach(c=>c.checked=cb.checked); updBulk(); }
function updBulk(){
  const sel=[...document.querySelectorAll('.mck:checked')];
  document.getElementById('bulkBtn').style.display=sel.length?'flex':'none';
  document.getElementById('selInfo').textContent=sel.length?sel.length+' selected':'';
}
function doBulk(){
  const ids=[...document.querySelectorAll('.mck:checked')].map(c=>c.value);
  if(!ids.length)return;
  if(!confirm(`Delete ${ids.length} item(s)? Cannot be undone.`))return;
  document.getElementById('bulkIds').value=ids.join(',');
  document.getElementById('bulkForm').submit();
}

// ── Media row menu ───────────────────────────────────────
function openMediaMenu(btn, m){
  showMenu(btn,[
    ...(m.filename||m.url?[{icon:'fa-eye',label:'Preview / Open',href:m.filename?'<?= UPLOAD_URL ?>'+m.filename:(m.url||'#'),blank:true}]:[]),
    {icon:'fa-paper-plane',label:'Push to TV Screen', fn:()=>{ document.getElementById('pushMid').value=m.id; document.getElementById('pushMname').textContent=m.name; showModal('pushModal'); }},
    {icon:'fa-edit',label:'Edit', fn:()=>{ document.getElementById('eId').value=m.id; document.getElementById('eName').value=m.name; document.getElementById('eDur').value=m.duration; showModal('editModal'); }},
    '-',
    {icon:'fa-trash',label:'Delete',danger:true,fn:()=>{ if(confirm('Delete "'+m.name+'"?')){ document.getElementById('delId').value=m.id; document.getElementById('delForm').submit(); } }}
  ]);
}

// ── File upload helpers ──────────────────────────────────
function setAccept(radio){
  const fi=document.getElementById('fi');
  const hint=document.getElementById('dzHint');
  if(radio.value==='video'){ fi.accept='video/*,.mp4,.webm,.mov,.avi,.mkv,.m4v'; hint.textContent='MP4, WebM, MOV, AVI, MKV (for files >20MB use Large Video tab)'; }
  else { fi.accept='image/*'; hint.textContent='JPG, PNG, GIF, WebP, BMP, SVG'; }
}

// Drop zone — normal
const dz=document.getElementById('dz');
dz.addEventListener('dragover',e=>{e.preventDefault();dz.classList.add('over');});
dz.addEventListener('dragleave',()=>dz.classList.remove('over'));
dz.addEventListener('drop',e=>{e.preventDefault();dz.classList.remove('over'); const f=e.dataTransfer.files[0]; if(f){setFileInput('fi',f); previewFile(f);}});
document.getElementById('fi').addEventListener('change',function(){ if(this.files[0]) previewFile(this.files[0]); });

function setFileInput(id,file){ const dt=new DataTransfer(); dt.items.add(file); document.getElementById(id).files=dt.files; }
function previewFile(f){
  const p=document.getElementById('fPrev'), nm=document.getElementById('fName');
  if(!nm.value) nm.value=f.name.replace(/\.[^.]+$/,'');
  p.innerHTML=f.type.startsWith('image/')?
    `<img src="${URL.createObjectURL(f)}" style="max-height:100px;border-radius:6px;border:1px solid var(--border)">`:
    `<div style="padding:10px;background:var(--bg2);border-radius:6px;font-size:13px;color:var(--text2)"><i class="fas fa-film" style="color:var(--purple)"></i> ${f.name} (${fmtBytes(f.size)})</div>`;
  p.style.display='block';
}

// Drop zone — large video
const dzL=document.getElementById('dzL');
dzL.addEventListener('click',()=>document.getElementById('fiL').click());
dzL.addEventListener('dragover',e=>{e.preventDefault();dzL.classList.add('over');});
dzL.addEventListener('dragleave',()=>dzL.classList.remove('over'));
dzL.addEventListener('drop',e=>{e.preventDefault();dzL.classList.remove('over'); const f=e.dataTransfer.files[0]; if(f){setFileInput('fiL',f);showLvInfo(f);}});
document.getElementById('fiL').addEventListener('change',function(){ if(this.files[0]) showLvInfo(this.files[0]); });

function showLvInfo(f){
  const el=document.getElementById('fiLInfo');
  el.innerHTML=`<i class="fas fa-film" style="color:var(--purple);margin-right:8px"></i><strong>${f.name}</strong> — ${fmtBytes(f.size)}`;
  el.style.display='block';
  const nm=document.getElementById('lvName');
  if(!nm.value) nm.value=f.name.replace(/\.[^.]+$/,'');
}

// Chunked upload
async function startChunk(){
  const fi=document.getElementById('fiL');
  if(!fi.files[0]){toast('Please select a video file first','err');return;}
  const file=fi.files[0];
  const name=document.getElementById('lvName').value||file.name.replace(/\.[^.]+$/,'');
  const dur=parseInt(document.getElementById('lvDur').value)||60;
  const btn=document.getElementById('chunkStartBtn');
  btn.disabled=true; btn.innerHTML='<i class="fas fa-spinner spin"></i> Uploading…';
  document.getElementById('chunkBox').classList.add('show');
  document.getElementById('chunkDone').style.display='none';
  try{
    const up=new Chunker(file);
    document.getElementById('chunkStatus').textContent='Initializing…';
    await up.init('video');
    document.getElementById('chunkStatus').textContent='Uploading chunks…';
    await up.upload((pct,done,total)=>{
      document.getElementById('chunkFill').style.width=pct+'%';
      document.getElementById('chunkPct').textContent=pct+'%';
      document.getElementById('chunkDetail').textContent=`Chunk ${done}/${total} · ${fmtBytes(done*2*1024*1024)} sent`;
    });
    document.getElementById('chunkStatus').textContent='Assembling file…';
    document.getElementById('chunkFill').style.width='100%';
    const res=await up.finish(name,dur);
    if(res.error){toast('Error: '+res.error,'err');btn.disabled=false;btn.innerHTML='<i class="fas fa-upload"></i> Start Upload';return;}
    document.getElementById('chunkStatus').textContent='Done!';
    document.getElementById('chunkDone').style.display='flex';
    toast(`"${res.name}" uploaded (${res.size})!`,'ok',6000);
    btn.innerHTML='<i class="fas fa-check"></i> Done!';
    setTimeout(()=>location.reload(),3000);
  }catch(e){
    toast('Upload failed: '+e.message,'err');
    btn.disabled=false; btn.innerHTML='<i class="fas fa-upload"></i> Start Upload';
  }
}
</script>
<?php layout_foot(); ?>
