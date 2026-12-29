<?php
require_once 'includes/auth_guard.php';
guardPage('companies', ['admin','manager']);

$page_title = 'จัดการข้อมูลลูกค้า';
$active_menu = 'manage_companies.php'; 

include 'includes/header.php';
include 'includes/sidebar.php';
include 'includes/topbar.php'; 
?>

<div class="container-fluid">

    <div class="d-sm-flex align-items-center justify-content-between mb-4">
        <h1 class="h3 mb-0 text-gray-800"><?php echo $page_title; ?></h1>
        <button id="add-company-modal-btn" class="d-none d-sm-inline-block btn btn-sm btn-success shadow-sm">
            <i class="fas fa-plus fa-sm text-white-50"></i> เพิ่มลูกค้าใหม่
        </button>
    </div>

    <div id="status-message-container"></div> 

    <p class="text-muted"><i class="fas fa-info-circle fa-fw"></i> คุณสามารถ 
    <strong class="text-primary">ดับเบิลคลิก</strong> ที่แถวเพื่อแก้ไขข้อมูล ชื่อลูกค้า ที่อยู่ เบอร์ติดต่อ ได้</p>
    <div class="card shadow mb-4">
        <div class="card-header py-3 d-flex flex-row align-items-center justify-content-between">
            <h6 class="m-0 font-weight-bold text-primary">ตารางข้อมูลลูกค้า</h6>
            <button id="print-company-btn" class="btn btn-primary" data-type="companies"><i class="fas fa-print"></i> พิมพ์ตาราง</button>
        </div>
        <div class="card-body">
            <div class="table-responsive">
                <table class="table table-bordered table-hover" id="dataTable" width="100%" cellspacing="0">
                    <thead class="bg-light text-dark">
                        <tr>
                            <th>รหัสลูกค้า</th>
                            <th>ชื่อลูกค้า</th>
                            <th>ที่อยู่</th>
                            <th>เบอร์ติดต่อ</th>
                            <th class="text-center no-wrap-col-small">แก้ไข/ลบ</th> </tr>
                    </thead>
                    <tbody id="company-list">
                        </tbody>    
                </table>
            </div>
        </div>
    </div>
    
</div>

<div class="modal fade" id="companyModal" tabindex="-1" role="dialog" aria-labelledby="companyModalLabel" aria-hidden="true">
    <div class="modal-dialog" role="document">
        <div class="modal-content">
            <div class="modal-header">
                <h5 class="modal-title" id="companyModalLabel">เพิ่ม/แก้ไข ข้อมูลลูกค้า</h5>
                <button class="close" type="button" data-dismiss="modal" aria-label="Close">
                    <span aria-hidden="true">×</span>
                </button>
            </div>
            <div class="modal-body">
                <form id="company-form" class="data-form">
                    <input type="hidden" id="company-id">

                    <div class="form-group row">
                        <label for="company-code" class="col-sm-4 col-form-label">รหัสลูกค้า: <span class="text-danger">*</span></label>
                        <div class="col-sm-8">
                            <input type="text" id="company-code" list="company-codes" class="form-control" required> 
                            <datalist id="company-codes"></datalist>
                        </div>
                    </div>

                    <div class="form-group row">
                        <label for="company-name" class="col-sm-4 col-form-label">ชื่อลูกค้า: <span class="text-danger">*</span></label>
                        <div class="col-sm-8">
                            <input type="text" id="company-name" list="company-names" class="form-control" required>
                            <datalist id="company-names"></datalist>
                        </div>
                    </div>

                    <div class="form-group row">
                      <label for="company-address" class="col-sm-4 col-form-label">ที่อยู่:</label>
                      <div class="col-sm-8">
                          <textarea id="company-address" class="form-control" rows="3"></textarea>
                      </div>
                  </div>

                  <div class="form-group row">
                      <label for="company-phone" class="col-sm-4 col-form-label">เบอร์ติดต่อ:</label>
                      <div class="col-sm-8">
                          <input type="text" id="company-phone" class="form-control">
                      </div>
                  </div>

                </form>
            </div>

            <div class="modal-footer">
                <button class="btn btn-secondary" type="button" data-dismiss="modal">ยกเลิก</button>
                <button id="submit-company-btn" type="submit" form="company-form" class="btn btn-primary">บันทึกข้อมูล</button>
            </div>
        </div>
    </div>
</div>

<div class="modal fade" id="confirmationModal" tabindex="-1" role="dialog" aria-labelledby="confirmationModalLabel" aria-hidden="true">
    <div class="modal-dialog" role="document">
        <div class="modal-content">
            <div class="modal-header">
                <h5 class="modal-title" id="confirmationModalLabel">ยืนยันการดำเนินการ</h5>
                <button class="close" type="button" data-dismiss="modal" aria-label="Close">
                    <span aria-hidden="true">×</span>
                </button>
            </div>
            <div class="modal-body" id="confirmationModalMessage">คุณแน่ใจหรือไม่ที่จะดำเนินการต่อ?</div>
            <div class="modal-footer">
                <button class="btn btn-secondary" type="button" data-dismiss="modal">ยกเลิก</button>
                <button class="btn btn-danger" id="confirmModalButton">ยืนยัน</button>
            </div>
        </div>
    </div>
</div>

<?php include 'includes/footer_scripts.php'; ?>

