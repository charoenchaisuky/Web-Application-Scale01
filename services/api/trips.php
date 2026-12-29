<?php
header("Cache-Control: no-store, no-cache, must-revalidate, max-age=0");
header("Pragma: no-cache");
require_once 'api_guard.php';
require_once __DIR__ . '/lib.php';
require_once __DIR__ . '/trip_service.php';
if (session_status() === PHP_SESSION_NONE) {
    session_start();
}

allow_cors();
$conn = require_db();
$method = $_SERVER['REQUEST_METHOD'];
$data = get_json_input();

/**
 * -------------------------------------------------
 *  🔵 ACTION MODE: สำหรับหน้า Admin Restore Trip
 *  - GET  ?action=deleted_list   → ดึงรายการที่ status = 'cancelled'
 *  - PUT  ?action=restore&id=123 → กู้คืน Trip เดียว
 *  - PUT  ?action=restore_all    → กู้คืนทั้งหมด
 * -------------------------------------------------
 */
if (isset($_GET['action'])) {
    $action = $_GET['action'];

    try {
        // A) ดึงรายการ Trip ที่ถูกยกเลิก (cancelled)
        if ($action === 'deleted_list' && $method === 'GET') {

            $sql = "
                SELECT 
                    t.*, 
                    c.name AS company_name, 
                    c.code AS company_code,
                    p.name AS product_name, 
                    p.code AS product_code
                FROM trips t
                LEFT JOIN companies c ON t.company_id = c.id
                LEFT JOIN products p ON t.product_id = p.id
                WHERE t.status = 'cancelled'
                ORDER BY t.updated_at DESC
            ";
            $stmt = $conn->prepare($sql);
            $stmt->execute();

            send_json([
                'success' => true,
                'data'    => $stmt->fetchAll(PDO::FETCH_ASSOC),
            ]);
        }

        // B) กู้คืน Trip เดียว
        if ($action === 'restore' && $method === 'PUT') {
            $trip_id = isset($_GET['id']) ? intval($_GET['id']) : 0;
            if (!$trip_id) {
                send_error("Missing trip ID for restore", 400);
            }

            // ดึงข้อมูล trip ที่เป็น cancelled
            $stmt = $conn->prepare("
                SELECT id, gross_weight_out, ticket_number
                FROM trips
                WHERE id = :id AND status = 'cancelled'
                LIMIT 1
            ");
            $stmt->execute([':id' => $trip_id]);
            $trip = $stmt->fetch(PDO::FETCH_ASSOC);

            if (!$trip) {
                send_error("Trip not found or not in cancelled status", 404);
            }

            // ถ้าไม่มีน้ำหนักออก + ไม่มีเลขตั๋ว → ถือว่าเดิมเป็น OPEN
            $is_open_like = (
                (empty($trip['gross_weight_out']) || floatval($trip['gross_weight_out']) <= 0)
                && (empty($trip['ticket_number']))
            );

            $new_status = $is_open_like ? 'open' : 'completed';

            $stmt_up = $conn->prepare("
                UPDATE trips
                SET status = :status,
                    updated_at = NOW()
                WHERE id = :id
            ");
            $stmt_up->execute([
                ':status' => $new_status,
                ':id'     => $trip_id,
            ]);

            send_json([
                'success'      => true,
                'restored_id'  => $trip_id,
                'new_status'   => $new_status,
            ]);
        }

        // C) กู้คืนทุก Trip ที่ถูก cancelled
        if ($action === 'restore_all' && $method === 'PUT') {

            // ใช้ CASE แยก open / completed ตามเงื่อนไขเดียวกับด้านบน
            $sql = "
                UPDATE trips
                SET status = CASE
                    WHEN ( (gross_weight_out IS NULL OR gross_weight_out = 0)
                           AND (ticket_number IS NULL OR ticket_number = '') )
                    THEN 'open'
                    ELSE 'completed'
                END,
                updated_at = NOW()
                WHERE status = 'cancelled'
            ";
            $stmt = $conn->prepare($sql);
            $stmt->execute();

            send_json([
                'success'  => true,
                'restored' => $stmt->rowCount(),
            ]);
        }
    } catch (Exception $e) {
        send_error("Restore action error: " . $e->getMessage(), 500);
    }
    // ถ้ามี action แล้วและจบที่ตรงนี้ send_json/ send_error จะ exit ให้เอง
}

try {
    switch ($method) {
        case 'GET':

        $status = $_GET['status'] ?? 'open';
        $filter = $_GET['filter'] ?? 'today';   // <-- เพิ่มฟิลเตอร์

        // --- 1) Base SQL ---
        $sql = "
            SELECT 
                t.*, 
                c.name AS company_name, 
                c.code AS company_code,
                p.name AS product_name, 
                p.code AS product_code,

                w_in.created_at  AS weigh_in_datetime,
                w_out.created_at AS weigh_out_datetime,

                u.signature_path AS weigher_signature_path,
                u.fullname       AS weigher_fullname

            FROM trips t
            LEFT JOIN companies   c     ON t.company_id   = c.id
            LEFT JOIN products    p     ON t.product_id   = p.id
            LEFT JOIN weigh_reads w_in  ON t.weigh_in_id  = w_in.id
            LEFT JOIN weigh_reads w_out ON t.weigh_out_id = w_out.id
            LEFT JOIN users u ON u.username = w_in.recorded_by
            WHERE t.status = :status
        ";

        // --- 2) Filter Today ---
        // filter=today → เอาเฉพาะการชั่งของ 'วันนี้'
        // filter=all   → ไม่ต้องเพิ่มเงื่อนไข
        if ($filter === 'today') {
            $sql .= " AND DATE(w_in.created_at) = CURDATE() ";
        }else if ($filter === 'all') {
        }

        // --- 3) Sorting ---
        $sql .= " ORDER BY t.created_at DESC ";

        // --- 4) Execute ---
        $stmt = $conn->prepare($sql);
        $stmt->execute([':status' => $status]);

        send_json([
            "success" => true,
            "filter"  => $filter,
            "data"    => $stmt->fetchAll()
        ]);

        break;

        case 'POST':
            if ($data === null) send_error("Invalid JSON",400);
            
            $required = ['plate', 'gross_weight_in', 'weigh_in_id'];
            $missing = validate_required($data, $required);
            if (!empty($missing)) send_error("Missing: " . implode(',', $missing),400);

            // sanitize inputs
            $plate = sanitize_string($data['plate']);
            // =======================
            // AUTO CREATE COMPANY (C0001, C0002…)
            // =======================
            $company_id_from_form = null;

            $company_code = trim(sanitize_string($data['company_code'] ?? ''));
            $company_name = trim(sanitize_string($data['company_name'] ?? ''));

            // 1) ถ้าผู้ใช้กรอก code → เช็คก่อนว่ามีหรือไม่
            if ($company_code !== '') {

                // เช็คว่ามีในระบบรึยัง
                $stmt = $conn->prepare("SELECT id FROM companies WHERE code = :code LIMIT 1");
                $stmt->execute([':code' => $company_code]);
                $company_id_from_form = $stmt->fetchColumn();

                // ถ้าไม่มี ให้สร้างใหม่ตาม code ที่กรอก
                if (!$company_id_from_form) {
                    $stmt = $conn->prepare("
                        INSERT INTO companies (code, name, created_at)
                        VALUES (:code, :name, NOW())
                    ");
                    $stmt->execute([
                        ':code' => $company_code,
                        ':name' => $company_name ?: $company_code
                    ]);
                    $company_id_from_form = $conn->lastInsertId();
                }
            }

            // 2) ถ้ากรอก name แต่ไม่กรอก code → ตรวจสอบชื่อก่อน
            else if ($company_name !== '') {

                // ชื่อซ้ำไหม?
                $stmt = $conn->prepare("SELECT id FROM companies WHERE name = :name LIMIT 1");
                $stmt->execute([':name' => $company_name]);
                $existing = $stmt->fetchColumn();

                if ($existing) {
                    // ใช้บริษัทเดิม
                    $company_id_from_form = $existing;
                } else {

                    // หาเลขล่าสุดแบบถูกต้อง (ตัด C ออกแล้ว cast เป็นตัวเลข)
                    $stmt = $conn->prepare("
                        SELECT MAX(CAST(SUBSTRING(code, 2) AS UNSIGNED)) 
                        FROM companies WHERE code LIKE 'C____'
                    ");
                    $stmt->execute();
                    $lastNum = intval($stmt->fetchColumn());

                    $newCode = 'C' . str_pad($lastNum + 1, 4, '0', STR_PAD_LEFT);

                    // เพิ่มใหม่
                    $stmt = $conn->prepare("
                        INSERT INTO companies (code, name, created_at)
                        VALUES (:code, :name, NOW())
                    ");
                    $stmt->execute([
                        ':code' => $newCode,
                        ':name' => $company_name
                    ]);
                    $company_id_from_form = $conn->lastInsertId();
                }
            }


            // =======================
            // AUTO CREATE PRODUCT (P0001, P0002…)
            // =======================
            $product_id_from_form = null;

            $product_code = trim(sanitize_string($data['product_code'] ?? ''));
            $product_name = trim(sanitize_string($data['product_name'] ?? ''));

            // 1) ถ้ากรอก code → เช็คก่อนว่ามีไหม
            if ($product_code !== '') {

                $stmt = $conn->prepare("SELECT id FROM products WHERE code = :code LIMIT 1");
                $stmt->execute([':code' => $product_code]);
                $product_id_from_form = $stmt->fetchColumn();

                if (!$product_id_from_form) {
                    $stmt = $conn->prepare("
                        INSERT INTO products (code, name, unit_price, created_at)
                        VALUES (:code, :name, 0, NOW())
                    ");
                    $stmt->execute([
                        ':code' => $product_code,
                        ':name' => $product_name ?: $product_code
                    ]);
                    $product_id_from_form = $conn->lastInsertId();
                }
            }

            // 2) ถ้ากรอกชื่อ → เช็คก่อนว่ามีไหม
            else if ($product_name !== '') {

                $stmt = $conn->prepare("SELECT id FROM products WHERE name = :name LIMIT 1");
                $stmt->execute([':name' => $product_name]);
                $existing_product = $stmt->fetchColumn();

                if ($existing_product) {
                    $product_id_from_form = $existing_product;
                } else {

                    // หาเลขล่าสุดถูกต้อง (ตัด P ออกแล้วแปลงเป็นตัวเลข)
                    $stmt = $conn->prepare("
                        SELECT MAX(CAST(SUBSTRING(code, 2) AS UNSIGNED)) 
                        FROM products WHERE code LIKE 'P____'
                    ");
                    $stmt->execute();
                    $lastNum = intval($stmt->fetchColumn());

                    $newPCode = 'P' . str_pad($lastNum + 1, 4, '0', STR_PAD_LEFT);

                    $stmt = $conn->prepare("
                        INSERT INTO products (code, name, unit_price, created_at)
                        VALUES (:code, :name, 0, NOW())
                    ");
                    $stmt->execute([
                        ':code' => $newPCode,
                        ':name' => $product_name
                    ]);

                    $product_id_from_form = $conn->lastInsertId();
                }
            }


            $gross_in = floatval($data['gross_weight_in']);
            $weigh_in_id = is_numeric($data['weigh_in_id']) ? intval($data['weigh_in_id']) : null;
            $price_per_kg = isset($data['price_per_kg']) ? floatval($data['price_per_kg']) : 0.0;
            $truck_type = isset($data['truck_type']) ? sanitize_string($data['truck_type']) : null;
            $allowed_notes = ['ขึ้นสินค้าสำเร็จรูป', 'ขึ้นผลพลอยได้'];
            $note_raw = trim(sanitize_string($data['note'] ?? ''));
            $note = in_array($note_raw, $allowed_notes) ? $note_raw : null;

            if ($gross_in <= 0) send_error("Gross weight must be greater than zero.", 400);
            if ($price_per_kg < 0) send_error("Price per kg cannot be negative.", 400); 

            try {
                $conn->beginTransaction();

                // 1. Find or create truck
                $stmt = $conn->prepare("SELECT id, company_id FROM trucks WHERE plate = :plate LIMIT 1");
                $stmt->execute([':plate'=>$plate]);
                $truck = $stmt->fetch();
                
                $truck_id = null;
                $company_id_for_trip = null; // ID บริษัทที่จะบันทึกลง 'trips'
                $old_truck_company_id = null; // ID บริษัทเดิมใน 'trucks'

                if ($truck) { // --- 1A. EXISTING TRUCK ---
                    $truck_id = intval($truck['id']);
                    $old_truck_company_id = is_numeric($truck['company_id']) ? intval($truck['company_id']) : null;
                    $company_id_to_update_truck = null; // ID บริษัทใหม่ที่จะอัปเดตลง 'trucks' (ถ้ามี)

                    // ✅ [FIXED LOGIC] การตัดสินใจ Company ID สำหรับ Trip
                    // หากผู้ใช้ส่ง company_id มาในฟอร์ม (Key อยู่ใน $data) ให้ใช้ $company_id_from_form (ซึ่งจะเป็น null หากส่ง 0/ว่างมา)
                    // หากผู้ใช้ไม่ได้ส่งมาเลย (Key ไม่อยู่ใน $data) ให้ใช้ ID เดิมของรถ
                    if (array_key_exists('company_id', $data)) {
                        $company_id_for_trip = $company_id_from_form; 
                    } else {
                        $company_id_for_trip = $old_truck_company_id;
                    }
                    // ส่วน product_id_from_form ถูกใช้ตรง ๆ อยู่แล้ว (ไม่เกี่ยวกับรถ)


                    // [แก้ไข] Logic การอัปเดตตาราง 'trucks' (TRUCK_UPDATE_STRATEGY)
                    // ตรวจสอบว่ามีการส่ง ID บริษัทมา (ไม่ null) และไม่ตรงกับของเดิม
                    if ($company_id_from_form !== null && $company_id_from_form !== $old_truck_company_id) {
                        
                        switch (TRUCK_UPDATE_STRATEGY) {
                            case 'always':
                                // อัปเดตตาราง 'trucks' เสมอ
                                $company_id_to_update_truck = $company_id_from_form;
                                break;
                            case 'only_if_null':
                                // อัปเดตตาราง 'trucks' ต่อเมื่อของเดิมเป็น null
                                if ($old_truck_company_id === null) {
                                    $company_id_to_update_truck = $company_id_from_form;
                                }
                                break;
                            case 'never':
                            default:
                                // ไม่ต้องอัปเดตตาราง 'trucks'
                                break;
                        }
                    }
                    } else { // --- 1B. NEW TRUCK ---
                        $stmt = $conn->prepare("INSERT INTO trucks (plate, truck_type, company_id, created_at) VALUES (:plate, :truck_type, :company_id, NOW())");
                        // รถใหม่ ใช้ ID บริษัทจากฟอร์ม (ซึ่งอาจเป็น null)
                        $stmt->execute([':plate'=>$plate, ':truck_type'=>$truck_type, ':company_id'=>$company_id_from_form]); 
                        $truck_id = $conn->lastInsertId();
                        
                        // Trip ของรถใหม่ ก็ใช้ ID บริษัทจากฟอร์ม
                        $company_id_for_trip = $company_id_from_form;
                    }

                // 2. Prepare values for trip insertion
                $insertValues = [
                    'plate' => $plate,
                    'truck_id' => $truck_id,
                    'company_id' => $company_id_for_trip, // [แก้ไข] ใช้ ID ที่ตัดสินใจแล้ว
                    'product_id' => $product_id_from_form, // [แก้ไข] ใช้ ID ที่ sanitize แล้ว
                    'weigh_in_id' => $weigh_in_id,
                    'gross_in' => $gross_in,
                    'price_per_kg' => $price_per_kg,
                    'note'        => $note,   
                ];
                
                // 3. Insert trip
                // ณ จุดนี้ generate_trip_code_and_insert ต้องมีการใช้ PARAM_NULL 
                // หรือใช้ PDO ที่ตั้งค่า ATTR_EMULATE_PREPARES=false เพื่อให้ null ถูกส่งผ่านอย่างถูกต้อง
                $result = generate_trip_code_and_insert($conn, $insertValues, 10); 
                $trip_id = $result['id'];
                $trip_code = $result['trip_code'];

                // ✅ ผูก weigh_reads กับ trip_id (หลังชั่งเข้า)
                if ($weigh_in_id) {
                    $stmt_link_in = $conn->prepare("UPDATE weigh_reads SET trip_id = :trip_id WHERE id = :id");
                    $stmt_link_in->execute([':trip_id' => $trip_id, ':id' => $weigh_in_id]);
                }

                $conn->commit();
                send_json(["success"=>true, "id"=>$trip_id, "trip_code"=>$trip_code]);

            } catch (Exception $e) {
                if ($conn->inTransaction()) $conn->rollBack();
                send_error("Database error: ".$e->getMessage(),500);
            }
            break;

        case 'PUT':
            if ($data === null) send_error("Invalid JSON",400);
            $trip_id = $_GET['id'] ?? null;
            if (!$trip_id) send_error("Missing trip ID",400);
            // [แก้ไข] แยก Logic: 1. ชั่งออก หรือ 2. แก้ไขข้อมูล
            
            // --- LOGIC 1: Weigh-Out (ชั่งออก) ---
            if (isset($data['gross_weight_out']) && isset($data['weigh_out_id']) && isset($data['status']) && $data['status'] === 'completed') {
                $gross_out = floatval($data['gross_weight_out']);
                $weigh_out_id = is_numeric($data['weigh_out_id']) ? intval($data['weigh_out_id']) : null;

                if ($gross_out <= 0) send_error("Invalid gross_weight_out", 400);
                if (!$weigh_out_id) send_error("Missing weigh_out_id", 400);

                try {
                    $conn->beginTransaction();

                    $stmt_fetch = $conn->prepare("SELECT * FROM trips WHERE id = :id AND status = 'open'");
                    $stmt_fetch->execute([':id' => $trip_id]);
                    $existing_trip = $stmt_fetch->fetch();

                    if (!$existing_trip) throw new Exception("Trip not found or already completed");

                    $gross_in = floatval($existing_trip['gross_weight_in']);
                    $gross_weight = max($gross_in, $gross_out); 
                    $tare_weight = min($gross_in, $gross_out); 
                    $net_weight = abs($gross_in - $gross_out); 
                    $ticket_number = generate_ticket_number($conn);

                    $sql = "UPDATE trips SET 
                                gross_weight_out = :gross_weight_out,
                                gross_weight = :gross_weight,
                                tare_weight = :tare_weight,
                                net_weight = :net_weight,
                                weigh_out_id = :weigh_out_id,
                                status = 'completed',
                                ticket_number = :ticket_number,
                                updated_at = NOW() 
                            WHERE id = :id AND status = 'open'"; 
                    
                    $stmt = $conn->prepare($sql);
                    $stmt->execute([
                        ':gross_weight_out' => $gross_out,
                        ':gross_weight' => $gross_weight,
                        ':tare_weight' => $tare_weight,
                        ':net_weight' => $net_weight,
                        ':weigh_out_id' => $weigh_out_id,
                        ':ticket_number' => $ticket_number,
                        ':id' => $trip_id
                    ]);

                    $stmt_ticket = $conn->prepare("
                        INSERT INTO tickets (trip_id, ticket_number)
                        VALUES (:trip_id, :ticket_number)
                        ON DUPLICATE KEY UPDATE ticket_number = VALUES(ticket_number)
                    ");
                    $stmt_ticket->execute([
                        ':trip_id' => $trip_id,
                        ':ticket_number' => $ticket_number
                    ]);
                    $ticket_id = $conn->lastInsertId();

                     // ✅ ผูก weigh_reads กับ trip_id (หลังชั่งออก)
                    if ($weigh_out_id) {
                        $stmt_link_out = $conn->prepare("UPDATE weigh_reads SET trip_id = :trip_id WHERE id = :id");
                        $stmt_link_out->execute([':trip_id' => $trip_id, ':id' => $weigh_out_id]);
                    }
 
                    // =========================================================
                    // === [เพิ่ม] Truck History Logic (บันทึกหลังชั่งออก) ===
                    // =========================================================
                    $changed_by = $_SESSION['username'] ?? 'system';

                    // ดึงข้อมูล truck_id และ company_id ใหม่จาก trip หลังชั่งออก
                    $stmt_trip = $conn->prepare("SELECT truck_id, company_id FROM trips WHERE id = :id");
                    $stmt_trip->execute([':id' => $trip_id]);
                    $trip_data = $stmt_trip->fetch(PDO::FETCH_ASSOC);

                    if ($trip_data && $trip_data['truck_id']) {
                        $truck_id = intval($trip_data['truck_id']);
                        $new_company_id = $trip_data['company_id'] ? intval($trip_data['company_id']) : null;

                        if ($new_company_id !== null) {
                            $stmt_truck = $conn->prepare("SELECT company_id FROM trucks WHERE id = :id");
                            $stmt_truck->execute([':id' => $truck_id]);
                            $old_company_id = $stmt_truck->fetchColumn();
                            $old_company_id = $old_company_id !== null ? intval($old_company_id) : null;

                            // ✅ ถ้าเปลี่ยนบริษัทจริง → insert ประวัติใน transaction เดียวกับ ticket
                            if ($old_company_id !== $new_company_id) {
                                $stmt_hist = $conn->prepare("
                                    INSERT INTO truck_company_history 
                                        (truck_id, old_company_id, new_company_id, ticket_id, changed_by)
                                    VALUES 
                                        (:truck_id, :old_id, :new_id, :ticket_id, :changed_by)
                                ");
                                $stmt_hist->execute([
                                    ':truck_id'  => $truck_id,
                                    ':old_id'    => $old_company_id,
                                    ':new_id'    => $new_company_id,
                                    ':ticket_id' => $ticket_id,
                                    ':changed_by'=> $changed_by
                                ]);

                                // ✅ อัปเดต trucks ด้วยบริษัทใหม่
                                $stmt_update_truck = $conn->prepare("
                                    UPDATE trucks 
                                    SET company_id = :company_id 
                                    WHERE id = :id
                                ");
                                $stmt_update_truck->execute([
                                    ':company_id' => $new_company_id,
                                    ':id'         => $truck_id
                                ]);
                            }
                        }
                    }
                    // =========================================================

                    $conn->commit();
                    send_json(["success"=>true, "message"=>"Trip completed", "trip_id"=>$trip_id, "ticket_number"=>$ticket_number]);
                
                } catch (Exception $e) {
                    if ($conn->inTransaction()) $conn->rollBack();
                    send_error("Database error: ".$e->getMessage(),500); 
                }
            
            // --- LOGIC 2: Edit Trip Details (แก้ไข ทะเบียน/บริษัท/สินค้า/ราคา/หมายเหตุ) ---
            } elseif (isset($data['plate']) || isset($data['company_id']) || isset($data['product_id']) || isset($data['price_per_kg']) || isset($data['note'])) {
                
                // การรับค่า: ตรวจสอบว่าค่าที่ส่งมาเป็นค่าว่าง ('') หรือ '0' เพื่อบังคับเป็น null สำหรับ ID
                // การส่งค่ามาเป็น null หรือไม่ได้ส่งมาเลย จะถูกจัดการแยกกันในการสร้าง SQL
                $plate = isset($data['plate']) ? sanitize_string($data['plate']) : null;
                $company_id = (isset($data['company_id']) && is_numeric($data['company_id']) && $data['company_id'] != 0) ? intval($data['company_id']) : null;
                $product_id = (isset($data['product_id']) && is_numeric($data['product_id']) && $data['product_id'] != 0) ? intval($data['product_id']) : null;
                $price_per_kg = (isset($data['price_per_kg']) && is_numeric($data['price_per_kg'])) ? floatval($data['price_per_kg']) : null;

                // กรณีที่ส่งค่าว่างมา (เช่น '') ให้บังคับเป็น null เพื่อให้การ bind ค่าทำงาน
                if (isset($data['company_id']) && ($data['company_id'] === '')) { $company_id = null; }
                if (isset($data['product_id']) && ($data['product_id'] === '')) { $product_id = null; }
                if (isset($data['price_per_kg']) && ($data['price_per_kg'] === '')) { $price_per_kg = null; }


                try {
                    $conn->beginTransaction();

                    $stmt_fetch = $conn->prepare("SELECT status FROM trips WHERE id = :id");
                    $stmt_fetch->execute([':id' => $trip_id]);
                    $status = $stmt_fetch->fetchColumn();

                    if ($status !== 'open') {
                        throw new Exception("Cannot edit trip. Status is '{$status}'.");
                    }

                    // สร้าง SQL แบบ Dynamic
                    $set_clauses = [];
                    $params = [':id' => $trip_id];
                    $log_data = []; 
                    
                    if (array_key_exists('plate', $data)) {
                        $set_clauses[] = "plate = :plate";
                        $params[':plate'] = $plate;
                    }
                    if (array_key_exists('company_id', $data)) { // ใช้ array_key_exists เพื่อเช็คว่ามีการส่งค่านี้มาหรือไม่ แม้ว่าจะเป็น null หรือ 0
                        $set_clauses[] = "company_id = :company_id";
                        $params[':company_id'] = $company_id;
                        $log_data['company_id'] = $company_id;
                    }
                    if (array_key_exists('product_id', $data)) { // ใช้ array_key_exists เพื่อเช็คว่ามีการส่งค่านี้มาหรือไม่ แม้ว่าจะเป็น null หรือ 0
                        $set_clauses[] = "product_id = :product_id";
                        $params[':product_id'] = $product_id;
                        $log_data['product_id'] = $product_id;
                    }
                    if (array_key_exists('price_per_kg', $data)) { // ใช้ array_key_exists เพื่อเช็คว่ามีการส่งค่านี้มาหรือไม่
                        $set_clauses[] = "price_per_kg = :price_per_kg";
                        $params[':price_per_kg'] = $price_per_kg;
                        $log_data['price_per_kg'] = $price_per_kg;
                    }
                    
                    if (array_key_exists('note', $data)) {
                    $allowed_notes = ['ขึ้นสินค้าสำเร็จรูป', 'ขึ้นผลพลอยได้'];
                    $note_val = trim(sanitize_string($data['note']));
                    $note_val = in_array($note_val, $allowed_notes) ? $note_val : null;

                    $set_clauses[] = "note = :note";
                    $params[':note'] = $note_val;
                    }

                    if (empty($set_clauses)) {
                         throw new Exception("No valid fields to update.");
                    }
                    
                    $sql = "UPDATE trips SET " . implode(', ', $set_clauses) . " WHERE id = :id AND status = 'open'";
                    $stmt = $conn->prepare($sql);
                    
                    // ✅ [FIX] 3. Bind Value เพื่อจัดการค่า NULL ให้ถูกต้อง (ส่วน PUT ถูกต้องแล้ว)
                    foreach ($params as $key => $value) {

                        if ($key === ':plate') {
                            $stmt->bindValue($key, $value, PDO::PARAM_STR);
                            continue;
                        }

                        if ($key === ':company_id' || $key === ':product_id') {
                            $stmt->bindValue($key, $value, ($value === null ? PDO::PARAM_NULL : PDO::PARAM_INT));
                        } else if ($key === ':price_per_kg') {
                            $stmt->bindValue($key, $value, ($value === null ? PDO::PARAM_NULL : PDO::PARAM_STR));
                        } 
                        elseif ($key === ':note') {
                            $stmt->bindValue($key, $value, ($value === null ? PDO::PARAM_NULL : PDO::PARAM_STR));
                        }
                        else {
                            $stmt->bindValue($key, $value);
                        }
                    }

                    $stmt->execute(); 
                    
                    $conn->commit();
                    send_json(["success"=>true, "message"=>"Trip details updated"]);

                } catch (Exception $e) {
                    if ($conn->inTransaction()) $conn->rollBack();
                    send_error("Database error: ".$e->getMessage(),500); 
                }

            } else {
                send_error("Invalid PUT request data", 400);
            }
            break;
            
        case 'DELETE':
            $conn->beginTransaction();
            // ✅ [FIXED] ใช้คลาสที่ถูกต้องตามที่คุณยืนยัน
            $deleter = new TripCancellationService($conn); 
            
            $success = false;
            $message = "No action taken.";
            $rows_affected = 0;

            if (!empty($data['trip_id_delete'])) {
                $trip_id = intval($data['trip_id_delete']);
                $rows_affected = $deleter->cancelByTripId($trip_id);
                $success = ($rows_affected > 0);
                $message = $success ? "ยกเลิก (ซ่อน) Trip ID: {$trip_id} สำเร็จแล้ว" : "ไม่พบ Trip ID: {$trip_id} ที่สามารถยกเลิกได้ (อาจถูกยกเลิกไปแล้ว)";
            
            } elseif (!empty($data['plate_delete'])) {
                $plate = sanitize_string($data['plate_delete']);
                $rows_affected = $deleter->cancelByTruckPlate($plate); 
                $success = true; 
                $message = "ยกเลิก (ซ่อน) {$rows_affected} Trip ของทะเบียนรถ '{$plate}' สำเร็จแล้ว";
                
            } elseif (isset($data['delete_all_open']) && $data['delete_all_open'] === true) {
                $rows_affected = $deleter->cancelAllOpen();
                $success = true;
                $message = "ยกเลิก (ซ่อน) {$rows_affected} Trip ค้างชั่ง (OPEN) ทั้งหมดสำเร็จแล้ว";
                
            } elseif (!empty($data['ticket_number_delete'])) {
                $ticket = sanitize_string($data['ticket_number_delete']);
                $rows_affected = $deleter->cancelByTicketNumber($ticket);
                $success = true;
                $message = "ยกเลิก (ซ่อน) Trip เลขที่การชั่ง '{$ticket}' สำเร็จแล้ว";

            } elseif (!empty($data['start_date_delete']) && !empty($data['end_date_delete'])) {
                $start_date = $data['start_date_delete'];
                $end_date = $data['end_date_delete'];
                $rows_affected = $deleter->cancelByDateRange($start_date, $end_date);
                $success = true;
                $message = "ยกเลิก (ซ่อน) {$rows_affected} Trip ที่เสร็จสมบูรณ์แล้วในช่วงวันที่ {$start_date} ถึง {$end_date} สำเร็จแล้ว";
                
            } else {
                send_error("Invalid delete parameters", 400);
            }

            if ($success) {
                $conn->commit();
                send_json(["success" => true, "message" => $message, "rows_affected" => $rows_affected]);
            } else {
                $conn->rollBack(); 
                send_error($message, 500); 
            }
            break;
            
        default:
            send_error("Method not allowed",405);
    }
} catch (PDOException $e) {
    if ($conn->inTransaction()) $conn->rollBack();
    send_error("Database error",500);
}
?>