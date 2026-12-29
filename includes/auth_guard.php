<?php
if (session_status() === PHP_SESSION_NONE) {
    session_start();
}

require_once __DIR__ . "/../services/api/lib.php";  // ให้มี require_db() ใช้
$conn = require_db();

/**
 * ตรวจว่าผู้ใช้ถูกปิดการใช้งานหรือไม่
 */
function check_user_active_status() {
    if (!isset($_SESSION['user_id'])) return;

    global $conn;
    $uid = $_SESSION['user_id'];

    $stmt = $conn->prepare("SELECT is_active FROM users WHERE id=? LIMIT 1");
    $stmt->execute([$uid]);
    $active = $stmt->fetchColumn();

    if ($active == 0) {
        // 🔥 ลบ session แล้วเด้งไปหน้า login
        session_destroy();
        header("Location: login.php");
        exit();
    }
}


/**
 * บังคับให้ล็อกอินก่อนเข้าถึง
 */
function require_login() {
    if (!isset($_SESSION['user_id'])) {
        header("Location: login.php");
        exit();
    }

    // 🧩 เพิ่มตรงนี้: ตรวจสอบ active ทุกหน้า
    check_user_active_status();
}


/**
 * ใช้สำหรับระบบ Role เก่า
 */
function checkRole($allowed_roles = []) {
    require_login();

    $role = $_SESSION['role'] ?? null;

    if (!in_array($role, $allowed_roles)) {
        header("Location: unauthorized.php");
        exit();
    }
}


/**
 * ตรวจว่าสามารถมองเห็นเมนูใน Sidebar หรือไม่
 */
function canSeeMenu($page_key) {
    global $conn;

    $uid  = $_SESSION['user_id'] ?? 0;
    $role = $_SESSION['role'] ?? null;

    if (!$uid) return false;

    // 🎯 ตรวจ active (เพิ่มความปลอดภัย)
    check_user_active_status();

    // 1️⃣ RULE: ซ่อนเมนูตาม role
    $role_limits = [
        "admin"    => ["*"],
        "manager"  => [
            "dashboard", "weigh_station", "pending_trucks",
            "daily_report", "all_reports",
            "ticket_settings", "ticket_assets",
            "companies", "products", "trucks",
            "manage_users"
        ],
        "operator" => [
            "dashboard", "weigh_station", "pending_trucks",
            "daily_report", "all_reports"
        ],
    ];

    if (!isset($role_limits[$role])) $role = "operator";

    if (!in_array("*", $role_limits[$role]) && !in_array($page_key, $role_limits[$role])) {
        return false;
    }

    // 2️⃣ RULE: เช็ก permission จาก admin
    $stmt = $conn->prepare("
        SELECT allow_view 
        FROM user_permissions 
        WHERE user_id = ? AND page_key = ?
        LIMIT 1
    ");
    $stmt->execute([$uid, $page_key]);
    $row = $stmt->fetch(PDO::FETCH_ASSOC);

    if (!$row) return true;

    return $row['allow_view'] == 1;
}


/**
 * NEW! Block URL access
 */
function guardPage($page_key, $allowed_roles = []) {
    require_login(); // ← มีตรวจ active รวมอยู่ในนี้แล้ว

    // 1) ตรวจ role
    if (!empty($allowed_roles)) {
        $role = $_SESSION['role'] ?? null;

        if (!in_array($role, $allowed_roles)) {
            header("Location: unauthorized.php");
            exit();
        }
    }

    // 2) ตรวจ permission
    if (!canSeeMenu($page_key)) {
        header("Location: unauthorized.php");
        exit();
    }
}
