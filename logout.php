<?php
// เริ่มต้น Session
if (session_status() === PHP_SESSION_NONE) {
    session_start();
}

// ลบตัวแปร Session ทั้งหมด
$_SESSION = array();

// ทำลาย Session
session_destroy();

// นำไปยังหน้า Login
header("Location: login");
exit();
?>