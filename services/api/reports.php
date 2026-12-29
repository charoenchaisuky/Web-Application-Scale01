<?php
header("Cache-Control: no-store, no-cache, must-revalidate, max-age=0");
header("Pragma: no-cache");
require_once 'api_guard.php';
require_once __DIR__ . '/lib.php';
allow_cors();

$conn = require_db();

$reportType = $_GET['type'] ?? 'daily';

try {

    /* ===============================================================
       1) DAILY REPORT (เหมือนเดิม)
       =============================================================== */
    if ($reportType === 'daily') {

        $today = date('Y-m-d');

        $sql = "SELECT 
                t.*,
                win.created_at  AS weigh_in_datetime,
                wout.created_at AS weigh_out_datetime,
                c.name AS company_name,
                p.name AS product_name,
                  u.signature_path AS weigher_signature_path,
            u.fullname       AS weigher_fullname,
            COALESCE(t.signature_left_path, u.signature_path) AS signature_left_path
            FROM trips t
            LEFT JOIN companies c ON t.company_id = c.id
            LEFT JOIN products p ON t.product_id = p.id
            LEFT JOIN weigh_reads win  ON win.id  = t.weigh_in_id
            LEFT JOIN weigh_reads wout ON wout.id = t.weigh_out_id
                    -- ⭐ จุดสำคัญ
        LEFT JOIN users u ON u.username = win.recorded_by
            WHERE DATE(wout.created_at) = :today
              AND t.status = 'completed'
            ORDER BY wout.created_at DESC";

        $stmt = $conn->prepare($sql);
        $stmt->execute([':today' => $today]);
        send_json(["success" => true, "data" => $stmt->fetchAll()]);
    }


    /* ===============================================================
       2) ALL REPORT — รองรับ status ครบ และ filter วันที่ถูกต้อง
       =============================================================== */
    else if ($reportType === 'all') {

        $startDate = $_GET['start_date'] ?? null;
        $endDate   = $_GET['end_date'] ?? null;
        $statusRaw = $_GET['status'] ?? '';
        $status    = trim(strtolower($statusRaw));

        if (!$startDate || !$endDate) {
            send_json(["success" => false, "error" => "start_date and end_date required"], 400);
        }

        /* --------------------------------------------------------
           A) STATUS CONDITION
           --------------------------------------------------------*/

        $statusCondition = "";
        $params = [
            ':start' => $startDate,
            ':end'   => $endDate
        ];

        if (in_array($status, ['completed','open','cancelled'])) {
            $statusCondition = " AND t.status = :status ";
            $params[':status'] = $status;
        }

        /* --------------------------------------------------------
           B) DATE FILTER (จุดที่แก้หลัก!)
           --------------------------------------------------------*/

        // default: ALL / undefined → ใช้วันที่แรกที่ไม่ NULL
        $dateCondition = "
            DATE(
                COALESCE(
                    wout.created_at,
                    win.created_at,
                    t.created_at
                )
            ) BETWEEN :start AND :end
        ";

        if ($status === "completed") {
            // completed มี weigh-out แน่นอน
            $dateCondition = " DATE(wout.created_at) BETWEEN :start AND :end ";
        }
        else if ($status === "open") {
            // open ยังไม่ weigh-out → ใช้ weigh-in
            $dateCondition = " DATE(win.created_at) BETWEEN :start AND :end ";
        }
        else if ($status === "cancelled") {
            // cancelled ไม่การันตี weigh-in/out → ใช้ created_at
            $dateCondition = " DATE(t.created_at) BETWEEN :start AND :end ";
        }
        // ถ้า status = all → ใช้ COALESCE ด้านบน

        /* --------------------------------------------------------
           C) MAIN SQL
           --------------------------------------------------------*/

$sql = "SELECT 
            t.*,

            win.created_at  AS weigh_in_datetime,
            wout.created_at AS weigh_out_datetime,

            c.name AS company_name,
            p.name AS product_name,

            --  COALESCE(t.signature_left_path, u.signature_path) AS signature_left_path,
            u.signature_path AS weigher_signature_path,
            u.fullname       AS weigher_fullname,
              COALESCE(t.signature_left_path, u.signature_path) AS signature_left_path
        FROM trips t
        LEFT JOIN companies c ON t.company_id = c.id
        LEFT JOIN products  p ON t.product_id = p.id
        LEFT JOIN weigh_reads win  ON win.id  = t.weigh_in_id
        LEFT JOIN weigh_reads wout ON wout.id = t.weigh_out_id

        -- ⭐ จุดสำคัญ
        LEFT JOIN users u ON u.username = win.recorded_by

        WHERE {$dateCondition}
        {$statusCondition}

        ORDER BY 
            COALESCE(wout.created_at, win.created_at, t.created_at) DESC";

        $stmt = $conn->prepare($sql);
        $stmt->execute($params);
        send_json(["success" => true, "data" => $stmt->fetchAll()]);
    }


    /* ===============================================================
       3) INVALID TYPE
       =============================================================== */
    else {
        send_json(["success" => false, "error" => "Invalid report type"], 400);
    }

} catch (PDOException $e) {
    error_log("reports.php error = " . $e->getMessage());
    send_json(["success" => false, "error" => "Database error"], 500);
}
