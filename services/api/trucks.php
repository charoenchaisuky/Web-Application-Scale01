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

        // =======================================================
        // GET ALL TRUCKS
        // =======================================================
        case 'GET':
            $stmt = $conn->prepare("
                SELECT  
                    t.id,
                    t.plate,
                    t.truck_type,
                    t.company_id,
                    c.code AS company_code,
                    c.name AS company_name
                FROM trucks t
                LEFT JOIN companies c ON t.company_id = c.id
                ORDER BY t.plate
            ");
            $stmt->execute();

            send_json([
                "success" => true,
                "data" => $stmt->fetchAll()
            ]);
            break;


        // =======================================================
        // CREATE TRUCK
        // =======================================================
        case 'POST':
            $data = get_json_input();
            if ($data === null) send_error("Invalid JSON", 400);

            $plate = sanitize_string($data['plate'] ?? '');
            $truck_type = $data['truck_type'] ?? null;

            $company_id = (isset($data['company_id']) && is_numeric($data['company_id']))
                ? intval($data['company_id'])
                : null;

            if ($plate === '') send_error("plate required", 400);

            $stmt = $conn->prepare("
                INSERT INTO trucks (plate, truck_type, company_id)
                VALUES (:plate, :truck_type, :company_id)
            ");
            $stmt->execute([
                ':plate' => $plate,
                ':truck_type' => $truck_type,
                ':company_id' => $company_id
            ]);

            send_json([
                "success" => true,
                "id" => $conn->lastInsertId()
            ]);
            break;


        // =======================================================
        // UPDATE TRUCK
        // =======================================================
        case 'PUT':
            $data = get_json_input();
            if ($data === null) send_error("Invalid JSON", 400);

            $id = $data['id'] ?? null;
            $plate = sanitize_string($data['plate'] ?? '');
            $truck_type = $data['truck_type'] ?? null;

            // NULL-safe
            $company_id = (isset($data['company_id']) && is_numeric($data['company_id']))
                ? intval($data['company_id'])
                : null;

            if (!$id || $plate === '') send_error("id and plate required", 400);

            // --- GET OLD COMPANY ID ---
            $stmt_old = $conn->prepare("SELECT company_id FROM trucks WHERE id=:id");
            $stmt_old->execute([':id' => $id]);
            $old_company_id = $stmt_old->fetchColumn();
            $old_company_id = ($old_company_id !== false) ? intval($old_company_id) : null;

            // --- UPDATE TRUCK ---
            $stmt = $conn->prepare("
                UPDATE trucks
                SET plate = :plate,
                    truck_type = :truck_type,
                    company_id = :company_id
                WHERE id = :id
            ");
            $stmt->execute([
                ':id' => $id,
                ':plate' => $plate,
                ':truck_type' => $truck_type,
                ':company_id' => $company_id
            ]);

            // ===================================================
            // INSERT HISTORY (ONLY IF COMPANY CHANGED)
            // ===================================================
            if ($old_company_id !== $company_id) {

                $changedBy = $_SESSION['username'] ?? 'system';

                try {
                    $stmt_hist = $conn->prepare("
                        INSERT INTO truck_company_history 
                            (truck_id, old_company_id, new_company_id, changed_by)
                        VALUES 
                            (:truck_id, :old_company_id, :new_company_id, :changed_by)
                    ");
                    $stmt_hist->execute([
                        ':truck_id' => $id,
                        ':old_company_id' => $old_company_id,
                        ':new_company_id' => $company_id,
                        ':changed_by' => $changedBy
                    ]);

                } catch (PDOException $e) {
                    // ❗ ไม่ throw error 500 (เพื่อไม่ให้ส่งข้อความ Database error ไปหน้าเว็บ)
                    // ❗ บันทึก history fail ไม่ควรทำให้ transaction หลักพัง
                }
            }

            send_json(["success" => true]);
            break;


        // =======================================================
        // DELETE TRUCK
        // =======================================================
        case 'DELETE':
            $data = get_json_input();
            if ($data === null) send_error("Invalid JSON", 400);

            $id = $data['id'] ?? null;
            if (!$id) send_error("id required", 400);

            $stmt = $conn->prepare("DELETE FROM trucks WHERE id=:id");
            $stmt->execute([':id' => $id]);

            send_json(["success" => true]);
            break;


        default:
            send_error("Method not allowed", 405);
    }

} catch (PDOException $e) {

    // ❗ ข้อสำคัญ: ไม่ใช้ข้อความ Database error ทื่อๆ
    // ❗ เพราะคุณมีหลายกรณีที่ error ไม่สัมพันธ์กับการบันทึกจริง เช่น history insert

    send_error("Database operation failed", 500);
}
