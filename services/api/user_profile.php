<?php
/**
 * user_profile.php — โปรไฟล์ของผู้ใช้ที่ login อยู่
 * GET                      ข้อมูลส่วนตัว
 * POST ?action=update      {fullname, username}
 * POST ?action=password    {old_password, new_password}
 * POST ?action=signature   ไฟล์ signature
 * POST ?action=avatar      ไฟล์ avatar
 */
require_once 'api_guard.php';

$uid    = $_SESSION['user_id'];
$action = $_GET['action'] ?? '';

if ($_SERVER['REQUEST_METHOD'] === 'GET') {
    send_json(['success' => true, 'data' => [
        'id'       => $uid,
        'username' => $_SESSION['username'],
        'fullname' => $_SESSION['fullname'],
        'role'     => $_SESSION['role'],
    ]]);
}

$conn = require_db();

switch ($action) {

    case 'update':
        $data     = get_json_input() ?: [];
        $fullname = trim($data['fullname'] ?? '');
        $username = trim($data['username'] ?? '');
        if ($fullname === '' || $username === '') send_error('กรุณากรอกข้อมูลให้ครบถ้วน');

        $conn->prepare("UPDATE users SET fullname = ?, username = ? WHERE id = ?")
             ->execute([$fullname, $username, $uid]);
        $_SESSION['fullname'] = $fullname;
        $_SESSION['username'] = $username;
        send_json(['success' => true, 'message' => 'อัปเดตข้อมูลสำเร็จ']);

    case 'password':
        $data = get_json_input() ?: [];
        $old  = $data['old_password'] ?? '';
        $new  = $data['new_password'] ?? '';
        if ($old === '' || $new === '') send_error('กรุณากรอกข้อมูลให้ครบถ้วน');

        $stmt = $conn->prepare("SELECT password FROM users WHERE id = ?");
        $stmt->execute([$uid]);
        $hash = $stmt->fetchColumn();
        if (!$hash || !password_verify($old, $hash)) send_error('รหัสผ่านเดิมไม่ถูกต้อง');

        $conn->prepare("UPDATE users SET password = ? WHERE id = ?")
             ->execute([password_hash($new, PASSWORD_BCRYPT), $uid]);
        send_json(['success' => true, 'message' => 'เปลี่ยนรหัสผ่านสำเร็จ']);

    case 'signature':
        if (!isset($_FILES['signature'])) send_error('ไม่พบไฟล์ลายเซ็น');
        $ext = strtolower(pathinfo($_FILES['signature']['name'], PATHINFO_EXTENSION));
        if (!in_array($ext, ['png', 'jpg', 'jpeg'], true)) send_error('ต้องเป็นไฟล์ PNG หรือ JPG เท่านั้น');

        $dir = __DIR__ . '/../../img/signatures/';
        if (!is_dir($dir)) mkdir($dir, 0777, true);
        // เก็บเป็น path เต็มเหมือนเดิม เพราะหน้าพิมพ์ใบชั่งตรวจไฟล์จากค่านี้
        $path = $dir . "sign_user_{$uid}_" . time() . '.png';
        if (!move_uploaded_file($_FILES['signature']['tmp_name'], $path)) send_error('อัปโหลดไฟล์ไม่สำเร็จ');

        $conn->prepare("UPDATE users SET signature_path = ?, signature_updated_at = NOW() WHERE id = ?")
             ->execute([$path, $uid]);
        send_json(['success' => true, 'file' => $path]);

    case 'avatar':
        if (empty($_FILES['avatar']['name'])) send_json(['success' => false, 'message' => 'ไม่มีไฟล์อัปโหลด']);
        $ext = strtolower(pathinfo($_FILES['avatar']['name'], PATHINFO_EXTENSION));
        if (!in_array($ext, ['jpg', 'jpeg', 'png', 'webp'], true)) {
            send_json(['success' => false, 'message' => 'อนุญาตเฉพาะ JPG/PNG/WebP เท่านั้น']);
        }

        $dir = __DIR__ . '/../../img/users/';
        if (!is_dir($dir)) mkdir($dir, 0777, true);
        $name = "user_{$uid}_" . date('Ymd_His') . ".$ext";
        if (!move_uploaded_file($_FILES['avatar']['tmp_name'], $dir . $name)) {
            send_json(['success' => false, 'message' => 'อัปโหลดไฟล์ไม่สำเร็จ']);
        }

        $dbPath = "img/users/$name";
        $conn->prepare("UPDATE users SET profile_image = ? WHERE id = ?")->execute([$dbPath, $uid]);
        $_SESSION['profile_image'] = $dbPath;
        send_json(['success' => true, 'file' => $dbPath]);
}

send_error('Invalid action', 400);
