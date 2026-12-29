<?php
require_once 'includes/auth_guard.php';
guardPage('api_keys', ['admin']);
require_once __DIR__ . '/services/api/api_key_auth.php';

$page_title  = 'จัดการ API Key';
$active_menu = 'manage_api_keys';

$groups = [];
foreach (apikey_menus() as $key => $menu) $groups[$menu['group']][$key] = $menu;

include 'includes/header.php';
include 'includes/sidebar.php';
include 'includes/topbar.php';
?>

<style>
.perm-group { border: 1px solid #d1d3e2; border-radius: .5rem; margin-bottom: 1rem; overflow: hidden; }
.perm-group-head { background: #eaecf4; padding: .5rem .9rem; font-weight: 700; font-size: .9rem; }
.perm-row { display: flex; align-items: center; justify-content: space-between; gap: 1rem; padding: .7rem .9rem; border-top: 1px solid #e3e6f0; }
.perm-row small { display: block; overflow-wrap: anywhere; }
.perm-seg { display: inline-flex; flex-shrink: 0; background: #eaecf4; border-radius: .5rem; padding: 3px; }
.perm-seg label { margin: 0; cursor: pointer; }
.perm-seg input { position: absolute; opacity: 0; }
.perm-seg span { display: block; padding: .3rem .75rem; border-radius: .4rem; font-size: .85rem; white-space: nowrap; }
.perm-seg input:checked + span { background: #fff; font-weight: 700; box-shadow: 0 1px 3px rgba(0,0,0,.25); }
.perm-seg input:not([value=none]):checked + span { background: #4e73df; color: #fff !important; }
.perm-seg input:focus-visible + span { outline: 2px solid #2e59d9; outline-offset: 1px; }
.key-text { font-family: Consolas, monospace; }
#api-keys-table .badge-light { border: 1px solid #d1d3e2; font-weight: 400; margin: 1px; }
#api-keys-table .btn, #add-key-btn, #submit-key-btn, #copy-key-btn { white-space: nowrap; }
#add-key-btn, #add-key-btn *, #submit-key-btn, #copy-key-btn, #copy-key-btn * { color: #fff !important; }
@media (max-width: 767px) { .perm-row { flex-direction: column; align-items: flex-start; } }
</style>

<div class="container-fluid">

    <div class="d-flex flex-wrap align-items-center justify-content-between mb-3">
        <h1 class="h3 mb-2 text-gray-800"><?= $page_title ?></h1>
        <button id="add-key-btn" class="btn btn-primary mb-2"><i class="fas fa-plus fa-fw"></i> สร้าง API key</button>
    </div>

    <div class="card shadow mb-4">
        <div class="card-body">
            <p class="mb-3">
                ที่อยู่ API: <strong class="key-text" id="api-base-url"></strong><br>
                ส่ง key ใน header <strong class="key-text">X-API-Key</strong> ทุกครั้งที่เรียก
            </p>
            <div class="table-responsive">
                <table class="table table-bordered table-hover" id="api-keys-table" width="100%">
                    <thead class="thead-light">
                        <tr>
                            <th>ชื่อ</th>
                            <th>Key</th>
                            <th>สิทธิ์</th>
                            <th>หมดอายุ</th>
                            <th>ใช้ล่าสุด</th>
                            <th>สถานะ</th>
                            <th>จัดการ</th>
                        </tr>
                    </thead>
                    <tbody></tbody>
                </table>
            </div>
        </div>
    </div>
</div>

<!-- สร้าง / แก้ไข -->
<div class="modal fade" id="keyModal" tabindex="-1" role="dialog" aria-labelledby="keyModalLabel" aria-hidden="true">
    <div class="modal-dialog modal-lg modal-dialog-scrollable" role="document">
        <form class="modal-content" id="key-form" novalidate>
            <div class="modal-header">
                <h5 class="modal-title font-weight-bold" id="keyModalLabel">สร้าง API key</h5>
                <button class="close" type="button" data-dismiss="modal" aria-label="ปิด"><span aria-hidden="true">&times;</span></button>
            </div>
            <div class="modal-body">
                <input type="hidden" id="key-id">
                <div class="form-row">
                    <div class="form-group col-md-6">
                        <label for="key-name" class="font-weight-bold">ชื่อ (เช่น แอปที่จะใช้งาน)</label>
                        <input type="text" id="key-name" class="form-control" maxlength="80" placeholder="เช่น ระบบ ERP" autocomplete="off">
                    </div>
                    <div class="form-group col-md-6">
                        <label for="key-expires" class="font-weight-bold">วันเวลาหมดอายุ (เว้นว่าง = ไม่หมดอายุ)</label>
                        <input type="datetime-local" id="key-expires" class="form-control">
                        <div class="mt-2">
                            <button type="button" class="btn btn-sm btn-outline-secondary expiry-quick" data-days="30">30 วัน</button>
                            <button type="button" class="btn btn-sm btn-outline-secondary expiry-quick" data-days="90">90 วัน</button>
                            <button type="button" class="btn btn-sm btn-outline-secondary expiry-quick" data-days="365">1 ปี</button>
                            <button type="button" class="btn btn-sm btn-outline-secondary expiry-quick" data-days="">ไม่หมดอายุ</button>
                        </div>
                    </div>
                </div>

                <div class="font-weight-bold">สิทธิ์รายเมนู</div>
                <p class="small">
                    อ่าน = เรียก GET ได้ · เขียน = เพิ่ม/แก้ไขข้อมูลของเมนูนั้น (POST, PUT)<br>
                    API key ลบข้อมูล ยกเลิกรายการ และบันทึกน้ำหนักชั่งเข้า/ออกไม่ได้ ควรให้สิทธิ์เท่าที่จำเป็น
                </p>

                <?php foreach ($groups as $group => $menus): ?>
                <div class="perm-group">
                    <div class="perm-group-head"><?= htmlspecialchars($group) ?></div>
                    <?php foreach ($menus as $key => $menu): ?>
                    <div class="perm-row" data-menu="<?= $key ?>" data-label="<?= htmlspecialchars($menu['label']) ?>" data-example="<?= htmlspecialchars($menu['example']) ?>">
                        <div>
                            <?= htmlspecialchars($menu['label']) ?>
                            <small><?= htmlspecialchars($menu['endpoints']) ?></small>
                        </div>
                        <div class="perm-seg" role="radiogroup" aria-label="สิทธิ์ <?= htmlspecialchars($menu['label']) ?>">
                            <?php
                            $levels = ['none' => 'ไม่มี', 'read' => 'อ่าน'];
                            if ($menu['write']) $levels += ['write' => 'เขียน', 'readwrite' => 'อ่าน + เขียน'];
                            foreach ($levels as $value => $text): ?>
                            <label><input type="radio" name="perm_<?= $key ?>" value="<?= $value ?>"><span><?= $text ?></span></label>
                            <?php endforeach; ?>
                        </div>
                    </div>
                    <?php endforeach; ?>
                </div>
                <?php endforeach; ?>
            </div>
            <div class="modal-footer">
                <button class="btn btn-light border" type="button" data-dismiss="modal">ยกเลิก</button>
                <button class="btn btn-primary" type="submit" id="submit-key-btn">สร้าง key</button>
            </div>
        </form>
    </div>
</div>

<!-- แสดง key หลังสร้าง (ครั้งเดียว) -->
<div class="modal fade" id="newKeyModal" tabindex="-1" role="dialog" aria-labelledby="newKeyLabel" aria-hidden="true" data-backdrop="static" data-keyboard="false">
    <div class="modal-dialog modal-lg modal-dialog-centered" role="document">
        <div class="modal-content">
            <div class="modal-header"><h5 class="modal-title font-weight-bold" id="newKeyLabel">สร้าง API key แล้ว</h5></div>
            <div class="modal-body">
                <div class="alert alert-warning">คัดลอก key นี้เก็บไว้ตอนนี้ ระบบจะไม่แสดงอีก ถ้าหายต้องสร้างใหม่</div>
                <div class="input-group mb-3">
                    <input type="text" id="new-key-value" class="form-control key-text" readonly aria-label="API key">
                    <div class="input-group-append">
                        <button type="button" class="btn btn-primary" id="copy-key-btn"><i class="fas fa-copy fa-fw"></i> <span>คัดลอก</span></button>
                    </div>
                </div>
                <div id="new-key-example-box">
                    <label for="new-key-example" class="font-weight-bold">ตัวอย่างการเรียก</label>
                    <textarea id="new-key-example" class="form-control key-text" rows="3" readonly></textarea>
                </div>
            </div>
            <div class="modal-footer"><button class="btn btn-light border" type="button" data-dismiss="modal">เก็บ key แล้ว ปิดหน้าต่าง</button></div>
        </div>
    </div>
</div>

<?php include 'includes/footer_scripts.php'; ?>
