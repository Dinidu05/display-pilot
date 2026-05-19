<?php
require_once __DIR__ . '/config.php';
require_once __DIR__ . '/includes/db.php';
require_once __DIR__ . '/includes/functions.php';

ses();
$name = $_SESSION['uname'] ?? 'User';

// Perform logout
if (loggedIn()) {
    actLog('logout', 'user', $_SESSION['uid'] ?? null, 'Logged out');
    session_destroy();
}
?>
<!DOCTYPE html>
<html lang="en">
<head>
<meta charset="UTF-8">
<meta name="viewport" content="width=device-width,initial-scale=1">
<meta http-equiv="refresh" content="3;url=<?= SITE_URL ?>/login.php">
<title>Logged Out — <?= SITE_NAME ?></title>
<link rel="stylesheet" href="<?= SITE_URL ?>/css/app.css">
<link rel="stylesheet" href="https://cdnjs.cloudflare.com/ajax/libs/font-awesome/6.5.0/css/all.min.css">
</head>
<body class="login-body">
<div style="text-align:center;padding:40px 20px">
  <div style="width:70px;height:70px;background:var(--bg3);border:2px solid var(--border);border-radius:50%;display:flex;align-items:center;justify-content:center;font-size:28px;margin:0 auto 20px">
    <i class="fas fa-sign-out-alt" style="color:var(--accent)"></i>
  </div>
  <h2 style="font-size:22px;font-weight:700;margin-bottom:8px">Goodbye, <?= htmlspecialchars($name) ?>!</h2>
  <p style="color:var(--text2);font-size:14px;margin-bottom:24px">You have been securely logged out.</p>
  <div style="font-size:13px;color:var(--text2);margin-bottom:20px">Redirecting to login in 3 seconds...</div>
  <a href="<?= SITE_URL ?>/login.php" style="display:inline-flex;align-items:center;gap:8px;padding:11px 24px;background:var(--accent);color:#fff;border-radius:8px;font-weight:600;font-size:14px;text-decoration:none">
    <i class="fas fa-sign-in-alt"></i> Sign In Again
  </a>
</div>
</body>
</html>
