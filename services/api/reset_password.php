<?php
require_once 'api_guard.php';
$conn = require_db();

$input = json_decode(file_get_contents("php://input"), true);
$user_id = intval($input['user_id'] ?? 0);

if (!$user_id) {
    echo json_encode(["success" => false, "error" => "ไม่พบผู้ใช้"]);
    exit();
}

// สุ่มรหัสผ่าน 8 ตัว (รวมตัวเลข + ตัวอักษร)
$chars = 'abcdefghijklmnopqrstuvwxyzABCDEFGHIJKLMNOPQRSTUVWXYZ0123456789';
$new_pass = substr(str_shuffle($chars), 0, 8);

$hash = password_hash($new_pass, PASSWORD_BCRYPT);

// อัปเดต password + updated_by
$stmt = $conn->prepare("
    UPDATE users 
    SET password = ?, updated_at = NOW()
    WHERE id = ?
");
$stmt->execute([$hash, $user_id]);

echo json_encode([
    "success" => true,
    "new_password" => $new_pass
]);