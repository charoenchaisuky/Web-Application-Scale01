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
            $stmt = $conn->prepare("SELECT id, code, name, unit_price FROM products ORDER BY name");
            $stmt->execute();
            send_json(["success"=>true,"data"=>$stmt->fetchAll()]);
            break;
        case 'POST':
            $data = get_json_input();
            if ($data === null) send_error("Invalid JSON",400);
            $name = sanitize_string($data['name'] ?? '');
            $code = sanitize_string($data['code'] ?? '');
            $price = isset($data['unit_price']) ? floatval($data['unit_price']) : 0.0;
            if ($name === '' || $code === '') send_error("name and code required",400);
            $stmt = $conn->prepare("INSERT INTO products (name, code, unit_price) VALUES (:name, :code, :price)");
            $stmt->execute([':name'=>$name,':code'=>$code,':price'=>$price]);
            $id = $conn->lastInsertId();
            send_json(["success"=>true,"id"=>$id]);
            break;
        case 'PUT':
            $data = get_json_input();
            if ($data === null) send_error("Invalid JSON",400);
            $id = $data['id'] ?? null;
            $name = sanitize_string($data['name'] ?? '');
            $code = sanitize_string($data['code'] ?? '');
            $price = isset($data['unit_price']) ? floatval($data['unit_price']) : 0.0;
            if (!$id || $name === '' || $code === '') send_error("id,name,code required",400);
            $stmt = $conn->prepare("UPDATE products SET name=:name, code=:code, unit_price=:price WHERE id=:id");
            $stmt->execute([':id'=>$id,':name'=>$name,':code'=>$code,':price'=>$price]);
            send_json(["success"=>true]);
            break;
        case 'DELETE':
            $data = get_json_input();
            if ($data === null) send_error("Invalid JSON",400);
            $id = $data['id'] ?? null;
            if (!$id) send_error("id required",400);
            $stmt = $conn->prepare("DELETE FROM products WHERE id=:id");
            $stmt->execute([':id'=>$id]);
            send_json(["success"=>true]);
            break;
        default:
            send_error("Method not allowed",405);
    }
} catch (PDOException $e) {
    send_error("Database error",500);
}