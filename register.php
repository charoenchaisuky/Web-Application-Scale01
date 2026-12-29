<?php
require_once 'includes/auth_guard.php';
checkRole(['admin']);

// เริ่ม Session เพื่อรับข้อความแจ้งเตือนจากไฟล์ insert
if (session_status() === PHP_SESSION_NONE) {
    session_start();
}

// ดึงข้อความแจ้งเตือน (Success/Error)
$reg_status = $_SESSION['reg_status'] ?? null;
$reg_message = $_SESSION['reg_message'] ?? null;

// ลบข้อความแจ้งเตือนออกจาก Session ทันทีที่อ่านเสร็จ
unset($_SESSION['reg_status']);
unset($_SESSION['reg_message']);
?>
<!DOCTYPE html>
<html lang="en">

<head>
    <meta charset="utf-8">
    <meta http-equiv="X-UA-Compatible" content="IE=edge">
    <meta name="viewport" content="width=device-width, initial-scale=1, shrink-to-fit=no">
    <title>Scale Weighing System - สร้างบัญชีผู้ใช้</title>
    <link href="vendor/fontawesome-free/css/all.min.css" rel="stylesheet" type="text/css">
    <link href="https://fonts.googleapis.com/css?family=Nunito:200,200i,300,300i,400,400i,600,600i,700,700i,800,800i,900,900i" rel="stylesheet">
    <link href="vendor/sb-admin-2/sb-admin-2.min.css" rel="stylesheet">
    <link href="custom/css/theme.css?v=20261229" rel="stylesheet" media="screen">
    <script src="https://cdn.jsdelivr.net/npm/sweetalert2@11"></script>
</head>

<body class="bg-gradient-primary">
    <div class="container">
        <div class="row justify-content-center">
            <div class="col-xl-10 col-lg-12 col-md-9">
                <div class="card o-hidden border-0 shadow-lg my-5">
                    <div class="card-body p-0">
                        <div class="row">
                            <div class="col-lg-6 d-none d-lg-block text-center p-5" style="background-color: #f8f9fc;">
                                <div class="p-5">
                                    <i class="fas fa-user-plus fa-10x text-primary mb-4 mt-5"></i>
                                    <h2 class="text-gray-900 font-weight-bold">User Management</h2>
                                    <p class="text-gray-600">สร้างบัญชีผู้ใช้งานใหม่สำหรับพนักงานชั่งน้ำหนักหรือผู้ดูแลระบบ</p>
                                    <a class="btn btn-secondary mt-3" href="dashboard.php">
                                        <i class="fas fa-arrow-left"></i> กลับสู่ Dashboard
                                    </a>
                                </div>
                            </div>
                            
                            <div class="col-lg-6">
                                <div class="p-5">
                                    <div class="text-center">
                                        <h1 class="h4 text-gray-900 mb-4">สร้างบัญชีผู้ใช้ใหม่</h1>
                                    </div>
                                    <form class="user" action="services/api/register_insert.php" method="POST" onsubmit="return validateForm()">
                                        
                                        <div class="form-group">
                                            <input type="text" class="form-control form-control-user" id="fullname"
                                                name="fullname" placeholder="ชื่อ-นามสกุล" required>
                                        </div>

                                        <div class="form-group">
                                            <input type="text" class="form-control form-control-user" id="username"
                                                name="username" placeholder="ชื่อผู้ใช้ (Username)" required>
                                        </div>

                                        <div class="form-group row">
                                            <div class="col-sm-6 mb-3 mb-sm-0">
                                                <input type="password" class="form-control form-control-user"
                                                    id="password" name="password" placeholder="รหัสผ่าน" required>
                                            </div>
                                            <div class="col-sm-6">
                                                <input type="password" class="form-control form-control-user"
                                                    id="confirm_password" name="confirm_password" placeholder="ยืนยันรหัสผ่าน" required>
                                            </div>
                                        </div>

                                        <div class="form-group">
                                            <label for="role" class="text-gray-900 font-weight-bold">เลือกสิทธิ์การเข้าถึง (Role):</label>
                                            <select class="form-control" id="role" name="role" required>
                                                <option value="admin">Admin (ผู้ดูแลระบบสูงสุด)</option>
                                                <option value="manager">Manager (หัวหน้า/ผู้จัดการ)</option>
                                                <option value="operator" selected>Operator (ผู้ใช้งานทั่วไป/ชั่งน้ำหนัก)</option>
                                            </select>
                                        </div>
                                        
                                        <hr> 
                                        <br>
                                        <br>
                                        <button type="submit" class="btn btn-primary btn-user btn-block">
                                            ลงทะเบียนบัญชีผู้ใช้
                                        </button>
                                    </form>
                                </div>
                            </div>
                        </div>
                    </div>
                </div>
            </div>
        </div>
    </div>

    <script src="vendor/jquery/jquery.min.js"></script>
    <script src="vendor/bootstrap/js/bootstrap.bundle.min.js"></script>
    <script src="vendor/jquery-easing/jquery.easing.min.js"></script>
    <script src="vendor/sb-admin-2/sb-admin-2.min.js"></script>

    <script>
        function validateForm() {
            var password = document.getElementById("password").value;
            var confirm_password = document.getElementById("confirm_password").value;
            // ... (โค้ดตรวจสอบรหัสผ่าน) ...
            if (password !== confirm_password) {
                Swal.fire({
                    icon: 'error',
                    title: 'รหัสผ่านไม่ตรงกัน',
                    text: 'กรุณาตรวจสอบการยืนยันรหัสผ่าน',
                    confirmButtonColor: '#3085d6',
                    confirmButtonText: 'OK'
                });
                return false; 
            }
            return true; 
        }
        
        // SweetAlert2 สำหรับแจ้งเตือน
        <?php if ($reg_status === 'success'): ?>
            Swal.fire({
                icon: 'success',
                title: 'ลงทะเบียนสำเร็จ',
                text: 'บัญชีผู้ใช้ใหม่ถูกสร้างแล้ว',
                showConfirmButton: true,
                confirmButtonText: 'OK'
            }).then(() => {
                window.location.href = 'register.php'; 
            });
        <?php elseif ($reg_status === 'error'): ?>
            Swal.fire({
                icon: 'error',
                title: 'เกิดข้อผิดพลาด',
                text: '<?php echo htmlspecialchars($reg_message); ?>',
                confirmButtonColor: '#3085d6',
                confirmButtonText: 'OK'
            });
        <?php endif; ?>
    </script>
</body>
</html>