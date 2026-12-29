<?php 
require_once 'includes/auth_guard.php';
guardPage('weigh_station', ['admin','manager','operator']);

$page_title = 'สถานีชั่งน้ำหนัก';
$active_menu = 'weigh_station.php';

include 'includes/header.php';
include 'includes/sidebar.php';
include 'includes/topbar.php';
?>

<div class="container-fluid">

    <h1 class="h3 mb-4 text-gray-800"><?= $page_title ?></h1>

    <div class="card shadow mb-4">
        <div class="card-body p-4">
            <div class="row align-items-center no-gutters">
                <div class="col-md-8">
                    <div class="text-xs font-weight-bold text-primary text-uppercase mb-1">น้ำหนักปัจจุบัน (Current Weight)</div>
                    <div class="d-flex align-items-baseline">
                        <div id="current-weight" style="font-size: 4.5rem; font-weight: 700; line-height: 1;" class="text-gray-800">0.00</div>
                        <span class="text-gray-600 ml-3" style="font-size: 2rem; font-weight: 300;">กก.</span>
                    </div>
                </div>
                <div class="col-md-4 text-right">
                    <div id="weigh-status-indicator" class="d-inline-flex align-items-center p-2 rounded bg-light">
                        <i id="weigh-status-icon" class="fas fa-sync fa-spin fa-2x text-gray-400"></i>
                        <span id="weigh-status-text" class="ml-2 text-gray-600 font-weight-bold">กำลังเชื่อมต่อ...</span>
                    </div>
                </div>
            </div>
        </div>
    </div>
    
    <div id="status-message-container" class="mb-3" style="position: sticky; top: 80px; z-index: 1050;"></div>

    <div class="card shadow mb-4">
        <div class="card-header py-3">
            <ul class="nav nav-pills card-header-pills app-tabs">
                <li class="nav-item">
                    <a class="nav-link active" id="weigh-in-tab" data-toggle="tab" href="#weigh-in-panel" role="tab">
                        <i class="fas fa-arrow-down fa-fw mr-2"></i>ชั่งเข้า (Weigh-in)
                    </a>
                </li>
                <li class="nav-item">
                    <a class="nav-link" id="weigh-out-tab" data-toggle="tab" href="#weigh-out-panel" role="tab">
                        <i class="fas fa-arrow-up fa-fw mr-2"></i>ชั่งออก (Weigh-out)
                    </a>
                </li>
            </ul>
        </div>
        <div class="card-body">
            <div class="tab-content" id="weigh-tabs-content">
                <div class="tab-pane fade show active" id="weigh-in-panel" role="tabpanel">
                    <h5 class="mb-4 font-weight-bold text-primary">กรอกข้อมูลเพื่อบันทึกน้ำหนักเข้า</h5>
                    <form id="weigh-in-form">
                        <div class="row">
                            <div class="col-lg-12 form-group">
                                <label for="plate" class="font-weight-bold">ทะเบียนรถ: <span class="text-danger">*</span></label>
                                <input type="text" class="form-control" id="truck-plate" name="plate" required list="truck-plates">
                                <datalist id="truck-plates"></datalist>
                            </div>
                        </div>
                        <div class="row">
                             <div class="col-md-6 form-group">
                                <label for="company-code" class="font-weight-bold">รหัสลูกค้า (ไม่บังคับ):</label>
                                <input type="text" id="company-code" list="company-codes" class="form-control" autocomplete="off">
                                <datalist id="company-codes"></datalist>
                            </div>
                            <div class="col-md-6 form-group">
                                <label for="company-name" class="font-weight-bold">ชื่อลูกค้า (ไม่บังคับ):</label>
                                <input type="text" id="company-name" list="company-names" class="form-control" autocomplete="off">
                                <datalist id="company-names"></datalist> 
                                <input type="hidden" id="company-id">
                            </div>
                        </div>
                        <div class="row">
                           <div class="col-md-6 form-group">
                                <label for="product-code" class="font-weight-bold">รหัสสินค้า (ไม่บังคับ):</label>
                                <input type="text" id="product-code" list="product-codes" class="form-control" autocomplete="off">
                                <datalist id="product-codes"></datalist>
                            </div>
                            <div class="col-md-6 form-group">
                                <label for="product-name" class="font-weight-bold">ชื่อสินค้า (ไม่บังคับ):</label>
                                <input type="text" id="product-name" list="product-names" class="form-control" autocomplete="off">
                                <datalist id="product-names"></datalist>
                                <input type="hidden" id="product-id">
                            </div>
                        </div>
                        <div class="row">
                            <div class="col-md-6 form-group">
                                <label for="trip-note" class="font-weight-bold">หมายเหตุ:</label>
                                <select id="trip-note" class="form-control">
                                    <option value="">-- ไม่ระบุ --</option>
                                    <option value="ขึ้นสินค้าสำเร็จรูป">ขึ้นสินค้าสำเร็จรูป</option>
                                    <option value="ขึ้นผลพลอยได้">ขึ้นผลพลอยได้</option>
                                </select>
                            </div>
                        </div>
                        <div class="row">
                           <!-- <div class="col-md-6 form-group">
                                <label for="price-per-kg" class="font-weight-bold">ราคาต่อ กก. (ถ้ามี):</label>
                                <input type="number" step="0.01" id="price-per-kg" class="form-control" value="0.00">
                            </div> -->
                            <div class="col-md-6 form-group">
                                </div>
                        </div>
                        <hr class="my-4">
                        <div class="row">
                            <div class="col-md-12">
                                <button type="submit" id="weigh-in-btn" class="btn btn-primary btn-lg btn-block">
                                    <i class="fas fa-save fa-fw"></i> บันทึกการชั่งเข้า
                                </button>
                            </div>
                        </div>
                    </form>
                </div>

                <div class="tab-pane fade" id="weigh-out-panel" role="tabpanel">
                    <h5 class="mb-4 font-weight-bold text-success">เลือกรถที่ค้างชั่งเพื่อบันทึกน้ำหนักออก</h5>
                    <p class="text-muted mb-1">
                        <i class="fas fa-info-circle fa-fw"></i>คุณสามารถ<strong class="text-primary"> ดับเบิลคลิก </strong>ที่แถวเพื่อแก้ไขข้อมูล:
                    </p>
                    <ul class="text-muted pl-4">
                        <li>ทะเบียนรถ: ปรับแก้ได้ตลอด</li>
                        <li>ลูกค้า/สินค้า: ปรับแก้ได้เฉพาะข้อมูลที่มาจาก <strong>Master Data</strong></li>
                    </ul>
                    <div class="d-flex justify-content-end mb-2">
                        <select id="pending-filter" class="form-control form-control-sm" style="width:180px;">
                            <option value="today" selected>รายการวันนี้</option>
                            <option value="all">รายการทั้งหมด</option>
                        </select>
                    </div>

                    <div class="table-responsive">
                        <table class="table table-bordered table-hover" id="pending-trips-table" style="width:100%">
                        <thead class="thead-light">
                                <tr>
                                    <th>ทะเบียนรถ</th>
                                    <th class="text-right">น้ำหนักเข้า (กก.)</th>
                                    <th>วันที่เข้า</th>
                                    <th>เวลาเข้า</th>
                                    <th>ลูกค้า</th>
                                    <th>สินค้า</th>
                                    <th>หมายเหตุ</th>
                                    <th class="text-center">ดำเนินการ</th>
                                </tr>
                            </thead>
                            <tbody id="pending-trips-body">
                                </tbody>
                        </table>
                    </div>
                </div>
            </div>
        </div>
    </div>
</div>

<div class="modal fade" id="weighOutModal" tabindex="-1" role="dialog">
    <div class="modal-dialog modal-dialog-centered" role="document">
        <div class="modal-content">
            <div class="modal-header bg-success text-white">
                <h5 class="modal-title"><i class="fas fa-balance-scale fa-fw"></i> ยืนยันการชั่งออก</h5>
                <button class="close" type="button" data-dismiss="modal" aria-label="Close">
                    <span aria-hidden="true" class="text-white">×</span>
                </button>
            </div>
            <div class="modal-body">
                <p>คุณกำลังจะบันทึกน้ำหนักออกสำหรับ:</p>
                <div id="modal-trip-details" class="alert alert-info"></div>
                <hr>
                <p class="text-center mb-1">น้ำหนักปัจจุบันที่จะบันทึกคือ:</p>
                <div id="modal-current-weight" class="h1 text-center text-danger font-weight-bold">0.00</div>
                 <p class="text-center text-muted">กก.</p>
            </div>
            <div class="modal-footer d-flex justify-end align-items-center">
                <div class="form-check form-check-inline align-self-center mb-0">
                    <input class="form-check-input" type="checkbox" id="auto-print-ticket">
                    <label class="form-check-label" for="auto-print-ticket">
                        พิมพ์ใบชั่งน้ำหนักทันทีหลังบันทึกสำเร็จ
                    </label>
                </div>
                <div>
                    <button class="btn btn-secondary" type="button" data-dismiss="modal">ยกเลิก</button>
                    <button id="confirm-weigh-out-btn" type="button" class="btn btn-success">
                        <i class="fas fa-check fa-fw"></i> ยืนยันการชั่งออก
                    </button>
                </div>
            </div>
        </div>
    </div>
</div>

<div class="modal fade" id="editTripModal" tabindex="-1" role="dialog">
    <div class="modal-dialog modal-dialog-centered" role="document">
        <div class="modal-content">
            <div class="modal-header bg-primary text-white">
                <h5 class="modal-title"><i class="fas fa-edit fa-fw"></i> แก้ไขข้อมูลเที่ยวชั่ง (ก่อนชั่งออก)</h5>
                <button class="close" type="button" data-dismiss="modal" aria-label="Close">
                    <span aria-hidden="true" class="text-white">×</span>
                </button>
            </div>
            <form id="edit-trip-form">
                <div class="modal-body">
                    <p>ทะเบียนรถ: <strong id="edit-trip-plate" class="text-dark"></strong></p>
                    <input type="hidden" id="edit-trip-id">
                    
                    <hr>
                    
                    <div class="row">
                        <div class="col-md-6 form-group">
                            <label class="font-weight-bold">ทะเบียนรถ:</label>
                            <input type="text" id="edit-plate" list="truck-plates" class="form-control" autocomplete="off">
                        </div>
                    </div>
                    <div class="row">
                        <div class="col-md-6 form-group">
                            <label for="edit-company-code" class="font-weight-bold">รหัสลูกค้า (ไม่บังคับ):</label>
                            <input type="text" id="edit-company-code" list="company-codes" class="form-control" autocomplete="off">
                        </div>
                        <div class="col-md-6 form-group">
                            <label for="edit-company-name" class="font-weight-bold">ชื่อลูกค้า (ไม่บังคับ):</label>
                            <input type="text" id="edit-company-name" list="company-names" class="form-control" autocomplete="off">
                            <datalist id="company-names"></datalist> 
                            <input type="hidden" id="edit-company-id">
                        </div>
                    </div>

                    <div class="row">
                        <div class="col-md-6 form-group">
                            <label for="edit-product-code" class="font-weight-bold">รหัสสินค้า (ไม่บังคับ):</label>
                            <input type="text" id="edit-product-code" list="product-codes" class="form-control" autocomplete="off">
                        </div>
                        <div class="col-md-6 form-group">
                            <label for="edit-product-name" class="font-weight-bold">ชื่อสินค้า (ไม่บังคับ):</label>
                            <input type="text" id="edit-product-name" list="product-names" class="form-control" autocomplete="off">
                            <input type="hidden" id="edit-product-id">
                        </div>
                    </div>
                    <div class="row">
                        <div class="col-md-6 form-group">
                            <label for="edit-trip-note" class="font-weight-bold">หมายเหตุ:</label>
                            <select id="edit-trip-note" class="form-control">
                                <option value="">-- ไม่ระบุ --</option>
                                    <option value="ขึ้นสินค้าสำเร็จรูป">ขึ้นสินค้าสำเร็จรูป</option>
                                    <option value="ขึ้นผลพลอยได้">ขึ้นผลพลอยได้</option>
                            </select>
                        </div>
                    </div>
                    <div class="row">
                        <!-- <div class="col-md-6 form-group">
                            <label for="edit-price-per-kg" class="font-weight-bold">ราคาต่อ กก.:</label>
                            <input type="number" step="0.01" id="edit-price-per-kg" class="form-control" value="0.00">
                        </div> -->
                    </div>

                </div>
                <div class="modal-footer d-flex justify-content-between align-items-center">
                    <button class="btn btn-secondary" type="button" data-dismiss="modal">ยกเลิก</button>
                    <button id="save-trip-changes-btn" type="submit" class="btn btn-primary">
                        <i class="fas fa-save fa-fw"></i> บันทึกการเปลี่ยนแปลง
                    </button>
                </div>
            </form>
        </div>
    </div>
</div>

<!-- ===========================
     SIGNATURE MODAL (LEFT ONLY)
=============================== -->
<div class="modal fade" id="signLeftModal" tabindex="-1" role="dialog" aria-hidden="true">
  <div class="modal-dialog modal-dialog-centered" role="document">
    <div class="modal-content">

      <div class="modal-header bg-primary text-white">
        <h5 class="modal-title">
          <i class="fas fa-signature mr-2"></i> เซ็นลายมือผู้ชั่ง / ผู้ตรวจสอบ
        </h5>
        <button type="button" class="close btn-close-sign" aria-label="Close">
          <span aria-hidden="true" class="text-white">×</span>
        </button>
      </div>

      <div class="modal-body text-center">
        <canvas id="signCanvasLeft" width="500" height="200"
                style="border:1px solid #ccc; border-radius:8px;"></canvas>

        <div class="mt-3 d-flex justify-content-between">
          <button id="btnClearLeft" class="btn btn-warning">
            ล้างลายเซ็น
          </button>
          <button id="btnSubmitLeft" class="btn btn-success">
            บันทึกลายเซ็น
          </button>
        </div>
      </div>

      <div class="modal-footer">
        <button id="btnSkipSign" class="btn btn-danger mr-auto">
          ไม่เซ็น (ยืนยันไม่เซ็น)
        </button>
        <button class="btn btn-secondary btn-close-sign">
          ปิด
        </button>
      </div>

    </div>
  </div>
</div>

<?php include 'includes/footer_scripts.php'; ?>