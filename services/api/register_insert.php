<?php
if (session_status() === PHP_SESSION_NONE) {
    session_start();
}

if ($_SERVER['REQUEST_METHOD'] !== 'POST') {
    header("Location: ../../register.php");
    exit();
}

require_once __DIR__ . '/database.php';

// sanitize input
$fullname = trim($_POST['fullname'] ?? '');
$username = trim($_POST['username'] ?? '');
$password = $_POST['password'] ?? '';
$confirm_password = $_POST['confirm_password'] ?? '';
$role = trim($_POST['role'] ?? 'operator');

// 1) Validate input
if ($username === '' || $password === '' || $fullname === '' || $role === '' || $password !== $confirm_password) {
    $_SESSION['reg_status'] = 'error';
    $_SESSION['reg_message'] = "กรุณากรอกข้อมูลให้ครบถ้วนและรหัสผ่านต้องตรงกัน";
    header("Location: ../../register.php");
    exit();
}

if (!in_array($role, ['admin', 'operator', 'manager'])) {
    $_SESSION['reg_status'] = 'error';
    $_SESSION['reg_message'] = "สิทธิ์ผู้ใช้ไม่ถูกต้อง";
    header("Location: ../../register.php");
    exit();
}

try {
    $conn = getDbConnection();

    if ($conn === null) {
        $_SESSION['reg_status'] = 'error';
        $_SESSION['reg_message'] = "ไม่สามารถเชื่อมต่อฐานข้อมูลได้";
        header("Location: ../../register.php");
        exit();
    }

    // 2) Check username exists
    $stmt_check = $conn->prepare("SELECT id FROM users WHERE username = :username LIMIT 1");
    $stmt_check->bindValue(':username', $username);
    $stmt_check->execute();
    
    if ($stmt_check->fetchColumn()) {
        $_SESSION['reg_status'] = 'error';
        $_SESSION['reg_message'] = "ชื่อผู้ใช้นี้ถูกใช้งานแล้ว";
        header("Location: ../../register.php");
        exit();
    }

    // 3) Hash password
    $hashed_password = password_hash($password, PASSWORD_DEFAULT);

    // 4) Insert user
    $sql_insert = "INSERT INTO users (username, password, fullname, role)
                   VALUES (:username, :password, :fullname, :role)";
    $stmt_insert = $conn->prepare($sql_insert);

    $stmt_insert->execute([
        ':username' => $username,
        ':password' => $hashed_password,
        ':fullname' => $fullname,
        ':role'     => $role
    ]);

    $_SESSION['reg_status'] = 'success';
    $_SESSION['reg_message'] = "ลงทะเบียนสำเร็จ";
    header("Location: ../../register.php");
    exit();

} catch (PDOException $e) {
    error_log("Register PDO Error: " . $e->getMessage());
    $_SESSION['reg_status'] = 'error';
    $_SESSION['reg_message'] = "เกิดข้อผิดพลาดทางเทคนิค กรุณาลองใหม่ภายหลัง";
    header("Location: ../../register.php");
    exit();
}
