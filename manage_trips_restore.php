<?php
require_once 'includes/auth_guard.php';
guardPage('trips_restore', ['admin']);

$page_title = 'คืนค่าข้อมูล Trip ที่ถูกซ่อน';
$active_menu = 'manage_trips_restore.php';

include 'includes/header.php';
include 'includes/sidebar.php';
include 'includes/topbar.php';
?>

<div class="container-fluid">

    <div class="d-sm-flex align-items-center justify-content-between mb-4">
        <h1 class="h3 mb-0 text-gray-800"><?php echo $page_title; ?></h1>

        <button id="restore-all-btn" class="btn btn-success">
            <i class="fas fa-undo fa-sm"></i> กู้คืนทั้งหมด
        </button>
    </div>

    <div id="status-message-container"></div>

    <!-- SUMMARY -->
    <div class="row mb-3">
        <div class="col-xl-4 col-md-6 mb-4">
            <div class="card border-left-warning shadow h-100 py-2">
                <div class="card-body">
                    <div class="text-xs font-weight-bold text-warning text-uppercase mb-1">
                        จำนวน Trip ที่ถูกซ่อน</div>
                    <div id="restore-summary-count" class="h5 mb-0 font-weight-bold text-gray-800">0</div>
                </div>
            </div>
        </div>
    </div>

    <!-- TABLE -->
    <div class="card shadow mb-4">
        <div class="card-header py-3">
            <h6 class="m-0 font-weight-bold text-primary">รายการ Trip ที่ถูกซ่อน</h6>
        </div>

        <div class="card-body">
            <div class="table-responsive">
                <table class="table table-bordered table-hover" id="restoreTable" width="100%" cellspacing="0">
                    <thead class="bg-light">
                        <tr>
                            <th>Trip Code</th>
                            <th>ทะเบียนรถ</th>
                            <th>บริษัท</th>
                            <th>สินค้า</th>
                            <th>สถานะปัจจุบัน</th>
                            <th>วันที่ถูกซ่อน</th>
                            <th class="text-center">กู้คืน</th>
                        </tr>
                    </thead>
                    <tbody></tbody>
                </table>
            </div>
        </div>
    </div>

</div>

<?php include 'includes/footer_scripts.php'; ?>

