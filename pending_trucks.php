<?php
require_once 'includes/auth_guard.php';
guardPage('pending_trucks', ['admin','manager','operator']);

$page_title = 'รายการรถค้างชั่ง';
$active_menu = 'pending_trucks.php'; // สำหรับ Active Menu

include 'includes/header.php';
include 'includes/sidebar.php';
include 'includes/topbar.php';
?>

<div class="container-fluid">

    <div class="d-sm-flex align-items-center justify-content-between mb-4">
        <h1 class="h3 mb-0 text-gray-800"><?php echo $page_title; ?></h1>
    </div>

    <div id="status-message-container"></div>

    <div class="card shadow mb-4">
        <div class="card-header py-3 d-flex flex-row align-items-center justify-content-between">
            <h6 class="m-0 font-weight-bold text-primary">ตารางข้อมูลรถที่รอชั่งออก</h6>
            <div class="btn-group" data-toggle="tooltip" data-placement="bottom" title="พิมพ์รายงานรถค้างชั่ง">
                <a href="print_pending_trucks_pdf.php?format=A5&orient=P" target="_blank" class="btn btn-primary">
                    <i class="fas fa-print"></i> พิมพ์ A5 แนวตั้ง
                </a>
                <button type="button" class="btn btn-primary dropdown-toggle dropdown-toggle-split" data-toggle="dropdown" aria-haspopup="true" aria-expanded="false" title="เลือกขนาดกระดาษ">
                    <span class="sr-only">Toggle Dropdown</span>
                </button>
                <div class="dropdown-menu dropdown-menu-right shadow animated--fade-in">
                    <a class="dropdown-item" target="_blank" href="print_pending_trucks_pdf.php?format=A5&orient=L">A5 แนวนอน</a>
                    <div class="dropdown-divider"></div>
                    <a class="dropdown-item" target="_blank" href="print_pending_trucks_pdf.php?format=A4&orient=P">A4 แนวตั้ง</a>
                    <a class="dropdown-item" target="_blank" href="print_pending_trucks_pdf.php?format=A4&orient=L">A4 แนวนอน</a>
                    <div class="dropdown-divider"></div>
                    <a class="dropdown-item" target="_blank" href="print_pending_trucks_pdf.php?format=A3&orient=P">A3 แนวตั้ง</a>
                    <a class="dropdown-item" target="_blank" href="print_pending_trucks_pdf.php?format=A3&orient=L">A3 แนวนอน</a>
                </div>
            </div>
        </div>
        <div class="card-body"> 
            <!-- WRAPPER สำหรับ Horizontal Scroll -->
            <div class="table-responsive" style="overflow-x: auto;">

                <!-- TABLE -->
                <table class="table table-bordered table-hover" 
                    id="dataTable" 
                    width="100%" 
                    cellspacing="0"
                    style="min-width: 1400px;">
                    <thead class="bg-light">
                        <tr>
                        <th class="text-center no-wrap-col-medium">ทะเบียนรถ</th>
                        <th class="text-center no-wrap-col-medium">น้ำหนักเข้า</th>
                        <th class="text-center no-wrap-col-small">วันที่เข้า</th>
                        <th class="text-center no-wrap-col-small">เวลาเข้า</th>
                        <th class="text-center" width="80">ลายเซ็น</th>
                        <th class="text-center no-wrap-col-small">สถานะเซ็น</th>
                        <th class="text-center no-wrap-col">ลูกค้า</th>
                        <th class="text-center no-wrap-col">สินค้า</th>
                        <th class="text-center no-wrap-col">หมายเหตุ</th>
                        </tr>
                    </thead>
                    <tbody>
                        </tbody>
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

        if (msg.type === "sign_left_done" || msg.type === "sign_right_done") {
            dataTable.ajax.reload(null, false);
        }
    };
}

connectWS();
</script>


<?php include 'includes/footer_scripts.php'; ?>
