<?php
require_once 'includes/auth_guard.php';
guardPage('ticket_assets', ['admin','manager']);

$page_title = 'ตั้งค่าใบชั่งน้ำหนัก - โลโก้และลายเซ็น';
$active_menu = 'manage_assets';

include 'includes/header.php';
include 'includes/sidebar.php';
include 'includes/topbar.php';
?>

<div class="container-fluid">
    <h1 class="h3 mb-4 text-gray-800">
        <i class="fas fa-images fa-fw"></i> จัดการโลโก้และลายเซ็นสำหรับใบชั่งน้ำหนัก
    </h1>

    <div class="card shadow mb-4">
        <div class="card-header py-3">
            <ul class="nav nav-pills card-header-pills app-tabs">
                <li class="nav-item">
                    <a class="nav-link active" id="logo-tab" data-toggle="tab" href="#logo-panel" role="tab">
                        <i class="fas fa-image fa-fw"></i> โลโก้
                    </a>
                </li>
                <li class="nav-item">
                    <a class="nav-link" id="signature-tab" data-toggle="tab" href="#signature-panel" role="tab">
                        <i class="fas fa-signature fa-fw"></i> ลายเซ็น
                    </a>
                </li>
            </ul>
        </div>

        <div class="card-body">
            <div class="tab-content" id="fileTabsContent">

                <!-- ✅ แท็บโลโก้ -->
                <div class="tab-pane fade show active" id="logo-panel" role="tabpanel">
                    <h5 class="text-primary mb-3"><i class="fas fa-image"></i> จัดการโลโก้</h5>

                    <div class="input-group mb-3">
                        <input type="text" id="logo_path" class="form-control" readonly placeholder="ยังไม่ได้เลือกโลโก้">
                        <div class="input-group-append">
                            <button id="upload-logo-btn" class="btn btn-outline-secondary" type="button">
                                <i class="fas fa-upload fa-fw"></i> อัปโหลด
                            </button>
                        </div>
                    </div>

                    <div class="table-responsive">
                        <table class="table table-bordered table-hover" id="logo-table" style="width:100%">
                            <thead class="thead-light">
                                <tr>
                                    <th style="width:5%">#</th>
                                    <th>ชื่อไฟล์</th>
                                    <th style="width:15%">ขนาด</th>
                                    <th style="width:25%">การดำเนินการ</th>
                                </tr>
                            </thead>
                            <tbody></tbody>
                        </table>
                    </div>
                </div>

                <!-- ✅ แท็บลายเซ็น -->
                <div class="tab-pane fade" id="signature-panel" role="tabpanel">
                    <h5 class="text-success mb-3"><i class="fas fa-signature"></i> จัดการลายเซ็น</h5>

                    <div class="input-group mb-3">
                        <input type="text" id="signature_path" class="form-control" readonly placeholder="ยังไม่ได้เลือกลายเซ็น">
                        <div class="input-group-append">
                            <button id="upload-signature-btn" class="btn btn-outline-secondary" type="button">
                                <i class="fas fa-upload fa-fw"></i> อัปโหลด
                            </button>
                        </div>
                    </div>

                    <div class="table-responsive">
                        <table class="table table-bordered table-hover" id="signature-table" style="width:100%">
                            <thead class="thead-light">
                                <tr>
                                    <th style="width:5%">#</th>
                                    <th>ชื่อไฟล์</th>
                                    <th style="width:15%">ขนาด</th>
                                    <th style="width:25%">การดำเนินการ</th>
                                </tr>
                            </thead>
                            <tbody></tbody>
                        </table>
                    </div>
                </div>

            </div> <!-- end tab-content -->
        </div> <!-- end card-body -->
    </div> <!-- end card -->
</div> <!-- end container-fluid -->

<?php include 'includes/footer_scripts.php'; ?>
