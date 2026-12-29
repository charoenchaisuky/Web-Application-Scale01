<?php
session_start();

header("Content-Type: application/json");

$body = json_decode(file_get_contents("php://input"), true);
$password = $body['password'] ?? "";

$SECRET_PASSWORD = "it88888888";

if ($password === $SECRET_PASSWORD) {
    $_SESSION['unlock_special_menu'] = true;

    echo json_encode([
        "success" => true,
        "message" => "เมนูพิเศษถูกปลดล็อกแล้ว"
    ]);
    exit;
}

echo json_encode([
    "success" => false,
    "message" => "รหัสไม่ถูกต้อง"
]);
exit;