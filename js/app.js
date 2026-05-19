/* DisplayPilot Pro — app.js — FINAL CLEAN VERSION */
'use strict';

/* ── Sidebar ── */
function toggleSidebar() { document.getElementById('sidebar')?.classList.toggle('open'); }

/* ── User dropdown ── */
function toggleUserDrop() { document.getElementById('uDrop')?.classList.toggle('show'); }
document.addEventListener('click', e => {
  if (!e.target.closest('.user-menu')) document.getElementById('uDrop')?.classList.remove('show');
});

/* ── Nav groups ── */
document.addEventListener('DOMContentLoaded', () => {
  document.querySelectorAll('.s-group-hdr').forEach(h => {
    const sub = h.nextElementSibling;
    if (h.classList.contains('open') && sub) sub.style.display = 'block';
    h.addEventListener('click', () => {
      h.classList.toggle('open');
      if (sub) sub.style.display = h.classList.contains('open') ? 'block' : 'none';
    });
  });
});

/* ── Modals (new API) ── */
function showModal(id) { document.getElementById(id)?.classList.add('show'); }
function hideModal(id) { document.getElementById(id)?.classList.remove('show'); }
document.addEventListener('click', e => {
  if (e.target.classList.contains('overlay') || e.target.classList.contains('modal-overlay'))
    e.target.classList.remove('show');
});

/* ── Modal aliases (backward compat for old pages) ── */
function openModal(id) { showModal(id); }
function closeModal(id) { hideModal(id); }

/* ── Tabs ── */
function switchTab(group, tab) {
  document.querySelectorAll(`[data-tg="${group}"]`).forEach(b => b.classList.toggle('active', b.dataset.tab === tab));
  document.querySelectorAll(`[data-tp="${group}"]`).forEach(p => p.classList.toggle('active', p.dataset.pane === tab));
}

/* ── Toast ── */
function toast(msg, type = 'ok', ms = 4000) {
  let wrap = document.querySelector('.toast-wrap');
  if (!wrap) { wrap = document.createElement('div'); wrap.className = 'toast-wrap'; document.body.appendChild(wrap); }
  const icons = { ok: ['fa-check-circle','#22c55e'], err: ['fa-times-circle','#ef4444'], inf: ['fa-info-circle','#3b82f6'], warning: ['fa-exclamation-triangle','#f59e0b'] };
  const [icon, col] = icons[type] ?? icons.inf;
  const t = document.createElement('div');
  t.className = `toast ${type}`;
  t.innerHTML = `<i class="fas ${icon}" style="color:${col};flex-shrink:0"></i><span style="flex:1">${msg}</span><button onclick="this.parentElement.remove()" style="background:none;border:none;color:#8b949e;cursor:pointer;font-size:18px;line-height:1;padding:0;margin-left:4px">&times;</button>`;
  wrap.appendChild(t);
  setTimeout(() => { t.style.opacity='0'; t.style.transform='translateX(20px)'; t.style.transition='.3s'; setTimeout(()=>t.remove(),300); }, ms);
}
/* Alias */
function showToast(msg, type, ms) { toast(msg, type==='success'?'ok':type==='error'?'err':type||'ok', ms); }

/* ── Portal dropdown — never clipped by overflow ── */
let _activePortal = null;
function showMenu(btn, items) {
  if (_activePortal) { _activePortal.remove(); _activePortal = null; }
  const menu = document.createElement('div');
  menu.className = 'dp-menu';
  items.forEach(item => {
    if (item === '-') { const s = document.createElement('div'); s.className = 'dp-sep'; menu.appendChild(s); return; }
    const el = document.createElement(item.href ? 'a' : 'button');
    el.className = 'dp-item' + (item.danger ? ' danger' : '');
    if (item.href) { el.href = item.href; if (item.blank) el.target = '_blank'; }
    el.innerHTML = `<i class="fas ${item.icon}" style="width:15px;text-align:center;flex-shrink:0"></i>${item.label}`;
    el.addEventListener('click', () => { menu.remove(); _activePortal = null; if (item.fn) item.fn(); });
    menu.appendChild(el);
  });
  document.body.appendChild(menu);
  _activePortal = menu;
  const rect = btn.getBoundingClientRect();
  const mw = 185;
  let left = rect.right - mw, top = rect.bottom + 6;
  if (left < 8) left = 8;
  if (top + 280 > window.innerHeight) top = rect.top - 6 - Math.min(items.length * 38, 260);
  menu.style.cssText = `left:${Math.max(8,left)}px;top:${top}px;min-width:${mw}px`;
  setTimeout(() => {
    document.addEventListener('click', function close(e) {
      if (!menu.contains(e.target) && e.target !== btn) { menu.remove(); _activePortal = null; document.removeEventListener('click', close); }
    });
  }, 0);
}

/* ── Old action menu backward compat ── */
let _activeOldMenu = null;
function toggleActionMenu(btn) {
  document.querySelectorAll('.action-dropdown.show').forEach(d => { if (d !== btn.nextElementSibling) d.classList.remove('show'); });
  const drop = btn.nextElementSibling;
  if (!drop) return;
  const isOpen = drop.classList.contains('show');
  drop.classList.toggle('show');
  if (!isOpen) {
    const rect = btn.getBoundingClientRect();
    drop.style.left = Math.max(8, rect.right - 170) + 'px';
    drop.style.top = (rect.bottom + 4) + 'px';
    _activeOldMenu = drop;
    setTimeout(() => {
      document.addEventListener('click', function cl(e) {
        if (!drop.contains(e.target) && e.target !== btn) { drop.classList.remove('show'); _activeOldMenu = null; document.removeEventListener('click', cl); }
      });
    }, 0);
  }
}
document.addEventListener('click', e => {
  if (!e.target.closest('.action-menu')) document.querySelectorAll('.action-dropdown.show').forEach(d => d.classList.remove('show'));
});

/* ── Helpers ── */
function fmtBytes(b) { if (!b) return '0 B'; const u=['B','KB','MB','GB']; let i=0; while(b>=1024&&i<3){b/=1024;i++;} return b.toFixed(i?1:0)+' '+u[i]; }
function copyText(text, label) {
  (navigator.clipboard ? navigator.clipboard.writeText(text) : Promise.reject())
    .catch(() => { const t=document.createElement('textarea');t.value=text;document.body.appendChild(t);t.select();document.execCommand('copy');t.remove(); })
    .finally(() => toast((label||'Copied')+'!', 'ok', 2000));
}

/* ── Table search ── */
function initSearch(inId, tblId) {
  const inp = document.getElementById(inId), tbl = document.getElementById(tblId);
  if (!inp || !tbl) return;
  inp.addEventListener('input', () => {
    const q = inp.value.toLowerCase();
    tbl.querySelectorAll('tbody tr').forEach(r => r.style.display = r.textContent.toLowerCase().includes(q) ? '' : 'none');
  });
}
/* Alias */
function initTableSearch(a, b) { initSearch(a, b); }

/* ── Dubai clock ── */
function updateDubaiClock() {
  const el = document.getElementById('dubaiClock');
  if (!el) return;
  try { el.textContent = new Intl.DateTimeFormat('en',{timeZone:'Asia/Dubai',hour:'2-digit',minute:'2-digit',second:'2-digit',hour12:false}).format(new Date()); }
  catch(e) { el.textContent = new Date().toLocaleTimeString(); }
}
setInterval(updateDubaiClock, 1000); updateDubaiClock();

/* ── Donut chart ── */
function drawDonut(id, data, colors) {
  const cv = document.getElementById(id); if (!cv) return;
  const sz = 130; cv.width = cv.height = sz;
  const ctx = cv.getContext('2d');
  const total = data.reduce((a,b)=>a+b, 0);
  if (!total) { ctx.beginPath(); ctx.arc(sz/2,sz/2,sz*.42,0,Math.PI*2); ctx.strokeStyle='#30363d'; ctx.lineWidth=sz*.14; ctx.stroke(); return; }
  let ang = -Math.PI/2;
  data.forEach((v,i) => {
    if (!v) return;
    const sl = (v/total)*Math.PI*2;
    ctx.beginPath(); ctx.moveTo(sz/2,sz/2); ctx.arc(sz/2,sz/2,sz*.42,ang,ang+sl); ctx.closePath();
    ctx.fillStyle = colors[i] ?? '#555'; ctx.fill(); ang += sl;
  });
  ctx.beginPath(); ctx.arc(sz/2,sz/2,sz*.28,0,Math.PI*2); ctx.fillStyle='#1c2333'; ctx.fill();
}

/* ── Stats refresh ── */
(function statsLoop() {
  if (!document.querySelector('[data-s]')) return;
  const tick = () => fetch('api/stats.php',{cache:'no-store',headers:{'X-Requested-With':'XMLHttpRequest'}})
    .then(r=>r.json())
    .then(d=>Object.keys(d).forEach(k=>document.querySelectorAll(`[data-s="${k}"]`).forEach(el=>el.textContent=d[k])))
    .catch(()=>{});
  setInterval(tick, 25000);
})();

/* ── Chunked video uploader ── */
class Chunker {
  constructor(file, mbSize=2) {
    this.file=file; this.cs=mbSize*1024*1024;
    this.total=Math.ceil(file.size/this.cs); this.sid=null;
  }
  async init(type='video') {
    const fd=new FormData();
    fd.append('action','init'); fd.append('filename',this.file.name);
    fd.append('total_chunks',this.total); fd.append('file_size',this.file.size); fd.append('media_type',type);
    const r=await fetch('api/chunk_upload.php',{method:'POST',body:fd});
    const d=await r.json(); if(d.error) throw new Error(d.error);
    this.sid=d.session_id; return d;
  }
  async upload(onPct) {
    for(let i=0;i<this.total;i++) {
      const fd=new FormData();
      fd.append('action','chunk'); fd.append('session_id',this.sid);
      fd.append('chunk_index',i); fd.append('chunk',this.file.slice(i*this.cs,(i+1)*this.cs),`c${i}`);
      const r=await fetch('api/chunk_upload.php',{method:'POST',body:fd});
      const d=await r.json(); if(d.error) throw new Error(d.error);
      if(onPct) onPct(Math.round(((i+1)/this.total)*100),i+1,this.total);
    }
  }
  async finish(name,dur) {
    const fd=new FormData();
    fd.append('action','complete'); fd.append('session_id',this.sid);
    fd.append('name',name||this.file.name.replace(/\.[^.]+$/,'')); fd.append('duration',dur||30);
    return (await fetch('api/chunk_upload.php',{method:'POST',body:fd})).json();
  }
}
window.Chunker = Chunker;
