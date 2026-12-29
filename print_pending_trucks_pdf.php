<?php
require_once __DIR__ . '/includes/auth_guard.php';
require_once __DIR__ . '/services/api/lib.php';
require_once __DIR__ . '/vendor/autoload.php';
date_default_timezone_set('Asia/Bangkok');

/* ==== Database ==== */
$conn = require_db();
$conn->exec("SET time_zone = '+7:00';");

$sql = "
SELECT
    t.plate,
    win.created_at AS weigh_in_datetime,
    t.gross_weight_in,
    c.name AS company_name,
    p.name AS product_name
FROM trips t
LEFT JOIN companies c ON c.id = t.company_id
LEFT JOIN products p ON p.id = t.product_id
LEFT JOIN weigh_reads win ON win.id = t.weigh_in_id
WHERE t.status = 'open'
ORDER BY t.created_at DESC, t.id DESC
";
$stmt = $conn->query($sql);
$rows = $stmt ? $stmt->fetchAll(PDO::FETCH_ASSOC) : [];

function fmtDateTH($ts)
{
    return $ts ? (new DateTime($ts))->format('d/m/') . ((int)(new DateTime($ts))->format('Y') + 543) : '';
}
function fmtTime($ts)
{
    return $ts ? (new DateTime($ts))->format('H:i:s') : '';
}
function fmtNum($n)
{
    return is_numeric($n) ? number_format((float)$n, 3) : '';
}

$totalCount = count($rows);
$totalGross = array_sum(array_map(fn($r) => (float)($r['gross_weight_in'] ?? 0), $rows));
$printedAt = (new DateTime())->format('d/m/') . (date('Y') + 543) . ' ' . date('H:i:s');

/* ==== HTML ==== */
ob_start();
$logoPath = __DIR__ . '/img/logo.png';
$logoData = base64_encode(file_get_contents($logoPath));  
?>
<!DOCTYPE html>
<html lang="th">

<head>
    <meta charset="UTF-8">
    <style>
        body {
            font-family: 'thsarabunnew', sans-serif;
            font-size: 14pt;
            line-height: 1.45;
            margin: 0;
            padding: 0;
        }

        /* ===== ส่วนหัวรายงาน ===== */
        .header-table {
            width: 100%;
            border-collapse: collapse;
            margin-bottom: 10mm;
            border-bottom: 1px solid #000;
        }

        .header-table td {
            padding-bottom: 6mm;
            padding-top: 0;
            padding-left: 0;
            padding-right: 0;
            border: none;
            vertical-align: top;
        }

        /* ✅ ข้อมูลบริษัท - ใช้ padding-top เพื่อกำหนดระยะห่างใต้โลโก้ */
        .company-info {
            text-align: left;
            padding-top: 5px; /* ใช้ padding-top เพื่อสร้างระยะห่างใต้โลโก้แทน margin */
            display: block;
        }

        .company-name-th {
            font-size: 16pt;
            font-weight: 700;
            /* ไม่มี margin-top ที่ขัดแย้งแล้ว */
        }

        .company-address {
            font-size: 10.5pt;
            line-height: 1.3;
            color: #333;
        }

        /* ✅ รายละเอียดรายงาน */
        .report-info {
            text-align: right;
            font-size: 11pt; 
        }

        .report-info .title {
            font-size: 15pt;
            font-weight: 700;
        }

        .report-info .meta {
            font-size: 10pt;
            color: #444;
        }

        /* ===== ตารางข้อมูล - คงเดิม ===== */
        table {
            width: 100%;
            border-collapse: collapse;
            table-layout: fixed;
            margin-top: 4mm;
        }

        th,
        td {
            border: 0.8px solid #000;
            padding: 6px 8px;
            vertical-align: middle;
            word-break: break-word;
        }

        th {
            background: #f4f4f4;
            text-align: center;
            font-weight: 700;
            font-size: 13pt;
        }

        td {
            font-size: 14pt;
        }

        .text-center {
            text-align: center;
        }

        .text-right {
            text-align: right;
        }

        /* ===== ส่วนท้าย (ลายเซ็น) - ใช้ padding และลบ margin ขัดแย้งออกแล้ว */
        .sign-table {
            width: 100%;
            border-collapse: collapse;
            margin-top: 15mm;   /* ✅ ใช้ margin-top ได้เลยเพราะอยู่หลังตารางหลัก */
            text-align: center;
        }
        .sign-table td {
            width: 33.33%;
            border: none;
            padding: 0;
            vertical-align: top;
        }
        .sign-line {
            border-top: 1px solid #000;
            width: 80%;
            margin: 0 auto 6px auto;
        }
        .sign-role {
            font-size: 12pt;
            font-weight: 700;
        }
        .sign-date {
            font-size: 11pt;
            color: #555;
        }

    </style>
</head>

<body>

    <table class="header-table">
        <tr>
            <td style="width:65%; text-align: left;">
                <img src="<?= $logoPath ?>" width="90" height="auto" style="object-fit:contain;">
                <div class="company-info"> 
                    <div class="company-name-th">บริษัท กกกกกกกกก จำกัด</div>
                    <div class="company-address">
                        11/1 ม.1 ถ.กกก ต.กกกก อ.กกกก จ.สมุทรปราการ 10540
                    </div>
                </div>
            </td>
            <td style="width:35%;" class="report-info">
                <div class="title">รายการรถค้างชั่ง (Pending Trucks)</div>
                <div class="meta">พิมพ์เมื่อ: <?= htmlspecialchars($printedAt) ?></div>
                <div><strong>จำนวนคัน:</strong> <?= number_format($totalCount) ?></div>
                <div><strong>น้ำหนักรวมเข้า:</strong> <?= number_format($totalGross, 3) ?> กก.</div>
            </td>
        </tr>
    </table>

    <table autosize="1">
        <thead>
            <tr>
                <th>ทะเบียนรถ</th>
                <th>วันที่เข้า</th>
                <th>เวลาเข้า</th>
                <th>บริษัท</th>
                <th>สินค้า</th>
                <th>น้ำหนักเข้า (กก.)</th>
            </tr>
        </thead>
        <tbody>
            <?php if (!$rows): ?>
                <tr>
                    <td colspan="6" class="text-center">ไม่มีรายการค้างชั่ง</td>
                </tr>
            <?php else: foreach ($rows as $r): ?>
                <tr>
                    <td><strong><?= htmlspecialchars($r['plate']) ?></strong></td>
                    <td class="text-center"><?= fmtDateTH($r['weigh_in_datetime']) ?></td>
                    <td class="text-center"><?= fmtTime($r['weigh_in_datetime']) ?></td>
                    <td><?= htmlspecialchars($r['company_name'] ?? '') ?></td>
                    <td><?= htmlspecialchars($r['product_name'] ?? '') ?></td>
                    <td class="text-right"><?= fmtNum($r['gross_weight_in']) ?></td>
                </tr>
            <?php endforeach;
            endif; ?>
        </tbody>
    </table>

    <table class="sign-table">
        <tr>
            <td>
                <div class="sign-box">
                    <div class="sign-line"></div>
                    <div class="sign-role">ผู้จัดทำ</div>
                    <div class="sign-date">วันที่ ....../....../......</div>
                </div>
            </td>
            <td>
                <div class="sign-box">
                    <div class="sign-line"></div>
                    <div class="sign-role">ผู้ตรวจสอบ</div>
                    <div class="sign-date">วันที่ ....../....../......</div>
                </div>
            </td>
            <td>
                <div class="sign-box">
                    <div class="sign-line"></div>
                    <div class="sign-role">ผู้อนุมัติ</div>
                    <div class="sign-date">วันที่ ....../....../......</div>
                </div>
            </td>
        </tr>
    </table>

</body>

</html>
<?php
$html = ob_get_clean();

/* ==== สร้าง PDF - ลบอักขระแปลกปลอมออกแล้ว ==== */
try {
    $format = strtoupper($_GET['format'] ?? 'A4');
    $orient = strtoupper($_GET['orient'] ?? 'P');

    $defaultConfig = (new Mpdf\Config\ConfigVariables())->getDefaults();
    $fontDirs = $defaultConfig['fontDir'];
    $defaultFontConfig = (new Mpdf\Config\FontVariables())->getDefaults();
    $fontData = $defaultFontConfig['fontdata'];

    $mpdf = new \Mpdf\Mpdf([
        'mode' => 'utf-8',
        'format' => $format,
        'orientation' => $orient,
        'fontDir' => array_merge($fontDirs, [
            __DIR__ . '/vendor/mpdf/mpdf/ttfonts',
        ]),
        'fontdata' => $fontData + [
            'thsarabunnew' => [
                'R' => 'THSarabunNew.ttf',
                'B' => 'THSarabunNew Bold.ttf',
                'I' => 'THSarabunNew Italic.ttf',
                'BI' => 'THSarabunNew BoldItalic.ttf',
            ],
        ],
        'default_font' => 'thsarabunnew',
        'enable_flex' => true,
    ]);

    $mpdf->SetTitle('รายการรถค้างชั่ง');
    $mpdf->SetAuthor('Scale System');
    $mpdf->SetFooter('หน้า {PAGENO} / {nb}');
    $mpdf->WriteHTML($html);
    $mpdf->Output('Pending_Trucks_Report.pdf', 'I');
} catch (Exception $e) {
    echo "PDF Error: " . $e->getMessage();
}