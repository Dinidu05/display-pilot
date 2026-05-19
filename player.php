<!DOCTYPE html>
<html lang="en">
<head>
<meta charset="UTF-8">
<meta name="viewport" content="width=device-width,initial-scale=1.0">
<title>DisplayPilot TV Player</title>
<style>
*{margin:0;padding:0;box-sizing:border-box}
html,body{width:100%;height:100%;overflow:hidden;font-family:system-ui,sans-serif}
body{background:#000;color:#fff}

/* Pairing */
#pairScreen{position:fixed;inset:0;background:linear-gradient(135deg,#0d1117,#1c2333);display:flex;flex-direction:column;align-items:center;justify-content:center;z-index:1000;padding:30px}
.pr-logo{font-size:56px;margin-bottom:8px}
.pr-title{font-size:32px;font-weight:800;color:#f97316;margin-bottom:4px}
.pr-sub{font-size:14px;color:#8b949e;margin-bottom:40px}
.pr-card{background:#1c2333;border:1px solid #30363d;border-radius:16px;padding:32px 36px;width:100%;max-width:440px;text-align:center}
.pr-card h2{font-size:20px;font-weight:700;margin-bottom:6px}
.pr-card p{font-size:13px;color:#8b949e;margin-bottom:24px;line-height:1.5}
.pr-input{width:100%;padding:18px;font-size:36px;letter-spacing:12px;text-align:center;background:#0d1117;border:2px solid #30363d;border-radius:10px;color:#f97316;font-weight:800;text-transform:uppercase;outline:none;font-family:'Courier New',monospace}
.pr-input:focus{border-color:#f97316;box-shadow:0 0 0 3px rgba(249,115,22,.15)}
.pr-btn{margin-top:16px;width:100%;padding:15px;background:#f97316;color:#fff;border:none;border-radius:10px;font-size:17px;font-weight:700;cursor:pointer;transition:background .2s}
.pr-btn:hover{background:#ea6a0b}
.pr-btn:disabled{background:#555;cursor:not-allowed}
.pr-err{min-height:22px;font-size:13px;margin-top:10px;font-weight:500}
.pr-err.ok{color:#22c55e}.pr-err.bad{color:#ef4444}
.pr-info{margin-top:20px;padding:12px;background:rgba(249,115,22,.08);border:1px solid rgba(249,115,22,.2);border-radius:8px;font-size:12px;color:#94a3b8}

/* Player */
#playerWrap{position:fixed;inset:0;background:#000;display:none}
#mediaImg{width:100%;height:100%;object-fit:contain;display:none;background:#000}
#mediaVid{width:100%;height:100%;object-fit:contain;display:none;background:#000}
#mediaIfr{width:100%;height:100%;border:none;display:none;background:#fff}
#waitEl{width:100%;height:100%;display:flex;flex-direction:column;align-items:center;justify-content:center;gap:16px;color:rgba(255,255,255,.2)}
.ws-ico{font-size:72px;opacity:.3}
.ws-nm{font-size:24px;font-weight:600;color:rgba(255,255,255,.3)}
.ws-sub{font-size:15px;color:rgba(255,255,255,.2)}

/* Overlays */
#progBar{position:fixed;bottom:0;left:0;height:3px;background:linear-gradient(90deg,#f97316,#fbbf24);z-index:50;pointer-events:none}
#alertFull{position:fixed;inset:0;z-index:300;display:none;flex-direction:column;align-items:center;justify-content:center;text-align:center;padding:40px;gap:18px}
.af-ico{font-size:clamp(60px,10vw,120px)}
.af-title{font-size:clamp(28px,5vw,80px);font-weight:900;text-shadow:0 2px 20px rgba(0,0,0,.4)}
.af-msg{font-size:clamp(16px,3vw,44px);line-height:1.4;max-width:85vw}
#alertBanner{position:fixed;top:0;left:0;right:0;z-index:250;display:none;padding:16px 24px;font-size:20px;font-weight:700;align-items:center;justify-content:center;gap:12px}
#ticker{position:fixed;bottom:0;left:0;right:0;z-index:200;display:none;overflow:hidden;height:54px;align-items:center}
#tickText{white-space:nowrap;font-size:19px;font-weight:700;animation:tickScroll 28s linear infinite;padding-right:100vw}
@keyframes tickScroll{0%{transform:translateX(100vw)}100%{transform:translateX(-100%)}}
#stoppedOv{position:fixed;inset:0;background:rgba(0,0,0,.95);z-index:400;display:none;flex-direction:column;align-items:center;justify-content:center;gap:16px}
.sv-ico{font-size:80px;color:rgba(255,255,255,.15)}
.sv-txt{font-size:18px;color:rgba(255,255,255,.2)}
#clockBar{position:fixed;top:10px;right:14px;z-index:100;font-size:12px;color:rgba(255,255,255,.3);font-family:monospace}
#soundBtn{position:fixed;bottom:20px;right:20px;z-index:500;background:rgba(249,115,22,.9);color:#fff;border:none;border-radius:50px;padding:12px 22px;font-size:14px;font-weight:700;cursor:pointer;display:none;box-shadow:0 4px 20px rgba(249,115,22,.4)}
</style>
</head>
<body>

<!-- PAIRING SCREEN -->
<div id="pairScreen">
  <div class="pr-logo">📺</div>
  <div class="pr-title">DisplayPilot Pro</div>
  <div class="pr-sub">Digital Signage Platform</div>
  <div class="pr-card">
    <h2>Connect This Display</h2>
    <p>Enter the 6-digit pairing code from your dashboard</p>
    <input type="text" class="pr-input" id="codeInput" placeholder="A1B2C3" maxlength="6" autocomplete="off" spellcheck="false">
    <div class="pr-err" id="codeErr"></div>
    <button class="pr-btn" id="connectBtn" onclick="doPair()">▶ Connect Display</button>
    <div class="pr-info">Android TV · Fire TV · Samsung · LG · TCL · Any Browser<br>Or use <strong>?key=YOUR_KEY</strong> in the URL</div>
  </div>
</div>

<!-- PLAYER -->
<div id="playerWrap">
  <img id="mediaImg" src="" alt="">
  <video id="mediaVid" playsinline preload="auto"></video>
  <iframe id="mediaIfr" src="about:blank" allow="autoplay;fullscreen"></iframe>
  <div id="waitEl">
    <div class="ws-ico">📺</div>
    <div class="ws-nm" id="wsName">DisplayPilot</div>
    <div class="ws-sub">Waiting for content...</div>
  </div>
</div>

<div id="alertFull"><div class="af-ico" id="afIco"></div><div class="af-title" id="afTitle"></div><div class="af-msg" id="afMsg"></div></div>
<div id="alertBanner"><span id="bnIco"></span><span id="bnTxt" style="margin-left:8px"></span></div>
<div id="ticker"><div id="tickText"></div></div>
<div id="stoppedOv"><div class="sv-ico">⏸</div><div class="sv-txt">Display paused by administrator</div></div>
<div id="progBar" style="width:0%;transition:none"></div>
<div id="clockBar"></div>
<button id="soundBtn" onclick="enableSound()">🔊 Tap for Sound</button>

<?php
require_once __DIR__.'/config.php';
require_once __DIR__.'/includes/db.php';
require_once __DIR__.'/includes/functions.php';
$key    = trim($_GET['key'] ?? '');
$screen = null;
if ($key) {
    $screen = db()->row("SELECT * FROM screens WHERE screen_key=?", [$key]);
    if ($screen) {
        $st = !empty($screen['is_stopped']) ? 'stopped' : 'online';
        try { db()->run("UPDATE screens SET status=?,last_ping=NOW(),ip_address=? WHERE id=?",
            [$st, $_SERVER['REMOTE_ADDR']??'', $screen['id']]); } catch(\Exception $e){}
    }
}
$apiBase = rtrim(SITE_URL,'/').'/api/';
?>

<script>
const API  = '<?= $apiBase ?>';
const SITE = '<?= rtrim(SITE_URL,'/') ?>';

<?php if ($screen): ?>
// Direct URL mode
document.addEventListener('DOMContentLoaded', () => {
  initPlayer(<?=(int)$screen['id']?>, '<?=addslashes($key)?>', '<?=addslashes(htmlspecialchars($screen['name']))?>', <?=!empty($screen['is_stopped'])?'true':'false'?>);
});
<?php else: ?>
// Pairing code mode
document.addEventListener('DOMContentLoaded', () => {
  const urlKey = new URLSearchParams(location.search).get('key');
  if (urlKey) { location.href = location.pathname + '?key=' + encodeURIComponent(urlKey); return; }
  const inp = document.getElementById('codeInput');
  inp.focus();
  inp.addEventListener('keydown', e => { if (e.key==='Enter') doPair(); });
  inp.addEventListener('input',   () => { inp.value = inp.value.toUpperCase().replace(/[^A-Z0-9]/g,''); });
});
<?php if($key && !$screen): ?>
document.getElementById('codeErr').textContent = 'Invalid screen key. Use a pairing code instead.';
document.getElementById('codeErr').className = 'pr-err bad';
<?php endif; ?>
<?php endif; ?>

async function doPair() {
  const code = document.getElementById('codeInput').value.trim().toUpperCase();
  const err  = document.getElementById('codeErr');
  const btn  = document.getElementById('connectBtn');
  if (code.length < 4) { err.textContent='Enter your 6-digit pairing code'; err.className='pr-err bad'; return; }
  btn.disabled=true; btn.textContent='Connecting...'; err.textContent=''; err.className='pr-err';
  try {
    const r = await fetch(API + 'pair.php?code=' + encodeURIComponent(code), {cache:'no-store'});
    const d = await r.json();
    if (d.key) {
      err.textContent='✓ Connected! Loading player...'; err.className='pr-err ok';
      setTimeout(() => location.href = location.pathname + '?key=' + encodeURIComponent(d.key), 800);
    } else {
      err.textContent = d.error || 'Invalid code. Try again.'; err.className='pr-err bad';
      btn.disabled=false; btn.textContent='▶ Connect Display';
    }
  } catch(e) {
    err.textContent='Connection error. Check internet.'; err.className='pr-err bad';
    btn.disabled=false; btn.textContent='▶ Connect Display';
  }
}

// ════════════════════════════════════════════
//  PLAYER ENGINE
// ════════════════════════════════════════════
function initPlayer(screenId, screenKey, screenName, initStopped) {
  document.getElementById('pairScreen').style.display  = 'none';
  document.getElementById('playerWrap').style.display  = 'block';
  document.getElementById('wsName').textContent        = screenName;

  const imgEl   = document.getElementById('mediaImg');
  const vidEl   = document.getElementById('mediaVid');
  const ifrEl   = document.getElementById('mediaIfr');
  const waitEl  = document.getElementById('waitEl');
  const aFull   = document.getElementById('alertFull');
  const aBan    = document.getElementById('alertBanner');
  const tickerEl= document.getElementById('ticker');
  const stopOv  = document.getElementById('stoppedOv');
  const prog    = document.getElementById('progBar');
  const sndBtn  = document.getElementById('soundBtn');
  const clockEl = document.getElementById('clockBar');

  // State
  let playlist    = [];     // current content list
  let idx         = 0;      // current item index
  let timer       = null;   // slide advance timer
  let progTimer   = null;   // progress animation timer
  let isStopped   = initStopped;
  let alertActive = null;   // current alert id
  let soundOk     = false;  // has user interacted?
  let playing     = false;  // are we actively playing?
  let lastSig     = '';     // content signature for change detection

  // Clock (Dubai)
  setInterval(() => {
    try { clockEl.textContent = new Intl.DateTimeFormat('en',{timeZone:'Asia/Dubai',hour:'2-digit',minute:'2-digit',hour12:false}).format(new Date()); }
    catch(e){}
  }, 5000);

  // ── PING every 20s ──────────────────────────────────────
  const ping = () => fetch(`${API}ping.php?key=${encodeURIComponent(screenKey)}`,{cache:'no-store'}).catch(()=>{});
  ping();
  setInterval(ping, 20000);

  // ── COMMANDS every 2s — instant response ────────────────
  setInterval(() => {
    fetch(`${API}commands.php?screen_id=${screenId}`,{cache:'no-store'})
      .then(r=>r.json()).then(d=>{
        if (!d.command) return;
        switch(d.command) {
          case 'reload':          setTimeout(()=>location.reload(), 300); break;
          case 'stop':            isStopped=true;  showStopped();                break;
          case 'resume':          isStopped=false; stopOv.style.display='none'; fetchContent(true); break;
          case 'update_content':
          case 'alert':           fetchContent(true); break;
        }
      }).catch(()=>{});
  }, 2000);

  // ── CONTENT FETCH ────────────────────────────────────────
  function fetchContent(force = false) {
    if (isStopped) return;
    fetch(`${API}content.php?screen_id=${screenId}&_=${Date.now()}`,{cache:'no-store'})
      .then(r=>r.json())
      .then(data => {
        if (!data) return;
        if (data.stopped) { isStopped=true; showStopped(); return; }
        if (data.alert)   { handleAlert(data.alert); return; }

        clearAlerts();
        const items = data.items || [];

        if (items.length === 0) { showWaiting(); return; }

        // Build signature
        const sig = items.map(i=>`${i.id}:${i.url}`).join('|');

        if (force || sig !== lastSig) {
          // Content changed or forced — restart
          const wasPlaying = playlist.length > 0;
          lastSig  = sig;
          playlist = items;
          idx      = 0;
          playItem(0);
        }
        // Same content, same sig — keep playing naturally (loop handles itself)
      }).catch(()=>{});
  }

  // Periodic content check every 10s
  setInterval(() => { if (!isStopped && !alertActive) fetchContent(false); }, 10000);

  // ── SHOW / HIDE helpers ──────────────────────────────────
  function showStopped() {
    clearAllTimers();
    hideMedia();
    stopOv.style.display = 'flex';
    playing = false;
  }

  function showWaiting() {
    hideMedia();
    waitEl.style.display = 'flex';
    playing = false;
  }

  function hideMedia() {
    // Images
    imgEl.style.display = 'none';
    imgEl.onload  = null;
    imgEl.onerror = null;
    imgEl.src     = '';

    // Video — important: remove handlers BEFORE clearing src
    vidEl.onended = null;
    vidEl.onerror = null;
    if (!vidEl.paused) { try { vidEl.pause(); } catch(e){} }
    vidEl.style.display = 'none';
    vidEl.removeAttribute('src');
    try { vidEl.load(); } catch(e){}   // Reset video element

    // Iframe
    ifrEl.style.display = 'none';
    ifrEl.src = 'about:blank';

    waitEl.style.display = 'none';
  }

  function clearAllTimers() {
    clearTimeout(timer);
    clearTimeout(progTimer);
    prog.style.transition = 'none';
    prog.style.width = '0%';
  }

  // ── PROGRESS BAR ─────────────────────────────────────────
  function startProgress(seconds) {
    clearAllTimers();
    // Small delay then animate
    progTimer = setTimeout(() => {
      prog.style.transition = `width ${seconds}s linear`;
      prog.style.width = '100%';
    }, 100);
  }

  // ── PLAY ITEM ────────────────────────────────────────────
  function playItem(index) {
    if (isStopped) return;
    if (!playlist.length) { showWaiting(); return; }

    idx = ((index % playlist.length) + playlist.length) % playlist.length;
    const item = playlist[idx];
    clearAllTimers();
    hideMedia();
    clearAlerts(false);
    playing = true;

    const dur = Math.max(1, item.duration || 10);
    console.log(`▶ [${idx+1}/${playlist.length}] ${item.type}: ${item.name} (${dur}s) — ${item.url}`);

    if (item.type === 'image') {
      // ── IMAGE ──────────────────────────────────────
      imgEl.style.display = 'block';
      imgEl.onerror = () => { console.warn('Image load failed:', item.url); nextItem(); };
      imgEl.onload  = () => { startProgress(dur); };
      imgEl.src = item.url;
      timer = setTimeout(nextItem, dur * 1000);

    } else if (item.type === 'video') {
      // ── VIDEO — with SOUND ─────────────────────────
      vidEl.style.display = 'block';

      // Always try with sound first
      vidEl.muted  = false;
      vidEl.volume = 1.0;
      sndBtn.style.display = 'none';

      // Set up handlers BEFORE setting src
      vidEl.onended = () => {
        console.log('Video ended naturally →  next');
        clearTimeout(timer);
        nextItem();
      };
      vidEl.onerror = (e) => {
        console.warn('Video error:', item.url, e);
        clearTimeout(timer);
        nextItem();
      };

      vidEl.src = item.url;
      vidEl.load();

      const playPromise = vidEl.play();
      if (playPromise !== undefined) {
        playPromise.then(() => {
          console.log('Video playing with sound ✓');
          startProgress(dur);
        }).catch(err => {
          console.warn('Autoplay blocked, trying muted:', err.message);
          vidEl.muted = true;
          sndBtn.style.display = 'block';
          vidEl.play().then(() => {
            console.log('Video playing muted');
            startProgress(dur);
          }).catch(e2 => {
            console.error('Video play failed:', e2);
            nextItem();
          });
        });
      }

      // Safety timer: if video doesn't end naturally within dur + 10s, advance
      // This handles stuck videos / very long videos with set duration
      if (dur < 3600) { // Only set timer if duration is defined (< 1 hour)
        timer = setTimeout(() => {
          if (playing && playlist[idx] === item) {
            console.log('Video duration timeout → next');
            nextItem();
          }
        }, dur * 1000 + 8000);
      }
      return; // Don't fall through

    } else if (item.type === 'webpage') {
      // ── WEB PAGE ───────────────────────────────────
      ifrEl.style.display = 'block';
      ifrEl.src = item.url;
      startProgress(dur);
      timer = setTimeout(nextItem, dur * 1000);

    } else {
      console.warn('Unknown type:', item.type);
      nextItem();
    }
  }

  // ── NEXT ITEM — clean loop, no race conditions ──────────────
  function nextItem() {
    if (isStopped) return;
    clearAllTimers();
    const nextIdx = idx + 1;

    if (nextIdx >= playlist.length) {
      // End of playlist — ALWAYS loop back to start (repeat forever)
      console.log('↺ Loop restart: back to item 0');
      playItem(0);   // Direct call, no async, no race condition
    } else {
      playItem(nextIdx);
    }
  }

  // ── SOUND ────────────────────────────────────────────────
  function enableSound() {
    soundOk = true;
    vidEl.muted  = false;
    vidEl.volume = 1.0;
    sndBtn.style.display = 'none';
    console.log('Sound enabled by user');
  }
  window.enableSound = enableSound;

  // First user interaction unlocks sound
  document.addEventListener('click', () => {
    soundOk = true;
    if (vidEl && !vidEl.paused && !vidEl.ended) {
      vidEl.muted  = false;
      vidEl.volume = 1.0;
    }
    sndBtn.style.display = 'none';
  }, { once: true });

  // ── ALERTS ───────────────────────────────────────────────
  function handleAlert(a) {
    const icons = { emergency:'🚨', warning:'⚠️', info:'ℹ️', ticker:'📢', fullscreen:'📺' };
    alertActive = a.id;

    if (a.type === 'ticker') {
      clearAlerts(false);
      tickerEl.style.display = 'flex';
      tickerEl.style.background = a.bg_color;
      tickerEl.style.color = a.text_color;
      document.getElementById('tickText').textContent = `${icons.ticker} ${a.title}: ${a.message}`;
      // Keep playing content behind ticker
      if (playlist.length && !playing) playItem(idx);

    } else if (a.type === 'warning' || a.type === 'info') {
      clearAlerts(false);
      aBan.style.display = 'flex';
      aBan.style.background = a.bg_color;
      aBan.style.color = a.text_color;
      document.getElementById('bnIco').textContent = icons[a.type] || 'ℹ️';
      document.getElementById('bnTxt').textContent = `${a.title}: ${a.message}`;
      if (playlist.length && !playing) playItem(idx);

    } else {
      // Emergency / Fullscreen — take over screen
      clearAllTimers();
      hideMedia();
      aFull.style.display = 'flex';
      aFull.style.background = a.bg_color;
      aFull.style.color = a.text_color;
      document.getElementById('afIco').textContent   = icons[a.type] || '🚨';
      document.getElementById('afTitle').textContent = a.title;
      document.getElementById('afMsg').textContent   = a.message;
    }

    // Auto-dismiss after duration
    setTimeout(() => {
      alertActive = null;
      clearAlerts();
      fetchContent(true);
    }, (a.duration || 30) * 1000);
  }

  function clearAlerts(stopAlert = true) {
    tickerEl.style.display = 'none';
    aBan.style.display     = 'none';
    aFull.style.display    = 'none';
    if (stopAlert) alertActive = null;
  }

  // ── START ─────────────────────────────────────────────────
  if (isStopped) {
    showStopped();
  } else {
    fetchContent(true);
  }
}
</script>
</body>
</html>
