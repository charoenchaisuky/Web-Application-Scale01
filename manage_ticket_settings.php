<?php
require_once 'includes/auth_guard.php';
guardPage('ticket_settings', ['admin','manager']);

$page_title = 'ตั้งค่าใบชั่งน้ำหนัก - ทั่วไป';
$active_menu = 'manage_ticket_settings';

include 'includes/header.php';
include 'includes/sidebar.php';
include 'includes/topbar.php';
?>

<div class="container-fluid">
    <h1 class="h3 mb-4 text-gray-800">
        <i class="fas fa-sliders-h fa-fw"></i> ตั้งค่าทั่วไปของใบชั่งน้ำหนัก
    </h1>

    <div class="card shadow">
        <div class="card-body">
            <form id="ticket-settings-form">
                <div class="form-group">
                    <label>ชื่อบริษัท</label>
                    <input type="text" id="company_name" name="company_name" class="form-control">
                </div>

                <div class="form-group">
                    <label>ที่อยู่</label>
                    <textarea id="address" name="address" class="form-control" rows="2"></textarea>
                </div>

                <div class="form-group">
                    <label>เบอร์โทรศัพท์</label>
                    <input type="text" id="phone" name="phone" class="form-control">
                </div>

                <hr>
                <div class="form-row">
                    <div class="form-group col-md-6">
                        <label>ข้อความลายเซ็นด้านซ้าย</label>
                        <input type="text" id="signature_label_left" name="signature_label_left" class="form-control">
                    </div>
                    <div class="form-group col-md-6">
                        <label>ข้อความลายเซ็นด้านขวา</label>
                        <input type="text" id="signature_label_right" name="signature_label_right" class="form-control">
                    </div>
                </div>

                <div class="form-row">
                     <div class="form-group col-md-4">
                            <label>ใช้ลายเซ็นจาก System Assets (fallback)</label>
                            <select id="use_assets_signature" name="use_assets_signature" class="form-control">
                                <option value="yes">ใช้เมื่อ Trip ไม่มีลายเซ็น</option>
                                <option value="no">ไม่ใช้</option>
                            </select>
                        </div>
                    <div class="form-group col-md-4">
                        <label>การพิมพ์วันเวลา</label>
                        <select id="print_datetime_option" name="print_datetime_option" class="form-control">
                            <option value="always">พิมพ์เสมอ</option>
                            <option value="optional">ให้ผู้ใช้เลือก</option>
                            <option value="never">ไม่พิมพ์</option>
                        </select>
                    </div>
                    <div class="form-group col-md-4">
                        <label>รูปแบบวันที่</label>
                        <select id="date_format" name="date_format" class="form-control">
                            <option value="thai_long">ไทยแบบยาว (1 มกราคม 2568)</option>
                            <option value="thai_short">ไทยแบบสั้น (01/01/68)</option>
                            <option value="iso">ISO (2025-01-01)</option>
                        </select>
                    </div>
                </div>

                <div class="text-right">
                    <button type="submit" class="btn btn-primary">
                        <i class="fas fa-save fa-fw"></i> บันทึกการตั้งค่า
                    </button>
                </div>
            </form>
        </div>
    </div>
</div>

<?php include 'includes/footer_scripts.php'; ?>
