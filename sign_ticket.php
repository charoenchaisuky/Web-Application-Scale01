<?php
require_once 'includes/auth_guard.php';
require_once __DIR__ . '/services/api/lib.php';

$trip_id = $_GET['trip_id'] ?? null;
$side    = $_GET['side'] ?? 'left';

if (!$trip_id || !is_numeric($trip_id)) die("ไม่พบ Trip ID");
if (!in_array($side, ['left','right'])) $side = 'left';

// โหลดข้อมูลทริป
$conn = require_db();
$stmt = $conn->prepare("SELECT id, plate, ticket_number FROM trips WHERE id = :id");
$stmt->execute([':id' => $trip_id]);
$trip = $stmt->fetch(PDO::FETCH_ASSOC);
if (!$trip) die("ไม่พบข้อมูล Trip ID: $trip_id");
?>
<!DOCTYPE html>
<html lang="th">
<head>
<meta charset="UTF-8">
<title>เซ็นลายมือ #<?= htmlspecialchars($trip_id) ?></title>

<link href="https://cdn.jsdelivr.net/npm/bootstrap@4.6.2/dist/css/bootstrap.min.css" rel="stylesheet">
<script src="https://cdn.jsdelivr.net/npm/jquery@3.6.0/dist/jquery.min.js"></script>
<script src="https://cdn.jsdelivr.net/npm/bootstrap@4.6.2/dist/js/bootstrap.bundle.min.js"></script>
<script src="https://cdn.jsdelivr.net/npm/signature_pad@4.0.0/dist/signature_pad.umd.min.js"></script>

<style>
body { background:#f8f9fa; }
#signature-pad { border:1px solid #333; width:100%; height:300px; }
</style>
</head>

<body>

<div class="container my-4">
    <h4 class="mb-3">เซ็นลายมือ — <?= ($side === 'left' ? 'ผู้ชั่ง / ผู้ตรวจสอบ' : 'ผู้ส่ง / ผู้รับสินค้า') ?></h4>

    <div class="card">
        <div class="card-body">

            <p><b>ทะเบียน:</b> <?= htmlspecialchars($trip['plate']) ?></p>
            <p><b>เลขตั๋ว:</b> <?= htmlspecialchars($trip['ticket_number']) ?></p>
            <p><b>Trip ID:</b> <?= htmlspecialchars($trip_id) ?></p>

            <hr>

            <canvas id="signature-pad"></canvas>

            <div class="mt-3">
                <button id="clear-btn" class="btn btn-secondary">ล้าง</button>
                <button id="save-btn" class="btn btn-primary">บันทึก</button>
                <a onclick="window.close();" class="btn btn-outline-dark">ปิด</a>
            </div>

        </div>
    </div>
</div>

<script>
// ========== SignaturePad ================
const canvas = document.getElementById("signature-pad");
const signaturePad = new SignaturePad(canvas, { backgroundColor: 'white' });

function resizeCanvas() {
    const ratio = Math.max(window.devicePixelRatio || 1, 1);
    canvas.width  = canvas.offsetWidth * ratio;
    canvas.height = 300 * ratio;
    canvas.getContext("2d").scale(ratio, ratio);
}
resizeCanvas();
window.onresize = resizeCanvas;


// ========== Events ======================
$("#clear-btn").on("click", () => signaturePad.clear());

$("#save-btn").on("click", async () => {

    if (signaturePad.isEmpty()) return;

    const base64 = signaturePad.toDataURL("image/png");

    const form = new FormData();
    form.append("trip_id", <?= intval($trip_id) ?>);
    form.append("signature_base64", base64);
    form.append("side", "<?= $side ?>");

    const apiUrl = "services/api/sign_save.php";

    const res = await fetch(apiUrl, { method:"POST", body: form });
    const result = await res.json();

    if (result?.success) {
        // ส่งข้อความกลับไป parent
        window.opener?.postMessage({ type:"sign_done", trip_id: <?= intval($trip_id) ?> }, "*");
        window.close();
    }
});
</script>

</body>
</html>
