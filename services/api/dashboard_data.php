<?php
header("Cache-Control: no-store, no-cache, must-revalidate, max-age=0");
header("Pragma: no-cache");
require_once 'api_guard.php';
require_once __DIR__ . '/lib.php';
allow_cors();
$conn = require_db();

// ===================================================
// Helper: คำนวณ KPI ตาม note และช่วงวันที่
// ===================================================
function calc_kpi($conn, $note, $start, $end) {
    $stmt = $conn->prepare("
        SELECT
            COUNT(*)  AS total,
            SUM(CASE WHEN TIMESTAMPDIFF(MINUTE, win.created_at, wout.created_at) <= 90
                     THEN 1 ELSE 0 END) AS ontime
        FROM trips t
        LEFT JOIN weigh_reads win  ON t.weigh_in_id  = win.id
        LEFT JOIN weigh_reads wout ON t.weigh_out_id = wout.id
        WHERE t.status  = 'completed'
          AND t.note    = :note
          AND DATE(wout.created_at) BETWEEN :start AND :end
    ");
    $stmt->execute([':note' => $note, ':start' => $start, ':end' => $end]);
    $row    = $stmt->fetch();
    $total  = (int)($row['total']  ?? 0);
    $ontime = (int)($row['ontime'] ?? 0);
    $pct    = $total > 0 ? round($ontime / $total * 100, 1) : null;
    return ['total' => $total, 'ontime' => $ontime, 'percent' => $pct];
}

// ===================================================
// MODE: kpi_detail — drill-down รายการ trip
// ===================================================
if (isset($_GET['type']) && $_GET['type'] === 'kpi_detail') {

    $note  = $_GET['note']  ?? '';
    $start = $_GET['start'] ?? null;
    $end   = $_GET['end']   ?? null;

    $allowed_notes = ['ขึ้นสินค้าสำเร็จรูป', 'ขึ้นผลพลอยได้', 'combined'];
    if (!in_array($note, $allowed_notes)) send_error("Invalid note", 400);
    if (!$start || !$end)                send_error("start and end required", 400);

    if ($start > $end) { $tmp = $start; $start = $end; $end = $tmp; }

    // กรณี combined → ดึงทั้งสองประเภทรวมกัน
    if ($note === 'combined') {
        try {
            $stmt = $conn->prepare("
                SELECT
                    t.id,
                    t.plate,
                    t.ticket_number,
                    t.net_weight,
                    t.note,
                    c.name  AS company_name,
                    p.name  AS product_name,
                    win.created_at  AS weigh_in_datetime,
                    wout.created_at AS weigh_out_datetime,
                    TIMESTAMPDIFF(MINUTE, win.created_at, wout.created_at) AS duration_minutes,
                    CASE WHEN TIMESTAMPDIFF(MINUTE, win.created_at, wout.created_at) <= 90
                         THEN 1 ELSE 0 END AS is_ontime
                FROM trips t
                LEFT JOIN companies   c    ON t.company_id   = c.id
                LEFT JOIN products    p    ON t.product_id   = p.id
                LEFT JOIN weigh_reads win  ON t.weigh_in_id  = win.id
                LEFT JOIN weigh_reads wout ON t.weigh_out_id = wout.id
                WHERE t.status = 'completed'
                  AND t.note IN ('ขึ้นสินค้าสำเร็จรูป', 'ขึ้นผลพลอยได้')
                  AND DATE(wout.created_at) BETWEEN :start AND :end
                ORDER BY wout.created_at DESC
            ");
            $stmt->execute([':start' => $start, ':end' => $end]);
            send_json(["success" => true, "data" => $stmt->fetchAll()]);
        } catch (PDOException $e) {
            send_error("Database error: " . $e->getMessage(), 500);
        }
    }

    try {
        $stmt = $conn->prepare("
            SELECT
                t.id,
                t.plate,
                t.ticket_number,
                t.net_weight,
                t.note,
                c.name  AS company_name,
                p.name  AS product_name,
                win.created_at  AS weigh_in_datetime,
                wout.created_at AS weigh_out_datetime,
                TIMESTAMPDIFF(MINUTE, win.created_at, wout.created_at) AS duration_minutes,
                CASE WHEN TIMESTAMPDIFF(MINUTE, win.created_at, wout.created_at) <= 90
                     THEN 1 ELSE 0 END AS is_ontime
            FROM trips t
            LEFT JOIN companies   c    ON t.company_id   = c.id
            LEFT JOIN products    p    ON t.product_id   = p.id
            LEFT JOIN weigh_reads win  ON t.weigh_in_id  = win.id
            LEFT JOIN weigh_reads wout ON t.weigh_out_id = wout.id
            WHERE t.status = 'completed'
              AND t.note   = :note
              AND DATE(wout.created_at) BETWEEN :start AND :end
            ORDER BY wout.created_at DESC
        ");
        $stmt->execute([':note' => $note, ':start' => $start, ':end' => $end]);
        send_json(["success" => true, "data" => $stmt->fetchAll()]);

    } catch (PDOException $e) {
        send_error("Database error: " . $e->getMessage(), 500);
    }
}

// ===================================================
// MODE: summary (default)
// ===================================================
try {

    // รับค่าช่วงวันที่
    $start = $_GET['start'] ?? null;
    $end   = $_GET['end']   ?? null;

    // ถ้าไม่เลือก → ใช้ 7 วันย้อนหลังเหมือนเดิม
    if (!$start || !$end) {
        $end   = date('Y-m-d');
        $start = date('Y-m-d', strtotime('-6 days'));
    }

    // ป้องกันสลับลำดับวันที่
    if ($start > $end) { $tmp = $start; $start = $end; $end = $tmp; }

    // 1. รถค้างชั่ง
    $stmt_pending = $conn->prepare("
        SELECT COUNT(t.id)
        FROM trips t
        LEFT JOIN weigh_reads w_in ON t.weigh_in_id = w_in.id
        WHERE t.status = 'open'
          AND DATE(w_in.created_at) BETWEEN :start AND :end
    ");
    $stmt_pending->execute([':start' => $start, ':end' => $end]);
    $pending_count = (int)$stmt_pending->fetchColumn();

    // 2. Summary
    $stmt_summary = $conn->prepare("
        SELECT COUNT(id) AS count, SUM(net_weight) AS total_net
        FROM trips
        WHERE status = 'completed'
          AND DATE(updated_at) BETWEEN :start AND :end
    ");
    $stmt_summary->execute([':start' => $start, ':end' => $end]);
    $summary_row = $stmt_summary->fetch();

    // 3. Chart
    $stmt_chart = $conn->prepare("
        SELECT DATE(updated_at) AS date, SUM(net_weight) AS total_net
        FROM trips
        WHERE status = 'completed'
          AND DATE(updated_at) BETWEEN :start AND :end
        GROUP BY DATE(updated_at)
        ORDER BY DATE(updated_at)
    ");
    $stmt_chart->execute([':start' => $start, ':end' => $end]);
    $chart_data = $stmt_chart->fetchAll();

    // 4. KPI ความตรงต่อเวลา
    $kpi_finished  = calc_kpi($conn, 'ขึ้นสินค้าสำเร็จรูป', $start, $end);
    $kpi_byproduct = calc_kpi($conn, 'ขึ้นผลพลอยได้',       $start, $end);

    // 5. KPI รวม (สินค้าสำเร็จรูป + ผลพลอยได้)
    $combined_total  = $kpi_finished['total']  + $kpi_byproduct['total'];
    $combined_ontime = $kpi_finished['ontime'] + $kpi_byproduct['ontime'];
    $kpi_combined = [
        'total'   => $combined_total,
        'ontime'  => $combined_ontime,
        'percent' => $combined_total > 0
            ? round($combined_ontime / $combined_total * 100, 1)
            : null,
    ];

    send_json([
        "success" => true,
        "data" => [
            "pending_trucks"         => $pending_count,
            "today_completed_trips"  => (int)   ($summary_row['count']      ?? 0),
            "today_total_net_weight" => (float)  ($summary_row['total_net']  ?? 0.0),
            "last_7_days_chart"      => $chart_data,
            "kpi_combined"           => $kpi_combined,
            "kpi_finished_goods"     => $kpi_finished,
            "kpi_byproduct"          => $kpi_byproduct,
            "date_range" => [
                "start" => $start,
                "end"   => $end
            ]
        ]
    ]);

} catch (PDOException $e) {
    send_error("Database error: " . $e->getMessage(), 500);
}
?>
