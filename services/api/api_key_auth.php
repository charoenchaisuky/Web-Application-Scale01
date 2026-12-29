<?php
/**
 * api_key_auth.php — ตรวจ API key จาก header X-API-Key และสิทธิ์รายเมนู
 *
 * หลักการ: ปฏิเสธไว้ก่อน (deny by default)
 *  - ใช้ได้เฉพาะ endpoint ที่ระบุใน apikey_route_menus() เท่านั้น
 *  - ห้าม DELETE, ยกเลิก/กู้คืน trip, ชั่งเข้า/ชั่งออก และงานจัดการผู้ใช้ทุกกรณี
 */
require_once __DIR__ . '/lib.php';

const APIKEY_TOKEN_PREFIX = 'efs_';

/** รายการเมนูที่ให้สิทธิ์ได้ (ใช้ทั้งหน้าจอและตอนตรวจสอบ) */
function apikey_menus(): array
{
    $m    = date('Y-m');
    $from = "$m-01";
    $to   = date('Y-m-t');

    return [
        'dashboard' => [
            'group' => 'งานชั่งน้ำหนัก', 'label' => 'Dashboard', 'write' => false,
            'endpoints' => 'GET dashboard_data.php · GET kpi_export.php',
            'example'   => "dashboard_data.php?start=$from&end=$to",
        ],
        'weigh_station' => [
            'group' => 'งานชั่งน้ำหนัก', 'label' => 'หน้าชั่งน้ำหนัก', 'write' => false,
            'endpoints' => 'GET trips.php?status=open|completed',
            'example'   => 'trips.php?status=completed&filter=today',
        ],
        'pending_trucks' => [
            'group' => 'งานชั่งน้ำหนัก', 'label' => 'รายการค้างชั่ง', 'write' => true,
            'endpoints' => 'GET trips.php?status=open · PUT trips.php?id=… (ทะเบียน/ลูกค้า/สินค้า/หมายเหตุ)',
            'example'   => 'trips.php?status=open&filter=all',
        ],
        'daily_report' => [
            'group' => 'รายงาน', 'label' => 'รายงานประจำวัน', 'write' => false,
            'endpoints' => 'GET reports.php?type=daily',
            'example'   => 'reports.php?type=daily',
        ],
        'all_reports' => [
            'group' => 'รายงาน', 'label' => 'รายงานทั้งหมด', 'write' => false,
            'endpoints' => 'GET reports.php?type=all · GET ext_weights.php',
            'example'   => "ext_weights.php?date_from=$from&date_to=$to",
        ],
        'companies' => [
            'group' => 'ข้อมูลหลัก', 'label' => 'ข้อมูลลูกค้า', 'write' => true,
            'endpoints' => 'GET · POST · PUT companies.php',
            'example'   => 'companies.php',
        ],
        'products' => [
            'group' => 'ข้อมูลหลัก', 'label' => 'ข้อมูลสินค้า', 'write' => true,
            'endpoints' => 'GET · POST · PUT products.php',
            'example'   => 'products.php',
        ],
        'trucks' => [
            'group' => 'ข้อมูลหลัก', 'label' => 'ข้อมูลรถบรรทุก', 'write' => true,
            'endpoints' => 'GET · POST · PUT trucks.php',
            'example'   => 'trucks.php',
        ],
        'ticket_settings' => [
            'group' => 'การตั้งค่าใบชั่ง', 'label' => 'ตั้งค่าทั่วไป (ใบชั่ง)', 'write' => true,
            'endpoints' => 'GET · PUT settings_ticket.php',
            'example'   => 'settings_ticket.php',
        ],
    ];
}

/** endpoint + method นี้ใช้สิทธิ์ของเมนูใดได้บ้าง ([] = ไม่เปิดให้ API key) */
function apikey_route_menus(string $script, string $method, array $query): array
{
    $get   = ($method === 'GET');
    $write = in_array($method, ['POST', 'PUT'], true);

    switch ($script) {
        case 'dashboard_data.php':
        case 'kpi_export.php':
            return $get ? ['dashboard'] : [];

        case 'trips.php':
            if (isset($query['action'])) return [];        // deleted_list / restore / restore_all
            if ($method === 'PUT')       return ['pending_trucks'];
            if (!$get)                   return [];        // POST = ชั่งเข้า, DELETE = ยกเลิก
            $status = $query['status'] ?? 'open';
            if ($status === 'open')      return ['weigh_station', 'pending_trucks'];
            if ($status === 'completed') return ['weigh_station'];
            return [];

        case 'reports.php':
            if (!$get) return [];
            $type = $query['type'] ?? 'daily';
            if ($type === 'daily') return ['daily_report'];
            if ($type === 'all')   return ['all_reports'];
            return [];

        case 'ext_weights.php':     return $get ? ['all_reports'] : [];
        case 'companies.php':       return ($get || $write) ? ['companies'] : [];
        case 'products.php':        return ($get || $write) ? ['products'] : [];
        case 'trucks.php':          return ($get || $write) ? ['trucks'] : [];
        case 'settings_ticket.php': return ($get || $write) ? ['ticket_settings'] : [];
    }
    return [];
}

/** key ที่ส่งมาใน header ('' = ไม่ได้ส่ง) */
function apikey_from_header(): string
{
    return trim($_SERVER['HTTP_X_API_KEY'] ?? '');
}

/** ตรวจ key + วันหมดอายุ + สิทธิ์ของ endpoint ปัจจุบัน; ไม่ผ่าน = ตอบ error แล้วจบ */
function apikey_authorize(PDO $conn, string $token): array
{
    $script = basename($_SERVER['SCRIPT_FILENAME'] ?? '');
    $method = $_SERVER['REQUEST_METHOD'] ?? '';
    $ip     = $_SERVER['REMOTE_ADDR'] ?? '';

    try {
        $stmt = $conn->prepare("
            SELECT id, name, key_prefix, is_active,
                   (expires_at IS NOT NULL AND expires_at <= NOW()) AS is_expired
            FROM api_keys
            WHERE key_hash = ?
            LIMIT 1
        ");
        $stmt->execute([hash('sha256', $token)]);
        $key = $stmt->fetch(PDO::FETCH_ASSOC);

        if (!$key || !(int)$key['is_active']) {
            error_log("[api_key] rejected ip={$ip} {$method} {$script}");
            send_error('Unauthorized: invalid API key', 401);
        }
        if ((int)$key['is_expired']) {
            send_error('Unauthorized: API key expired', 401);
        }

        $stmt = $conn->prepare("SELECT menu_key, can_read, can_write FROM api_key_permissions WHERE api_key_id = ?");
        $stmt->execute([$key['id']]);
        $column  = ($method === 'GET') ? 'can_read' : 'can_write';
        $granted = [];
        foreach ($stmt->fetchAll(PDO::FETCH_ASSOC) as $p) {
            if ((int)$p[$column]) $granted[] = $p['menu_key'];
        }

        if (!array_intersect(apikey_route_menus($script, $method, $_GET), $granted)) {
            error_log("[api_key] forbidden key={$key['key_prefix']} ip={$ip} {$method} {$script}");
            send_error('Forbidden: API key has no permission for this endpoint', 403);
        }

        if ($method !== 'GET') {
            apikey_check_write_body($script);
            error_log("[api_key] write key={$key['key_prefix']} ip={$ip} {$method} {$script}");
        }

        // อัปเดตไม่เกินนาทีละครั้ง เพื่อไม่ให้เขียน DB ทุก request
        $conn->prepare("
            UPDATE api_keys SET last_used_at = NOW(), last_used_ip = ?
            WHERE id = ? AND (last_used_at IS NULL OR last_used_at < NOW() - INTERVAL 1 MINUTE)
        ")->execute([$ip, $key['id']]);

    } catch (PDOException $e) {
        error_log('[api_key] ' . $e->getMessage());
        send_error('API key service unavailable', 503);
    }

    $GLOBALS['API_KEY_CLIENT'] = $key;   // ให้ send_json() ตัดข้อมูลพนักงานออก
    return $key;
}

/** กันคำขอเขียนที่จะทำให้ข้อมูลเสียหาย */
function apikey_check_write_body(string $script): void
{
    $body = get_json_input();
    if (!is_array($body) || !$body) {
        send_error('Request body must be a JSON object', 400);
    }

    // น้ำหนักต้องมาจากสถานีชั่งเท่านั้น
    if ($script === 'trips.php'
        && array_intersect(['gross_weight_out', 'weigh_out_id', 'status'], array_keys($body))) {
        send_error('Forbidden: weigh-out is not allowed via API key', 403);
    }

    // endpoint นี้เขียนทับทุกฟิลด์: ฟิลด์ที่ไม่ส่งจะกลายเป็นค่าว่าง จึงบังคับให้ส่งครบ
    if ($script === 'settings_ticket.php') {
        $missing = array_diff(
            ['company_name', 'address', 'phone', 'signature_label_left', 'signature_label_right',
             'print_datetime_option', 'date_format', 'use_assets_signature'],
            array_keys($body)
        );
        if ($missing) send_error('Missing: ' . implode(',', $missing), 400);
    }
}

/** ตัดข้อมูลส่วนบุคคลของพนักงาน/ผู้เซ็นออกจากคำตอบ (PDPA) */
function apikey_strip_private(array $data): array
{
    foreach (['weigher_fullname', 'weigher_signature_path', 'signature_left_path', 'signature_right_path'] as $k) {
        unset($data[$k]);
    }
    foreach ($data as $k => $v) {
        if (is_array($v)) $data[$k] = apikey_strip_private($v);
    }
    return $data;
}
