<?php
require_once 'includes/auth_guard.php';
require_once __DIR__ . '/services/api/lib.php';
require_once __DIR__ . '/vendor/autoload.php';

if (session_status() === PHP_SESSION_NONE) session_start();
$conn = require_db();

/* ===============================
   รับ IDs
================================ */
$ids = $_GET['trip_ids'] ?? [];

$ids = array_filter(array_map('intval', (array)$ids));

if (!$ids) {
    die('No trip ids');
}

/* ===============================
   SETTINGS
================================ */
$ticket_settings = $conn->query("SELECT * FROM ticket_settings LIMIT 1")
    ->fetch(PDO::FETCH_ASSOC) ?: [];

$assets = [];
$q = $conn->query("
    SELECT type, file_path
    FROM system_assets
    WHERE is_active = 1 AND category = 'ticket'
");
foreach ($q->fetchAll(PDO::FETCH_ASSOC) as $r) {
    $assets[$r['type']] = $r['file_path'];
}

$company_name  = $ticket_settings['company_name'] ?? '';
$company_addr  = $ticket_settings['address'] ?? '';
$company_phone = $ticket_settings['phone'] ?? '';

$sign_left_lbl  = $ticket_settings['signature_label_left'] ?? 'ผู้ชั่ง';
$sign_right_lbl = $ticket_settings['signature_label_right'] ?? 'ลูกค้า';

$logo_path = $assets['logo'] ?? null;
$dateMode  = $ticket_settings['date_format'] ?? 'thai_long';
$useAssetsSignature = $ticket_settings['use_assets_signature'] ?? 'yes';

/* ===============================
   Helpers (เหมือน print_ticket_pdf.php)
================================ */
$thaiMonths = [
    '', 'มกราคม','กุมภาพันธ์','มีนาคม','เมษายน','พฤษภาคม','มิถุนายน',
    'กรกฎาคม','สิงหาคม','กันยายน','ตุลาคม','พฤศจิกายน','ธันวาคม'
];

function pickDate($dt, $mode = 'thai_long'){
    global $thaiMonths;
    if (!$dt) return '';
    $d = new DateTime($dt);
    if ($mode === 'thai_short') {
        return $d->format('d/m') . '/' . ($d->format('Y') + 543);
    }
    return $d->format('j').' '.$thaiMonths[(int)$d->format('n')].' '.($d->format('Y') + 543);
}
function fTime($dt){
    return $dt ? (new DateTime($dt))->format('H:i:s') : '';
}
function fKg($x){
    return number_format((float)$x, 2, '.', ',');
}
function v($x){
    return $x ?? '';
}

/* ===============================
   mPDF (สร้างครั้งเดียว)
================================ */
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
            'R'  => 'THSarabunNew.ttf',
            'B'  => 'THSarabunNew Bold.ttf',
            'I'  => 'THSarabunNew Italic.ttf',
            'BI' => 'THSarabunNew BoldItalic.ttf',
        ],
    ],
    'default_font' => 'thsarabunnew',
]);

// ❗ ตัวนี้คือหัวใจ
$mpdf->SetAutoPageBreak(false);
$firstPage = true;

/* ===============================
   Loop ทีละ Trip
================================ */
foreach ($ids as $trip_id) {

    $stmt = $conn->prepare("
        SELECT 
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
        WHERE t.id = :id AND t.status = 'completed'
    ");
    $stmt->execute([':id' => $trip_id]);
    $trip = $stmt->fetch(PDO::FETCH_ASSOC);
    if (!$trip) continue;

    /* ===== ดึงข้อมูลผู้ชั่ง (เหมือน print_ticket_pdf.php) ===== */
    $weigher_fullname  = '';
    $weigher_signature = null;

    if (!empty($trip['weigh_in_id'])) {
        $qW = $conn->prepare("SELECT recorded_by FROM weigh_reads WHERE id = :id LIMIT 1");
        $qW->execute([':id' => $trip['weigh_in_id']]);
        $rec = $qW->fetch(PDO::FETCH_ASSOC);

        if ($rec && !empty($rec['recorded_by'])) {
            $qU = $conn->prepare("
                SELECT fullname, signature_path
                FROM users
                WHERE username = :u
                LIMIT 1
            ");
            $qU->execute([':u' => $rec['recorded_by']]);
            $u = $qU->fetch(PDO::FETCH_ASSOC);

            if ($u) {
                $weigher_fullname = $u['fullname'] ?? '';
                if (!empty($u['signature_path']) && file_exists($u['signature_path'])) {
                    $weigher_signature = $u['signature_path'];
                }
            }
        }
    }

    /* ===== Prepare values ===== */
    $weighInDT  = $trip['weigh_in_datetime']  ?: $trip['created_at'];
    $weighOutDT = $trip['weigh_out_datetime'] ?: $trip['created_at'];

    $weighInKg  = $trip['gross_weight_in']  ?? $trip['tare_weight'];
    $weighOutKg = $trip['gross_weight_out'] ?? $trip['gross_weight'];
    $netWeight  = $trip['net_weight'];

    $mainDate = pickDate($weighOutDT, $dateMode);

    $plate        = v($trip['plate']);
    $ticketNumber = v($trip['ticket_number']);
    $productCode  = v($trip['product_code']);
    $productName  = v($trip['product_name']);
    $companyCode  = v($trip['company_code']);
    $companyName  = v($trip['company_name']);

    /* ===== LEFT SIGNATURE (เหมือน print_ticket_pdf.php) ===== */
    if (!empty($trip['signature_left_path']) && file_exists($trip['signature_left_path'])) {
        $left_img  = $trip['signature_left_path'];
        $left_date = pickDate($trip['signature_left_at'], $dateMode);
    }
    elseif ($useAssetsSignature === 'yes' && $weigher_signature) {
        $left_img  = $weigher_signature;
        $left_date = pickDate($weighOutDT, $dateMode);
    }
    else {
        $left_img  = null;
        $left_date = '....................................';
    }

    /* ===== RIGHT SIGNATURE ===== */
    if (!empty($trip['signature_right_path']) && file_exists($trip['signature_right_path'])) {
        $right_img  = $trip['signature_right_path'];
        $right_date = pickDate($trip['signature_right_at'], $dateMode);
    } else {
        $right_img  = null;
        $right_date = '....................................';
    }

    if (!$firstPage) {
        $mpdf->AddPage();
    }
    $firstPage = false;

    ob_start();
    include __DIR__ . '/includes/ticket_pdf_template.php';
    $mpdf->WriteHTML(ob_get_clean());
}

/* ===============================
   Output
================================ */
$mpdf->Output('tickets_batch.pdf', 'I');
exit;
