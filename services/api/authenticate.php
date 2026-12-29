<?php
// Start session safely
if (session_status() === PHP_SESSION_NONE) {
    session_start();
}

// Allow only POST
if ($_SERVER['REQUEST_METHOD'] !== 'POST') {
    header("Location: ../../login.php");
    exit();
}

require_once 'database.php';

// 1. Secure input
$username = trim($_POST['username'] ?? '');
$password = $_POST['password'] ?? '';

if ($username === '' || $password === '') {
    $_SESSION['login_error'] = "กรุณากรอกชื่อผู้ใช้และรหัสผ่านให้ครบถ้วน";
    header("Location: ../../login.php");
    exit();
}

try {
    $conn = getDbConnection();

    if (!$conn) {
        $_SESSION['login_error'] = "ไม่สามารถเชื่อมต่อฐานข้อมูลได้";
        header("Location: ../../login.php");
        exit();
    }

    // 2. Query User (เพิ่มดึง is_active)
    $sql = "SELECT id, username, password, fullname, role, is_active
            FROM users 
            WHERE username = :username LIMIT 1";

    $stmt = $conn->prepare($sql);
    $stmt->bindValue(':username', $username);
    $stmt->execute();
    $user = $stmt->fetch(PDO::FETCH_ASSOC);

    // ถ้าไม่มีผู้ใช้
    if (!$user) {
        $_SESSION['login_error'] = "ชื่อผู้ใช้หรือรหัสผ่านไม่ถูกต้อง";
        header("Location: ../../login.php");
        exit();
    }

    // ❌ ถูกปิดการใช้งาน
    if ($user['is_active'] == 0) {
        $_SESSION['login_error'] = "บัญชีนี้ถูกปิดการใช้งาน ไม่สามารถเข้าสู่ระบบได้";
        header("Location: ../../login.php");
        exit();
    }

    // 3. Verify Password
    if (password_verify($password, $user['password'])) {

        session_regenerate_id(true);

        $_SESSION['user_id']  = $user['id'];
        $_SESSION['username'] = $user['username'];
        $_SESSION['fullname'] = $user['fullname'];
        $_SESSION['role']     = $user['role'];
        
        // ⭐ สำคัญที่สุด ต้องเพิ่มตรงนี้ ⭐
        $_SESSION['is_active'] = $user['is_active'];

        $_SESSION['login_success'] = true;

        header("Location: ../../dashboard");
        exit();
    }

    // Login failed (password ผิด)
    $_SESSION['login_error'] = "ชื่อผู้ใช้หรือรหัสผ่านไม่ถูกต้อง";
    header("Location: ../../login.php");
    exit();

} catch (Exception $e) {
    error_log("Login Error: " . $e->getMessage());
    $_SESSION['login_error'] = "เกิดข้อผิดพลาด กรุณาลองใหม่";
    header("Location: ../../login.php");
    exit();
}
