<?php
/**
 * assets.php — โลโก้และลายเซ็นของใบชั่ง (เฉพาะ admin / manager)
 * GET    ?category=ticket[&type=logo]   รายการไฟล์พร้อมขนาด
 * POST   type, category, image_files[]  อัปโหลด
 * PUT    {id, type, category}           ตั้งเป็นไฟล์ที่ใช้งาน
 * DELETE {id}                           ลบไฟล์
 */
require_once __DIR__ . '/api_guard.php';
checkApiRole('manager');

const ASSET_TYPES = ['logo', 'signature', 'background', 'watermark'];
const ASSET_ROOT  = __DIR__ . '/../../';

function human_file_size(int $bytes): string
{
    if ($bytes <= 0) return '0 KB';
    $units  = ['B', 'KB', 'MB', 'GB', 'TB'];
    $factor = (int)floor((strlen((string)$bytes) - 1) / 3);
    return sprintf('%.1f', $bytes / pow(1024, $factor)) . ' ' . $units[$factor];
}

$conn = require_db();

try {
    switch ($_SERVER['REQUEST_METHOD']) {

        case 'GET':
            $sql    = "SELECT id, category, type, file_name, file_path, is_active, updated_at
                       FROM system_assets WHERE category = ?";
            $params = [$_GET['category'] ?? 'ticket'];
            if (!empty($_GET['type'])) {
                $sql     .= " AND type = ?";
                $params[] = $_GET['type'];
            }
            $stmt = $conn->prepare($sql . " ORDER BY updated_at DESC");
            $stmt->execute($params);

            $rows = $stmt->fetchAll();
            foreach ($rows as &$r) {
                $file = ASSET_ROOT . $r['file_path'];
                $r['size_kb'] = file_exists($file) ? human_file_size(filesize($file)) : 'ไม่พบไฟล์';
            }
            unset($r);
            send_json(['success' => true, 'data' => $rows]);

        case 'POST':
            $type     = $_POST['type'] ?? '';
            $category = $_POST['category'] ?? 'ticket';
            if (!in_array($type, ASSET_TYPES, true)) {
                send_json(['success' => false, 'message' => 'Invalid type']);
            }
            if (empty($_FILES['image_files']['name'][0])) {
                send_json(['success' => false, 'message' => 'ไม่มีไฟล์อัปโหลด']);
            }
            if (!is_dir(ASSET_ROOT . "img/$type")) mkdir(ASSET_ROOT . "img/$type", 0775, true);

            $uploaded = [];
            foreach ($_FILES['image_files']['name'] as $i => $name) {
                if ($_FILES['image_files']['error'][$i] !== UPLOAD_ERR_OK) continue;

                $ext = strtolower(pathinfo($name, PATHINFO_EXTENSION));
                if (!in_array($ext, ['jpg', 'jpeg', 'png', 'gif', 'webp'], true)) continue;

                $base    = preg_replace('/[^A-Za-z0-9_\-]/', '_', pathinfo($name, PATHINFO_FILENAME));
                $newName = $base . '_' . date('Ymd_His') . '.' . $ext;
                $path    = "img/$type/$newName";

                if (move_uploaded_file($_FILES['image_files']['tmp_name'][$i], ASSET_ROOT . $path)) {
                    $conn->prepare("INSERT INTO system_assets (category, type, file_name, file_path) VALUES (?,?,?,?)")
                         ->execute([$category, $type, $newName, $path]);
                    $uploaded[] = $path;
                }
            }
            send_json(['success' => (bool)$uploaded, 'files' => $uploaded]);

        case 'PUT':
            $data = get_json_input() ?: [];
            if (empty($data['id']) || empty($data['type'])) {
                send_json(['success' => false, 'message' => 'Missing id or type'], 400);
            }
            $conn->beginTransaction();
            $conn->prepare("UPDATE system_assets SET is_active = 0 WHERE category = ? AND type = ?")
                 ->execute([$data['category'] ?? 'ticket', $data['type']]);
            $conn->prepare("UPDATE system_assets SET is_active = 1 WHERE id = ?")->execute([$data['id']]);
            $conn->commit();
            send_json(['success' => true, 'message' => 'อัปเดตไฟล์ที่ใช้งานแล้ว']);

        case 'DELETE':
            $data = get_json_input() ?: [];
            if (empty($data['id'])) {
                send_json(['success' => false, 'message' => 'Missing ID'], 400);
            }
            $stmt = $conn->prepare("SELECT file_path FROM system_assets WHERE id = ?");
            $stmt->execute([$data['id']]);
            $file = $stmt->fetchColumn();
            if ($file && is_file(ASSET_ROOT . $file)) unlink(ASSET_ROOT . $file);

            $conn->prepare("DELETE FROM system_assets WHERE id = ?")->execute([$data['id']]);
            send_json(['success' => true, 'message' => 'ลบไฟล์สำเร็จ']);

        default:
            send_json(['success' => false, 'message' => 'Method not allowed'], 405);
    }
} catch (PDOException $e) {
    if ($conn->inTransaction()) $conn->rollBack();
    error_log('[assets] ' . $e->getMessage());
    send_json(['success' => false, 'message' => 'Database error'], 500);
}
