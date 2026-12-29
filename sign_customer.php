<?php
require_once 'includes/auth_guard.php';
require_once __DIR__ . '/services/api/lib.php';
?>
<!DOCTYPE html>
<html lang="th">
<head>
<meta charset="UTF-8">
<title>ลูกค้าเซ็นใบชั่ง</title>
<meta name="viewport" content="width=device-width, initial-scale=1">

<!-- SignaturePad -->
<script src="https://cdn.jsdelivr.net/npm/signature_pad@4.0.0/dist/signature_pad.umd.min.js"></script>

<style>
    body {
        margin: 0;
        padding: 0;
        background: #f3f3f3;
        font-family: "THSarabunNew", Arial, sans-serif;
        overflow: hidden;
        user-select: none;
    }

    #container {
        width: 100%;
        height: 100vh;
        display: flex;
        flex-direction: column;
        justify-content: center;
        align-items: center;
        text-align: center;
    }

    .hidden { display: none; }

    #status-idle {
        font-size: 3rem;
        color: #666;
        font-weight: bold;
    }

    #info-box {
        font-size: 1.6rem;
        margin-bottom: 20px;
        line-height: 2.2rem;
        color: #333;
        font-weight: bold;
    }

    #canvas-box {
        margin-top: 10px;
    }

    canvas {
        border: 4px solid #333;
        border-radius: 16px;
        width: 92vw;
        max-width: 780px;
        height: 320px;
        background: white;
    }

    #buttons {
        margin-top: 25px;
        display: flex;
        gap: 20px;
    }

    button {
        font-size: 2rem;
        padding: 15px 30px;
        border: none;
        border-radius: 12px;
        cursor: pointer;
    }

    .btn-clear { background: #ffc107; color: #000; }
    .btn-save  { background: #28a745; color: #fff; }

    #thankyou {
        font-size: 4rem;
        font-weight: bold;
        color: #28a745;
    }
</style>
</head>

<body>

<div id="container">

    <!-- MODE: รอรายการ -->
    <div id="status-idle">รอรายการให้ลูกค้าเซ็น...</div>

    <!-- MODE: เซ็น -->
    <div id="sign-area" class="hidden">

        <div id="info-box"></div>

        <div id="canvas-box">
            <canvas id="signature"></canvas>
        </div>

        <div id="buttons">
            <button class="btn-clear" id="btnClear">ล้าง</button>
            <button class="btn-save" id="btnSave">บันทึก</button>
        </div>

    </div>

    <!-- MODE: ขอบคุณ -->
    <div id="thankyou" class="hidden">
        ✔ ขอบคุณครับ
    </div>

</div>

<script>
/* ============================================================
   GLOBAL STATE
============================================================ */
let currentTripId = null;
let pad = null;

/* ============================================================
   INIT SIGNATURE PAD
============================================================ */
const canvas = document.getElementById("signature");
pad = new SignaturePad(canvas, { backgroundColor: 'white' });

function resizeCanvas() {
    const ratio = Math.max(window.devicePixelRatio || 1, 1);
    canvas.width = canvas.offsetWidth * ratio;
    canvas.height = 320 * ratio;
    canvas.getContext("2d").scale(ratio, ratio);
}
resizeCanvas();
window.onresize = resizeCanvas;

/* ============================================================
   UI MODES
============================================================ */
function showIdle() {
    currentTripId = null;
    document.getElementById("status-idle").classList.remove("hidden");
    document.getElementById("sign-area").classList.add("hidden");
    document.getElementById("thankyou").classList.add("hidden");
}

function showSignArea(infoHtml) {
    document.getElementById("info-box").innerHTML = infoHtml;

    document.getElementById("status-idle").classList.add("hidden");
    document.getElementById("sign-area").classList.remove("hidden");
    document.getElementById("thankyou").classList.add("hidden");

    pad.clear();
}

function showThankYou() {
    document.getElementById("sign-area").classList.add("hidden");
    document.getElementById("thankyou").classList.remove("hidden");

    setTimeout(() => showIdle(), 2500);
}

/* ============================================================
   LOAD TRIP INFO FOR DISPLAY
============================================================ */
async function loadTripInfo(tripId) {
    try {
        const r = await fetch("services/api/trips.php?id=" + tripId);
        const j = await r.json();

        if (!j.success || !j.data || !j.data.length) {
            alert("ไม่พบข้อมูลเที่ยวชั่ง");
            return;
        }

        const t = j.data[0];

        const html = `
            เลขที่ตั๋ว: <b>${t.ticket_number || "-"}</b><br>
            ทะเบียนรถ: <b>${t.plate || "-"}</b><br>
            บริษัท: <b>${t.company_name || "-"}</b><br>
            สินค้า: <b>${t.product_name || "-"}</b><br>
            น้ำหนักเข้า: <b>${t.gross_weight_in}</b> กก.<br>
            น้ำหนักออก: <b>${t.gross_weight_out}</b> กก.
        `;

        showSignArea(html);

    } catch (err) {
        alert("โหลดข้อมูลไม่สำเร็จ");
    }
}

/* ============================================================
   SAVE SIGNATURE
============================================================ */
document.getElementById("btnSave").onclick = async () => {

    if (!currentTripId) return;
    if (pad.isEmpty()) {
        alert("กรุณาเซ็นก่อน");
        return;
    }

    const base64 = pad.toDataURL();

    const form = new URLSearchParams();
    form.append("trip_id", currentTripId);
    form.append("signature_base64", base64);
    form.append("side", "right");

    const r = await fetch("services/api/sign_save.php", {
        method: "POST",
        body: form
    });

    const j = await r.json();

    if (j.success) {
        showThankYou();
    } else {
        alert("บันทึกไม่สำเร็จ");
    }
};

document.getElementById("btnClear").onclick = () => pad.clear();

/* ============================================================
   WEBSOCKET CONNECTION
============================================================ */
let ws = null;

function connectWS() {
    ws = new WebSocket("ws://192.168.1.17:8081");

    ws.onopen = () => console.log("WS Connected (Customer)");
    ws.onclose = () => setTimeout(connectWS, 2000);
    ws.onerror = () => ws.close();

    ws.onmessage = (ev) => {
        console.log("WS RAW:", ev.data);   // ⭐ LOG RAW MESSAGE
        let msg = null;

        try {
            msg = JSON.parse(ev.data);
        } catch (e) {
            console.error("WS JSON Parse Error", e);
            return;
        }

        console.log("WS PARSED:", msg);    // ⭐ LOG PARSED OBJECT
        handleWS(msg);
    };

}
connectWS();

/* ============================================================
   HANDLE WebSocket Events
============================================================ */
function handleWS(msg) {

    // เรียกให้ลูกค้าเซ็นฝั่งขวา
    if (msg.type === "request_sign_right") {
        currentTripId = msg.trip_id;
        loadTripInfo(msg.trip_id);
    }

    // เซ็นเสร็จ (กันซ้ำ)
    if (msg.type === "sign_right_done") {
        if (currentTripId == msg.trip_id) {
            showThankYou();
        }
    }
}

/* ============================================================
   DEFAULT STATE
============================================================ */
showIdle();
</script>

</body>
</html>
