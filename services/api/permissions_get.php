<?php
require_once 'api_guard.php';
$conn = require_db();

$user_id = intval($_GET['user_id'] ?? 0);

// ดึง role ของ user ที่จะตั้งค่า
$stmtUser = $conn->prepare("SELECT role FROM users WHERE id=?");
$stmtUser->execute([$user_id]);
$userRole = $stmtUser->fetchColumn() ?: 'operator';

// Manager สามารถตั้งสิทธิ์เฉพาะ operator เท่านั้น
if ($_SESSION['role'] === 'manager' && $userRole !== 'operator') {
    echo json_encode([
        "success" => true,
        "html" => "<div class='text-danger'>Manager สามารถตั้งสิทธิ์ให้เฉพาะ Operator เท่านั้น</div>"
    ]);
    exit();
}


// Role limits (พื้นฐาน)
$role_limits = [
    "admin"    => ["*"],
    "manager"  => [
        "dashboard","weigh_station","pending_trucks",
        "daily_report","all_reports",
        "ticket_settings","ticket_assets",
        "companies","products","trucks",
        "manage_users"
    ],
    "operator" => ["dashboard","weigh_station","pending_trucks","daily_report","all_reports"],
];

// เมนูในระบบ permission
$PAGE_LIST = [
    "dashboard"        => "Dashboard",
    "weigh_station"    => "หน้าชั่งน้ำหนัก",
    "pending_trucks"   => "รายการค้างชั่ง",
    "daily_report"     => "รายงานประจำวัน",
    "all_reports"      => "รายงานทั้งหมด",
    "companies"        => "ข้อมูลลูกค้า",
    "products"         => "ข้อมูลสินค้า",
    "trucks"           => "ข้อมูลรถบรรทุก",
    "ticket_settings"  => "ตั้งค่าทั่วไป (ใบชั่ง)",
    "ticket_assets"    => "โลโก้และลายเซ็น",
    "manage_users"     => "จัดการผู้ใช้",
];

// Admin เห็นทั้งหมด
if ($userRole != 'admin') {
    $PAGE_LIST = array_filter($PAGE_LIST, function($key) use ($role_limits, $userRole) {
        return in_array($key, $role_limits[$userRole]);
    }, ARRAY_FILTER_USE_KEY);
}

// โหลดค่าจาก DB
$stmt = $conn->prepare("SELECT page_key, allow_view FROM user_permissions WHERE user_id=?");
$stmt->execute([$user_id]);
$rows = $stmt->fetchAll(PDO::FETCH_KEY_PAIR);


// ================= GROUP DEFINITIONS =================
$GROUPS = [
    "งานชั่งน้ำหนัก" => [
        "dashboard",
        "weigh_station",
        "pending_trucks"
    ],
    "รายงาน" => [
        "daily_report",
        "all_reports"
    ],
    "ข้อมูลหลัก" => [
        "companies",
        "products",
        "trucks"
    ],
    "การตั้งค่าใบชั่ง" => [
        "ticket_settings",
        "ticket_assets"
    ],
    "การจัดการระบบ" => [
        "manage_users"
    ]
];


// ================= RENDER UI =================
$html = "
<style>
    .perm-group-title {
        font-weight: 700;
        font-size: 15px;
        margin-bottom: 6px;
        color: #222;
        display: flex;
        align-items: center;
        gap: 6px;
    }

    .perm-group-icon {
        font-size: 15px;
        margin-right: 2px;
        opacity: .85;
    }

    .perm-item-row {
        margin: 4px 0 6px 6px;
    }

    .perm-item {
        display: flex;
        align-items: center;
        gap: 8px;
        font-size: 14px;
        cursor: pointer;
    }

    .perm-item input[type=checkbox] {
        width: 16px;
        height: 16px;
        cursor: pointer;
    }

    .perm-label {
        cursor: pointer;
        user-select: none;
    }
</style>

<div class='row' style='font-size:15px; margin-top:10px;'>
";


// icon ของแต่ละกลุ่ม
$GROUP_ICONS = [
    "งานชั่งน้ำหนัก" => "⚖️",
    "รายงาน" => "📊",
    "ข้อมูลหลัก" => "📚",
    "การตั้งค่าใบชั่ง" => "🖨️",
    "การจัดการระบบ" => "🛡️"
];


foreach ($GROUPS as $groupName => $items) {

    $html .= "<div class='col-6' style='margin-bottom:20px;'>";

    // Group Header
    $icon = $GROUP_ICONS[$groupName] ?? "•";

    $html .= "
        <div class='perm-group-title'>
            <span class='perm-group-icon'>$icon</span>
            $groupName
        </div>
    ";

    // Items
    foreach ($items as $key) {

        if (!isset($PAGE_LIST[$key])) continue; // role filter

        $label = $PAGE_LIST[$key];
        $checked = isset($rows[$key]) ? ($rows[$key] == 1 ? "checked" : "") : "checked";

        $html .= "
            <div class='perm-item-row'>
                <label class='perm-item'>
                    <input 
                        class='perm-check' 
                        type='checkbox'
                        data-key='$key'
                        $checked
                    >
                    <span class='perm-label'>$label</span>
                </label>
            </div>
        ";
    }

    $html .= "</div>";
}

$html .= "</div>"; // end row

echo json_encode(["success" => true, "html" => $html]);