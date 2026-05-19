<?php
require_once dirname(__DIR__).'/config.php';
require_once dirname(__DIR__).'/includes/db.php';
header('Content-Type: application/json');
header('Cache-Control: no-store, no-cache, must-revalidate');
header('Pragma: no-cache');
header('Access-Control-Allow-Origin: *');

$sid = (int)($_GET['screen_id'] ?? 0);
if (!$sid) { echo json_encode(['items'=>[], 'error'=>'No screen_id']); exit; }

// Load screen first
$sc = db()->row("SELECT * FROM `screens` WHERE `id`=?", [$sid]);
if (!$sc) { echo json_encode(['items'=>[], 'error'=>'Screen not found: '.$sid]); exit; }

// Update ping status safely
try {
    $stopped = !empty($sc['is_stopped']) ? 1 : 0;
    $newStatus = $stopped ? 'stopped' : 'online';
    db()->run("UPDATE `screens` SET `last_ping`=NOW(), `ip_address`=?, `status`=? WHERE `id`=?",
        [$_SERVER['REMOTE_ADDR'] ?? '', $newStatus, $sid]);
} catch (\Exception $e) {
    // Column might not exist - try simpler update
    try { db()->run("UPDATE `screens` SET `last_ping`=NOW() WHERE `id`=?", [$sid]); }
    catch (\Exception $e2) {}
}

// Check if stopped
if (!empty($sc['is_stopped'])) {
    echo json_encode(['items'=>[], 'stopped'=>true]); exit;
}

// Check active alerts (PHP-side matching to avoid SQL edge cases)
$alertRow = null;
try {
    $allAlerts = db()->rows("SELECT * FROM `alerts` WHERE `status`='active' AND (`show_until` IS NULL OR `show_until`>NOW()) ORDER BY `created_at` DESC LIMIT 20");
    foreach ($allAlerts as $a) {
        if ($a['target'] === 'all') { $alertRow = $a; break; }
        $ids = array_filter(array_map('intval', preg_split('/[\s,]+/', $a['screen_ids'] ?? '')));
        if (in_array($sid, $ids)) { $alertRow = $a; break; }
    }
} catch (\Exception $e) {}

if ($alertRow) {
    echo json_encode(['alert' => [
        'id'         => (int)$alertRow['id'],
        'title'      => $alertRow['title'],
        'message'    => $alertRow['message'],
        'type'       => $alertRow['type'],
        'bg_color'   => $alertRow['bg_color'],
        'text_color' => $alertRow['text_color'],
        'duration'   => (int)$alertRow['duration'],
    ]]); exit;
}

// Get content - check schedule first, then assigned content
$items = [];
$today = date('Y-m-d');
$time  = date('H:i:s');

// 1. Check active schedule
try {
    $sch = db()->row(
        "SELECT * FROM `schedules` WHERE `screen_id`=? AND `status`='active'
         AND `start_date`<=? AND (`end_date` IS NULL OR `end_date`>=?)
         AND `start_time`<=? AND `end_time`>=?
         ORDER BY `priority` DESC LIMIT 1",
        [$sid, $today, $today, $time, $time]
    );
    if ($sch) {
        if ($sch['content_type'] === 'playlist' && !empty($sch['playlist_id'])) {
            $rows = db()->rows("SELECT pi.*, m.name, m.type, m.filename, m.url, m.duration AS dd
                FROM `playlist_items` pi
                JOIN `media` m ON pi.media_id=m.id
                WHERE pi.playlist_id=? ORDER BY pi.sort_order", [$sch['playlist_id']]);
            foreach ($rows as $r) $items[] = buildItem($r);
        } elseif (!empty($sch['media_id'])) {
            $m = db()->row("SELECT * FROM `media` WHERE `id`=?", [$sch['media_id']]);
            if ($m) $items[] = buildItem($m);
        }
    }
} catch (\Exception $e) {}

// 2. Assigned playlist
if (empty($items) && !empty($sc['current_playlist_id'])) {
    try {
        $rows = db()->rows("SELECT pi.*, m.name, m.type, m.filename, m.url, m.duration AS dd
            FROM `playlist_items` pi
            JOIN `media` m ON pi.media_id=m.id
            WHERE pi.playlist_id=? ORDER BY pi.sort_order", [$sc['current_playlist_id']]);
        foreach ($rows as $r) $items[] = buildItem($r);
    } catch (\Exception $e) {}
}

// 3. Assigned single media
if (empty($items) && !empty($sc['current_media_id'])) {
    try {
        $m = db()->row("SELECT * FROM `media` WHERE `id`=?", [$sc['current_media_id']]);
        if ($m) $items[] = buildItem($m);
    } catch (\Exception $e) {}
}

echo json_encode([
    'items'   => $items,
    'stopped' => false,
    'debug'   => [
        'screen_id'          => $sid,
        'current_media_id'   => $sc['current_media_id'] ?? null,
        'current_playlist_id'=> $sc['current_playlist_id'] ?? null,
        'items_count'        => count($items),
    ]
]);

function buildItem(array $m): array {
    $url = '';
    if (!empty($m['filename'])) $url = UPLOAD_URL . $m['filename'];
    elseif (!empty($m['url']))  $url = $m['url'];
    return [
        'id'       => (int)$m['id'],
        'name'     => $m['name'],
        'type'     => $m['type'],
        'url'      => $url,
        'duration' => (int)($m['duration'] ?? $m['dd'] ?? 10),
    ];
}
