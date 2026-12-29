<?php
require_once 'includes/auth_guard.php';
guardPage('products', ['admin','manager']);

$page_title = 'จัดการข้อมูลสินค้า';
$active_menu = 'manage_products.php';

include 'includes/header.php';
include 'includes/sidebar.php';
include 'includes/topbar.php'; 
?>

<div class="container-fluid">

    <div class="d-sm-flex align-items-center justify-content-between mb-4">
        <h1 class="h3 mb-0 text-gray-800"><?php echo $page_title; ?></h1>
        <button id="add-product-modal-btn" class="d-none d-sm-inline-block btn btn-sm btn-success shadow-sm">
            <i class="fas fa-plus fa-sm text-white-50"></i> เพิ่มสินค้าใหม่
        </button>
    </div>

    <div id="status-message-container"></div> 

    <p class="text-muted"><i class="fas fa-info-circle fa-fw"></i> คุณสามารถ <strong class="text-primary">ดับเบิลคลิก</strong> ที่แถวเพื่อแก้ไขข้อมูล ชื่อสินค้า ได้</p>
    <div class="card shadow mb-4">
        <div class="card-header py-3 d-flex flex-row align-items-center justify-content-between">
            <h6 class="m-0 font-weight-bold text-primary">ตารางข้อมูลสินค้า</h6>
            <button id="print-product-btn" class="btn btn-primary" data-type="products"><i class="fas fa-print"></i> พิมพ์ตาราง</button>
        </div>
        <div class="card-body">
            <div class="table-responsive">
                <table class="table table-bordered table-hover" id="dataTable" width="100%" cellspacing="0">
                    <thead class="bg-light text-dark">
                        <tr>
                            <th>รหัสสินค้า</th>
                            <th>ชื่อสินค้า</th>
                            <!-- <th class="text-right">ราคาต่อหน่วย</th>  -->
                            <th class="text-center no-wrap-col-small">แก้ไข/ลบ</th>
                        </tr>
                    </thead>
                    <tbody id="product-list">
                        </tbody>    
                </table>
            </div>
        </div>
    </div>
    
</div>

<div class="modal fade" id="productModal" tabindex="-1" role="dialog" aria-labelledby="productModalLabel" aria-hidden="true">
    <div class="modal-dialog" role="document">
        <div class="modal-content">
            <div class="modal-header">
                <h5 class="modal-title" id="productModalLabel">เพิ่ม/แก้ไข ข้อมูลสินค้า</h5>
                <button class="close" type="button" data-dismiss="modal" aria-label="Close">
                    <span aria-hidden="true">×</span>
                </button>
            </div>
            <div class="modal-body">
                <form id="product-form" class="data-form">
                    <input type="hidden" id="product-id">
                    
                    <div class="form-group">
                        <label for="product-code">รหัสสินค้า: <span class="text-danger">*</span></label>
                        <input type="text" id="product-code" list="product-codes" class="form-control" required> 
                        <datalist id="product-codes"></datalist>
                    </div>

                    <div class="form-group">
                        <label for="product-name">ชื่อสินค้า: <span class="text-danger">*</span></label>
                        <input type="text" id="product-name" list="product-names" class="form-control" required>
                        <datalist id="product-names"></datalist>
                    </div>

                    <!-- <div class="form-group">
                        <label for="product-unit-price">ราคาต่อหน่วย (บาท):</label>
                        <input type="number" step="0.01" id="product-unit-price" class="form-control" required value="0.00">
                    </div> -->
                </form>
            </div>
            <div class="modal-footer">
                <button class="btn btn-secondary" type="button" data-dismiss="modal">ยกเลิก</button>
                <button id="submit-product-btn" type="submit" form="product-form" class="btn btn-primary">บันทึกข้อมูล</button>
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