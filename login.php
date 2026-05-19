<?php
require_once __DIR__ . '/config.php';
require_once __DIR__ . '/includes/db.php';
require_once __DIR__ . '/includes/functions.php';

ses();
if (loggedIn()) { header('Location: ' . SITE_URL . '/dashboard.php'); exit; }

$err = '';
$base = rtrim(SITE_URL, '/');

if ($_SERVER['REQUEST_METHOD'] === 'POST') {
    // Rate limit check BEFORE password verification
    $ip = $_SERVER['REMOTE_ADDR'] ?? '0.0.0.0';
    $key = 'login_fail_' . md5($ip);
    if (!isset($_SESSION[$key])) $_SESSION[$key] = ['count'=>0,'until'=>0];
    $rl = &$_SESSION[$key];

    if ($rl['until'] > time()) {
        $wait = ceil(($rl['until'] - time()) / 60);
        $err = "Too many failed attempts. Try again in {$wait} minute(s).";
    } else {
        $email = trim($_POST['email'] ?? '');
        $pass  = $_POST['password'] ?? '';

        // Validate inputs
        if (!$email || !$pass) {
            $err = 'Please enter email and password.';
        } elseif (!filter_var($email, FILTER_VALIDATE_EMAIL)) {
            $err = 'Invalid email format.';
        } else {
            if (doLogin($email, $pass)) {
                // SUCCESS: reset rate limit, regenerate session ID (prevent fixation)
                $rl = ['count'=>0,'until'=>0];
                session_regenerate_id(true);
                header('Location: ' . SITE_URL . '/dashboard.php');
                exit;
            } else {
                // FAILED: increment counter
                $rl['count']++;
                if ($rl['count'] >= 5) {
                    $rl['until'] = time() + 900; // 15 min lockout
                    $rl['count'] = 0;
                    $err = 'Account locked for 15 minutes due to too many failed attempts.';
                } else {
                    $left = 5 - $rl['count'];
                    $err = "Invalid email or password. {$left} attempt(s) remaining.";
                }
                // Consistent timing (prevent timing attacks)
                usleep(random_int(100000, 300000));
            }
        }
    }
}
?>
<!DOCTYPE html>
<html lang="en">
<head>
<meta charset="UTF-8">
<meta name="viewport" content="width=device-width,initial-scale=1">
<title>Sign In — <?= SITE_NAME ?></title>
<link rel="stylesheet" href="<?= $base ?>/css/app.css">
<link rel="stylesheet" href="https://cdnjs.cloudflare.com/ajax/libs/font-awesome/6.5.0/css/all.min.css">
</head>
<body class="login-body">
<div class="login-wrap">
  <div class="login-logo">
    <div class="login-logo-icon"><i class="fas fa-tv" style="color:#fff"></i></div>
    <h1><?= SITE_NAME ?></h1>
    <p>Digital Signage Management Platform</p>
  </div>
  <div class="login-card">
    <h2>Welcome back</h2>
    <p>Sign in to manage your displays</p>
    <?php if ($err): ?>
    <div class="alert alert-danger">
      <i class="fas fa-exclamation-circle"></i>
      <span><?= htmlspecialchars($err) ?></span>
    </div>
    <?php endif; ?>
    <form method="post" autocomplete="on" novalidate>
      <div class="form-group">
        <label class="label" for="email">Email Address</label>
        <input type="email" id="email" name="email" class="input"
               placeholder="your@email.com" required autofocus
               value="<?= htmlspecialchars($_POST['email'] ?? '') ?>">
      </div>
      <div class="form-group">
        <label class="label" for="pw">Password</label>
        <div style="position:relative">
          <input type="password" id="pw" name="password" class="input"
                 placeholder="••••••••" required style="padding-right:44px">
          <button type="button"
                  onclick="var f=document.getElementById('pw');f.type=f.type==='password'?'text':'password';this.querySelector('i').className='fas fa-eye'+(f.type==='text'?'-slash':'')"
                  style="position:absolute;right:12px;top:50%;transform:translateY(-50%);background:none;border:none;color:var(--text2);cursor:pointer;font-size:14px;padding:0"
                  tabindex="-1" aria-label="Toggle password">
            <i class="fas fa-eye"></i>
          </button>
        </div>
      </div>
      <button type="submit" class="btn btn-primary" style="width:100%;justify-content:center;padding:11px;font-size:14px;margin-top:4px">
        <i class="fas fa-sign-in-alt"></i> Sign In
      </button>
    </form>
  </div>
</div>
</body>
</html>
