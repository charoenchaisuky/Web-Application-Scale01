<?php
/**
 * sign_save.php — บันทึกลายเซ็นของใบชั่ง
 * POST: side = left (ผู้ชั่ง) | right (ลูกค้า), trip_id, signature_base64
 */
require_once 'lib.php';

$conn = require_db();

$side    = $_POST['side'] ?? '';
$trip_id = (int)($_POST['trip_id'] ?? 0);   // เลขเท่านั้น เพราะใช้ตั้งชื่อไฟล์
$base64  = $_POST['signature_base64'] ?? null;

if (!in_array($side, ['left', 'right'], true) || $trip_id <= 0 || !$base64) {
    echo json_encode(['success' => false, 'error' => 'ข้อมูลไม่ครบถ้วน']);
    exit;
}

$data = base64_decode(preg_replace('#^data:image/\w+;base64,#i', '', $base64));

// โฟลเดอร์ตามปี/เดือน
$year   = date('Y');
$month  = date('m');
$folder = __DIR__ . "/../../img/signatures/$year/$month";
if (!is_dir($folder)) {
    mkdir($folder, 0777, true);
}

$filename = "ticket_{$year}{$month}_trip{$trip_id}_" . date('Ymd_His') . "_{$side}.png";
file_put_contents("$folder/$filename", $data);

$webPath = "img/signatures/$year/$month/$filename";

$stmt = $conn->prepare("
    UPDATE trips
    SET signature_{$side}_path = :path,
        signature_{$side}_at   = NOW()
    WHERE id = :id
");
$stmt->execute([':path' => $webPath, ':id' => $trip_id]);

// แจ้งหน้าอื่นผ่าน WebSocket
require_once 'ws_push.php';
ws_push(['type' => "sign_{$side}_done", 'trip_id' => $trip_id]);

echo json_encode(['success' => true, 'path' => $webPath]);
