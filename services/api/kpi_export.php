<?php
/**
 * kpi_export.php — Export รายละเอียด KPI ความตรงต่อเวลา เป็น Excel (.xlsx)
 *
 * GET ?note=<KPI>&start=YYYY-MM-DD&end=YYYY-MM-DD
 *   note = combined              → KPI รวม (สินค้าสำเร็จรูป + ผลพลอยได้)
 *          ขึ้นสินค้าสำเร็จรูป    → KPI สินค้าสำเร็จรูป
 *          ขึ้นผลพลอยได้          → KPI ผลพลอยได้
 *          all                   → 1 ไฟล์ 3 Sheet (รวม / สินค้าสำเร็จรูป / ผลพลอยได้)
 *
 * เงื่อนไขข้อมูลเหมือน dashboard_data.php (type=kpi_detail และ calc_kpi) ทุกประการ
 * เพื่อให้จำนวนแถวใน Excel = ตัวเลขบนการ์ด KPI
 */
header("Cache-Control: no-store, no-cache, must-revalidate, max-age=0");
header("Pragma: no-cache");

require_once __DIR__ . '/api_guard.php';   // ต้อง Login (ไม่ Login → 401 JSON)
require_once __DIR__ . '/lib.php';
require_once __DIR__ . '/lib_xlsx.php';

// ---------------------------------------------------------------
// เกณฑ์ KPI (ต้องตรงกับ dashboard_data.php: <= 90 นาที)
// ---------------------------------------------------------------
const KPI_ONTIME_MINUTES = 90;

// key ที่รับได้ → [ชื่อ Sheet, note ที่ใช้กรอง, ชื่อไฟล์ภาษาอังกฤษ]
$KPI_DEFS = [
    'combined'           => ['sheet' => 'รวม',             'notes' => ['ขึ้นสินค้าสำเร็จรูป', 'ขึ้นผลพลอยได้'], 'file' => 'combined'],
    'ขึ้นสินค้าสำเร็จรูป' => ['sheet' => 'สินค้าสำเร็จรูป', 'notes' => ['ขึ้นสินค้าสำเร็จรูป'],                   'file' => 'finished_goods'],
    'ขึ้นผลพลอยได้'       => ['sheet' => 'ผลพลอยได้',       'notes' => ['ขึ้นผลพลอยได้'],                         'file' => 'byproduct'],
];

// ---------------------------------------------------------------
// 1) ตรวจ Input
// ---------------------------------------------------------------
$note  = $_GET['note']  ?? '';
$start = $_GET['start'] ?? '';
$end   = $_GET['end']   ?? '';

if ($note !== 'all' && !isset($KPI_DEFS[$note])) {
    send_error("Invalid note", 400);
}

function is_valid_ymd($s): bool
{
    $d = DateTime::createFromFormat('!Y-m-d', (string)$s);
    return $d !== false && $d->format('Y-m-d') === $s;
}

if (!is_valid_ymd($start) || !is_valid_ymd($end)) {
    send_error("start และ end ต้องเป็นรูปแบบ YYYY-MM-DD", 400);
}
if ($start > $end) {
    [$start, $end] = [$end, $start];
}

$keys = ($note === 'all') ? array_keys($KPI_DEFS) : [$note];

// ---------------------------------------------------------------
// 2) ดึงข้อมูล (SQL เดียวกับ dashboard_data.php?type=kpi_detail)
// ---------------------------------------------------------------
function fetch_kpi_rows(PDO $conn, array $notes, string $start, string $end): array
{
    $in = implode(',', array_fill(0, count($notes), '?'));

    $sql = "
        SELECT
            t.id,
            t.plate,
            t.ticket_number,
            t.net_weight,
            t.note,
            t.status,
            c.name  AS company_name,
            p.name  AS product_name,
            win.created_at  AS weigh_in_datetime,
            wout.created_at AS weigh_out_datetime,
            TIMESTAMPDIFF(MINUTE, win.created_at, wout.created_at) AS duration_minutes
        FROM trips t
        LEFT JOIN companies   c    ON t.company_id   = c.id
        LEFT JOIN products    p    ON t.product_id   = p.id
        LEFT JOIN weigh_reads win  ON t.weigh_in_id  = win.id
        LEFT JOIN weigh_reads wout ON t.weigh_out_id = wout.id
        WHERE t.status = 'completed'
          AND t.note IN ({$in})
          AND DATE(wout.created_at) BETWEEN ? AND ?
        ORDER BY wout.created_at DESC, t.id DESC
    ";

    $stmt = $conn->prepare($sql);
    $stmt->execute(array_merge($notes, [$start, $end]));
    return $stmt->fetchAll(PDO::FETCH_ASSOC);
}

// แปลงแถวจาก DB → cell ของ Excel ตาม 11 คอลัมน์ที่กำหนด
function to_excel_rows(array $rows): array
{
    $out = [];
    $seq = 0;

    foreach ($rows as $r) {
        $seq++;
        $dur      = ($r['duration_minutes'] === null) ? null : (int)$r['duration_minutes'];
        // เหมือน SQL CASE ใน dashboard_data.php: NULL ถือว่าไม่ตรงเวลา
        $isOntime = ($dur !== null && $dur <= KPI_ONTIME_MINUTES);

        $out[] = [
            ['v' => $seq,                                   't' => 'n', 's' => SimpleXlsxWriter::S_INT],      // 1 ลำดับ
            ['v' => $r['plate'],                            't' => 's', 's' => SimpleXlsxWriter::S_TEXT],     // 2 ทะเบียนรถ
            ['v' => $r['ticket_number'],                    't' => 's', 's' => SimpleXlsxWriter::S_TEXT],     // 3 เลขที่การชั่ง
            ['v' => $r['company_name'],                     't' => 's', 's' => SimpleXlsxWriter::S_TEXT],     // 4 ลูกค้า
            ['v' => $r['product_name'],                     't' => 's', 's' => SimpleXlsxWriter::S_TEXT],     // 5 สินค้า
            ['v' => $r['note'],                             't' => 's', 's' => SimpleXlsxWriter::S_TEXT],     // 6 หมายเหตุ
            ['v' => $r['net_weight'],                       't' => 'n', 's' => SimpleXlsxWriter::S_WEIGHT],   // 7 น้ำหนักสุทธิ
            ['v' => SimpleXlsxWriter::excelDateTime($r['weigh_in_datetime']),  't' => 'n', 's' => SimpleXlsxWriter::S_DATETIME], // 8
            ['v' => SimpleXlsxWriter::excelDateTime($r['weigh_out_datetime']), 't' => 'n', 's' => SimpleXlsxWriter::S_DATETIME], // 9
            ['v' => $dur,                                   't' => 'n', 's' => $isOntime ? SimpleXlsxWriter::S_INT : SimpleXlsxWriter::S_INT_LATE], // 10
            ['v' => $isOntime ? 'ตรงเวลา' : 'ไม่ตรงเวลา',     't' => 's', 's' => $isOntime ? SimpleXlsxWriter::S_OK : SimpleXlsxWriter::S_LATE],      // 11
        ];
    }
    return $out;
}

$HEADERS = [
    'ลำดับ',
    'ทะเบียนรถ',
    'เลขที่การชั่ง',
    'ลูกค้า',
    'สินค้า',
    'หมายเหตุ',
    'น้ำหนักสุทธิ (กก.)',
    'วัน-เวลาชั่งเข้า',
    'วัน-เวลาชั่งออก',
    'ระยะเวลา (นาที)',
    'สถานะ',
];
$WIDTHS = [7, 14, 18, 34, 28, 20, 18, 18, 18, 14, 13];

// ---------------------------------------------------------------
// 3) สร้างไฟล์
// ---------------------------------------------------------------
$conn = require_db();
$tmp  = null;

try {
    $xlsx = new SimpleXlsxWriter();

    foreach ($keys as $k) {
        $def  = $KPI_DEFS[$k];
        $rows = fetch_kpi_rows($conn, $def['notes'], $start, $end);
        $xlsx->addSheet($def['sheet'], $HEADERS, to_excel_rows($rows), $WIDTHS);
    }

    $tmp = tempnam(sys_get_temp_dir(), 'kpi');
    if ($tmp === false) {
        throw new RuntimeException('tempnam failed: ' . sys_get_temp_dir());
    }
    $xlsx->saveTo($tmp);

} catch (Throwable $e) {
    error_log("kpi_export.php error: " . $e->getMessage());
    if ($tmp && is_file($tmp)) @unlink($tmp);
    send_error("สร้างไฟล์ Excel ไม่สำเร็จ", 500);
}

// ---------------------------------------------------------------
// 4) ส่งไฟล์ให้ดาวน์โหลด
// ---------------------------------------------------------------
$fileKey  = ($note === 'all') ? 'all' : $KPI_DEFS[$note]['file'];
$filename = "KPI_{$fileKey}_{$start}_{$end}.xlsx";

while (ob_get_level() > 0) {
    ob_end_clean();
}

header('Content-Type: application/vnd.openxmlformats-officedocument.spreadsheetml.sheet');
header('Content-Disposition: attachment; filename="' . $filename . '"');
header('Content-Length: ' . filesize($tmp));
header('X-Content-Type-Options: nosniff');

readfile($tmp);
@unlink($tmp);
exit;
