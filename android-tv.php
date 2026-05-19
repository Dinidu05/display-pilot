<?php
require_once __DIR__ . '/includes/layout.php';
require_once __DIR__ . '/includes/db.php';
require_once __DIR__ . '/includes/functions.php';
layout_head('Android TV App');
global $_user;

$screens = db()->rows("SELECT * FROM screens ORDER BY name");
$siteUrl = rtrim(SITE_URL, '/');
$playerUrl = $siteUrl . '/player.php';
?>

<div class="page-hdr">
  <div>
    <div class="page-title"><i class="fas fa-android" style="color:#3ddc84"></i> Android TV App Generator</div>
    <div style="font-size:12px;color:var(--text2);margin-top:2px">Generate APK config or launch a kiosk browser app on any Android TV</div>
  </div>
</div>

<!-- Method Tabs -->
<div style="display:grid;grid-template-columns:repeat(auto-fit,minmax(280px,1fr));gap:16px;margin-bottom:24px">

  <!-- Method 1: Browser Kiosk -->
  <div class="card" style="border-color:rgba(61,220,132,.3)">
    <div class="card-head" style="background:rgba(61,220,132,.05)">
      <h3 style="color:#3ddc84"><i class="fas fa-chrome"></i> Method 1 — Browser Kiosk (Easiest)</h3>
    </div>
    <div class="card-body">
      <p style="font-size:13px;color:var(--text2);margin-bottom:16px">Works on <strong>any Android TV, Fire TV, Samsung, LG, TCL</strong> — no APK needed.</p>
      <div style="display:flex;flex-direction:column;gap:10px">
        <div style="background:var(--bg2);border-radius:8px;padding:12px;font-size:12px">
          <div style="font-weight:600;margin-bottom:6px;color:var(--text)">Step 1 — Install a browser on TV</div>
          <div style="color:var(--text2)">Install <strong>Chrome</strong>, <strong>Firefox</strong>, or <strong>Silk Browser</strong> from the TV app store</div>
        </div>
        <div style="background:var(--bg2);border-radius:8px;padding:12px;font-size:12px">
          <div style="font-weight:600;margin-bottom:6px;color:var(--text)">Step 2 — Open the player URL</div>
          <div style="font-family:'JetBrains Mono',monospace;background:var(--bg);padding:8px;border-radius:4px;color:var(--accent);font-size:11px;word-break:break-all;margin-top:6px"><?= $playerUrl ?></div>
          <button onclick="copyText('<?= $playerUrl ?>','Player URL')" class="btn btn-secondary btn-sm" style="margin-top:8px"><i class="fas fa-copy"></i> Copy URL</button>
        </div>
        <div style="background:var(--bg2);border-radius:8px;padding:12px;font-size:12px">
          <div style="font-weight:600;margin-bottom:6px;color:var(--text)">Step 3 — Enter pairing code</div>
          <div style="color:var(--text2)">Enter the 6-digit code shown on your screen card in the dashboard</div>
        </div>
        <div style="background:var(--bg2);border-radius:8px;padding:12px;font-size:12px">
          <div style="font-weight:600;margin-bottom:6px;color:var(--text)">Step 4 — Set as homepage (optional)</div>
          <div style="color:var(--text2)">In browser settings → set as homepage so it auto-starts</div>
        </div>
      </div>
    </div>
  </div>

  <!-- Method 2: Screen-specific URL -->
  <div class="card" style="border-color:rgba(59,130,246,.3)">
    <div class="card-head" style="background:rgba(59,130,246,.05)">
      <h3 style="color:var(--blue)"><i class="fas fa-link"></i> Method 2 — Direct Screen URL</h3>
    </div>
    <div class="card-body">
      <p style="font-size:13px;color:var(--text2);margin-bottom:16px">Get a permanent URL for each screen — no code entry needed on reboot.</p>
      <?php if (empty($screens)): ?>
      <div class="empty"><div class="empty-icon"><i class="fas fa-desktop"></i></div><div class="empty-title">No screens yet</div><a href="screens.php" class="btn btn-primary btn-sm" style="margin-top:10px">Add Screen</a></div>
      <?php else: ?>
      <div style="display:flex;flex-direction:column;gap:8px">
        <?php foreach ($screens as $sc): $url = $playerUrl . '?key=' . $sc['screen_key']; ?>
        <div style="background:var(--bg2);border-radius:8px;padding:12px">
          <div style="display:flex;align-items:center;justify-content:space-between;margin-bottom:6px">
            <span style="font-weight:600;color:var(--text);font-size:13px"><i class="fas fa-tv" style="color:var(--accent);margin-right:6px"></i><?= clean($sc['name']) ?></span>
            <span class="badge badge-<?= $sc['status'] ?? 'offline' ?>"><?= strtoupper($sc['status'] ?? 'OFFLINE') ?></span>
          </div>
          <div style="font-family:'JetBrains Mono',monospace;background:var(--bg);padding:6px 10px;border-radius:4px;color:var(--accent);font-size:10px;word-break:break-all;margin-bottom:8px"><?= $url ?></div>
          <div style="display:flex;gap:6px;flex-wrap:wrap">
            <button onclick="copyText('<?= $url ?>','Screen URL')" class="btn btn-secondary btn-sm"><i class="fas fa-copy"></i> Copy</button>
            <a href="<?= $url ?>" target="_blank" class="btn btn-secondary btn-sm"><i class="fas fa-external-link-alt"></i> Open</a>
            <button onclick="showQR('<?= $url ?>','<?= clean($sc['name']) ?>')" class="btn btn-secondary btn-sm"><i class="fas fa-qrcode"></i> QR Code</button>
          </div>
        </div>
        <?php endforeach; ?>
      </div>
      <?php endif; ?>
    </div>
  </div>

</div>

<!-- Method 3: Android APK -->
<div class="card" style="margin-bottom:20px">
  <div class="card-head">
    <h3><i class="fas fa-mobile-alt" style="color:#3ddc84"></i> Method 3 — Android WebView APK (Advanced)</h3>
    <span style="font-size:12px;color:var(--text2)">Create a dedicated app that auto-starts on TV boot</span>
  </div>
  <div class="card-body">
    <div style="display:grid;grid-template-columns:1fr 1fr;gap:20px">
      <div>
        <h4 style="font-size:14px;font-weight:600;margin-bottom:12px;color:var(--text)">Option A — Use WebIntoApp (Free, No Code)</h4>
        <div style="display:flex;flex-direction:column;gap:8px;font-size:13px;color:var(--text2)">
          <div style="background:var(--bg2);border-radius:6px;padding:10px">1. Go to <a href="https://www.webintoapp.com" target="_blank" style="color:var(--accent)">webintoapp.com</a></div>
          <div style="background:var(--bg2);border-radius:6px;padding:10px">2. Enter your player URL:<br><span style="font-family:monospace;color:var(--accent);font-size:11px"><?= $playerUrl ?></span></div>
          <div style="background:var(--bg2);border-radius:6px;padding:10px">3. Set: Fullscreen=ON, Orientation=Landscape, Keep Screen ON=YES</div>
          <div style="background:var(--bg2);border-radius:6px;padding:10px">4. Download APK → Install on Android TV via ADB or USB</div>
        </div>
        <a href="https://www.webintoapp.com" target="_blank" class="btn btn-primary" style="margin-top:12px"><i class="fas fa-external-link-alt"></i> Open WebIntoApp</a>
      </div>
      <div>
        <h4 style="font-size:14px;font-weight:600;margin-bottom:12px;color:var(--text)">Option B — Use GoNative.io (Professional)</h4>
        <div style="display:flex;flex-direction:column;gap:8px;font-size:13px;color:var(--text2)">
          <div style="background:var(--bg2);border-radius:6px;padding:10px">1. Go to <a href="https://gonative.io" target="_blank" style="color:var(--accent)">gonative.io</a></div>
          <div style="background:var(--bg2);border-radius:6px;padding:10px">2. Enter your player URL and app name</div>
          <div style="background:var(--bg2);border-radius:6px;padding:10px">3. Enable: Fullscreen, Keep Awake, Auto-start on boot</div>
          <div style="background:var(--bg2);border-radius:6px;padding:10px">4. Build APK → Install on TV</div>
        </div>
        <a href="https://gonative.io" target="_blank" class="btn btn-primary" style="margin-top:12px"><i class="fas fa-external-link-alt"></i> Open GoNative</a>
      </div>
    </div>

    <!-- ADB Install Instructions -->
    <div style="margin-top:20px;background:var(--bg2);border-radius:8px;padding:16px">
      <h4 style="font-size:13px;font-weight:600;margin-bottom:10px;color:var(--text)"><i class="fas fa-terminal" style="color:var(--yellow)"></i> Install APK via ADB (for any Android TV)</h4>
      <div style="font-size:12px;color:var(--text2);margin-bottom:10px">Enable Developer Mode on TV → Settings → About → Click Build Number 7 times → Enable ADB debugging</div>
      <div style="background:var(--bg);border-radius:6px;padding:12px;font-family:'JetBrains Mono',monospace;font-size:12px;color:#4ade80">
        # Connect to TV over WiFi<br>
        adb connect YOUR_TV_IP:5555<br><br>
        # Install the APK<br>
        adb install displaypilot.apk<br><br>
        # Set as launcher (auto-start)<br>
        adb shell cmd package set-home-activity com.displaypilot/.MainActivity
      </div>
    </div>
  </div>
</div>

<!-- TV Compatibility -->
<div class="card">
  <div class="card-head"><h3><i class="fas fa-tv" style="color:var(--accent)"></i> TV Compatibility Guide</h3></div>
  <div class="card-body">
    <div style="display:grid;grid-template-columns:repeat(auto-fit,minmax(200px,1fr));gap:12px">
      <?php
      $tvs = [
        ['Samsung Smart TV','Tizen OS','Install Silk Browser or use Samsung Internet','#1428a0','fa-tv'],
        ['LG Smart TV','webOS','Use LG Browser or install via USB','#a50034','fa-tv'],
        ['Android TV / Google TV','Android 8+','Install Chrome from Play Store','#3ddc84','fa-android'],
        ['Amazon Fire TV','Fire OS','Silk Browser pre-installed, just open URL','#ff9900','fa-fire'],
        ['TCL / Hisense','Android TV','Same as Android TV — Chrome/Firefox','#cc0000','fa-tv'],
        ['Raspberry Pi','Any OS','Use Chromium kiosk mode','#c51a4a','fa-raspberry-pi'],
      ];
      foreach ($tvs as $tv): ?>
      <div style="background:var(--bg2);border-radius:8px;padding:14px;border:1px solid var(--border)">
        <div style="display:flex;align-items:center;gap:8px;margin-bottom:8px">
          <i class="fas <?= $tv[4] ?>" style="color:<?= $tv[3] ?>;font-size:18px"></i>
          <div>
            <div style="font-weight:600;font-size:13px;color:var(--text)"><?= $tv[0] ?></div>
            <div style="font-size:11px;color:var(--text2)"><?= $tv[1] ?></div>
          </div>
        </div>
        <div style="font-size:12px;color:var(--text2)"><?= $tv[2] ?></div>
      </div>
      <?php endforeach; ?>
    </div>
  </div>
</div>

<!-- QR Code Modal -->
<div class="overlay" id="qrModal">
  <div class="modal">
    <div class="modal-hdr">
      <h2><i class="fas fa-qrcode"></i> QR Code — <span id="qrScreenName"></span></h2>
      <button class="modal-x" onclick="hideModal('qrModal')">&times;</button>
    </div>
    <div class="modal-body" style="text-align:center">
      <div id="qrContainer" style="padding:20px;background:#fff;border-radius:8px;display:inline-block;margin-bottom:16px"></div>
      <div id="qrUrl" style="font-size:11px;color:var(--text2);word-break:break-all;padding:0 10px;font-family:monospace"></div>
      <div style="margin-top:16px;font-size:13px;color:var(--text2)">Scan with TV remote camera or point phone camera at screen</div>
    </div>
    <div class="modal-foot">
      <button class="btn btn-secondary" onclick="hideModal('qrModal')">Close</button>
      <button class="btn btn-primary" onclick="downloadQR()"><i class="fas fa-download"></i> Download QR</button>
    </div>
  </div>
</div>

<script src="https://cdnjs.cloudflare.com/ajax/libs/qrcodejs/1.0.0/qrcode.min.js"></script>
<script>
function showQR(url, name) {
  document.getElementById('qrScreenName').textContent = name;
  document.getElementById('qrUrl').textContent = url;
  const c = document.getElementById('qrContainer');
  c.innerHTML = '';
  new QRCode(c, { text: url, width: 200, height: 200, colorDark:'#000000', colorLight:'#ffffff', correctLevel: QRCode.CorrectLevel.H });
  showModal('qrModal');
}
function downloadQR() {
  const canvas = document.querySelector('#qrContainer canvas');
  if (!canvas) { toast('QR not ready','err'); return; }
  const a = document.createElement('a');
  a.download = 'displaypilot-qr.png';
  a.href = canvas.toDataURL('image/png');
  a.click();
  toast('QR code downloaded!','ok');
}
</script>
<?php layout_foot(); ?>
