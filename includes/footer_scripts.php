<?php
require_once __DIR__ . '/auth_guard.php';
?>    
    </div>
    <footer class="sticky-footer bg-white">
        <div class="container my-auto">
            <div class="copyright text-center my-auto">
                <span>© <?=date("Y")?> EVERYDAY FOOD CO., LTD. </span>
            </div>
        </div>
    </footer>
    </div>
</div>
<a class="scroll-to-top rounded" href="#page-top">
    <i class="fas fa-angle-up"></i>
</a>

<!-- Modal: Unlock Special Admin Menu -->
<div class="modal fade" id="unlockSpecialModal" tabindex="-1" aria-hidden="true">
    <div class="modal-dialog modal-dialog-centered">
        <div class="modal-content">
        
            <div class="modal-header">
                <h5 class="modal-title">🔒 เข้าถึงเมนูพิเศษ (Admin)</h5>
                <button class="close" data-dismiss="modal">&times;</button>
            </div>

            <div class="modal-body">
                <label>กรอกรหัสความปลอดภัย:</label>
                <input type="password" id="specialPassword" class="form-control" placeholder="••••••••••">
                <small class="text-muted">รหัสนี้ใช้เฉพาะหัวหน้าแผนกหรือ IT เท่านั้น</small>
            </div>

            <div class="modal-footer">
                <button class="btn btn-secondary" data-dismiss="modal">ยกเลิก</button>
                <button class="btn btn-primary" id="btnUnlockSpecial">ยืนยัน</button>
            </div>

        </div>
    </div>
</div>

<?php
// คำนวณ BASE แบบปรับตามตำแหน่งจริงอัตโนมัติ (ไม่ว่าโฟลเดอร์นอกจะเพิ่ม/ลดกี่ชั้น)
$APP_BASE = rtrim(dirname($_SERVER['SCRIPT_NAME']), '/\\');          // เช่น /efscale-test หรือ /newmo/efscale
if ($APP_BASE === '/' || $APP_BASE === '\\') $APP_BASE = '';  // ถ้าอยู่ root ให้เป็นค่าว่าง
$VENDOR    = $APP_BASE . '/vendor';
$CUSTOM_JS = $APP_BASE . '/custom/js';
$current_page = basename($_SERVER['PHP_SELF']);

$pages_with_datatables = [
  'dashboard.php',
  'manage_companies.php',
  'manage_products.php',
  'manage_trucks.php',
  'manage_assets.php',
  'manage_trips_restore.php',
  'pending_trucks.php',
  'daily_report.php',
  'all_reports.php',
  'weigh_station.php',
  'upload_ticket_pdf.php',
  'manage_users.php',
  'manage_api_keys.php',
];
$js_map = [
  'dashboard.php'               => 'dashboard.js',
  'manage_companies.php'        => 'manage_companies.js',
  'manage_products.php'         => 'manage_products.js',
  'manage_trucks.php'           => 'manage_trucks.js',
  'manage_assets.php'           => 'manage_assets.js',
  'manage_ticket_settings.php'  => 'manage_ticket_settings.js',
  'manage_trips_restore.php'    => 'manage_trips_restore.js',
  'manage_trips.php'            => 'manage_trips.js',
  'pending_trucks.php'          => 'pending_trucks.js',
  'daily_report.php'            => 'daily_report.js',
  'all_reports.php'             => 'all_reports.js',
  'weigh_station.php'           => 'weigh_station.js',
  'profile.php'                 => 'profile.js',
  'manage_users.php'             => 'manage_users.js',
  'manage_api_keys.php'         => 'manage_api_keys.js',
];
?>

<!-- Core libs (อ้างอิงด้วย BASE ที่คำนวณแล้ว) -->
<script src="<?= $VENDOR ?>/jquery/jquery.min.js"></script>
<script src="<?= $VENDOR ?>/bootstrap/js/bootstrap.bundle.min.js"></script>
<script src="<?= $VENDOR ?>/jquery-easing/jquery.easing.min.js"></script>
<script src="<?= $VENDOR ?>/sb-admin-2/sb-admin-2.min.js"></script>
<script src="<?= $VENDOR ?>/chart.js/Chart.min.js"></script>
<script src="https://cdn.jsdelivr.net/npm/signature_pad@4.0.0/dist/signature_pad.umd.min.js"></script>

<!-- SweetAlert2 -->
<link rel="stylesheet" href="https://cdn.jsdelivr.net/npm/sweetalert2@11/dist/sweetalert2.min.css">
<script src="https://cdn.jsdelivr.net/npm/sweetalert2@11/dist/sweetalert2.all.min.js"></script>

<!-- ✅ ตั้งค่า APP_BASE / API_BASE สำหรับทุกหน้า -->
<script>
(function () {
  var APP_BASE = <?= json_encode($APP_BASE) ?>;
  APP_BASE = APP_BASE.replace(/\/+$/, '');
  window.APP_BASE = APP_BASE;
  window.API_BASE = (APP_BASE ? APP_BASE : '') + '/services/api/';
  window.apiUrl = function (p) {
    return window.API_BASE.replace(/\/+$/, '') + '/' + String(p || '').replace(/^\/+/, '');
  };
})();
</script>

<!-- Utilities ที่ใช้ทุกหน้า -->
<script src="<?= $CUSTOM_JS ?>/app_notifier.js?v=<?= date('YmdHis') ?>"></script>

<?php if (in_array($current_page, $pages_with_datatables)) : ?>
  <script src="<?= $VENDOR ?>/datatables/jquery.dataTables.min.js"></script>
  <script src="<?= $VENDOR ?>/datatables/dataTables.bootstrap4.min.js"></script>
  <script>
    // กำหนดภาษา DataTables เป็น Thai แบบอิง APP_BASE อัตโนมัติ
    $.extend(true, $.fn.dataTable.defaults, {
      language: { url: window.APP_BASE + '/vendor/datatables/thai.json?v=1' }
    });
  </script>
<?php endif; ?>

<?php
// ปุ่มพิมพ์ตาราง (เฉพาะหน้า manage*)
if (in_array($current_page, ['manage_companies.php', 'manage_products.php', 'manage_trucks.php'])) {
  echo '<script src="' . $CUSTOM_JS . '/table_printer.js"></script>';
}
// โหลดไฟล์ JS เฉพาะหน้าที่กำหนด
if (isset($js_map[$current_page])) {
  echo '<script src="' . $CUSTOM_JS . '/' . $js_map[$current_page] . '?v=' . date('YmdHis') . '"></script>';
}
?>  

<script>
window.USER_ROLE = <?= json_encode($_SESSION['role'] ?? '') ?>;
</script>

<script>
/* ✅ Renderers สำหรับ DataTables ทุกหน้า */
window.DataTablesRenderers = {
  formatWeight: function(decimals = 2, suffix = ' กก.') {
      return $.fn.dataTable.render.number(',', '.', decimals, '', suffix);
  },
  formatDate: function() {
      return function(data, type) {
          if (type !== 'display') return data;
          if (!data) return '';
          try {
              const date = new Date(data);
              return date.toLocaleDateString('th-TH', {year: '2-digit', month: '2-digit', day: '2-digit'});
          } catch (e) { return data; }
      };
  },
  formatTime: function(showSeconds = true) {
      return function(data) {
          if (!data) return '';
          try {
              const date = new Date(data);
              const opt = { hour: '2-digit', minute: '2-digit' };
              if (showSeconds) opt.second = '2-digit';
              return date.toLocaleTimeString('th-TH', opt) + ' น.';
          } catch (e) { return ''; }
      };
  },
  formatDefault: function(placeholder = '<em>(ไม่ระบุ)</em>') {
      return function(data) { return data ? data : placeholder; };
  },
  formatStatusBadge: function() {
      return function(data) {
          switch (data) {
              case 'completed': return '<span class="badge badge-success">เสร็จสิ้น</span>';
              case 'open': return '<span class="badge badge-warning">ค้างชั่ง</span>';
              case 'cancelled': return '<span class="badge badge-danger">ยกเลิก</span>';
              default: return `<span class="badge badge-secondary">${data || 'N/A'}</span>`;
          }
      };
  }
};

// ✅ เผื่อบางหน้าตารางยังไม่ init
document.addEventListener('DOMContentLoaded', function() {
  var $tbl = $('#dataTable');
  if ($tbl.length && !$.fn.DataTable.isDataTable($tbl)) {
      $tbl.DataTable({ processing: true, responsive: true });
  }
});

// Hotkey: Ctrl + Alt + R (เฉพาะ Admin)
document.addEventListener('keydown', function(e) {
    if (e.ctrlKey && e.altKey && e.key.toLowerCase() === 'r') {
        if (window.USER_ROLE !== 'admin') {
            return;
        }
        $('#unlockSpecialModal').modal('show');
        setTimeout(() => document.getElementById('specialPassword').focus(), 300);
    }
});

// handle unlock
document.getElementById('btnUnlockSpecial').addEventListener('click', function () {
    const pass = document.getElementById('specialPassword').value.trim();

    fetch(window.API_BASE + 'unlock_special.php', {
        method: 'POST',
        headers: {'Content-Type': 'application/json'},
        body: JSON.stringify({ password: pass })
    })
    .then(res => res.json())
    .then(data => {
        if (data.success) {
            location.reload();
        } else {
            alert(data.message);
        }
    })
    .catch(err => console.error('Unlock Error:', err));
});

</script>
</body>
</html>