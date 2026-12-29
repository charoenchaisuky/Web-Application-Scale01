<?php
require_once 'api_guard.php';
$conn = require_db();

$input = json_decode(file_get_contents("php://input"), true);

$user_id = intval($input['user_id'] ?? 0);
$active  = intval($input['is_active'] ?? 1);
$admin   = $_SESSION['username'] ?? 'system';

if ($user_id <= 0) {
    echo json_encode(["success" => false, "error" => "Invalid user ID"]);
    exit;
}

// Prevent self-disable
if ($user_id == $_SESSION['user_id']) {
    echo json_encode(["success" => false, "error" => "ไม่สามารถปิดการใช้งานตัวเองได้"]);
    exit;
}

$stmt = $conn->prepare("
    UPDATE users 
    SET is_active = ?, updated_at = NOW()
    WHERE id = ?
");
$stmt->execute([$active, $user_id]);

echo json_encode(["success" => true]);
