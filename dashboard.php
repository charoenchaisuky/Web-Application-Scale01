<?php
require_once 'includes/auth_guard.php';
guardPage('dashboard', ['admin','manager','operator']);

$page_title = 'Dashboard';
$active_menu = 'dashboard.php';

include 'includes/header.php';
include 'includes/sidebar.php';
include 'includes/topbar.php';
?>

<div class="container-fluid">

    <div class="d-sm-flex align-items-center justify-content-between mb-4">
        <h1 class="h3 mb-0 text-gray-800">Dashboard</h1>
    </div>

    <!-- =========================== -->
    <!--      FILTER DATE RANGE       -->
    <!-- =========================== -->
    <div class="card shadow mb-4">
        <div class="card-body">

            <h5 class="mb-4 font-weight-bold text-primary"><i class="fas fa-filter fa-fw"></i> เลือกช่วงวันที่รายงาน</h5>

            <div class="row mb-3">
                <div class="col-12">
                    <ul class="nav nav-pills app-tabs" id="dashFilterTabs">
                        <li class="nav-item">
                            <a class="nav-link active" data-mode="preset" href="#" id="dash-tab-preset">
                                <i class="fas fa-bolt mr-2"></i> ช่วงเวลาด่วน (Preset)
                            </a>
                        </li>
                        <li class="nav-item">
                            <a class="nav-link" data-mode="custom" href="#" id="dash-tab-custom">
                                <i class="fas fa-calendar-alt mr-2"></i> กำหนดเอง (ป้อนวันที่)
                            </a>
                        </li>
                    </ul>
                </div>
            </div>

            <!-- Preset Mode -->
            <div id="dash-preset-container">
                <div class="form-group mb-2">
                    <label class="mr-2 font-weight-bold">เลือกช่วงเวลา:</label>
                    <select class="form-control d-inline-block w-auto" id="dash-range-selector">
                        <option value="today" selected>วันนี้</option>
                        <option value="this_week">สัปดาห์นี้</option>
                        <option value="this_month">เดือนนี้</option>
                        <option value="this_year">ปีนี้</option>
                        <option disabled></option>
                        <option value="q1_current_year">ไตรมาส 1 (ม.ค. - มี.ค.)</option>
                        <option value="q2_current_year">ไตรมาส 2 (เม.ย. - มิ.ย.)</option>
                        <option value="q3_current_year">ไตรมาส 3 (ก.ค. - ก.ย.)</option>
                        <option value="q4_current_year">ไตรมาส 4 (ต.ค. - ธ.ค.)</option>
                    </select>
                    <button type="button" id="dash_btn_search" class="btn btn-primary ml-2">
                        <i class="fas fa-search"></i> ค้นหา
                    </button>
                </div>
            </div>

            <!-- Custom Mode -->
            <div id="dash-custom-container" style="display:none;">
                <div class="form-inline">
                    <label class="mr-2 font-weight-bold">จาก:</label>
                    <input type="date" class="form-control mr-sm-2 mb-2" id="dash_start_date">
                    <label class="mr-2 font-weight-bold">ถึง:</label>
                    <input type="date" class="form-control mr-sm-2 mb-2" id="dash_end_date">
                    <button type="button" id="dash-custom-search-btn" class="btn btn-success mb-2 mr-sm-2">
                        <i class="fas fa-search"></i> ค้นหาตามวันที่
                    </button>
                </div>
            </div>

            <button type="button" id="dash-reset-btn" class="btn btn-secondary mt-2">
                <i class="fas fa-sync-alt"></i> ล้างค่าที่เลือก
            </button>

        </div>
    </div>

    <!-- =========================== -->
    <!--      SUMMARY CARDS          -->
    <!-- =========================== -->
    <div class="row">

        <div class="col-xl-4 col-md-6 mb-4">
            <div class="card border-left-warning shadow h-100 py-2">
                <div class="card-body">
                    <div class="row no-gutters align-items-center">
                        <div class="col mr-2">
                            <div class="text-xs font-weight-bold text-warning text-uppercase mb-1">
                                รถค้างชั่ง (ในช่วงที่ค้นหา)</div>
                            <div id="summary-pending" class="h5 mb-0 font-weight-bold text-gray-800">...</div>
                        </div>
                        <div class="col-auto">
                            <i class="fas fa-clock fa-2x text-gray-300"></i>
                        </div>
                    </div>
                </div>
            </div>
        </div>

        <div class="col-xl-4 col-md-6 mb-4">
            <div class="card border-left-primary shadow h-100 py-2">
                <div class="card-body">
                    <div class="row no-gutters align-items-center">
                        <div class="col mr-2">
                            <div class="text-xs font-weight-bold text-primary text-uppercase mb-1">
                                จำนวนเที่ยวรถสำเร็จ (ในช่วงที่ค้นหา)</div>
                            <div id="summary-today-trips" class="h5 mb-0 font-weight-bold text-gray-800">...</div>
                        </div>
                        <div class="col-auto">
                            <i class="fas fa-truck fa-2x text-gray-300"></i>
                        </div>
                    </div>
                </div>
            </div>
        </div>

        <div class="col-xl-4 col-md-6 mb-4">
            <div class="card border-left-success shadow h-100 py-2">
                <div class="card-body">
                    <div class="row no-gutters align-items-center">
                        <div class="col mr-2">
                            <div class="text-xs font-weight-bold text-success text-uppercase mb-1">
                                น้ำหนักสุทธิรวม (ในช่วงที่ค้นหา)</div>
                            <div id="summary-today-net" class="h5 mb-0 font-weight-bold text-gray-800">...</div>
                        </div>
                        <div class="col-auto">
                            <i class="fas fa-weight-hanging fa-2x text-gray-300"></i>
                        </div>
                    </div>
                </div>
            </div>
        </div>

    </div>

    <!-- =========================== -->
    <!--    KPI ความตรงต่อเวลา       -->
    <!-- =========================== -->
    <div class="d-sm-flex align-items-center justify-content-between mb-2 mt-2">
        <h5 class="mb-0 text-gray-700"><i class="fas fa-tachometer-alt fa-fw mr-1"></i> KPI ความตรงต่อเวลาในการส่งมอบ <small class="text-muted">(ชั่งเข้า–ออก ≤ 1 ชม. 30 นาที)</small></h5>
        <!-- Export Excel ทั้ง 3 KPI (1 ไฟล์ 3 Sheet) ตามช่วงวันที่ที่ค้นหาอยู่ -->
        <button type="button" id="kpi-export-all-btn" class="btn btn-sm btn-success shadow-sm mt-2 mt-sm-0">
            <i class="fas fa-file-excel fa-fw"></i> Export Excel ทั้ง 3 KPI
        </button>
    </div>

    <div class="row mb-3">

        <!-- KPI: รวม (สินค้าสำเร็จรูป + ผลพลอยได้) -->
        <div class="col-xl-12 col-md-12 mb-3">
            <div class="card shadow h-100 kpi-card" id="kpi-card-combined" data-note="combined" style="cursor:pointer; border-left: 4px solid #6f42c1;">
                <div class="card-body">
                    <div class="row no-gutters align-items-center">
                        <div class="col mr-2">
                            <div class="text-xs font-weight-bold text-uppercase mb-1" style="color:#6f42c1;">
                                <i class="fas fa-layer-group fa-fw"></i> สินค้าสำเร็จรูป &amp; ผลพลอยได้ — ตรงเวลา (รวม)
                            </div>
                            <div class="row no-gutters align-items-center">
                                <div class="col-auto">
                                    <div id="kpi-pct-combined" class="h3 mb-0 mr-3 font-weight-bold text-gray-800">...</div>
                                </div>
                                <div class="col">
                                    <div class="progress progress-sm mr-2" style="height:14px;">
                                        <div id="kpi-bar-combined" class="progress-bar" role="progressbar" style="width:0%; background-color:#6f42c1;"></div>
                                    </div>
                                </div>
                            </div>
                            <div id="kpi-sub-combined" class="mt-1 text-xs text-muted">โหลด...</div>
                        </div>
                        <div class="col-auto">
                            <i class="fas fa-check-double fa-2x text-gray-300"></i>
                        </div>
                    </div>
                    <div class="text-right mt-2">
                        <small class="text-muted"><i class="fas fa-mouse-pointer fa-fw"></i> คลิกเพื่อดูรายละเอียด</small>
                    </div>
                </div>
            </div>
        </div>

    </div>

    <div class="row mb-4">

        <!-- KPI: สินค้าสำเร็จรูป -->
        <div class="col-xl-6 col-md-6 mb-4">
            <div class="card shadow h-100 kpi-card" id="kpi-card-finished" data-note="ขึ้นสินค้าสำเร็จรูป" style="cursor:pointer; border-left: 4px solid #1cc88a;">
                <div class="card-body">
                    <div class="row no-gutters align-items-center">
                        <div class="col mr-2">
                            <div class="text-xs font-weight-bold text-success text-uppercase mb-1">
                                <i class="fas fa-box fa-fw"></i> สินค้าสำเร็จรูป — ตรงเวลา
                            </div>
                            <div class="row no-gutters align-items-center">
                                <div class="col-auto">
                                    <div id="kpi-pct-finished" class="h3 mb-0 mr-3 font-weight-bold text-gray-800">...</div>
                                </div>
                                <div class="col">
                                    <div class="progress progress-sm mr-2" style="height:14px;">
                                        <div id="kpi-bar-finished" class="progress-bar bg-success" role="progressbar" style="width:0%"></div>
                                    </div>
                                </div>
                            </div>
                            <div id="kpi-sub-finished" class="mt-1 text-xs text-muted">โหลด...</div>
                        </div>
                        <div class="col-auto">
                            <i class="fas fa-check-circle fa-2x text-gray-300"></i>
                        </div>
                    </div>
                    <div class="text-right mt-2">
                        <small class="text-muted"><i class="fas fa-mouse-pointer fa-fw"></i> คลิกเพื่อดูรายละเอียด</small>
                    </div>
                </div>
            </div>
        </div>

        <!-- KPI: ผลพลอยได้ -->
        <div class="col-xl-6 col-md-6 mb-4">
            <div class="card shadow h-100 kpi-card" id="kpi-card-byproduct" data-note="ขึ้นผลพลอยได้" style="cursor:pointer; border-left: 4px solid #36b9cc;">
                <div class="card-body">
                    <div class="row no-gutters align-items-center">
                        <div class="col mr-2">
                            <div class="text-xs font-weight-bold text-info text-uppercase mb-1">
                                <i class="fas fa-recycle fa-fw"></i> ผลพลอยได้ — ตรงเวลา
                            </div>
                            <div class="row no-gutters align-items-center">
                                <div class="col-auto">
                                    <div id="kpi-pct-byproduct" class="h3 mb-0 mr-3 font-weight-bold text-gray-800">...</div>
                                </div>
                                <div class="col">
                                    <div class="progress progress-sm mr-2" style="height:14px;">
                                        <div id="kpi-bar-byproduct" class="progress-bar bg-info" role="progressbar" style="width:0%"></div>
                                    </div>
                                </div>
                            </div>
                            <div id="kpi-sub-byproduct" class="mt-1 text-xs text-muted">โหลด...</div>
                        </div>
                        <div class="col-auto">
                            <i class="fas fa-check-circle fa-2x text-gray-300"></i>
                        </div>
                    </div>
                    <div class="text-right mt-2">
                        <small class="text-muted"><i class="fas fa-mouse-pointer fa-fw"></i> คลิกเพื่อดูรายละเอียด</small>
                    </div>
                </div>
            </div>
        </div>

    </div>

    <!-- =========================== -->
    <!--         CHART AREA          -->
    <!-- =========================== -->
    <div class="row">
        <div class="col-xl-12">
            <div class="card shadow mb-4">
                <div class="card-header py-3 d-flex flex-row align-items-center justify-content-between">
                    <h6 id="chart-title" class="m-0 font-weight-bold text-primary">
                        สรุปน้ำหนักสุทธิ 7 วันย้อนหลัง
                    </h6>
                </div>
                <div class="card-body">
                    <div class="chart-area">
                        <canvas id="myAreaChart"></canvas>
                    </div>
                </div>
            </div>
        </div>
    </div>

</div>

<!-- ======================================================= -->
<!--   Modal: รายละเอียด KPI (Drill-down)                    -->
<!-- ======================================================= -->
<div class="modal fade" id="kpiDetailModal" tabindex="-1" role="dialog" aria-labelledby="kpiDetailModalLabel">
    <div class="modal-dialog modal-xl modal-dialog-scrollable" role="document">
        <div class="modal-content">

            <div class="modal-header" id="kpi-modal-header" style="background:#1cc88a;">
                <h5 class="modal-title text-white" id="kpiDetailModalLabel">
                    <i class="fas fa-list-alt fa-fw"></i> รายละเอียด KPI
                </h5>
                <button type="button" class="close text-white" data-dismiss="modal" aria-label="Close">
                    <span aria-hidden="true">&times;</span>
                </button>
            </div>

            <div class="modal-body">

                <!-- Summary bar ในหัว modal -->
                <div class="alert alert-light border mb-3 py-2" id="kpi-modal-summary">
                    <span id="kpi-modal-summary-text" class="font-weight-bold"></span>
                </div>

                <!-- ตาราง -->
                <div class="table-responsive">
                    <table id="kpi-detail-table" class="table table-bordered table-hover table-sm" style="width:100%">
                        <thead class="thead-light">
                            <tr>
                                <th>#</th>
                                <th>ทะเบียนรถ</th>
                                <th>เลขที่การชั่ง</th>
                                <th>ลูกค้า</th>
                                <th>สินค้า</th>
                                <th>หมายเหตุ</th>
                                <th class="text-right">น้ำหนักสุทธิ (กก.)</th>
                                <th>วัน-เวลาชั่งเข้า</th>
                                <th>วัน-เวลาชั่งออก</th>
                                <th class="text-right">ระยะเวลา (นาที)</th>
                                <th class="text-center">สถานะ</th>
                            </tr>
                        </thead>
                        <tbody id="kpi-detail-tbody"></tbody>
                    </table>
                </div>

            </div><!-- end modal-body -->

            <div class="modal-footer">
                <!-- Export Excel เฉพาะ KPI ที่เปิดอยู่ -->
                <button type="button" id="kpi-export-btn" class="btn btn-success">
                    <i class="fas fa-file-excel fa-fw"></i> Export Excel
                </button>
                <button type="button" class="btn btn-secondary" data-dismiss="modal">ปิด</button>
            </div>

        </div>
    </div>
</div>

<?php include 'includes/footer_scripts.php'; ?>
