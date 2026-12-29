<?php
require_once __DIR__ . '/auth_guard.php';
require_once __DIR__ . "/../services/api/lib.php";
$conn = require_db();

/* =====================================
   Prevent undefined variable warnings
===================================== */
if (!isset($active_menu)) $active_menu = "";

/* =====================================
   Helper – Render menu item
===================================== */
function menu_item($page_key, $active_menu, $href, $icon, $label) {
    if (!canSeeMenu($page_key)) return "";

    $isActive = (
        $active_menu === $href ||
        $active_menu === $href.'.php'
    ) ? "active" : "";

    return <<<HTML
<li class="nav-item $isActive">
    <a class="nav-link" href="$href">
        <i class="fas fa-fw $icon"></i>
        <span>$label</span>
    </a>
</li>
HTML;
}

/* =====================================
   Visibility checks for auto-hide headings
===================================== */
$has_main_ops = (
    canSeeMenu('dashboard') ||
    canSeeMenu('weigh_station') ||
    canSeeMenu('pending_trucks')
);

$has_reports = (
    canSeeMenu('daily_report') ||
    canSeeMenu('all_reports')
);

$has_master_data = (
    canSeeMenu('companies') ||
    canSeeMenu('products') ||
    canSeeMenu('trucks')
);

$has_settings = (
    canSeeMenu('ticket_settings') ||
    canSeeMenu('ticket_assets')
);

$is_admin = (!empty($_SESSION['role']) && $_SESSION['role'] === 'admin');

$secret_unlocked = (
    $is_admin &&
    isset($_SESSION['unlock_special_menu']) &&
    $_SESSION['unlock_special_menu'] === true
);

$has_special_admin = $is_admin; // ทั้งสองเมนูเป็น admin-only
?>

<style>
/* ============================
   UI / UX Styling
=============================== */
#accordionSidebar { padding-top: 20px; }

#accordionSidebar .nav-link {
    color: #fff !important;
    padding: 12px 18px !important;
    border-radius: 8px;
    margin: 4px 8px;
    display: flex;
    align-items: center;
    gap: 12px;
    transition: 0.25s ease;
    font-size: 0.95rem;
}

#accordionSidebar .nav-link i {
    width: 20px;
    font-size: 1.06rem;
    transition: 0.25s ease;
}

#accordionSidebar .nav-link:hover {
    background-color: rgba(255,255,255,0.18) !important;
    transform: translateX(2px);
}

#accordionSidebar .nav-link:hover i {
    transform: translateX(3px);
}

#accordionSidebar .nav-item.active .nav-link {
    background: linear-gradient(90deg, rgba(255,255,255,0.35), rgba(255,255,255,0.12));
    border-left: 4px solid #fff;
    font-weight: 600;
}

/* headings */
.sidebar-heading {
    font-size: 0.68rem;
    text-transform: uppercase;
    color: rgba(255,255,255,0.60);
    margin: 16px 0 6px;
    padding-left: 1.25rem;
    letter-spacing: .6px;
}

/* special admin visual */
.admin-section .nav-link {
    opacity: 0.75;
}
.admin-section .nav-link:hover {
    opacity: 1;
}

/* collapse inner */
.collapse-inner .collapse-item {
    padding: 10px 18px;
    border-radius: 6px;
}
.collapse-inner .collapse-item:hover {
    background: rgba(0,0,0,0.05);
}

/* logo */
.sidebar-brand img {
    width: 48px;
    filter: drop-shadow(0 0 4px rgba(255,255,255,0.35));
}
</style>

<ul class="navbar-nav bg-gradient-primary sidebar sidebar-dark accordion" id="accordionSidebar">

<!-- Brand -->
<a class="sidebar-brand d-flex align-items-center justify-content-center" href="dashboard">
    <div class="sidebar-brand-icon">
        <img src="img/logo.png">
    </div>
    <div class="sidebar-brand-text mx-2">ระบบชั่งน้ำหนัก</div>
</a>

<hr class="sidebar-divider my-0">

<!-- ============ 1) งานชั่งน้ำหนัก ============= -->
<?php if ($has_main_ops): ?>
<div class="sidebar-heading">ระบบงานชั่งน้ำหนัก</div>
<?= menu_item("dashboard",      $active_menu, "dashboard",       "fa-tachometer-alt", "Dashboard") ?>
<?= menu_item("weigh_station",  $active_menu, "weigh_station",   "fa-balance-scale", "หน้าชั่งน้ำหนัก") ?>
<?= menu_item("pending_trucks", $active_menu, "pending_trucks",  "fa-clock", "รายการค้างชั่ง") ?>
<?php endif; ?>

<!-- ============ 2) รายงาน ============= -->
<?php if ($has_reports): ?>
<div class="sidebar-heading">รายงาน</div>
<?= menu_item("daily_report", $active_menu, "daily_report", "fa-calendar-day", "รายงานประจำวัน") ?>
<?= menu_item("all_reports",  $active_menu, "all_reports",  "fa-chart-bar", "รายงานทั้งหมด") ?>
<?php endif; ?>

<!-- ============ 3) Master Data ============= -->
<?php if ($has_master_data): ?>
<div class="sidebar-heading">ข้อมูลหลัก (Master Data)</div>
<?= menu_item("companies", $active_menu, "manage_companies", "fa-building", "ข้อมูลลูกค้า") ?>
<?= menu_item("products",  $active_menu, "manage_products",  "fa-box",      "ข้อมูลสินค้า") ?>
<?= menu_item("trucks",    $active_menu, "manage_trucks",    "fa-truck",     "ข้อมูลรถบรรทุก") ?>
<?php endif; ?>


<!-- ============ 4) ตั้งค่าใบชั่ง ============= -->
<?php if ($has_settings): ?>
    <?php 
        $ticket_active = in_array($active_menu, [
            "manage_ticket_settings", "manage_ticket_settings.php",
            "manage_assets", "manage_assets.php"
        ]);
    ?>
<div class="sidebar-heading">ตั้งค่าใบชั่ง</div>

<li class="nav-item <?= $ticket_active ? 'active' : '' ?>">
    <a class="nav-link collapsed" href="#" data-toggle="collapse" data-target="#collapseTicket">
        <i class="fas fa-fw fa-print"></i>
        <span>การตั้งค่าใบชั่ง</span>
    </a>
    <div id="collapseTicket" class="collapse <?= $ticket_active ? 'show':'' ?>">
        <div class="bg-white py-2 collapse-inner rounded">
            <?= canSeeMenu('ticket_settings') ? 
                '<a class="collapse-item '.(($active_menu==="manage_ticket_settings"||$active_menu==="manage_ticket_settings.php")?'active':'').'" href="manage_ticket_settings">ตั้งค่าทั่วไป</a>' 
                : '' 
            ?>
            <?= canSeeMenu('ticket_assets') ? 
                '<a class="collapse-item '.(($active_menu==="manage_assets"||$active_menu==="manage_assets.php")?'active':'').'" href="manage_assets">โลโก้และลายเซ็น</a>' 
                : '' 
            ?>
        </div>
    </div>
</li>
<?php endif; ?>


<!-- ============ 5) การจัดการระบบ ============= -->
<?php 
$show_system_section = (
    canSeeMenu('manage_users') ||    // manager / admin (ถ้ามีสิทธิ์)
    $is_admin                     // admin มีสิทธิ์ register
);
?>

<?php if ($show_system_section): ?>
<div class="sidebar-heading">การจัดการระบบ</div>

<?= menu_item("manage_users", $active_menu, "manage_users", "fa-user-shield", "จัดการผู้ใช้") ?>

<?php if ($is_admin): ?>
<li class="nav-item <?= ($active_menu==="register"||$active_menu==="register.php")?'active':'' ?>">
    <a class="nav-link" href="register">
        <i class="fas fa-fw fa-user-plus"></i>
        <span>ลงทะเบียนผู้ใช้ใหม่</span>
    </a>
</li>
<?= menu_item("api_keys", $active_menu, "manage_api_keys", "fa-key", "จัดการ API Key") ?>
<?php endif; ?>

<?php endif; ?>

<!-- ============ 6) เมนูลับ (Admin) ============= -->
<?php if ($secret_unlocked): ?>
<div class="sidebar-heading">ข้อมูลพิเศษ (Admin)</div>
<?= menu_item("trips",         $active_menu, "manage_trips",         "fa-times-circle", "ยกเลิกข้อมูลการชั่ง") ?>
<?= menu_item("trips_restore", $active_menu, "manage_trips_restore", "fa-undo",         "คืนค่าข้อมูลที่ยกเลิก") ?>
<?php endif; ?>


<hr class="sidebar-divider d-none d-md-block">

</ul>
