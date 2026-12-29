<?php
require_once 'includes/auth_guard.php';
guardPage('trips', ['admin']);

$page_title = 'ลบข้อมูล Trip การชั่งน้ำหนัก';
$active_menu = 'manage_trips.php'; 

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
        <div class="card-header py-3">
            <h6 class="m-0 font-weight-bold text-primary">ตัวเลือกการลบข้อมูล Trip (โปรดใช้อย่างระมัดระวัง)</h6>
        </div>
        <div class="card-body">
            
            <h5 class="text-danger">1. ลบข้อมูลตามทะเบียนรถ (Plate)</h5>
            <form id="delete-by-plate-form" class="data-form mb-4">
                <div class="form-group row">
                    <label for="delete-plate" class="col-sm-3 col-form-label">ทะเบียนรถที่ต้องการลบ:</label>
                    <div class="col-sm-6">
                        <input type="text" id="delete-plate" name="plate_delete" class="form-control" placeholder="กรอกทะเบียนรถ" required>
                    </div>
                    <div class="col-sm-3">
                        <button type="submit" class="btn btn-danger btn-block" data-action="delete-by-plate">
                            <i class="fas fa-truck-monster"></i> ยืนยันลบด้วยทะเบียน
                        </button>
                    </div>
                </div>
                <small class="form-text text-muted">การดำเนินการนี้จะลบข้อมูล Trip **ทั้งหมด** ที่เกี่ยวข้องกับทะเบียนรถนี้</small>
            </form>

            <hr>

            <h5 class="text-warning">2. ลบข้อมูลรถค้างชั่งทั้งหมด (สถานะ OPEN)</h5>
            <div class="mb-4">
                 <button id="delete-all-open-btn" class="btn btn-warning btn-block" data-action="delete-all-open">
                    <i class="fas fa-truck-moving"></i> ยืนยันลบ Trip ค้างชั่ง (OPEN) ทั้งหมด
                </button>
                <small class="form-text text-muted">การดำเนินการนี้จะลบข้อมูล Trip ที่ยังชั่งน้ำหนักขาออกไม่เสร็จสิ้นทั้งหมด</small>
            </div>

            <hr>

            <h5 class="text-info">3. ลบข้อมูลจากเลขที่การชั่ง (Ticket Number)</h5>
            <form id="delete-by-ticket-form" class="data-form mb-4">
                <div class="form-group row">
                    <label for="delete-ticket" class="col-sm-3 col-form-label">เลขที่การชั่งที่ต้องการลบ:</label>
                    <div class="col-sm-6">
                        <input type="text" id="delete-ticket" name="ticket_number_delete" class="form-control" placeholder="กรอกเลขที่การชั่ง (Ticket Number)" required>
                    </div>
                    <div class="col-sm-3">
                        <button type="submit" class="btn btn-info btn-block" data-action="delete-by-ticket">
                            <i class="fas fa-receipt"></i> ยืนยันลบด้วยเลขที่การชั่ง
                        </button>
                    </div>
                </div>
                <small class="form-text text-muted">ใช้สำหรับลบ Trip ที่ชั่งเสร็จสมบูรณ์แล้ว</small>
            </form>

            <hr>

            <h5 class="text-secondary">4. ลบข้อมูลตามช่วงวันที่ (Completed Trip)</h5>
            <form id="delete-by-date-form" class="data-form mb-4">
                <div class="form-group row">
                    <label for="delete-start-date" class="col-sm-3 col-form-label">ช่วงวันที่ (เริ่มต้น):</label>
                    <div class="col-sm-3">
                        <input type="date" id="delete-start-date" name="start_date_delete" class="form-control" required>
                    </div>
                    <label for="delete-end-date" class="col-sm-3 col-form-label">ถึง (สิ้นสุด):</label>
                    <div class="col-sm-3">
                        <input type="date" id="delete-end-date" name="end_date_delete" class="form-control" required>
                    </div>
                    <div class="col-sm-12 text-right mt-3">
                        <button type="submit" class="btn btn-secondary" data-action="delete-by-date">
                            <i class="fas fa-calendar-times"></i> ยืนยันลบช่วงนี้
                        </button>
                    </div>
                </div>
                <small class="form-text text-muted">การดำเนินการนี้จะลบข้อมูล Trip ที่ชั่งเสร็จสมบูรณ์แล้วในช่วงวันที่ที่เลือก</small>
            </form>
            
        </div>
    </div>

</div>

<?php include 'includes/footer_scripts.php'; ?>