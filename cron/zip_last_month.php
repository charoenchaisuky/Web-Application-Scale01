<?php
$baseDir = __DIR__ . "/../img/tickets";

// ปี/เดือนปัจจุบัน (พ.ศ.)
$curYear  = (int)date('Y') + 543;
$curMonth = date('m');

// เดือนก่อนหน้า
$lastMonth = $curMonth - 1;
$lastYear  = $curYear;

if ($lastMonth == 0) {
    $lastMonth = 12;
    $lastYear--;
}

$targetFolder = "$baseDir/$lastYear/" . str_pad($lastMonth, 2, '0', STR_PAD_LEFT);

// ไม่มีโฟลเดอร์
if (!is_dir($targetFolder)) {
    die("ไม่มีไฟล์ของเดือนก่อนหน้า\n");
}

// output ZIP
$zipName = __DIR__ . "/../img/tickets_zip/{$lastYear}{$lastMonth}.zip";

if (!is_dir(dirname($zipName))) {
    mkdir(dirname($zipName), 0777, true);
}

$zip = new ZipArchive;

if ($zip->open($zipName, ZipArchive::CREATE | ZipArchive::OVERWRITE) === TRUE) {

    // อ่านเฉพาะไฟล์ในโฟลเดอร์ (ไม่มี sub-folder)
    $files = scandir($targetFolder);

    foreach ($files as $f) {
        if (in_array($f, ['.', '..'])) continue;

        $filePath = "$targetFolder/$f";

        if (!is_file($filePath)) continue;

        // เพิ่มไฟล์โดยใช้ชื่อไฟล์จริง 100%
        $zip->addFile($filePath, $f);
    }

    $zip->close();
    echo "ZIP สำเร็จ → $zipName\n";

} else {
    echo "ZIP ไม่สำเร็จ\n";
}
