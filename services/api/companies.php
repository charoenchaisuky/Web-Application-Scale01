<?php
header("Cache-Control: no-store, no-cache, must-revalidate, max-age=0");
header("Pragma: no-cache");
require_once 'api_guard.php';
require_once __DIR__ . '/lib.php';

allow_cors();
$conn = require_db();
$method = $_SERVER['REQUEST_METHOD'];

try {
    switch ($method) {
        case 'GET':
            // ✅ ดึง address, phone มาด้วย
            $stmt = $conn->prepare("
                SELECT id, code, name, address, phone
                FROM companies
                ORDER BY name
            ");
            $stmt->execute();
            $rows = $stmt->fetchAll();
            send_json(["success" => true, "data" => $rows]);
            break;

        case 'POST':
            $data = get_json_input();
            if ($data === null) send_error("Invalid JSON", 400);

            $name = sanitize_string($data['name'] ?? '');
            $code = sanitize_string($data['code'] ?? '');
            // ✅ ใหม่: address/phone เป็น optional
            $address = sanitize_string($data['address'] ?? '');
            $phone   = sanitize_string($data['phone'] ?? '');

            if ($name === '' || $code === '') {
                send_error("name and code required", 400);
            }

            // ว่างให้เก็บเป็น NULL
            $address = ($address === '') ? null : $address;
            $phone   = ($phone === '') ? null : $phone;

            $stmt = $conn->prepare("
                INSERT INTO companies (name, code, address, phone)
                VALUES (:name, :code, :address, :phone)
            ");
            $stmt->execute([
                ':name'    => $name,
                ':code'    => $code,
                ':address' => $address,
                ':phone'   => $phone,
            ]);
            $id = $conn->lastInsertId();
            send_json(["success" => true, "id" => $id]);
            break;

        case 'PUT':
            $data = get_json_input();
            if ($data === null) send_error("Invalid JSON", 400);

            $id   = $data['id'] ?? null;
            $name = sanitize_string($data['name'] ?? '');
            $code = sanitize_string($data['code'] ?? '');
            $address = sanitize_string($data['address'] ?? '');
            $phone   = sanitize_string($data['phone'] ?? '');

            if (!$id || $name === '' || $code === '') {
                send_error("id,name,code required", 400);
            }

            $address = ($address === '') ? null : $address;
            $phone   = ($phone === '') ? null : $phone;

            $stmt = $conn->prepare("
                UPDATE companies
                SET name = :name,
                    code = :code,
                    address = :address,
                    phone = :phone
                WHERE id = :id
            ");
            $stmt->execute([
                ':id'      => $id,
                ':name'    => $name,
                ':code'    => $code,
                ':address' => $address,
                ':phone'   => $phone,
            ]);
            send_json(["success" => true]);
            break;

        case 'DELETE':
            $data = get_json_input();
            if ($data === null) send_error("Invalid JSON", 400);
            $id = $data['id'] ?? null;
            if (!$id) send_error("id required", 400);

            $stmt = $conn->prepare("DELETE FROM companies WHERE id = :id");
            $stmt->execute([':id' => $id]);
            send_json(["success" => true]);
            break;

        default:
            send_error("Method not allowed", 405);
    }
} catch (PDOException $e) {
    send_error("Database error", 500);
}
