<?php
require_once 'includes/auth_guard.php';
guardPage('daily_report', ['admin','manager','operator']);

$page_title = 'รายงานประจำวัน';
$active_menu = 'daily_report';

include 'includes/header.php';
include 'includes/sidebar.php';
include 'includes/topbar.php';
?>

<div class="container-fluid">

    <div class="d-sm-flex align-items-center justify-content-between mb-4">
        <h1 class="h3 mb-0 text-gray-800"><?php echo $page_title; ?> (<?php echo date('d/m/Y'); ?>)</h1>
    </div>
    
    <div id="status-message-container"></div>

    <div class="row">
        <div class="col-xl-4 col-md-6 mb-4">
            <div class="card border-left-primary shadow h-100 py-2">
                <div class="card-body">
                    <div class="row no-gutters align-items-center">
                        <div class="col mr-2">
                            <div class="text-xs font-weight-bold text-primary text-uppercase mb-1">
                                จำนวนเที่ยวรถ (วันนี้)</div>
                            <div id="daily-summary-trips" class="h5 mb-0 font-weight-bold text-gray-800">0</div>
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
                                น้ำหนักสุทธิรวม (วันนี้)</div>
                            <div id="daily-summary-net" class="h5 mb-0 font-weight-bold text-gray-800">0.000</div>
                        </div>
                        <div class="col-auto">
                            <i class="fas fa-weight-hanging fa-2x text-gray-300"></i>
                        </div>
                    </div>
                </div>
            </div>
        </div>
    </div>

    <div class="card shadow mb-4">
        <div class="card-header py-3 d-flex flex-row align-items-center justify-content-between">
            <h6 class="m-0 font-weight-bold text-primary">ตารางข้อมูลการชั่งประจำวัน</h6>
            <!-- <button id="print-daily-btn" class="btn btn-primary"><i class="fas fa-print fa-sm"></i> พิมพ์รายงานประจำวัน </button> -->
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
                            <th class="text-center">ลำดับที่</th>
                            <th class="text-center no-wrap-col-medium">ทะเบียนรถ</th>
                            <th class="text-center no-wrap-col-small">วันที่ชั่งออก</th>
                            <th class="text-center no-wrap-col-small">เวลาชั่งเข้า</th>
                            <th class="text-center no-wrap-col-small">เวลาชั่งออก</th>
                            <th class="text-center no-wrap-col-medium">น้ำหนักชั่งเข้า</th>
                            <th class="text-center no-wrap-col-medium">น้ำหนักชั่งออก</th>
                            <th class="text-center no-wrap-col-medium">น้ำหนักสุทธิ</th>
                            <th class="text-center no-wrap-col">ใบชั่งน้ำหนัก</th>
                            <th class="text-center no-wrap-col-small">ลายเซ็น</th>
                            <th class="text-center no-wrap-col">ลูกค้า</th>
                            <th class="text-center no-wrap-col">สินค้า</th>
                            <th class="text-center no-wrap-col">หมายเหตุ</th>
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

