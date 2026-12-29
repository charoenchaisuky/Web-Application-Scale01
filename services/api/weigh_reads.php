<?php
// File: /var/www/html/services/api/weigh_reads.php
// Version: FINAL (2025-11) - lean, safe, and compatible with last_source_device

header('Content-Type: application/json; charset=utf-8');
require_once __DIR__ . '/database.php';
date_default_timezone_set('Asia/Bangkok');

function ok($d){ echo json_encode(['success'=>true,'data'=>$d], JSON_UNESCAPED_UNICODE); exit; }
function err($m,$c=400){ http_response_code($c); echo json_encode(['success'=>false,'error'=>$m], JSON_UNESCAPED_UNICODE); exit; }
function ip() { return $_SERVER['HTTP_X_FORWARDED_FOR'] ?? $_SERVER['REMOTE_ADDR'] ?? null; }

$pdo = getDbConnection();

# =========================================================
# 🔹 POST: Push real-time จาก Python agent
# =========================================================
if ($_SERVER['REQUEST_METHOD'] === 'POST') {
    $json = json_decode(file_get_contents('php://input'), true) ?? [];

    $station = trim($json['station_code'] ?? '');
    $api_key = trim($json['api_key'] ?? '');
    $parsed  = isset($json['parsed_weight']) ? (float)$json['parsed_weight'] : null;
    $raw     = isset($json['raw_value']) ? substr($json['raw_value'], 0, 255) : null;
    $status  = in_array(($json['status'] ?? ''), ['connected','disconnected','error']) ? $json['status'] : 'disconnected';
    $src_dev = isset($json['source_device']) ? substr($json['source_device'], 0, 64) : null;

    if ($station === '' || $api_key === '') err('station_code/api_key required', 401);

    # ✅ ตรวจสอบสิทธิ์เครื่องชั่ง
    $st = $pdo->prepare("SELECT id FROM scale_devices WHERE code=? AND api_key=?");
    $st->execute([$station, $api_key]);
    $dev = $st->fetch(PDO::FETCH_ASSOC);
    if (!$dev) err('Unauthorized', 401);

    # ✅ อัปเดตสถานะล่าสุด ไม่บันทึก weigh_reads
    $st = $pdo->prepare("
        UPDATE scale_devices
        SET last_raw_value=?, last_parsed_weight=?, last_status=?, last_seen=NOW(), 
            client_ip=?, last_source_device=?
        WHERE id=?
    ");
    $st->execute([$raw, $parsed, $status, ip(), $src_dev, $dev['id']]);

    ok([
        'station'        => $station,
        'status'         => $status,
        'parsed_weight'  => $parsed,
        'raw_value'      => $raw,
        'source_device'  => $src_dev,
        'message'        => 'status updated (no log insert)'
    ]);
}

# =========================================================
# 🔹 GET: สำหรับ Dashboard หรือ save น้ำหนักจริง
# =========================================================
$station = isset($_GET['station']) ? trim($_GET['station']) : null;
$max_age = isset($_GET['max_age']) ? max(1, (int)$_GET['max_age']) : 5; // วินาทีที่ถือว่าข้อมูลยังสดใหม่

if (!$station) {
    $row = $pdo->query("SELECT code FROM scale_devices ORDER BY id ASC LIMIT 1")->fetch(PDO::FETCH_ASSOC);
    if ($row) $station = $row['code']; else err('No scale registered',404);
}

$st = $pdo->prepare("SELECT *, TIMESTAMPDIFF(SECOND, last_seen, NOW()) AS sec_ago
                     FROM scale_devices WHERE code=?");
$st->execute([$station]);
$dev = $st->fetch(PDO::FETCH_ASSOC);
if (!$dev) err('Unknown station',404);

$sec_ago = is_null($dev['last_seen']) ? PHP_INT_MAX : (int)$dev['sec_ago'];
$is_stale = ($sec_ago > $max_age);

if ($is_stale) {
    $latest = [
        'parsed_weight' => 0.0,
        'raw_value'     => 'Stale / No heartbeat',
        'timestamp'     => $dev['last_seen'] ? strtotime($dev['last_seen']) : null,
        'status'        => 'disconnected',
        'stale'         => true,
        'sec_ago'       => $sec_ago,
        'station'       => $station,
        'source_device' => $dev['last_source_device'] ?? null
    ];
} else {
    $latest = [
        'parsed_weight' => $dev['last_parsed_weight'] !== null ? (float)$dev['last_parsed_weight'] : 0.0,
        'raw_value'     => $dev['last_raw_value'] ?? '',
        'timestamp'     => $dev['last_seen'] ? strtotime($dev['last_seen']) : null,
        'status'        => $dev['last_status'] ?? 'disconnected',
        'stale'         => false,
        'sec_ago'       => $sec_ago,
        'station'       => $station,
        'source_device' => $dev['last_source_device'] ?? null
    ];
}

# =========================================================
# 🔹 บันทึกเฉพาะเมื่อ ?save=1 (ตอนกดชั่งจริง)
# =========================================================
if (isset($_GET['save']) && $_GET['save'] == '1') {
    if ($latest['stale'] || $latest['status'] !== 'connected') {
        err('Scale is not live (stale or disconnected); cannot save.', 409);
    }

    if (session_status() === PHP_SESSION_NONE) {
        session_start();
    }
    $recorded_by = $_SESSION['username'] ?? 'system';

    $st2 = $pdo->prepare("
        INSERT INTO weigh_reads(station_code, raw_value, parsed_weight, unit, source_device, status, recorded_by)
        VALUES(?, ?, ?, 'kg', ?, ?, ?)
    ");
    $st2->execute([
        $station,
        $latest['raw_value'] ?: (string)$latest['parsed_weight'],
        $latest['parsed_weight'],
        $latest['source_device'],
        $latest['status'],
        $recorded_by
    ]);

    ok(['id'=>(int)$pdo->lastInsertId(), 'parsed_weight'=>$latest['parsed_weight']]);
}

# =========================================================
# 🔹 ส่งข้อมูลสถานะ real-time กลับไป (dashboard)
# =========================================================
ok($latest);
?>
