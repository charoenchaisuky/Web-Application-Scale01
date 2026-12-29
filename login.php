<?php
if (session_status() === PHP_SESSION_NONE) {
    session_start();
}

if (isset($_SESSION['user_id'])) {
    header("Location: dashboard");
    exit();
}

$login_error = $_SESSION['login_error'] ?? null;
$login_success = $_SESSION['login_success'] ?? false;

unset($_SESSION['login_error']);
unset($_SESSION['login_success']);
?>
<!DOCTYPE html>
<html lang="th">
<head>
    <meta charset="utf-8">
    <title>Scale Weighing System - Login</title>

    <link href="vendor/fontawesome-free/css/all.min.css" rel="stylesheet">
    <link href="vendor/sb-admin-2/sb-admin-2.min.css" rel="stylesheet">

    <style>
        body {
            background: #1d3c74;
            min-height: 100vh;
            display: flex;
            align-items: center;
            justify-content: center;
            padding: 20px;
        }

        .login-wrapper {
            display: flex;
            width: 100%;
            max-width: 900px;
            background: white;
            border-radius: 18px;
            overflow: hidden;
            box-shadow: 0 8px 28px rgba(0,0,0,0.25);
        }
        
        /* LEFT SLIDER */
        .left-banner {
            width: 45%;
            min-height: 450px;
            position: relative;
            overflow: hidden;
        }

        .left-banner img {
            position: absolute;
            width: 100%;
            height: 100%;
            object-fit: cover;
            opacity: 0;
            transition: opacity 1.5s ease-in-out;
        }
        .left-banner img.active {
            opacity: 1;
        }

        /* RIGHT LOGIN FORM */
        .right-login {
            width: 55%;
            padding: 45px 40px;
            background: #fff;
        }

        .logo-box {
            text-align: center;
            margin-bottom: 20px;
            padding-bottom: 8px;
        }
        .logo-box img {
            width: 140px;
            object-fit: contain;
        }

        .password-wrapper {
            position: relative;
        }

        .toggle-password {
            position: absolute;
            top: 50%;
            right: 12px;
            transform: translateY(-50%);
            cursor: pointer;
            color: #888;
        }
    </style>
    <meta name="viewport" content="width=device-width, initial-scale=1">
    <link href="custom/css/theme.css?v=20261229" rel="stylesheet" media="screen">


    <script src="https://cdn.jsdelivr.net/npm/sweetalert2@11"></script>
</head>

<body>
<div class="login-wrapper">

    <!-- LEFT SLIDER -->
    <div class="left-banner">
        <img src="img/product1.jpg" class="active">
        <img src="img/product2.jpg">
        <img src="img/product3.jpg">
        <img src="img/product4.jpg">
        <img src="img/product5.jpg">
    </div>

    <!-- RIGHT LOGIN -->
    <div class="right-login">

        <div class="logo-box">
            <img src="img/logo.png" alt="LOGO">
        </div>

        <h4 class="text-center mb-4 font-weight-bold">เข้าสู่ระบบชั่งน้ำหนัก</h4>

        <form action="services/api/authenticate.php" method="POST">

            <div class="form-group">
                <input type="text" class="form-control" placeholder="ชื่อผู้ใช้" name="username" required>
            </div>

            <div class="form-group password-wrapper">
                <input type="password" class="form-control" id="password" placeholder="รหัสผ่าน" name="password" required>
                <i class="fas fa-eye-slash toggle-password" id="togglePassword"></i>
            </div>

            <button type="submit" class="btn btn-primary btn-block py-2">
                <i class="fas fa-sign-in-alt mr-1"></i> เข้าสู่ระบบ
            </button>
        </form>

        <p class="text-center small text-gray-600 mt-4">
            <span>© <?=date("Y")?> EVERYDAY FOOD CO., LTD. </span>
        </p>
    </div>

</div>
</body>


<script>
    // ---------------------------
    // 🎨 AUTO SLIDER
    // ---------------------------
    let slideIndex = 0;
    const slides = document.querySelectorAll('.left-banner img');

    function showSlides() {
        slides.forEach(slide => slide.classList.remove('active'));
        slideIndex = (slideIndex + 1) % slides.length;
        slides[slideIndex].classList.add('active');
    }
    setInterval(showSlides, 4000); // 4 วินาทีเปลี่ยนภาพ


    // ---------------------------
    // 🔒 TOGGLE PASSWORD
    // ---------------------------
    const togglePassword = document.getElementById("togglePassword");
    const passwordInput = document.getElementById("password");

    togglePassword.addEventListener("click", function() {
        const type = passwordInput.type === "password" ? "text" : "password";
        passwordInput.type = type;

        this.classList.toggle("fa-eye");
        this.classList.toggle("fa-eye-slash");
    });
</script>

<?php if ($login_error): ?>
<script>
Swal.fire({
    icon: "error",
    title: "เข้าสู่ระบบไม่สำเร็จ",
    text: "<?= $login_error ?>",
    confirmButtonText: "ตกลง"
});
</script>
<?php endif; ?>

<?php if ($login_success): ?>
<script>
Swal.fire({
    icon: "success",
    title: "สำเร็จ",
    text: "<?= $login_success ?>",
    timer: 1800,
    showConfirmButton: false
});
</script>
<?php endif; ?>

</body>
</html>
