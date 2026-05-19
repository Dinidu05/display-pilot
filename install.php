<?php
// ⚠️  SECURITY: Delete this file after installation!
// This file should NOT be accessible on production.
// To disable: rename to install.php.disabled or delete it.
if (file_exists(__DIR__ . '/.installed')) {
    die('<div style="font-family:sans-serif;padding:40px;background:#0d1117;color:#ef4444;text-align:center"><h2>⛔ Already Installed</h2><p>Delete install.php for security!</p></div>');
}
require_once __DIR__ . '/config.php';
$log = []; $ok = true;

try {
    $pdo = new PDO("mysql:host=".DB_HOST.";dbname=".DB_NAME.";charset=utf8mb4", DB_USER, DB_PASS,
        [PDO::ATTR_ERRMODE => PDO::ERRMODE_EXCEPTION]);
    $log[] = ['ok', 'Connected to <strong>'.DB_NAME.'</strong>'];
} catch (PDOException $e) {
    $log[] = ['fail', 'Connection failed: ' . htmlspecialchars($e->getMessage())];
    $ok = false;
}

// Helper: get actual column names of settings table
function settingsCols(PDO $pdo): array {
    try {
        $cols = $pdo->query("SHOW COLUMNS FROM `settings`")->fetchAll(PDO::FETCH_COLUMN);
        if (in_array('setting_key', $cols)) return ['setting_key', 'setting_val'];
        if (in_array('k', $cols))           return ['k', 'v'];
        if (in_array('key', $cols))         return ['`key`', '`value`'];
    } catch (Exception $e) {}
    return ['setting_key', 'setting_val']; // default for new table
}

if ($ok) {

    // ── STEP 1: Fix old settings table schema BEFORE creating tables ──
    try {
        $existing = $pdo->query("SHOW COLUMNS FROM `settings`")->fetchAll(PDO::FETCH_COLUMN);
        if (in_array('k', $existing)) {
            $pdo->exec("ALTER TABLE `settings` CHANGE `k` `setting_key` varchar(100) NOT NULL");
            $pdo->exec("ALTER TABLE `settings` CHANGE `v` `setting_val` text");
            $log[] = ['ok', 'Old settings columns renamed (k→setting_key, v→setting_val)'];
        } elseif (in_array('key', $existing)) {
            $pdo->exec("ALTER TABLE `settings` CHANGE `key` `setting_key` varchar(100) NOT NULL");
            $pdo->exec("ALTER TABLE `settings` CHANGE `value` `setting_val` text");
            $log[] = ['ok', 'Old settings columns renamed (key→setting_key)'];
        }
    } catch (Exception $e) {
        // Table doesn't exist yet — OK, will be created below
    }

    // ── STEP 2: Create all tables ─────────────────────────────────────
    $tbls = [
        'users' => "CREATE TABLE IF NOT EXISTS `users`(
            `id` int NOT NULL AUTO_INCREMENT, `name` varchar(100) NOT NULL,
            `email` varchar(150) NOT NULL, `password` varchar(255) NOT NULL,
            `role` enum('admin','manager','viewer') DEFAULT 'viewer',
            `status` enum('active','inactive') DEFAULT 'active',
            `last_login` datetime DEFAULT NULL,
            `created_at` datetime DEFAULT CURRENT_TIMESTAMP,
            PRIMARY KEY(`id`), UNIQUE KEY `email`(`email`)
        ) ENGINE=InnoDB DEFAULT CHARSET=utf8mb4",

        'screens' => "CREATE TABLE IF NOT EXISTS `screens`(
            `id` int NOT NULL AUTO_INCREMENT, `name` varchar(100) NOT NULL,
            `description` text, `screen_key` varchar(64) NOT NULL,
            `pair_code` varchar(10) DEFAULT NULL,
            `status` enum('online','offline','stopped') DEFAULT 'offline',
            `orientation` enum('landscape','portrait') DEFAULT 'landscape',
            `resolution` varchar(20) DEFAULT '1920x1080',
            `location` varchar(255) DEFAULT NULL,
            `current_media_id` int DEFAULT NULL,
            `current_playlist_id` int DEFAULT NULL,
            `last_ping` datetime DEFAULT NULL,
            `ip_address` varchar(45) DEFAULT NULL,
            `is_stopped` tinyint(1) DEFAULT 0,
            `created_by` int DEFAULT NULL,
            `created_at` datetime DEFAULT CURRENT_TIMESTAMP,
            `updated_at` datetime DEFAULT CURRENT_TIMESTAMP ON UPDATE CURRENT_TIMESTAMP,
            PRIMARY KEY(`id`), UNIQUE KEY `screen_key`(`screen_key`)
        ) ENGINE=InnoDB DEFAULT CHARSET=utf8mb4",

        'media' => "CREATE TABLE IF NOT EXISTS `media`(
            `id` int NOT NULL AUTO_INCREMENT, `name` varchar(255) NOT NULL,
            `type` enum('image','video','webpage') NOT NULL,
            `filename` varchar(255) DEFAULT NULL, `url` text DEFAULT NULL,
            `file_size` bigint DEFAULT NULL, `duration` int DEFAULT 10,
            `tags` varchar(500) DEFAULT NULL, `created_by` int DEFAULT NULL,
            `created_at` datetime DEFAULT CURRENT_TIMESTAMP,
            `updated_at` datetime DEFAULT CURRENT_TIMESTAMP ON UPDATE CURRENT_TIMESTAMP,
            PRIMARY KEY(`id`)
        ) ENGINE=InnoDB DEFAULT CHARSET=utf8mb4",

        'playlists' => "CREATE TABLE IF NOT EXISTS `playlists`(
            `id` int NOT NULL AUTO_INCREMENT, `name` varchar(100) NOT NULL,
            `description` text, `loop_pl` tinyint(1) DEFAULT 1,
            `shuffle` tinyint(1) DEFAULT 0, `created_by` int DEFAULT NULL,
            `created_at` datetime DEFAULT CURRENT_TIMESTAMP,
            PRIMARY KEY(`id`)
        ) ENGINE=InnoDB DEFAULT CHARSET=utf8mb4",

        'playlist_items' => "CREATE TABLE IF NOT EXISTS `playlist_items`(
            `id` int NOT NULL AUTO_INCREMENT, `playlist_id` int NOT NULL,
            `media_id` int NOT NULL, `sort_order` int DEFAULT 0,
            `duration` int DEFAULT NULL, PRIMARY KEY(`id`),
            KEY `playlist_id`(`playlist_id`), KEY `media_id`(`media_id`)
        ) ENGINE=InnoDB DEFAULT CHARSET=utf8mb4",

        'schedules' => "CREATE TABLE IF NOT EXISTS `schedules`(
            `id` int NOT NULL AUTO_INCREMENT, `name` varchar(100) NOT NULL,
            `screen_id` int DEFAULT NULL, `playlist_id` int DEFAULT NULL,
            `media_id` int DEFAULT NULL,
            `content_type` enum('media','playlist') DEFAULT 'media',
            `start_date` date NOT NULL, `end_date` date DEFAULT NULL,
            `start_time` time DEFAULT '00:00:00', `end_time` time DEFAULT '23:59:59',
            `repeat_type` enum('none','daily','weekly','monthly') DEFAULT 'none',
            `priority` int DEFAULT 0,
            `status` enum('active','inactive') DEFAULT 'active',
            `created_by` int DEFAULT NULL,
            `created_at` datetime DEFAULT CURRENT_TIMESTAMP,
            PRIMARY KEY(`id`)
        ) ENGINE=InnoDB DEFAULT CHARSET=utf8mb4",

        'alerts' => "CREATE TABLE IF NOT EXISTS `alerts`(
            `id` int NOT NULL AUTO_INCREMENT, `title` varchar(200) NOT NULL,
            `message` text NOT NULL,
            `type` enum('emergency','warning','info','ticker','fullscreen') DEFAULT 'emergency',
            `bg_color` varchar(7) DEFAULT '#dc2626',
            `text_color` varchar(7) DEFAULT '#ffffff',
            `target` enum('all','selected') DEFAULT 'all',
            `screen_ids` text DEFAULT NULL, `duration` int DEFAULT 30,
            `status` enum('active','inactive') DEFAULT 'active',
            `show_until` datetime DEFAULT NULL, `created_by` int DEFAULT NULL,
            `created_at` datetime DEFAULT CURRENT_TIMESTAMP,
            PRIMARY KEY(`id`)
        ) ENGINE=InnoDB DEFAULT CHARSET=utf8mb4",

        'upload_sessions' => "CREATE TABLE IF NOT EXISTS `upload_sessions`(
            `id` varchar(64) NOT NULL, `filename` varchar(255) NOT NULL,
            `total_chunks` int NOT NULL, `uploaded_chunks` int DEFAULT 0,
            `file_size` bigint DEFAULT NULL, `media_type` varchar(20) DEFAULT 'video',
            `created_by` int DEFAULT NULL,
            `created_at` datetime DEFAULT CURRENT_TIMESTAMP,
            PRIMARY KEY(`id`)
        ) ENGINE=InnoDB DEFAULT CHARSET=utf8mb4",

        'screen_commands' => "CREATE TABLE IF NOT EXISTS `screen_commands`(
            `id` int NOT NULL AUTO_INCREMENT, `screen_id` int NOT NULL,
            `command` enum('reload','update_content','stop','resume','alert') NOT NULL,
            `payload` text DEFAULT NULL,
            `status` enum('pending','executed') DEFAULT 'pending',
            `created_at` datetime DEFAULT CURRENT_TIMESTAMP,
            PRIMARY KEY(`id`), KEY `screen_id`(`screen_id`)
        ) ENGINE=InnoDB DEFAULT CHARSET=utf8mb4",

        'activity_logs' => "CREATE TABLE IF NOT EXISTS `activity_logs`(
            `id` int NOT NULL AUTO_INCREMENT, `user_id` int DEFAULT NULL,
            `action` varchar(100) NOT NULL, `entity_type` varchar(50) DEFAULT NULL,
            `entity_id` int DEFAULT NULL, `details` text DEFAULT NULL,
            `ip` varchar(45) DEFAULT NULL,
            `created_at` datetime DEFAULT CURRENT_TIMESTAMP,
            PRIMARY KEY(`id`)
        ) ENGINE=InnoDB DEFAULT CHARSET=utf8mb4",

        'settings' => "CREATE TABLE IF NOT EXISTS `settings`(
            `id` int NOT NULL AUTO_INCREMENT,
            `setting_key` varchar(100) NOT NULL,
            `setting_val` text,
            PRIMARY KEY(`id`), UNIQUE KEY `setting_key`(`setting_key`)
        ) ENGINE=InnoDB DEFAULT CHARSET=utf8mb4",
    ];

    foreach ($tbls as $name => $sql) {
        try { $pdo->exec($sql); $log[] = ['ok', "Table <b>$name</b> ✓"]; }
        catch (PDOException $e) { $log[] = ['fail', "$name: " . htmlspecialchars($e->getMessage())]; $ok = false; }
    }

    // ── STEP 3: Column upgrades for existing tables ───────────────────
    $upgrades = [
        "ALTER TABLE `screens` ADD COLUMN IF NOT EXISTS `pair_code` varchar(10) DEFAULT NULL",
        "ALTER TABLE `screens` ADD COLUMN IF NOT EXISTS `is_stopped` tinyint(1) DEFAULT 0",
        "ALTER TABLE `screens` ADD COLUMN IF NOT EXISTS `description` text",
        "ALTER TABLE `screens` ADD COLUMN IF NOT EXISTS `current_playlist_id` int DEFAULT NULL",
        "ALTER TABLE `media` ADD COLUMN IF NOT EXISTS `tags` varchar(500) DEFAULT NULL",
        "UPDATE `screens` SET `pair_code`=UPPER(SUBSTRING(HEX(RAND()*16777215),1,6)) WHERE `pair_code` IS NULL OR `pair_code`=''",
    ];
    $upgraded = 0;
    foreach ($upgrades as $sql) { try { $pdo->exec($sql); $upgraded++; } catch (Exception $e) {} }
    $log[] = ['ok', "Schema upgrades applied ($upgraded statements)"];

    // ── STEP 4: Seed data — detect actual column names dynamically ────
    try {
        $h = password_hash('Admin@1234', PASSWORD_DEFAULT);
        $pdo->exec("INSERT IGNORE INTO `users`(name,email,password,role,status)
            VALUES('Administrator','admin@displaypilot.com','$h','admin','active')");

        // Detect actual settings column names after any migration above
        [$kc, $vc] = settingsCols($pdo);
        $seeds = [
            'site_name'        => 'DisplayPilot Pro',
            'timezone'         => 'Asia/Dubai',
            'default_duration' => '10',
        ];
        $stmt = $pdo->prepare("INSERT IGNORE INTO `settings`($kc,$vc) VALUES(?,?)");
        foreach ($seeds as $k => $v) { $stmt->execute([$k, $v]); }

        $log[] = ['ok', "Default data seeded (settings cols: $kc/$vc) — <b>admin@displaypilot.com</b> / <b>Admin@1234</b>"];
    } catch (PDOException $e) {
        $log[] = ['warn', 'Seed error: ' . htmlspecialchars($e->getMessage())];
    }
}

// ── Upload folders ────────────────────────────────────────────────────
foreach (['images','videos','chunks'] as $d) {
    $p = __DIR__ . '/public/uploads/' . $d;
    if (!is_dir($p)) mkdir($p, 0755, true);
}
$log[] = ['ok', 'Upload folders ready (images / videos / chunks)'];
?>
<!DOCTYPE html><html lang="en"><head><meta charset="UTF-8"><title>Install — <?=SITE_NAME?></title>
<style>
*{box-sizing:border-box;margin:0;padding:0}
body{font-family:system-ui,sans-serif;background:#0d1117;color:#e6edf3;min-height:100vh;display:flex;align-items:center;justify-content:center;padding:20px}
.box{background:#161b22;border:1px solid #30363d;border-radius:12px;padding:32px;max-width:680px;width:100%}
h1{font-size:22px;margin-bottom:4px}.sub{color:#8b949e;font-size:13px;margin-bottom:20px}
.row{display:flex;gap:12px;padding:9px 0;border-bottom:1px solid #21262d;font-size:13px;align-items:flex-start}
.row:last-child{border-bottom:none}
.ico{width:22px;height:22px;border-radius:50%;display:flex;align-items:center;justify-content:center;font-size:11px;font-weight:700;flex-shrink:0;margin-top:1px}
.ok{background:#16a34a;color:#fff}.fail{background:#dc2626;color:#fff}.warn{background:#d97706;color:#fff}
.result{border-radius:8px;padding:18px;margin-top:20px;line-height:2.1}
.ok-box{background:rgba(34,197,94,.1);border:1px solid rgba(34,197,94,.3);color:#4ade80}
.fail-box{background:rgba(239,68,68,.1);border:1px solid rgba(239,68,68,.3);color:#f87171}
.btn{display:inline-block;margin-top:16px;padding:12px 28px;background:#f97316;color:#fff;border-radius:8px;text-decoration:none;font-weight:600;font-size:14px;margin-right:10px}
.btn.b{background:#3b82f6}
</style>
</head><body><div class="box">
<h1>📺 <?=SITE_NAME?> — Installer</h1>
<p class="sub">Automatically setting up your database...</p>
<?php foreach ($log as [$type, $msg]): ?>
<div class="row"><div class="ico <?=$type?>"><?=$type==='ok'?'✓':($type==='fail'?'✗':'!')?></div><div><?=$msg?></div></div>
<?php endforeach; ?>
<?php if ($ok): ?>
<div class="result ok-box">
✅ <strong>Installation complete!</strong><br>
🔗 Login: <a href="<?=SITE_URL?>/login.php" style="color:#4ade80"><?=SITE_URL?>/login.php</a><br>
📧 Email: <strong>admin@displaypilot.com</strong><br>
🔑 Password: <strong>Admin@1234</strong><br>
📺 TV Player: <a href="<?=SITE_URL?>/player.php" style="color:#4ade80"><?=SITE_URL?>/player.php</a><br>
⚠️ <strong>Delete install.php after logging in!</strong>
</div>
<?php
// Create .installed marker
@file_put_contents(__DIR__.'/.installed', date('Y-m-d H:i:s'));
?>
<a href="<?=SITE_URL?>/login.php" class="btn">🚀 Open Dashboard</a>
<a href="<?=SITE_URL?>/player.php" class="btn b" target="_blank">📺 TV Player</a>
<?php else: ?>
<div class="result fail-box">❌ Installation failed. Fix the errors above and refresh this page.</div>
<?php endif; ?>
</div></body></html>
