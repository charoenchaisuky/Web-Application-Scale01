<?php
/**
 * ext_weights.php — External Read-only API: ข้อมูลการชั่งน้ำหนัก
 * ตำแหน่ง: services/api/ext_weights.php
 *
 * GET /services/api/ext_weights.php
 * Header: X-API-Key: <key>
 *
 * Query params:
 *   date_from     YYYY-MM-DD (ไม่บังคับ)
 *   date_to       YYYY-MM-DD (ไม่บังคับ) — ไม่ส่งทั้งคู่ = ดึงทั้งหมด (แบ่งหน้า)
 *   status        completed (default) | open | all   (ไม่ส่ง cancelled ออกไป)
 *   date_by       out | in   (default: completed = out, open/all = in)
 *   plate         ทะเบียนรถ (ตรงทั้งคำ)
 *   ticket_number เลขที่ใบชั่ง (ตรงทั้งคำ)
 *   page          default 1
 *   page_size     default 100, สูงสุด 500
 *
 * .env:
 *   EXT_API_KEYS=erp:xxxxxxxx,wms:yyyyyyyy      (client:key คั่นด้วย ,)
 *   EXT_API_ALLOW_IPS=192.168.1.20,192.168.1.21 (ว่าง = ไม่จำกัด IP)
 *   EXT_API_MAX_DAYS=0                          (0 = ไม่จำกัดช่วงวันที่)
 */

header('Cache-Control: no-store, no-cache, must-revalidate, max-age=0');
header('Pragma: no-cache');

require_once __DIR__ . '/lib.php';
require_once __DIR__ . '/api_key_auth.php';

if ($_SERVER['REQUEST_METHOD'] !== 'GET') {
    send_error('Method not allowed', 405);
}

// require_db() โหลด .env ผ่าน database.php ด้วย ต้องเรียกก่อน env()
$conn = require_db();

// ---------------------------------------------------------------
// 1) Authentication: API key + IP allowlist
// ---------------------------------------------------------------
function ext_client_ip(): string
{
    // ใช้ REMOTE_ADDR เท่านั้น (X-Forwarded-For ปลอมได้ ถ้าไม่มี reverse proxy ที่เชื่อถือได้)
    return $_SERVER['REMOTE_ADDR'] ?? '';
}

function ext_authenticate(): string
{
    $allowIps = array_filter(array_map('trim', explode(',', (string)env('EXT_API_ALLOW_IPS', ''))));
    if (!empty($allowIps) && !in_array(ext_client_ip(), $allowIps, true)) {
        send_error('Forbidden: IP not allowed', 403);
    }

    $given = trim($_SERVER['HTTP_X_API_KEY'] ?? '');
    if ($given === '') {
        send_error('Unauthorized: X-API-Key required', 401);
    }

    // key ที่สร้างจากหน้า "จัดการ API Key" (key เดิมใน .env ด้านล่างยังใช้ได้)
    if (strpos($given, APIKEY_TOKEN_PREFIX) === 0) {
        global $conn;
        return apikey_authorize($conn, $given)['key_prefix'];
    }

    $pairs = array_filter(array_map('trim', explode(',', (string)env('EXT_API_KEYS', ''))));
    foreach ($pairs as $pair) {
        $parts = explode(':', $pair, 2);
        if (count($parts) !== 2 || $parts[1] === '') continue;
        if (hash_equals($parts[1], $given)) {
            return $parts[0]; // ชื่อ client
        }
    }
    send_error('Unauthorized: invalid API key', 401);
}

$client = ext_authenticate();

// ---------------------------------------------------------------
// 2) Validate input
// ---------------------------------------------------------------
function ext_valid_ymd($s): bool
{
    $d = DateTime::createFromFormat('!Y-m-d', (string)$s);
    return $d !== false && $d->format('Y-m-d') === $s;
}

// date_from / date_to ไม่บังคับ: ไม่ส่งเลย = ไม่กรองวันที่ (ดึงทั้งหมด แบ่งหน้า)
$dateFrom = trim($_GET['date_from'] ?? '');
$dateTo   = trim($_GET['date_to']   ?? '');
if ($dateFrom !== '' && !ext_valid_ymd($dateFrom)) {
    send_error('date_from ต้องเป็นรูปแบบ YYYY-MM-DD', 400);
}
if ($dateTo !== '' && !ext_valid_ymd($dateTo)) {
    send_error('date_to ต้องเป็นรูปแบบ YYYY-MM-DD', 400);
}
if ($dateFrom !== '' && $dateTo !== '' && $dateFrom > $dateTo) {
    [$dateFrom, $dateTo] = [$dateTo, $dateFrom];
}
// EXT_API_MAX_DAYS = 0 (default) → ไม่จำกัดช่วงวันที่
$maxDays = max(0, (int)env('EXT_API_MAX_DAYS', 0));
if ($maxDays > 0) {
    if ($dateFrom === '' || $dateTo === '') {
        send_error("ต้องระบุ date_from และ date_to (จำกัดไม่เกิน {$maxDays} วัน)", 400);
    }
    $days = (new DateTime($dateFrom))->diff(new DateTime($dateTo))->days + 1;
    if ($days > $maxDays) {
        send_error("ช่วงวันที่ต้องไม่เกิน {$maxDays} วัน", 400);
    }
}

$status = strtolower(trim($_GET['status'] ?? 'completed'));
if (!in_array($status, ['completed', 'open', 'all'], true)) {
    send_error('status ต้องเป็น completed | open | all', 400);
}

$dateBy = strtolower(trim($_GET['date_by'] ?? ($status === 'completed' ? 'out' : 'in')));
if (!in_array($dateBy, ['in', 'out'], true)) {
    send_error('date_by ต้องเป็น in | out', 400);
}
if ($dateBy === 'out' && $status !== 'completed') {
    send_error('date_by=out ใช้ได้กับ status=completed เท่านั้น', 400);
}

$plate        = trim(sanitize_string($_GET['plate'] ?? ''));
$ticketNumber = trim(sanitize_string($_GET['ticket_number'] ?? ''));

$page     = max(1, (int)($_GET['page'] ?? 1));
$pageSize = min(500, max(1, (int)($_GET['page_size'] ?? 100)));
$offset   = ($page - 1) * $pageSize;

// ---------------------------------------------------------------
// 3) Build WHERE (sargable: ช่วงเวลาแบบ >= / < แทน DATE(col))
// ---------------------------------------------------------------
$dateCol = ($dateBy === 'out') ? 'w_out.created_at' : 'w_in.created_at';

$where  = [];
$params = [];
if ($dateFrom !== '') {
    $where[] = "{$dateCol} >= :dt_from";
    $params[':dt_from'] = $dateFrom . ' 00:00:00';
}
if ($dateTo !== '') {
    $where[] = "{$dateCol} < :dt_to";
    $params[':dt_to'] = (new DateTime($dateTo))->modify('+1 day')->format('Y-m-d') . ' 00:00:00';
}
// date_by=out แต่ไม่ได้ส่งวันที่ → ยังต้องมีชั่งออกจริง
if ($dateBy === 'out') {
    $where[] = 't.weigh_out_id IS NOT NULL';
}

if ($status === 'all') {
    $where[] = "t.status IN ('open','completed')";
} else {
    $where[] = 't.status = :status';
    $params[':status'] = $status;
}
if ($plate !== '') {
    $where[] = 't.plate = :plate';
    $params[':plate'] = $plate;
}
if ($ticketNumber !== '') {
    $where[] = 't.ticket_number = :ticket_number';
    $params[':ticket_number'] = $ticketNumber;
}

$whereSql = implode(' AND ', $where);

// INNER JOIN w_in: ทุก trip ต้องมีการชั่งเข้า
// LEFT JOIN w_out / companies / products: open ยังไม่มีชั่งออก, บริษัท/สินค้าเป็น NULL ได้
$fromSql = "
    FROM trips t
    INNER JOIN weigh_reads w_in  ON w_in.id  = t.weigh_in_id
    LEFT  JOIN weigh_reads w_out ON w_out.id = t.weigh_out_id
    LEFT  JOIN companies   c     ON c.id     = t.company_id
    LEFT  JOIN products    p     ON p.id     = t.product_id
    WHERE {$whereSql}
";

try {
    // ---- count ----
    $stmtCount = $conn->prepare("SELECT COUNT(*) {$fromSql}");
    $stmtCount->execute($params);
    $total = (int)$stmtCount->fetchColumn();

    // ---- data ----
    $sql = "
        SELECT
            t.id,
            t.trip_code,
            t.ticket_number,
            t.plate,
            c.code            AS company_code,
            c.name            AS company_name,
            p.code            AS product_code,
            p.name            AS product_name,
            t.note,
            w_in.created_at   AS weigh_in_at,
            t.gross_weight_in AS weight_in,
            w_out.created_at  AS weigh_out_at,
            t.gross_weight_out AS weight_out,
            t.gross_weight,
            t.tare_weight,
            t.net_weight,
            t.status
        {$fromSql}
        ORDER BY {$dateCol} ASC, t.id ASC
        LIMIT {$pageSize} OFFSET {$offset}
    ";
    $stmt = $conn->prepare($sql);
    $stmt->execute($params);
    $rows = $stmt->fetchAll(PDO::FETCH_ASSOC);
} catch (PDOException $e) {
    error_log('[ext_weights] ' . $e->getMessage());
    send_error('Database error', 500);
}

// ---------------------------------------------------------------
// 4) Format output
//    session MySQL ถูกตั้ง time_zone ตาม APP_TIMEZONE แล้ว (database.php)
//    → ค่า created_at ที่ได้เป็นเวลาท้องถิ่น แปลงเป็น ISO 8601 พร้อม offset
// ---------------------------------------------------------------
$tz = new DateTimeZone((string)env('APP_TIMEZONE', 'Asia/Bangkok'));

$toIso = static function ($v) use ($tz) {
    if ($v === null || $v === '') return null;
    return (new DateTime($v, $tz))->format(DATE_ATOM); // 2026-11-26T08:15:30+07:00
};
$toNum = static function ($v) {
    return ($v === null || $v === '') ? null : round((float)$v, 3);
};

$data = array_map(static function ($r) use ($toIso, $toNum) {
    return [
        'id'            => (int)$r['id'],
        'trip_code'     => $r['trip_code'],
        'ticket_number' => $r['ticket_number'],
        'plate'         => $r['plate'],
        'company'       => ['code' => $r['company_code'], 'name' => $r['company_name']],
        'product'       => ['code' => $r['product_code'], 'name' => $r['product_name']],
        'note'          => $r['note'],
        'weigh_in_at'   => $toIso($r['weigh_in_at']),
        'weight_in'     => $toNum($r['weight_in']),
        'weigh_out_at'  => $toIso($r['weigh_out_at']),
        'weight_out'    => $toNum($r['weight_out']),
        'gross_weight'  => $toNum($r['gross_weight']),
        'tare_weight'   => $toNum($r['tare_weight']),
        'net_weight'    => $toNum($r['net_weight']),
        'unit'          => 'kg',
        'status'        => $r['status'],
    ];
}, $rows);

error_log(sprintf('[ext_weights] client=%s ip=%s from=%s to=%s status=%s rows=%d',
    $client, ext_client_ip(), $dateFrom, $dateTo, $status, count($data)));

send_json([
    'success' => true,
    'filter'  => [
        'date_from' => $dateFrom !== '' ? $dateFrom : null,
        'date_to'   => $dateTo   !== '' ? $dateTo   : null,
        'date_by'   => $dateBy,
        'status'    => $status,
    ],
    'pagination' => [
        'page'        => $page,
        'page_size'   => $pageSize,
        'total'       => $total,
        'total_pages' => (int)ceil($total / $pageSize),
    ],
    'data' => $data,
]);
