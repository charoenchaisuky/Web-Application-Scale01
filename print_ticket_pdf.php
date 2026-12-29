<?php
require_once 'includes/auth_guard.php';
require_once __DIR__ . '/services/api/lib.php';
require_once __DIR__ . '/vendor/autoload.php';

if (session_status() === PHP_SESSION_NONE) session_start();

$trip_id = $_GET['trip_id'] ?? null;
if (!$trip_id || !is_numeric($trip_id)) die("ไม่พบ Trip ID");

$conn = require_db();

// SETTINGS
function get_ticket_settings($conn) {
    $stmt = $conn->query("SELECT * FROM ticket_settings LIMIT 1");
    $row = $stmt->fetch(PDO::FETCH_ASSOC);
    return $row ?: [];
}

function get_ticket_assets($conn) {
    $rows = $conn->query("
        SELECT type, file_path 
        FROM system_assets
        WHERE is_active = 1 AND category = 'ticket'
    ")->fetchAll(PDO::FETCH_ASSOC);
    $assets = [];
    foreach ($rows as $r) $assets[$r['type']] = $r['file_path'];
    return $assets;
}

$ticket_settings = get_ticket_settings($conn);
$assets = get_ticket_assets($conn);

// TRIP DATA
function fetch_trip($conn, $trip_id) {
    $sql = "SELECT 
                t.*,
                c.code AS company_code,
                c.name AS company_name,
                p.code AS product_code,
                p.name AS product_name,
                win.created_at AS weigh_in_datetime,
                wout.created_at AS weigh_out_datetime
            FROM trips t
            LEFT JOIN companies c ON t.company_id = c.id
            LEFT JOIN products  p ON t.product_id = p.id
            LEFT JOIN weigh_reads win  ON win.id  = t.weigh_in_id
            LEFT JOIN weigh_reads wout ON wout.id = t.weigh_out_id
            WHERE t.id = :id AND t.status='completed'";
    $stmt = $conn->prepare($sql);
    $stmt->execute([':id'=>$trip_id]);
    return $stmt->fetch(PDO::FETCH_ASSOC);
}

$trip = fetch_trip($conn, $trip_id);

// ===============================
// ดึงข้อมูลผู้ชั่ง (weigh_in)
// ===============================
$weigher_fullname = '';
$weigher_signature = null;

if (!empty($trip['weigh_in_id'])) {

    // ดึง recorded_by จาก weigh_reads
    $stmt = $conn->prepare("SELECT recorded_by FROM weigh_reads WHERE id = :id");
    $stmt->execute([':id' => $trip['weigh_in_id']]);
    $rec = $stmt->fetch(PDO::FETCH_ASSOC);

    if ($rec && !empty($rec['recorded_by'])) {

        // ดึง signature + fullname ของผู้ชั่ง
        $stmt2 = $conn->prepare("
            SELECT fullname, signature_path 
            FROM users 
            WHERE username = :u
            LIMIT 1
        ");
        $stmt2->execute([':u' => $rec['recorded_by']]);
        $u = $stmt2->fetch(PDO::FETCH_ASSOC);

        if ($u) {
            $weigher_fullname = $u['fullname'];
            if (!empty($u['signature_path']) && file_exists($u['signature_path'])) {
                $weigher_signature = $u['signature_path'];
            }
        }
    }
}

if (!$trip) die("ไม่พบข้อมูล Trip");

// PRINT LOG
$printed_by = $_SESSION['username'] ?? 'system';
$print_time = date('Y-m-d H:i:s');
// ดึง fullname ของ user ที่ล็อกอิน
$user_fullname = '';

try {
    // ถ้าใน session มี user_id
    if (!empty($_SESSION['user_id'])) {
        $stmtUser = $conn->prepare("SELECT fullname FROM users WHERE id = :id LIMIT 1");
        $stmtUser->execute([':id' => $_SESSION['user_id']]);
    }
    // ถ้าไม่มี user_id ใช้ username แทน
    elseif (!empty($_SESSION['username'])) {
        $stmtUser = $conn->prepare("SELECT fullname FROM users WHERE username = :u LIMIT 1");
        $stmtUser->execute([':u' => $_SESSION['username']]);
    }

    if (!empty($stmtUser)) {
        $rowUser = $stmtUser->fetch(PDO::FETCH_ASSOC);
        if ($rowUser && !empty($rowUser['fullname'])) {
            $user_fullname = $rowUser['fullname'];
        }
    }
} catch (Exception $e) {
    // ถ้า error ไม่ต้องทำอะไร ปล่อยให้เป็นค่าว่าง
}


function upsert_print_logs($conn, $trip_id, $ticket_number, $printed_by, $print_time) {
    try {
        $up = $conn->prepare("
            INSERT INTO tickets (trip_id, ticket_number, printed_by, printed_at, print_count)
            VALUES (:t, :no, :by, :at, 1)
            ON DUPLICATE KEY UPDATE
                printed_by = VALUES(printed_by),
                printed_at = VALUES(printed_at),
                print_count = print_count + 1
        ");
        $up->execute([
            ':t'  => $trip_id,
            ':no' => $ticket_number,
            ':by' => $printed_by,
            ':at' => $print_time
        ]);

        $q  = $conn->prepare("SELECT id, print_count FROM tickets WHERE trip_id=:id");
        $q->execute([':id'=>$trip_id]);
        $tk = $q->fetch(PDO::FETCH_ASSOC);

        if ($tk) {
            $action = ((int)$tk['print_count'] === 1) ? 'first_print' : 'reprint';

            $lg = $conn->prepare("
                INSERT INTO ticket_print_logs (ticket_id, trip_id, printed_by, printed_at, print_action)
                VALUES (:tid, :trip, :by, NOW(), :ac)
            ");
            $lg->execute([
                ':tid'=>$tk['id'], ':trip'=>$trip_id, ':by'=>$printed_by, ':ac'=>$action
            ]);
        }
    } catch (Exception $e) {
        // เก็บหรือ log ข้อผิดพลาดได้ถ้าต้องการ
    }
}

upsert_print_logs($conn, $trip_id, $trip['ticket_number'], $printed_by, $print_time);


// Helpers
$thaiMonths = ['', 'มกราคม','กุมภาพันธ์','มีนาคม','เมษายน','พฤษภาคม','มิถุนายน',
               'กรกฎาคม','สิงหาคม','กันยายน','ตุลาคม','พฤศจิกายน','ธันวาคม'];

function pickDate($dt,$mode){
    if(!$dt)return '';
    global $thaiMonths;
    $d=new DateTime($dt);
    if($mode=='thai_short') return $d->format('d/m').'/'.($d->format('Y')+543);
    if($mode=='iso') return $d->format('Y-m-d');
    return $d->format('j').' '.$thaiMonths[$d->format('n')].' '.($d->format('Y')+543);
}
function fTime($dt){ return $dt?(new DateTime($dt))->format('H:i:s'):''; }
function fKg($x){
    return number_format((float)$x, 2, '.', ',');
}
function v($x){ return $x??''; }

// PREPARE VALUES
$dateMode = $ticket_settings['date_format'] ?? 'thai_long';
$useAssetsSignature = $ticket_settings['use_assets_signature'] ?? 'yes';

$weighInDT  = $trip['weigh_in_datetime']  ?: $trip['created_at'];
$weighOutDT = $trip['weigh_out_datetime'] ?: $trip['created_at'];

$weighInKg  = ($trip['gross_weight_in'] !== null) ? $trip['gross_weight_in'] : $trip['tare_weight'];
$weighOutKg = ($trip['gross_weight_out'] !== null) ? $trip['gross_weight_out'] : $trip['gross_weight'];
$netWeight  = $trip['net_weight'];

$mainDate = pickDate($weighOutDT,$dateMode);

$plate = v($trip['plate']);
$ticketNumber = v($trip['ticket_number']);
$productCode = v($trip['product_code']);
$productName = v($trip['product_name']);  // ✅ ชื่อสินค้า
$companyCode = v($trip['company_code']);
$companyName = v($trip['company_name']);   // ✅ ชื่อลูกค้า
$company_name  = $ticket_settings['company_name'] ?? 'บริษัท';
$company_addr  = $ticket_settings['address'] ?? '';
$company_phone = $ticket_settings['phone'] ?? '';

$sign_left_lbl  = $ticket_settings['signature_label_left']  ?? 'ผู้ชั่ง/ผู้ตรวจสอบ';
$sign_right_lbl = $ticket_settings['signature_label_right'] ?? 'ผู้ส่ง/ผู้รับสินค้า';

$logo_path = $assets['logo'] ?? null;

$asset_signature = $assets['signature'] ?? null;

$trip_left_path  = $trip['signature_left_path'] ?? null;
$trip_left_at    = $trip['signature_left_at'] ?? null;

$trip_right_path = $trip['signature_right_path'] ?? null;
$trip_right_at   = $trip['signature_right_at'] ?? null;

// LEFT SIGNATURE
if (!empty($trip_left_path) && file_exists($trip_left_path)) {
    
    // ใช้ลายเซ็นแบบเซ็นสดจากหน้าจอ
    $left_img  = $trip_left_path;
    $left_date = pickDate($trip_left_at, $dateMode);

} elseif ($useAssetsSignature === 'yes' && $weigher_signature) {

    // ใช้ลายเซ็นของผู้ชั่งตาม profile
    $left_img  = $weigher_signature;
    $left_date = pickDate($weighOutDT, $dateMode);

} else {

    // ไม่มีลายเซ็น
    $left_img  = null;
    $left_date = '....................................';
}

// RIGHT SIGNATURE (no fallback)
if (!empty($trip_right_path) && file_exists($trip_right_path)) {
    $right_img = $trip_right_path;
    $right_date = pickDate($trip_right_at,$dateMode);
} else {
    $right_img = null;
    $right_date = '....................................';
}

// HTML CONTENT
ob_start();
?>
<html>
<head>
<style>
body { font-family: 'thsarabunnew'; font-size: 14pt; margin:0; padding:0; }
.wrapper {
    width: 190mm;
    padding: 1mm 12mm 0mm 12mm;
}

.header { text-align:center; margin-bottom:8mm; }
.header img { max-width:22mm; height:auto; }

.subtable { width:100%; margin-bottom:6mm; }
.subtable td { padding:2.5px 0; font-size:16pt; }

.table-data {
    width: 100%;
    border-collapse: collapse;
    margin-bottom:5mm;
}
.table-data th, .table-data td {
    border: 0.5px solid #000;
    padding: 4px 6px;
    font-size: 14pt;
}
.table-data th { background:#f0f0f0; text-align:center; }

.sign-box {
    width:49%;
    display:inline-block;
    text-align:center;
    vertical-align:top;
}
.sign-img { height:22mm; margin-bottom:2mm; }
.sign-img img { max-height:22mm; max-width:100%; }
.placeholder {
    width:55%;
    height:70%;
    border:1px dashed #aaa;
    margin:0 auto 3mm;
}
</style>
</head>

<body>
<div class="wrapper">

    <table style="width:100%; margin-bottom:1mm;">
        <tr>
            <!-- LOGO (3.5) -->
            <td style="width:27%; text-align:left; vertical-align:middle;">
                <?php if ($logo_path): ?>
                    <img src="<?= $logo_path ?>" style="width:34mm; height:auto;">
                <?php endif; ?>
            </td>

            <!-- COMPANY (5) -->
            <td style="width:46%; text-align:center; vertical-align:middle;">
                <div style="font-size:18pt; font-weight:bold;"><?= htmlspecialchars($company_name) ?></div>
                <div style="font-size:12pt;"><?= nl2br(htmlspecialchars($company_addr)) ?></div>
                <div style="font-size:12pt;"><?= htmlspecialchars($company_phone) ?></div>
                <br>
                <div style="font-size:18pt; font-weight:bold; margin-top:1mm;">ใบชั่งน้ำหนัก</div>
            </td>

            <!-- NUMBER (3.5) -->
            <td style="width:27%; text-align:right; vertical-align:middle;">
                <div style="font-size:14pt; font-weight:bold;">ลำดับที่ <?= htmlspecialchars($ticketNumber) ?></div>
            </td>
        </tr>
    </table>


    <table class="subtable">
        <tr>
            <td style="width:13mm;"><strong>วันที่ชั่ง</strong></td>
            <td style="width:3mm;">:</td>
            <td><?= htmlspecialchars($mainDate) ?></td>

            <td style="width:13mm;"><strong>ทะเบียนรถ</strong></td>
            <td style="width:3mm;">:</td>
            <td><?= htmlspecialchars($plate) ?></td>
        </tr>

        <tr>
            <td><strong>รหัสสินค้า</strong></td>
            <td>:</td>
            <td><?= htmlspecialchars($productCode) ?></td>

            <td><strong>รหัสลูกค้า</strong></td>
            <td>:</td>
            <td><?= htmlspecialchars($companyCode) ?></td>
        </tr>

        <tr>
            <td><strong>ชื่อสินค้า</strong></td>
            <td>:</td>
            <td><?= htmlspecialchars($productName) ?></td>

            <td><strong>ชื่อลูกค้า</strong></td>
            <td>:</td>
            <td><?= htmlspecialchars($companyName) ?></td>
        </tr>
    </table>

    <table class="table-data">
        <thead>
            <tr>
                <th>รายการ</th>
                <th>ทะเบียนรถ</th>
                <th>วันที่</th>
                <th>เวลา</th>
                <th>น้ำหนัก (กก.)</th>
            </tr>
        </thead>
        <tbody>
            <tr>
                <td style="border-bottom:none;">น้ำหนักชั่งเข้า</td>
                <td style="text-align:center; border-bottom:none;"><?= $plate ?></td>
                <td style="text-align:center; border-bottom:none;"><?= pickDate($weighInDT,$dateMode) ?></td>
                <td style="text-align:center; border-bottom:none;"><?= fTime($weighInDT) ?></td>
                <td style="text-align:right; border-bottom:none;"><?= fKg($weighInKg) ?></td>
            </tr>
            <tr>
                <td style="border-top:none;">น้ำหนักชั่งออก</td>
                <td style="text-align:center; border-top:none;"><?= $plate ?></td>
                <td style="text-align:center; border-top:none;"><?= pickDate($weighOutDT,$dateMode) ?></td>
                <td style="text-align:center; border-top:none;"><?= fTime($weighOutDT) ?></td>
                <td style="text-align:right; border-top:none;"><?= fKg($weighOutKg) ?></td>
            </tr>
            <tr>
                <td colspan="4" 
                    style="text-align:right; border:none !important; font-size:18pt;">
                    <strong>น้ำหนักสุทธิ</strong>
                </td>
                <td style="text-align:right; font-size:18pt;"><strong><?= fKg($netWeight) ?></strong></td>
            </tr>
        </tbody>
    </table>

    <table style="width:100%; margin-top:1mm;">
    <tr>

        <!-- LEFT -->
        <td style="width:50%; vertical-align:top;">

            <table style="width:100%; border-collapse:collapse; text-align:center;">
                <tr>
                    <!-- กล่องลายเซ็น สูงคงที่ -->
                    <td style="height:26mm;">
                        <?php if ($left_img): ?>
                            <img src="<?= $left_img ?>" style="height:23mm;">
                        <?php else: ?>
                            <div style="width:70%; height:23mm; border:1px dashed #aaa; margin:0 auto;"></div>
                        <?php endif; ?>
                    </td>
                </tr>

                <!-- แถวชื่อผู้ใช้แบบ subtable -->
                <tr>
                    <td style="text-align:center;">
                        <table style="margin: 0 auto; border-collapse:collapse;">
                            <tr>
                                <td><strong><?= htmlspecialchars($sign_left_lbl) ?></strong></td>
                                <td style="width:3mm;"><strong>:</strong></td>
                                <td><?= htmlspecialchars($weigher_fullname ?: 'ไม่พบข้อมูลผู้ชั่ง') ?></td>
                            </tr>
                        </table>
                    </td>
                </tr>

                <tr>
                    <td>วันที่ : <?= pickDate($weighInDT, $dateMode) ?></td>
                </tr>
            </table>
        </td>


        <!-- RIGHT -->
        <td style="width:50%; vertical-align:top;">

            <table style="width:100%; border-collapse:collapse; text-align:center;">
                <tr>
                    <td style="height:26mm;">
                        <?php if ($right_img): ?>
                            <img src="<?= $right_img ?>" style="height:23mm;">
                        <?php else: ?>
                            <div style="width:70%; height:23mm; border:1px dashed #aaa; margin:0 auto;"></div>
                        <?php endif; ?>
                    </td>
                </tr>

                <tr>
                    <td style="text-align:center;">
                        <table style="margin: 0 auto; border-collapse:collapse;">
                            <tr>
                                <td><strong><?= htmlspecialchars($sign_right_lbl) ?></strong></td>
                                <td style="width:3mm;"><strong>:</strong></td>
                                <td><?= htmlspecialchars("          ") ?></td>
                            </tr>
                        </table>
                    </td>
                </tr>

                <tr>
                    <td>วันที่ : <?= $right_date ?></td>
                </tr>
            </table>

        </td>

    </tr>
</table>



</div>
</body>
</html>
<?php
$html = ob_get_clean();

// ⚡ CREATE PDF (A5 LANDSCAPE)
function create_pdf_and_output($html, $trip_id, $ticketNumber) {
    $mpdf = new \Mpdf\Mpdf([
        'mode' => 'utf-8',
        'format' => 'A5',
        'orientation' => 'L',
        'margin_left' => 5,
        'margin_right' => 5,
        'margin_top' => 5,
        'margin_bottom' => 5,
        'fontDir' => [__DIR__ . '/vendor/mpdf/mpdf/ttfonts'],
        'fontdata' => [
            'thsarabunnew' => [
                'R'=>'THSarabunNew.ttf',
                'B'=>'THSarabunNew Bold.ttf',
                'I'=>'THSarabunNew Italic.ttf',
                'BI'=>'THSarabunNew BoldItalic.ttf',
            ],
        ],
        'default_font' => 'thsarabunnew',
    ]);

    $mpdf->WriteHTML($html);

    // ⬅⬅ บันทึก PDF ลงโฟลเดอร์ก่อน
    save_pdf_to_storage($mpdf, $trip_id, $ticketNumber);

    // ⬅⬅ แล้วค่อยแสดงผล
    $mpdf->Output("ticket-$trip_id.pdf", "I");
}

function safeFileName($name) {
    return preg_replace('/[^A-Za-z0-9_\-]/', '_', $name);
}

function save_pdf_to_storage($mpdf, $trip_id, $ticketNumber) {

    // ปีไทย
    $year  = (int)date('Y') + 543;
    $month = date('m');

    $base = __DIR__ . "/img/tickets/$year/$month";
    if (!is_dir($base)) {
        mkdir($base, 0777, true);
    }

    // ตั้งชื่อไฟล์
    $safeName = safeFileName($ticketNumber);
    $pdfPath  = "$base/{$safeName}.pdf";

    // บันทึก PDF ลงไฟล์
    $mpdf->Output($pdfPath, "F"); 

    return $pdfPath;
}

create_pdf_and_output($html, $trip_id, $ticketNumber);
