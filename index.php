<?php require_once __DIR__.'/config.php'; require_once __DIR__.'/includes/functions.php'; ses(); header('Location:'.SITE_URL.(loggedIn()?'/dashboard.php':'/login.php')); exit;
