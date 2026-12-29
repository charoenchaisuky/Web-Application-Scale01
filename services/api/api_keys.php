<?php
/**
 * api_keys.php — จัดการ API key (เฉพาะ admin ที่ login ผ่านหน้าเว็บ)
 * GET = รายการ | POST = สร้าง | PUT = แก้ไข/เปิด-ปิด | DELETE = ลบ
 */
header('Cache-Control: no-store');
require_once __DIR__ . '/api_guard.php';
require_once __DIR__ . '/api_key_auth.php';

$conn   = require_db();
$method = $_SERVER['REQUEST_METHOD'];
$actor  = $_SESSION['username'] ?? 'system';

// ตรวจ role และสถานะจาก DB ไม่ใช้ค่าค้างใน session
$stmt = $conn->prepare("SELECT 1 FROM users WHERE id = ? AND role = 'admin' AND is_active = 1");
$stmt->execute([$_SESSION['user_id']]);
if (!$stmt->fetchColumn()) {
    send_error('เฉพาะผู้ดูแลระบบ (admin) เท่านั้น', 403);
}

$data = [];
if ($method !== 'GET') {
    // บังคับ JSON: กันฟอร์มจากเว็บอื่นยิงคำสั่งด้วย session ของ admin (CSRF)
    if (stripos($_SERVER['CONTENT_TYPE'] ?? '', 'application/json') !== 0) {
        send_error('Content-Type ต้องเป็น application/json', 415);
    }
    $data = get_json_input();
    if (!is_array($data)) send_error('Invalid JSON', 400);
}

function read_name(array $data): string
{
    $name = is_string($data['name'] ?? null) ? trim($data['name']) : '';
    if ($name === '' || mb_strlen($name) > 80) send_error('กรุณากรอกชื่อ (ไม่เกิน 80 ตัวอักษร)', 400);
    return $name;
}

/** @param string|null $current ค่าเดิมใน DB: ถ้าไม่ได้เปลี่ยน ไม่ต้องตรวจว่าเป็นอนาคต */
function read_expiry(array $data, ?string $current = null): ?string
{
    $raw = $data['expires_at'] ?? '';
    if ($raw === '' || $raw === null) return null;

    $d = is_string($raw) ? DateTime::createFromFormat('!Y-m-d\TH:i', $raw) : false;
    if (!$d || $d->format('Y-m-d\TH:i') !== $raw) send_error('รูปแบบวันเวลาหมดอายุไม่ถูกต้อง', 400);

    $value = $d->format('Y-m-d H:i:s');
    if ($value !== $current && $d <= new DateTime()) {
        send_error('วันเวลาหมดอายุต้องเป็นเวลาในอนาคต', 400);
    }
    return $value;
}

function read_permissions(array $data): array
{
    $menus = apikey_menus();
    $input = is_array($data['permissions'] ?? null) ? $data['permissions'] : [];
    $out   = [];

    foreach ($input as $menu => $level) {
        if ($level === 'none') continue;
        if (!isset($menus[$menu]) || !in_array($level, ['read', 'write', 'readwrite'], true)) {
            send_error('สิทธิ์ไม่ถูกต้อง', 400);
        }
        if ($level !== 'read' && !$menus[$menu]['write']) {
            send_error("เมนู {$menus[$menu]['label']} ให้สิทธิ์ได้เฉพาะอ่าน", 400);
        }
        $out[$menu] = [$level !== 'write' ? 1 : 0, $level !== 'read' ? 1 : 0];
    }
    if (!$out) send_error('กรุณาให้สิทธิ์อย่างน้อย 1 เมนู', 400);
    return $out;
}

function save_permissions(PDO $conn, int $id, array $perms): void
{
    $conn->prepare("DELETE FROM api_key_permissions WHERE api_key_id = ?")->execute([$id]);
    $ins = $conn->prepare("INSERT INTO api_key_permissions (api_key_id, menu_key, can_read, can_write) VALUES (?, ?, ?, ?)");
    foreach ($perms as $menu => [$r, $w]) $ins->execute([$id, $menu, $r, $w]);
}

try {
    switch ($method) {

        case 'GET':
            $keys = $conn->query("
                SELECT id, name, key_prefix, expires_at, created_by, created_at, last_used_at, last_used_ip,
                       CASE WHEN is_active = 0 THEN 'disabled'
                            WHEN expires_at IS NOT NULL AND expires_at <= NOW() THEN 'expired'
                            ELSE 'active' END AS status,
                       is_active
                FROM api_keys
                ORDER BY id DESC
            ")->fetchAll(PDO::FETCH_ASSOC);

            $perms = [];
            foreach ($conn->query("SELECT api_key_id, menu_key, can_read, can_write FROM api_key_permissions") as $p) {
                $perms[$p['api_key_id']][$p['menu_key']] =
                    ($p['can_read'] && $p['can_write']) ? 'readwrite' : ($p['can_write'] ? 'write' : 'read');
            }
            foreach ($keys as &$k) $k['permissions'] = (object)($perms[$k['id']] ?? []);
            unset($k);

            send_json(['success' => true, 'data' => $keys]);

        case 'POST':
            $name    = read_name($data);
            $expires = read_expiry($data);
            $perms   = read_permissions($data);
            $token   = APIKEY_TOKEN_PREFIX . bin2hex(random_bytes(24));

            $conn->beginTransaction();
            $conn->prepare("
                INSERT INTO api_keys (name, key_prefix, key_hash, expires_at, created_by, created_at)
                VALUES (?, ?, ?, ?, ?, NOW())
            ")->execute([$name, substr($token, 0, 12), hash('sha256', $token), $expires, $actor]);
            $id = (int)$conn->lastInsertId();
            save_permissions($conn, $id, $perms);
            $conn->commit();

            // key ตัวจริงส่งกลับครั้งนี้ครั้งเดียว
            send_json(['success' => true, 'id' => $id, 'api_key' => $token], 201);

        case 'PUT':
            $id   = (int)($data['id'] ?? 0);
            $stmt = $conn->prepare("SELECT expires_at FROM api_keys WHERE id = ?");
            $stmt->execute([$id]);
            $row = $stmt->fetch(PDO::FETCH_ASSOC);
            if (!$row) send_error('ไม่พบ API key', 404);

            // เปิด/ปิดใช้งาน
            if (array_key_exists('is_active', $data)) {
                $conn->prepare("UPDATE api_keys SET is_active = ?, updated_by = ?, updated_at = NOW() WHERE id = ?")
                     ->execute([$data['is_active'] ? 1 : 0, $actor, $id]);
                send_json(['success' => true]);
            }

            // แก้ชื่อ / วันหมดอายุ / สิทธิ์
            $name    = read_name($data);
            $expires = read_expiry($data, $row['expires_at']);
            $perms   = read_permissions($data);

            $conn->beginTransaction();
            $conn->prepare("UPDATE api_keys SET name = ?, expires_at = ?, updated_by = ?, updated_at = NOW() WHERE id = ?")
                 ->execute([$name, $expires, $actor, $id]);
            save_permissions($conn, $id, $perms);
            $conn->commit();
            send_json(['success' => true]);

        case 'DELETE':
            $stmt = $conn->prepare("DELETE FROM api_keys WHERE id = ?");
            $stmt->execute([(int)($data['id'] ?? 0)]);
            if (!$stmt->rowCount()) send_error('ไม่พบ API key', 404);
            send_json(['success' => true]);

        default:
            send_error('Method not allowed', 405);
    }
} catch (PDOException $e) {
    if ($conn->inTransaction()) $conn->rollBack();
    error_log('[api_keys] ' . $e->getMessage());
    if ($e->getCode() === '42S02') {
        send_error('ยังไม่ได้สร้างตาราง API key กรุณา Import ไฟล์ database/migrations/2026_12_29_api_keys.sql', 503);
    }
    send_error('Database error', 500);
}
