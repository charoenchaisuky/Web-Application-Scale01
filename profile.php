<?php
require_once 'includes/auth_guard.php';

$page_title = "โปรไฟล์ผู้ใช้งาน";

include 'includes/header.php';
include 'includes/sidebar.php';
include 'includes/topbar.php';
?>

<div class="container-fluid">

    <h1 class="h3 mb-4 text-gray-800">โปรไฟล์ผู้ใช้งาน</h1>

    <div class="row">

        <div class="col-lg-6">

            <div class="card shadow mb-4">
                <div class="card-header py-3">
                    <h6 class="m-0 font-weight-bold text-primary">ข้อมูลส่วนตัว</h6>
                </div>
                <div class="card-body">

                    <div class="text-center mb-3">
                        <img id="profileAvatar" 
                            src="<?= $_SESSION['profile_image'] ?? 'img/undraw_profile.svg' ?>" 
                            class="img-profile rounded-circle mb-2" 
                            style="width:140px; height:140px; object-fit:cover;">

                        <br>
                        <button class="btn btn-secondary btn-sm mt-2" id="btnUploadAvatar">
                            <i class="fas fa-upload"></i> เปลี่ยนรูปโปรไฟล์
                        </button>

                        <button class="btn btn-info btn-sm mt-2" id="btnUploadSignature">
                            <i class="fas fa-pen-fancy"></i> อัปโหลดลายเซ็น
                        </button>

                        <input type="file" id="avatarFile" accept="image/*" hidden>
                        <input type="file" id="signatureFile" accept="image/*" hidden>
                    </div>
                    <table class="table">
                        <tr>
                            <th>ชื่อ–นามสกุล:</th>
                            <td id="pf_fullname"></td>
                        </tr>
                        <tr>
                            <th>ชื่อผู้ใช้:</th>
                            <td id="pf_username"></td>
                        </tr>
                        <tr>
                            <th>สิทธิ์ผู้ใช้:</th>
                            <td id="pf_role"></td>
                        </tr>
                    </table>

                    <hr>

                    <button class="btn btn-primary btn-block" id="btnEditProfile">
                        <i class="fas fa-user-edit"></i> แก้ไขข้อมูลส่วนตัว
                    </button>

                    <button class="btn btn-warning btn-block" id="btnChangePassword">
                        <i class="fas fa-key"></i> เปลี่ยนรหัสผ่าน
                    </button>

                </div>
            </div>
        </div>

    </div>

</div>

<?php include 'includes/footer_scripts.php'; ?>