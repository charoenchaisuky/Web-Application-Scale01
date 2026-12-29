<?php 
$page_title = 'Access Denied';
$active_menu = '';
include 'includes/header.php';

// เพิ่มตัวแปรสำหรับข้อความ
$title_message = 'Access Denied';
$detail_message = 'คุณไม่มีสิทธิ์เข้าถึงหน้านี้ โปรดตรวจสอบสิทธิ์ของคุณ หรือลองทำตามคำแนะนำด้านล่าง';
$link_text_dashboard = 'กลับไปยัง Dashboard';
$link_url_dashboard = 'dashboard';
$link_text_contact = 'ติดต่อผู้ดูแลระบบ'; // เพิ่มทางเลือกติดต่อ
$link_url_contact = ''; // เปลี่ยนเป็นหน้าติดต่อจริง

?>
<style>
/* --- โครงสร้างและการจัดวาง --- */
.error-page-container {
    background: linear-gradient(135deg, #e0f2f1 0%, #ffffff 100%); /* เปลี่ยนพื้นหลังให้ไล่สีอ่อนๆ */
    min-height: 100vh; /* เต็มหน้าจอ */
    display: flex;
    justify-content: center;
    align-items: center;
}

.error-page-content {
    max-width: 600px;
    padding: 40px;
    border-radius: 12px;
    box-shadow: 0 10px 30px rgba(0, 0, 0, 0.1); /* เพิ่มเงาให้ดูเป็นกล่องยกขึ้น */
    background-color: #ffffff;
}

/* --- รหัสข้อผิดพลาดและไอคอน --- */
.code-and-icon {
    position: relative;
    margin-bottom: 2rem;
}

.error-code {
    font-size: 8rem;
    font-weight: 900;
    color: #fce4e4; /* สีแดงอ่อนมาก */
    text-shadow: 0 5px 15px rgba(239, 83, 80, 0.3); /* เงาอ่อนๆ */
    line-height: 1; /* กำจัดระยะห่างที่ไม่จำเป็น */
    margin: 0;
}

.lock-icon {
    position: absolute;
    top: -20px; /* ขยับไอคอนไปด้านบนเล็กน้อย */
    left: 50%;
    transform: translateX(-50%);
    font-size: 3rem;
    color: #ef5350; /* สีแดงหลัก (สื่อถึงการหยุด/ปฏิเสธ) */
    background-color: #ffffff;
    padding: 10px 15px;
    border-radius: 50%;
    box-shadow: 0 4px 10px rgba(0, 0, 0, 0.1);
    z-index: 10; /* ให้ไอคอนอยู่ด้านบนสุด */
}

/* --- ข้อความ --- */
.lead-title {
    font-size: 2.25rem;
    font-weight: 700;
    color: #37474f; /* สีเทาเข้มสำหรับหัวข้อ */
    margin-top: -20px; /* ขยับหัวข้อให้ชิดรหัสข้อผิดพลาดมากขึ้น */
}

.detail-text {
    font-size: 1.05rem;
    color: #78909c; /* สีเทาอ่อนสำหรับรายละเอียด */
    margin-bottom: 1.5rem;
}

.separator {
    margin-top: 1.5rem;
    margin-bottom: 1.5rem;
    border-top: 1px solid #eceff1;
    width: 60%;
    margin-left: auto;
    margin-right: auto;
}

/* --- ลิงก์/ปุ่ม (ใช้ Bootstrap) --- */
.action-links .btn {
    padding: 10px 25px;
    font-weight: 600;
    border-radius: 8px; /* ทำให้ปุ่มดูโค้งมนขึ้น */
}

.back-link-btn {
    background-color: #4e73df; /* สีฟ้าหลัก */
    border-color: #4e73df;
    transition: transform 0.2s;
}

.back-link-btn:hover {
    transform: translateY(-2px); /* เอฟเฟกต์ยกขึ้นเมื่อโฮเวอร์ */
    box-shadow: 0 4px 8px rgba(78, 115, 223, 0.3);
}

.contact-link-btn {
    color: #5a5c69;
    border-color: #d1d3e2;
    transition: background-color 0.2s;
}

.contact-link-btn:hover {
    background-color: #f8f9fc;
    border-color: #4e73df;
    color: #4e73df;
}

/* ปรับปรุงไอคอนในปุ่ม */
.action-links .btn i {
    margin-right: 8px;
}
</style>

<div class="container-fluid error-page-container">
    <div class="text-center error-page-content">

        <div class="error mx-auto" data-text="403">403</div>
        
        <p class="lead lead-title mb-1"><?php echo $title_message; ?></p>
        
        <p class="text-gray-500 detail-text"><?php echo $detail_message; ?></p>
        
        <hr class="separator">

        <div class="action-links">
            <a href="<?php echo $link_url_dashboard; ?>" class="btn btn-primary back-link-btn mr-3">
                <i class="fas fa-arrow-left"></i> <?php echo $link_text_dashboard; ?>
            </a>
            <a href="<?php echo $link_url_contact; ?>" class="btn btn-outline-secondary contact-link-btn">
                <i class="fas fa-headset"></i> <?php echo $link_text_contact; ?>
            </a>
        </div>
        
    </div>
</div>