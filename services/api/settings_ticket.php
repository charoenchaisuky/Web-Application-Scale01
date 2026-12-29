<?php
require_once 'api_guard.php';
require_once __DIR__ . '/lib.php';
header("Content-Type: application/json; charset=utf-8");

$conn = require_db();
$method = $_SERVER['REQUEST_METHOD'];

// ✅ ถ้ายังไม่มี id=1 ให้สร้าง
$stmt = $conn->query("SELECT COUNT(*) FROM ticket_settings");

if ($stmt->fetchColumn() == 0) {
    $id = 1;
    $company_name = "บริษัท เอเวอรี่เดย์ ฟู้ด จำกัด";
    $address = "33/3 ม.5 ถ.กิ่งแก้ว ต.ราชาเทวะ อ.บางพลี จ.สมุทรปราการ 10540";
    $phone = "โทร. 02-7500781-5 แฟกซ์ 02-7500580,02-3124463";
    $signature_label_left = "ผู้ชั่ง/ผู้ตรวจสอบ :";
    $signature_label_right = "ผู้ส่ง/ผู้รับสินค้า :";
    $print_datetime_option = "always";
    $date_format = "thai_long";
    $use_assets_signature = "yes";
    $updated_by = "Admin";

    $sql = "INSERT INTO `ticket_settings` (
                `id`,
                `company_name`, 
                `address`, 
                `phone`, 
                `signature_label_left`, 
                `signature_label_right`, 
                `print_datetime_option`, 
                `date_format`, 
                `updated_by`
            ) 
            VALUES (
                :id,
                :company_name, 
                :address, 
                :phone, 
                :signature_label_left, 
                :signature_label_right, 
                :print_datetime_option, 
                :date_format, 
                :use_assets_signature,
                :updated_by
            )";

    try {
        // ใช้ Prepared Statement เพื่อความปลอดภัยและจัดการกับค่าที่มีเครื่องหมายคำพูด (quote) ได้ดี
        $insert_stmt = $conn->prepare($sql);
        $insert_stmt->bindParam(':id', $id);
        $insert_stmt->bindParam(':company_name', $company_name);
        $insert_stmt->bindParam(':address', $address);
        $insert_stmt->bindParam(':phone', $phone);
        $insert_stmt->bindParam(':signature_label_left', $signature_label_left);
        $insert_stmt->bindParam(':signature_label_right', $signature_label_right);
        $insert_stmt->bindParam(':print_datetime_option', $print_datetime_option);
        $insert_stmt->bindParam(':date_format', $date_format);
        $insert_stmt->bindParam(':use_assets_signature', $use_assets_signature);
        $insert_stmt->bindParam(':updated_by', $updated_by);
        
        $insert_stmt->execute();
        
    } catch (PDOException $e) { 
    }
}

switch ($method) {
    case 'GET':
        $stmt = $conn->query("
            SELECT company_name, address, phone,
                   signature_label_left, signature_label_right,
                   print_datetime_option, date_format
            FROM ticket_settings WHERE id = 1
        ");
        echo json_encode(['success'=>true,'data'=>$stmt->fetch(PDO::FETCH_ASSOC)]);
        break;

    case 'POST':
    case 'PUT':
        $data = json_decode(file_get_contents('php://input'), true);
        $stmt = $conn->prepare("
            UPDATE ticket_settings SET
              company_name=:company_name,
              address=:address,
              phone=:phone,
              signature_label_left=:sig_left,
              signature_label_right=:sig_right,
              print_datetime_option=:opt,
              date_format=:fmt,
              use_assets_signature=:use_assets_signature,
              updated_by=:user,
              updated_at=NOW()
            WHERE id=1
        ");
        $stmt->execute([
          ':company_name'=>$data['company_name'] ?? '',
          ':address'=>$data['address'] ?? '',
          ':phone'=>$data['phone'] ?? '',
          ':sig_left'=>$data['signature_label_left'] ?? '',
          ':sig_right'=>$data['signature_label_right'] ?? '',
          ':opt'=>$data['print_datetime_option'] ?? 'always',
          ':fmt'=>$data['date_format'] ?? 'thai_long',
          ':use_assets_signature'=>$data['use_assets_signature'] ?? 'yes',
          ':user'=>$_SESSION['username'] ?? 'system'
        ]);
        echo json_encode(['success'=>true,'message'=>'บันทึกสำเร็จ']);
        break;
}
