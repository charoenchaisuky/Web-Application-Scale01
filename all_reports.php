<?php 
require_once 'includes/auth_guard.php';
guardPage('all_reports', ['admin','manager','operator']);

$page_title = 'รายงานทั้งหมด';
$active_menu = 'all_reports.php';

include 'includes/header.php';
include 'includes/sidebar.php';
include 'includes/topbar.php';
?>

<div class="container-fluid">

    <div class="d-sm-flex align-items-center justify-content-between mb-4">
        <h1 class="h3 mb-0 text-gray-800"><?php echo $page_title; ?> </h1>
    </div>

    <p class="mb-4">ค้นหารายการชั่งทั้งหมดตามช่วงวันที่คุณต้องการ</p>

    <div id="status-message-container"></div>

    <div class="card shadow mb-4">
        <div class="card-body">
            
            <h5 class="mb-4 font-weight-bold text-primary"><i class="fas fa-filter fa-fw"></i> เลือกช่วงวันที่รายงาน</h5>

            <div class="row mb-3">
                <div class="col-12">
                    <ul class="nav nav-pills app-tabs" id="reportFilterTabs">
                        <li class="nav-item">
                            <a class="nav-link active" data-mode="preset" href="#" id="tab-preset">
                                <i class="fas fa-bolt mr-2"></i> ช่วงเวลาด่วน (Preset)
                            </a>
                        </li>
                        <li class="nav-item">
                            <a class="nav-link" data-mode="custom" href="#" id="tab-custom">
                                <i class="fas fa-calendar-alt mr-2"></i> กำหนดเอง (ป้อนวันที่)
                            </a>
                        </li>
                    </ul>
                </div>
            </div>

            <form id="filter-form">
                
                <div id="preset-mode-container" class="filter-mode-box">
                    <div class="form-group mb-2">
                        <label for="date-range-selector" class="mr-2 font-weight-bold">เลือกช่วงเวลา:</label>
                        <select class="form-control d-inline-block w-auto" id="date-range-selector">
                            <option value="today">วันนี้</option>
                            <option value="this_week">สัปดาห์นี้</option>
                            <option value="this_month" selected>เดือนนี้</option>
                            <option value="this_year">ปีนี้</option>
                            <option disabled></option>
                            <option value="q1_current_year">ไตรมาส 1 (ม.ค. - มี.ค.)</option>
                            <option value="q2_current_year">ไตรมาส 2 (เม.ย. - มิ.ย.)</option>
                            <option value="q3_current_year">ไตรมาส 3 (ก.ค. - ก.ย.)</option>
                            <option value="q4_current_year">ไตรมาส 4 (ต.ค. - ธ.ค.)</option>
                        </select>
                        <button type="button" id="preset-search-btn" class="btn btn-primary ml-2"><i class="fas fa-search"></i> ค้นหา</button>
                    </div>
                </div>
                
                <div id="custom-mode-container" class="filter-mode-box" style="display:none;">
                    <div class="form-inline">
                        <label for="start-date" class="mr-2 font-weight-bold">จาก:</label>
                        <input type="date" class="form-control mr-sm-2 mb-2" id="start-date" required> 

                        <label for="end-date" class="mr-2 font-weight-bold">ถึง:</label>
                        <input type="date" class="form-control mr-sm-2 mb-2" id="end-date" required>
                        
                        <button type="submit" class="btn btn-success mb-2 mr-sm-2"><i class="fas fa-search"></i> ค้นหาตามวันที่</button>
                    </div>
                </div>

                <button type="button" id="reset-filter-btn" class="btn btn-secondary mt-2"><i class="fas fa-sync-alt"></i> ล้างค่าที่เลือก </button>

            </form>
        </div>
    </div>
    <div class="row">
        <div class="col-xl-4 col-md-6 mb-4">
            <div class="card border-left-primary shadow h-100 py-2">
                <div class="card-body">
                    <div class="row no-gutters align-items-center">
                        <div class="col mr-2">
                            <div class="text-xs font-weight-bold text-primary text-uppercase mb-1">จำนวนเที่ยวรถ (ในช่วงที่ค้นหา)</div>
                            <div id="all-summary-trips" class="h5 mb-0 font-weight-bold text-gray-800">0</div>
                        </div>
                        <div class="col-auto"><i class="fas fa-truck fa-2x text-gray-300"></i></div>
                    </div>
                </div>
            </div>
        </div>
        <div class="col-xl-4 col-md-6 mb-4">
            <div class="card border-left-success shadow h-100 py-2">
                <div class="card-body">
                    <div class="row no-gutters align-items-center">
                        <div class="col mr-2">
                            <div class="text-xs font-weight-bold text-success text-uppercase mb-1">น้ำหนักสุทธิรวม (ในช่วงที่ค้นหา)</div>
                            <div id="all-summary-net" class="h5 mb-0 font-weight-bold text-gray-800">0.000 กก.</div>
                        </div>
                        <div class="col-auto"><i class="fas fa-weight-hanging fa-2x text-gray-300"></i></div>
                    </div>
                </div>
            </div>
        </div>
    </div>

    <div class="card shadow mb-4">
        <div class="card-header py-3 d-flex flex-row align-items-center justify-content-between">
            <h6 class="m-0 font-weight-bold text-primary"><i class="fas fa-table mr-2"></i>ตารางข้อมูลการชั่ง</h6>
            <div class="d-flex align-items-center">
                <label for="status-filter" class="mr-2 mb-0 font-weight-bold text-secondary">
                    สถานะ:
                </label>
                <select id="status-filter" 
                class="form-control form-control-sm border-primary mr-2" 
                style="width:160px;">
                    <option value="">ทั้งหมด</option>
                    <option value="completed" selected>เสร็จสิ้น</option>
                    <option value="open">รอชั่งออก</option>
                    <option value="cancelled">ยกเลิก</option>
                </select>
                    <button id="print-report-btn" class="btn btn-primary"><i class="fas fa-print fa-sm"></i>พิมพ์รายการที่เลือก</button>
            </div>
        </div>
        <div class="card-body"> 
            <div class="table-responsive" style="overflow-x: auto;">
                <table class="table table-bordered table-hover" 
                    id="dataTable" 
                    width="100%" 
                    cellspacing="0"
                    style="min-width: 1400px;">
                    <thead class="bg-light">
                        <tr>
                            <th class="text-center"><input type="checkbox" id="check-all"></th>
                            <th class="text-center">ลำดับที่</th>
                            <th class="text-center no-wrap-col-medium">ทะเบียนรถ</th>
                            <th class="text-center no-wrap-col-small">วันที่ออก</th>
                            <th class="text-center no-wrap-col-small">เวลาเข้า</th>
                            <th class="text-center no-wrap-col-small">เวลาออก</th>
                            <th class="text-center no-wrap-col-medium">น้ำหนักชั่งเข้า</th>
                            <th class="text-center no-wrap-col-medium">น้ำหนักชั่งออก</th>
                            <th class="text-center no-wrap-col-medium">น้ำหนักสุทธิ</th>
                            <th class="text-center no-wrap-col">ใบชั่งน้ำหนัก</th>
                            <th class="text-center no-wrap-col-small">ลายเซ็น</th>
                            <th class="text-center no-wrap-col">ลูกค้า</th>
                            <th class="text-center no-wrap-col">สินค้า</th>
                            <th class="text-center no-wrap-col">หมายเหตุ</th>
                            <th class="text-center no-wrap-col-small">สถานะ</th>
                        </tr>
                    </thead>
                    <tbody></tbody>
                </table>
            </div>
        </div>
    </div>

</div>

<script>
let ws = null;

function connectWS() {
    ws = new WebSocket("ws://192.168.1.17:8081");

    ws.onopen = () => console.log("WS Connected");
    ws.onclose = () => setTimeout(connectWS, 1500);
    ws.onerror = () => ws.close();

    ws.onmessage = (event) => {
        const msg = JSON.parse(event.data);
        handleWSEvent(msg);
    };
}

connectWS();
</script>

<?php include 'includes/footer_scripts.php'; ?>

