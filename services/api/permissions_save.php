<?php
require_once 'api_guard.php';
$conn = require_db();

$input = json_decode(file_get_contents("php://input"), true);

$user_id = $input['user_id'] ?? 0;
$permissions = $input['permissions'] ?? [];

$changed_by = $_SESSION['username'] ?? 'system';

// โหลดค่าปัจจุบัน (สำหรับบันทึก LOG)
$stmtOld = $conn->prepare("
    SELECT page_key, allow_view
    FROM user_permissions
    WHERE user_id = ?
");
$stmtOld->execute([$user_id]);
$oldPermissions = $stmtOld->fetchAll(PDO::FETCH_KEY_PAIR);

// ลบของเก่าออก (ตามโครงสร้างปัจจุบัน)
$conn->prepare("DELETE FROM user_permissions WHERE user_id=?")->execute([$user_id]);

// เตรียม insert ใหม่
$stmt = $conn->prepare("
    INSERT INTO user_permissions (user_id, page_key, allow_view, updated_by)
    VALUES (?, ?, ?, ?)
");

$logStmt = $conn->prepare("
    INSERT INTO user_permission_logs (target_user_id, page_key, old_value, new_value, changed_by)
    VALUES (?, ?, ?, ?, ?)
");

foreach ($permissions as $key => $val) {

    // new record
    $stmt->execute([$user_id, $key, $val ? 1 : 0, $changed_by]);

    // old value (null = never set)
    $old = $oldPermissions[$key] ?? null;
    $new = $val ? 1 : 0;

    // log เฉพาะตอนมีความเปลี่ยนแปลง
    if ($old !== $new) {
        $logStmt->execute([$user_id, $key, $old, $new, $changed_by]);
    }
}

echo json_encode(["success" => true]);
