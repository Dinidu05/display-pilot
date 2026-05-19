<?php
function layout_head(string $title = ''): void {
    global $_user;
    if (!defined('DB_HOST')) require_once dirname(__DIR__) . '/config.php';
    require_once __DIR__ . '/db.php';
    require_once __DIR__ . '/functions.php';
    $_user = requireAuth();

    $page = basename($_SERVER['PHP_SELF'], '.php');
    $t    = $title ?: ucfirst(str_replace('-',' ', $page));

    // Use SITE_URL for asset paths (configured in config.php)
    $base = rtrim(SITE_URL, '/');

    $alerts = 0;
    try { $alerts = db()->val("SELECT COUNT(*) c FROM alerts WHERE status='active'"); } catch (\Exception $e) {}
?>
<!DOCTYPE html>
<html lang="en">
<head>
<meta charset="UTF-8">
<meta name="viewport" content="width=device-width,initial-scale=1">
<title><?= e($t) ?> — <?= SITE_NAME ?></title>
<link rel="stylesheet" href="<?= $base ?>/css/app.css">
<link rel="stylesheet" href="https://cdnjs.cloudflare.com/ajax/libs/font-awesome/6.5.0/css/all.min.css">
</head>
<body>
<div class="layout">

<!-- SIDEBAR -->
<aside class="sidebar" id="sidebar">
  <div class="s-logo">
    <div class="s-logo-icon"><i class="fas fa-tv"></i></div>
    <div><div class="s-logo-text"><?= SITE_NAME ?></div><div class="s-logo-ver">v<?= APP_VERSION ?></div></div>
  </div>
  <nav class="s-nav">
    <?php $p = $page; ?>
    <a href="<?= SITE_URL ?>/dashboard.php" class="s-link <?= $p==='dashboard'?'active':'' ?>"><i class="fas fa-th-large"></i>Dashboard</a>
    <a href="<?= SITE_URL ?>/screens.php"   class="s-link <?= $p==='screens'  ?'active':'' ?>"><i class="fas fa-desktop"></i>Screens</a>
    <div class="s-group-hdr <?= in_array($p,['media'])?'open':'' ?>">
      <i class="fas fa-photo-film" style="width:16px;text-align:center;font-size:13px;flex-shrink:0"></i>Media<i class="fas fa-chevron-down arr"></i>
    </div>
    <div class="s-sub">
      <a href="<?= SITE_URL ?>/media.php"           class="s-sub-link <?= ($p==='media'&&!isset($_GET['t']))?'active':'' ?>">All Media</a>
      <a href="<?= SITE_URL ?>/media.php?t=image"   class="s-sub-link <?= ($p==='media'&&($_GET['t']??'')==='image')?'active':'' ?>">Images</a>
      <a href="<?= SITE_URL ?>/media.php?t=video"   class="s-sub-link <?= ($p==='media'&&($_GET['t']??'')==='video')?'active':'' ?>">Videos</a>
      <a href="<?= SITE_URL ?>/media.php?t=webpage" class="s-sub-link <?= ($p==='media'&&($_GET['t']??'')==='webpage')?'active':'' ?>">Web Links</a>
    </div>
    <a href="<?= SITE_URL ?>/playlists.php" class="s-link <?= $p==='playlists'?'active':'' ?>"><i class="fas fa-list-ul"></i>Playlists</a>
    <a href="<?= SITE_URL ?>/schedules.php" class="s-link <?= $p==='schedules'?'active':'' ?>"><i class="fas fa-calendar-alt"></i>Schedules</a>
    <a href="<?= SITE_URL ?>/alerts.php"    class="s-link <?= $p==='alerts'   ?'active':'' ?>">
      <i class="fas fa-bell"></i>Alerts &amp; Control
      <?php if ($alerts > 0): ?><span class="s-badge"><?= $alerts ?></span><?php endif; ?>
    </a>
    <?php if (in_array($_user['role'], ['admin','manager'])): ?>
    <a href="<?= SITE_URL ?>/users.php"    class="s-link <?= $p==='users'   ?'active':'' ?>"><i class="fas fa-users"></i>Users</a>
    <a href="<?= SITE_URL ?>/settings.php" class="s-link <?= $p==='settings'?'active':'' ?>"><i class="fas fa-cog"></i>Settings</a>
    <a href="<?= SITE_URL ?>/android-tv.php" class="s-link <?= $p==='android-tv'?'active':'' ?>"><i class="fab fa-android" style="color:#3ddc84"></i>Android TV App</a>
    <?php endif; ?>
  </nav>
  <div class="s-footer">
    <div style="font-size:11px;color:var(--text2);text-align:center">🕐 Dubai: <span id="dubaiClock" style="font-family:'JetBrains Mono',monospace;font-size:11px"></span></div>
  </div>
</aside>

<!-- MAIN -->
<div class="wrap">
  <header class="topbar">
    <div class="tb-left">
      <button class="tb-toggle" onclick="toggleSidebar()"><i class="fas fa-bars"></i></button>
      <div class="tb-title"><?= e($t) ?></div>
    </div>
    <div class="tb-right">
      <?php if ($alerts > 0): ?>
      <a href="<?= SITE_URL ?>/alerts.php" class="tb-alert-badge"><i class="fas fa-bell"></i><?= $alerts ?> ALERT<?= $alerts>1?'S':'' ?></a>
      <?php endif; ?>
      <a href="<?= SITE_URL ?>/screens.php" class="btn btn-primary btn-sm"><i class="fas fa-plus"></i>Add Screen</a>
      <div class="user-menu">
        <div class="user-avatar" onclick="toggleUserDrop()"><?= strtoupper(substr($_user['name'],0,1)) ?></div>
        <div class="user-drop" id="uDrop">
          <div class="ud-info"><strong><?= e($_user['name']) ?></strong><small><?= e($_user['role']) ?></small></div>
          <a href="<?= SITE_URL ?>/profile.php" class="ud-link"><i class="fas fa-user"></i>Profile</a>
          <a href="<?= SITE_URL ?>/logout.php"  class="ud-link"><i class="fas fa-sign-out-alt"></i>Logout</a>
        </div>
      </div>
    </div>
  </header>
  <main class="main">
<?php
}

function layout_foot(): void {
    $base = rtrim(SITE_URL, '/');
    echo "\n  </main>\n</div>\n</div>\n";
    echo '<script src="' . $base . '/js/app.js"></script>';
    echo "\n</body>\n</html>";
}
