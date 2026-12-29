<?php
header("Cache-Control: no-store, no-cache, must-revalidate, max-age=0");
header("Pragma: no-cache");
require_once 'api_guard.php';
// trip_service.php (ฉบับแก้ไข: เพิ่ม cancelByTripId)
require_once __DIR__ . '/lib.php'; 

// (ฟังก์ชัน generate_trip_code_and_insert ไม่เปลี่ยนแปลง)
function generate_trip_code_and_insert(&$conn, $insertValues, $maxAttempts = 5) {
    for ($attempt = 1; $attempt <= $maxAttempts; $attempt++) {
        $timestamp = date('YmdHis');
        $random_part = str_pad(mt_rand(1,9999),4,'0',STR_PAD_LEFT);
        $trip_code = 'TRIP' . $timestamp . $random_part;
        
        $sql = "INSERT INTO trips (trip_code, plate, truck_id, company_id, product_id, weigh_in_id, gross_weight_in, price_per_kg, note, status, created_at, updated_at)
                VALUES (:trip_code, :plate, :truck_id, :company_id, :product_id, :weigh_in_id, :gross_in, :price_per_kg, :note, 'open', NOW(), NOW())";
        $stmt = $conn->prepare($sql);
        $params = [
            ':trip_code' => $trip_code,
            ':plate' => $insertValues['plate'],
            ':truck_id' => $insertValues['truck_id'],   
            ':company_id' => $insertValues['company_id'],
            ':product_id' => $insertValues['product_id'],
            ':weigh_in_id' => $insertValues['weigh_in_id'],
            ':gross_in' => $insertValues['gross_in'],
            ':price_per_kg' => $insertValues['price_per_kg'],
            ':note' => $insertValues['note'] ?? null,
        ];

        try {
            $stmt->execute($params);
            $newId = $conn->lastInsertId();
            return ['id' => $newId, 'trip_code' => $trip_code];
        } catch (PDOException $e) {
            $errorInfo = $e->errorInfo;
            if ($errorInfo[0] === '23000') {
                continue;
            } else {
                throw $e;
            }
        }
    }
    throw new Exception("Failed to generate a unique trip_code after {$maxAttempts} attempts.");
}

// (ฟังก์ชัน generate_ticket_number ไม่เปลี่ยนแปลง)
function generate_ticket_number(&$conn) {

    // วันที่ปัจจุบัน (รูปแบบไทย)
    $day   = date('d');     // 18
    $month = date('m');     // 11
    $year_thai_full = (int)date('Y') + 543;  // 2568

    // prefix = 18/11/2568
    $prefix = "{$day}/{$month}/{$year_thai_full}";

    // หาลำดับล่าสุดของวันนี้
    $stmt_seq = $conn->prepare(
        "SELECT MAX(CAST(SUBSTRING_INDEX(t.ticket_number, '/', -1) AS UNSIGNED))
         FROM trips t
         WHERE t.ticket_number LIKE :prefix_search"
    );
    $stmt_seq->execute([':prefix_search' => "{$prefix}/%"]);
    $last_sequence = intval($stmt_seq->fetchColumn() ?: 0);

    // เพิ่มลำดับ (กันเลขซ้ำ)
    for ($i = 1; $i <= 5; $i++) {
        $sequence = $last_sequence + $i;
        $sequence_part = str_pad($sequence, 3, '0', STR_PAD_LEFT); // 3 หลัก (001)

        // เลขตั๋วสุดท้าย
        $ticket_number = "{$prefix}/{$sequence_part}";

        // ตรวจซ้ำในฐานข้อมูล
        $stmt_check = $conn->prepare(
            "SELECT id FROM trips WHERE ticket_number = :ticket_number LIMIT 1"
        );
        $stmt_check->execute([':ticket_number' => $ticket_number]);

        if (!$stmt_check->fetch()) {
            return $ticket_number;
        }
    }

    throw new Exception("Failed to generate a unique ticket_number.");
}


class TripCancellationService {
    private $conn;

    public function __construct(PDO $conn) {
        $this->conn = $conn;
    }
    
    /**
     * Helper: ยกเลิก Trip (Update status='cancelled')
     * @param array $trip_ids
     * @return int จำนวนแถวที่ถูกยกเลิก
     */
    private function cancelTrips(array $trip_ids) {
        if (empty($trip_ids)) {
            return 0;
        }
        $in_clause = implode(',', array_fill(0, count($trip_ids), '?'));
        $sql = "UPDATE trips SET status = 'cancelled', updated_at = NOW() WHERE id IN ({$in_clause})";
        $stmt = $this->conn->prepare($sql);
        return $stmt->execute($trip_ids) ? $stmt->rowCount() : 0;
    }

    // [เพิ่ม] 0. ยกเลิกด้วย Trip ID (สำหรับข้อ 3)
    public function cancelByTripId($tripId) {
        // ดึง ID เฉพาะสถานะ OPEN (ป้องกันการยกเลิกรายการที่เสร็จสิ้นแล้ว)
        $stmt = $this->conn->prepare("SELECT id FROM trips WHERE id = :id AND status = 'open'");
        $stmt->execute([':id' => $tripId]);
        $trip_id_found = $stmt->fetchColumn();

        if (!$trip_id_found) {
            return 0; // ไม่พบ หรือ ไม่ใช่สถานะ open
        }

        // ใช้ helper function เดิม
        return $this->cancelTrips([ (int)$trip_id_found ]);
    }

    // (ฟังก์ชันที่เหลือไม่เปลี่ยนแปลง)
    // ----------------------------------------------------
    // 1. ยกเลิกด้วยทะเบียน (Plate) - ใหม่
    // ----------------------------------------------------
    public function cancelByTruckPlate($plate) {
        $stmt = $this->conn->prepare("SELECT t.id FROM trips t JOIN trucks tr ON t.truck_id = tr.id WHERE tr.plate = :plate AND t.status != 'cancelled'");
        $stmt->execute([':plate' => $plate]);
        $trip_ids = $stmt->fetchAll(PDO::FETCH_COLUMN);
        if (empty($trip_ids)) return 0;
        return $this->cancelTrips($trip_ids);
    }

    // ----------------------------------------------------
    // 2. ยกเลิกข้อมูลค้างชั่งทั้งหมด (OPEN)
    // ----------------------------------------------------
    public function cancelAllOpen() {
        $stmt = $this->conn->prepare("SELECT id FROM trips WHERE status = 'open'"); 
        $stmt->execute();
        $trip_ids = $stmt->fetchAll(PDO::FETCH_COLUMN);
        if (empty($trip_ids)) return 0;
        return $this->cancelTrips($trip_ids);
    }
    
    // ----------------------------------------------------
    // 3. ยกเลิกข้อมูลจากเลขที่การชั่ง (Ticket Number) - ใหม่
    // ----------------------------------------------------
    public function cancelByTicketNumber($ticketNumber) {
        $stmt = $this->conn->prepare("SELECT id FROM trips WHERE ticket_number = :ticket_number AND status != 'cancelled'");
        $stmt->execute([':ticket_number' => $ticketNumber]);
        $trip_id = $stmt->fetchColumn();
        if (!$trip_id) return 0;
        
        // **แก้ไข: ใช้ helper function**
        return $this->cancelTrips([ (int)$trip_id ]);
    }
    
    // ----------------------------------------------------
    // 4. ยกเลิกข้อมูลตามช่วงวันที่ (Completed Trip)
    // ----------------------------------------------------
    public function cancelByDateRange($startDate, $endDate) {
        $start_ts = $startDate . ' 00:00:00';
        $end_ts = $endDate . ' 23:59:59';
        
        $stmt = $this->conn->prepare("SELECT id FROM trips WHERE status = 'completed' AND updated_at BETWEEN :start_date AND :end_date");
        $stmt->execute([':start_date' => $start_ts, ':end_date' => $end_ts]);
        $trip_ids = $stmt->fetchAll(PDO::FETCH_COLUMN);
        if (empty($trip_ids)) return 0;
        return $this->cancelTrips($trip_ids);
    }
    
}

?>