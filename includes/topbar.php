<?php 
require_once __DIR__ . '/auth_guard.php';
// โค้ดนี้สันนิษฐานว่าได้เรียกใช้ require_once __DIR__ . '/auth_guard.php'; ในไฟล์หลัก (เช่น dashboard.php) แล้ว
// และตัวแปร $_SESSION['fullname'] และ $_SESSION['username'] ถูกตั้งค่าไว้แล้ว
$display_name = isset($_SESSION['fullname']) ? htmlspecialchars($_SESSION['fullname']) : 'Guest User';
$display_username = isset($_SESSION['username']) ? htmlspecialchars($_SESSION['username']) : 'guest';
?>

<div id="content-wrapper" class="d-flex flex-column">

    <div id="content">

        <nav class="navbar navbar-expand navbar-light bg-white topbar mb-4 static-top shadow">

            <button id="sidebarToggleTop" class="btn btn-link d-md-none rounded-circle mr-3">
                <i class="fa fa-bars"></i>
            </button>

            <ul class="navbar-nav ml-auto">

                <li class="nav-item dropdown no-arrow">
                    <a class="nav-link dropdown-toggle" href="#" id="userDropdown" role="button"
                        data-toggle="dropdown" aria-haspopup="true" aria-expanded="false">
                        <span class="mr-2 d-none d-lg-inline text-gray-600 small">
                            <?php echo $display_name; ?> (<?php echo $display_username; ?>)
                        </span>
                        <img class="img-profile rounded-circle"
                            src="<?= $_SESSION['profile_image'] ?? 'img/undraw_profile.svg' ?>">
                    </a>
                    <div class="dropdown-menu dropdown-menu-right shadow animated--grow-in"
                        aria-labelledby="userDropdown">
                        <a class="dropdown-item" href="profile">
                            <i class="fas fa-user fa-sm fa-fw mr-2 text-gray-400"></i>
                            โปรไฟล์
                        </a>
                        <a class="dropdown-item" href="#" data-toggle="modal" data-target="#logoutModal">
                            <i class="fas fa-sign-out-alt fa-sm fa-fw mr-2 text-gray-400"></i>
                            ออกจากระบบ
                        </a>
                    </div>
                </li>
            </ul>
        </nav>
        <div class="modal fade" id="logoutModal" tabindex="-1" role="dialog" aria-labelledby="exampleModalLabel"
    aria-hidden="true">
    <div class="modal-dialog" role="document">
        <div class="modal-content">
            <div class="modal-header">
                <h5 class="modal-title" id="exampleModalLabel">พร้อมจะออกจากระบบแล้ว?</h5>
                <button class="close" type="button" data-dismiss="modal" aria-label="Close">
                    <span aria-hidden="true">×</span>
                </button>
            </div>
            <div class="modal-body">คลิก "ออกจากระบบ" ด้านล่าง หากคุณพร้อมจะสิ้นสุดเซสชั่นปัจจุบันแล้ว</div>
            <div class="modal-footer">
                <button class="btn btn-secondary" type="button" data-dismiss="modal">ยกเลิก</button>
                <a class="btn btn-primary" href="logout">ออกจากระบบ</a> </div>
        </div>
    </div>
</div>