<?php
require_once __DIR__ . '/auth_guard.php';
// กำหนดตัวแปรสำหรับชื่อหน้าเริ่มต้น ถ้าไม่ได้มีการกำหนดจากไฟล์ที่เรียก
if (!isset($page_title)) {
    $page_title = 'ระบบชั่งน้ำหนักรถบรรทุก';
}
?>
<!DOCTYPE html>
<html lang="th">
<head>

    <meta charset="utf-8">
    <meta http-equiv="X-UA-Compatible" content="IE=edge">
    <meta name="viewport" content="width=device-width, initial-scale=1, shrink-to-fit=no">
    <meta name="description" content="ระบบจัดการและชั่งน้ำหนักรถบรรทุก">
    <meta name="author" content="Truck Weighing System">
    
    <title><?php echo $page_title; ?> | EF-Scale</title>

    <!-- Custom fonts for this template (Font Awesome)-->
    <link rel="icon" type="image/png" href="img/logo/logo.png">
    <link rel="shortcut icon" type="image/png" href="img/logo.png">

    <link href="vendor/fontawesome-free/css/all.min.css" rel="stylesheet" type="text/css">
    <link
        href="https://fonts.googleapis.com/css?family=Nunito:200,200i,300,300i,400,400i,600,600i,700,700i,800,800i,900,900i"rel="stylesheet">
    <link href="https://fonts.googleapis.com/css2?family=Sarabun:wght@400;700;900&display=swap" rel="stylesheet">
    <!-- Custom styles for this template (SB Admin 2 CSS)-->
    <link href="vendor/sb-admin-2/sb-admin-2.min.css" rel="stylesheet">
    <!-- Custom styles for Project (customstyle.css)-->
    <link href="custom/css/customstyle.css" rel="stylesheet">
    <link href="vendor/datatables/dataTables.bootstrap4.min.css" rel="stylesheet">
    <!-- ธีมหน้าตา: ลบบรรทัดนี้ = กลับเป็นหน้าตาเดิม -->
    <link href="custom/css/theme.css?v=20261229" rel="stylesheet" media="screen">

</head>
<body id="page-top">

    <!-- Page Wrapper -->
    <div id="wrapper">
    <!-- ส่วนต่อไปจะเป็นการ include sidebar.php -->