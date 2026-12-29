<?php
require_once 'includes/auth_guard.php';
guardPage('trucks', ['admin', 'manager']);

$page_title   = 'จัดการข้อมูลรถบรรทุก';
$active_menu  = 'manage_trucks.php';

include 'includes/header.php';
include 'includes/sidebar.php';
include 'includes/topbar.php';
?>

<div class="container-fluid">

    <div class="d-sm-flex align-items-center justify-content-between mb-4">
        <h1 class="h3 mb-0 text-gray-800"><?php echo $page_title; ?></h1>
        <button id="add-truck-modal-btn" class="d-none d-sm-inline-block btn btn-sm btn-success shadow-sm">
            <i class="fas fa-plus fa-sm text-white-50"></i> เพิ่มรถบรรทุกใหม่
        </button>
    </div>

    <div id="status-message-container"></div>

    <p class="text-muted">
        <i class="fas fa-info-circle fa-fw"></i>
        คุณสามารถ <strong class="text-primary">ดับเบิลคลิก</strong> ที่แถวเพื่อแก้ไขข้อมูล ลูกค้า: ปรับแก้ได้เฉพาะข้อมูลที่มาจาก Master Data / ประเภทรถ ได้
    </p>

    <!-- ตารางข้อมูลรถบรรทุก -->
    <div class="card shadow mb-4">

        <div class="card-header py-3 d-flex flex-row align-items-center justify-content-between">
            <h6 class="m-0 font-weight-bold text-primary">ตารางข้อมูลรถบรรทุก</h6>
            <button id="print-truck-btn" class="btn btn-primary" data-type="trucks">
                <i class="fas fa-print"></i> พิมพ์ตาราง
            </button>
        </div>

        <div class="card-body">
            <div class="table-responsive">
                <table class="table table-bordered table-hover" id="dataTable" width="100%" cellspacing="0">
                    <thead class="bg-light text-dark">
                        <tr>
                            <th>ทะเบียนรถ</th>
                            <th>ลูกค้า</th>
                            <th>ประเภทรถ</th>
                            <th class="text-center no-wrap-col-small">แก้ไข/ลบ</th>
                        </tr>
                    </thead>
                    <tbody id="truck-list"></tbody>
                </table>
            </div>
        </div>

    </div>

</div>

<!-- Modal: เพิ่ม/แก้ไขรถบรรทุก -->
<div class="modal fade" id="truckModal" tabindex="-1" role="dialog" aria-labelledby="truckModalLabel" aria-hidden="true">
    <div class="modal-dialog" role="document">
        <div class="modal-content">

            <div class="modal-header">
                <h5 class="modal-title" id="truckModalLabel">เพิ่ม/แก้ไข ข้อมูลรถบรรทุก</h5>
                <button class="close" type="button" data-dismiss="modal" aria-label="Close">
                    <span aria-hidden="true">x</span>
                </button>
            </div>

            <div class="modal-body">
                <form id="truck-form" class="data-form">
                    <input type="hidden" id="truck-id">

                    <div class="form-group">
                        <label for="truck-plate">ทะเบียนรถ: <span class="text-danger">*</span></label>
                        <input type="text" id="truck-plate" list="truck-plates" class="form-control" required>
                        <datalist id="truck-plates"></datalist>
                    </div>

                    <div class="form-group">
                        <label for="truck-company-name">ลูกค้า:</label>
                        <input type="text" id="truck-company-name" list="company-names" class="form-control" placeholder="-- ไม่บังคับ --">
                        <datalist id="company-names"></datalist>
                    </div>

                    <div class="form-group">
                        <label for="truck-type">ประเภทรถ:</label>
                        <input type="text" id="truck-type" list="truck-types" class="form-control" placeholder="-- ไม่บังคับ --">
                        <datalist id="truck-types"></datalist>
                    </div>
                </form>
            </div>

            <div class="modal-footer">
                <button class="btn btn-secondary" type="button" data-dismiss="modal">ยกเลิก</button>
                <button id="submit-truck-btn" type="submit" form="truck-form" class="btn btn-primary">บันทึกข้อมูล</button>
            </div>

        </div>
    </div>
</div>

<!-- Modal: ยืนยันการดำเนินการ -->
<div class="modal fade" id="confirmationModal" tabindex="-1" role="dialog" aria-labelledby="confirmationModalLabel" aria-hidden="true">
    <div class="modal-dialog" role="document">
        <div class="modal-content">

            <div class="modal-header">
                <h5 class="modal-title" id="confirmationModalLabel">ยืนยันการดำเนินการ</h5>
                <button class="close" type="button" data-dismiss="modal" aria-label="Close">
                    <span aria-hidden="true">×</span>
                </button>
            </div>

            <div class="modal-body" id="confirmationModalMessage">
                คุณแน่ใจหรือไม่ที่จะดำเนินการต่อ?
            </div>

            <div class="modal-footer">
                <button class="btn btn-secondary" type="button" data-dismiss="modal">ยกเลิก</button>
                <button class="btn btn-danger" id="confirmModalButton">ยืนยัน</button>
            </div>

        </div>
    </div>
</div>

<?php include 'includes/footer_scripts.php'; ?>
