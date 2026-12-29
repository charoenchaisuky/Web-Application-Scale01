<?php
require_once __DIR__ . '/lib.php';
require_once __DIR__ . '/api_key_auth.php';

// ระบบภายนอก: ส่ง header X-API-Key แทนการ login (จัดการ key ที่หน้า manage_api_keys)
$apiKeyClient = null;
if (apikey_from_header() !== '') {
    $apiKeyClient = apikey_authorize(require_db(), apikey_from_header()); // ❗ ไม่ผ่าน = ตอบ error + exit()

    // session ชั่วคราวเฉพาะ request นี้ ไม่อ่าน/ไม่ส่ง cookie และลบทิ้งเมื่อจบ
    ini_set('session.use_cookies', '0');
    session_start();
    $_SESSION = ['username' => 'api:' . $apiKeyClient['key_prefix']];
    register_shutdown_function(function () {
        if (session_status() === PHP_SESSION_ACTIVE) session_destroy();
    });
}

if (session_status() === PHP_SESSION_NONE) {
    session_start();
}

// ตรวจสอบว่ามีการล็อกอินหรือไม่
if (!$apiKeyClient && !isset($_SESSION['user_id'])) {
    send_error("Unauthorized: Login required", 401); // ❗ ทำงาน + exit()
}

// ฟังก์ชันตรวจสอบสิทธิ์ role
function checkApiRole($required_role) {
    $roles_hierarchy = [
        'admin'   => 3,
        'manager' => 2,
        'operator'=> 1,
    ];

    $current_role = $_SESSION['role'] ?? 'guest';

    if (($roles_hierarchy[$current_role] ?? 0) < ($roles_hierarchy[$required_role] ?? 0)) {
        send_error("Forbidden: Insufficient privileges", 403); // ❗ ทำงาน + exit()
    }
}
