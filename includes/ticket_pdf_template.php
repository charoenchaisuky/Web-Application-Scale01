<!DOCTYPE html>
<html>
<head>
<style>
body {
    font-family: 'thsarabunnew';
    font-size:14pt;
    margin:0;
    padding:0;
}

/* ===== PAGE WRAPPER ===== */
.wrapper {
    width:190mm;
    height:138mm;              /* A5 landscape */
    padding:1mm 12mm 0mm 12mm;
    box-sizing:border-box;
}

/* ===== CONTENT ===== */
.subtable { width:100%; margin-bottom:6mm; }
.subtable td { padding:2.5px 0; font-size:16pt; }

.table-data {
    width:100%;
    border-collapse:collapse;
    margin-bottom:4mm;
}
.table-data th, .table-data td {
    border:0.5px solid #000;
    padding:4px 6px;
    font-size:14pt;
}
.table-data th {
    background:#f0f0f0;
    text-align:center;
}

/* ===== SIGNATURE (FIXED & MPDF SAFE) ===== */
.footer-signature {
    width:100%;
    margin-top:2mm;
    page-break-inside:avoid;        /* 🔒 ห้ามแตกหน้า */
}

.sign-col {
    width:50%;
    vertical-align:top;
    page-break-inside:avoid;
}

.sign-box {
    height:26mm;                   /* 🔒 ล็อกตำแหน่ง */
    text-align:center;
    overflow:hidden;               /* 🔒 กันรูปดัน */
}

.sign-box img {
    max-height:23mm !important;
    max-width:60mm !important;
    height:auto;
    width:auto;
    display:block;
    margin:0 auto;
}

.sign-placeholder {
    width:70%;
    height:23mm;
    border:1px dashed #aaa;
    margin:0 auto;
}

.sign-text {
    text-align:center;
}
</style>
</head>

<body>
<div class="wrapper">

<!-- ================= HEADER ================= -->
<table style="width:100%; margin-bottom:1mm;">
<tr>
    <td style="width:27%; text-align:left;">
        <?php if ($logo_path): ?>
            <img src="<?= $logo_path ?>" style="width:34mm;">
        <?php endif; ?>
    </td>

    <td style="width:46%; text-align:center;">
        <div style="font-size:18pt;font-weight:bold;">
            <?= htmlspecialchars($company_name) ?>
        </div>
        <div style="font-size:12pt;">
            <?= nl2br(htmlspecialchars($company_addr)) ?>
        </div>
        <div style="font-size:12pt;">
            <?= htmlspecialchars($company_phone) ?>
        </div>
        <br>
        <div style="font-size:18pt;font-weight:bold;">ใบชั่งน้ำหนัก</div>
    </td>

    <td style="width:27%; text-align:right;">
        <div style="font-size:14pt;font-weight:bold;">
            ลำดับที่ <?= htmlspecialchars($ticketNumber) ?>
        </div>
    </td>
</tr>
</table>

<!-- ================= INFO ================= -->
<table class="subtable">
<tr>
    <td style="width:13mm;"><strong>วันที่ชั่ง</strong></td>
    <td style="width:3mm;">:</td>
    <td><?= $mainDate ?></td>

    <td style="width:13mm;"><strong>ทะเบียนรถ</strong></td>
    <td style="width:3mm;">:</td>
    <td><?= $plate ?></td>
</tr>

<tr>
    <td><strong>รหัสสินค้า</strong></td><td>:</td>
    <td><?= $productCode ?></td>

    <td><strong>รหัสลูกค้า</strong></td><td>:</td>
    <td><?= $companyCode ?></td>
</tr>

<tr>
    <td><strong>ชื่อสินค้า</strong></td><td>:</td>
    <td><?= $productName ?></td>

    <td><strong>ชื่อลูกค้า</strong></td><td>:</td>
    <td><?= $companyName ?></td>
</tr>
</table>

<!-- ================= TABLE ================= -->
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
    <td style="text-align:center;border-bottom:none;"><?= $plate ?></td>
    <td style="text-align:center;border-bottom:none;"><?= pickDate($weighInDT,$dateMode) ?></td>
    <td style="text-align:center;border-bottom:none;"><?= fTime($weighInDT) ?></td>
    <td style="text-align:right;border-bottom:none;"><?= fKg($weighInKg) ?></td>
</tr>

<tr>
    <td style="border-top:none;">น้ำหนักชั่งออก</td>
    <td style="text-align:center;border-top:none;"><?= $plate ?></td>
    <td style="text-align:center;border-top:none;"><?= pickDate($weighOutDT,$dateMode) ?></td>
    <td style="text-align:center;border-top:none;"><?= fTime($weighOutDT) ?></td>
    <td style="text-align:right;border-top:none;"><?= fKg($weighOutKg) ?></td>
</tr>

<tr>
    <td colspan="4" style="text-align:right;border:none;font-size:18pt;">
        <strong>น้ำหนักสุทธิ</strong>
    </td>
    <td style="text-align:right;font-size:18pt;">
        <strong><?= fKg($netWeight) ?></strong>
    </td>
</tr>
</tbody>
</table>

<!-- ================= SIGNATURE ================= -->
<table class="footer-signature">
<tr>

<!-- LEFT -->
<td class="sign-col">
    <table style="width:100%;">
        <tr>
            <td class="sign-box">
                <?php if (!empty($left_img) && file_exists($left_img)): ?>
                    <img src="<?= $left_img ?>"
                         width="30mm"
     height="20mm"
     style="object-fit:contain; display:block; margin:0 auto;">
                    
                <?php else: ?>
                    <div class="sign-placeholder"></div>
                <?php endif; ?>
            </td>
        </tr>
        <tr>
            <td class="sign-text">
                <strong><?= htmlspecialchars($sign_left_lbl) ?></strong>
                <?= htmlspecialchars($weigher_fullname ?? '') ?>
            </td>
        </tr>
        <tr>
            <td class="sign-text">
                วันที่ : <?= pickDate($weighInDT,$dateMode) ?>
            </td>
        </tr>
    </table>
</td>

<!-- RIGHT -->
<td class="sign-col">
    <table style="width:100%;">
        <tr>
            <td class="sign-box">
                <?php if (!empty($right_img) && file_exists($right_img)): ?>
                    <img src="<?= $right_img ?>"
                         width="30mm"
     height="20mm"
     style="object-fit:contain; display:block; margin:0 auto;">
                <?php else: ?>
                    <div class="sign-placeholder"></div>
                <?php endif; ?>
            </td>
        </tr>
        <tr>
            <td class="sign-text">
                <strong><?= htmlspecialchars($sign_right_lbl) ?></strong>
            </td>
        </tr>
        <tr>
            <td class="sign-text">
                วันที่ : <?= $right_date ?>
            </td>
        </tr>
    </table>
</td>

</tr>
</table>

</div>
</body>
</html>
