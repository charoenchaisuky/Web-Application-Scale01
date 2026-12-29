// -----------------------------------------------------------
// manage_trips.js — Performance Mode Version
// -----------------------------------------------------------

// BASE API (มาตรฐาน)
const BASE_API = (typeof window.API_BASE !== "undefined")
  ? window.API_BASE
  : (function () {
        const dir = window.location.pathname.replace(/\/[^/]*$/, "");
        return dir + "/services/api/";
    })();

const API_URL = `${BASE_API}trips.php`;


// -----------------------------------------------------------
// DOM ELEMENT REFS
// -----------------------------------------------------------
const deleteByDateForm   = document.getElementById("delete-by-date-form");
const deleteStartDate    = document.getElementById("delete-start-date");
const deleteEndDate      = document.getElementById("delete-end-date");

const deleteAllOpenBtn   = document.getElementById("delete-all-open-btn");

const deleteByPlateForm  = document.getElementById("delete-by-plate-form");
const deletePlateInput   = document.getElementById("delete-plate");

const deleteByTicketForm = document.getElementById("delete-by-ticket-form");
const deleteTicketInput  = document.getElementById("delete-ticket");


// -----------------------------------------------------------
// HELPERS — Safe DELETE wrapper
// -----------------------------------------------------------
async function handleDeletion(payload, successMsg) {

    const loader = notify.loadingSmart("กำลังดำเนินการ...", 250);

    try {
        const res = await fetch(API_URL, {
            method: "DELETE",
            headers: { "Content-Type": "application/json" },
            body: JSON.stringify(payload)
        });

        const data = await res.json();
        loader.close();

        if (!res.ok || !data.success) {
            return notify.popup(
                data.error || "ไม่สามารถลบ/ซ่อนข้อมูลได้",
                "error"
            );
        }

        notify.popup(successMsg, "success");

    } catch (err) {
        loader.close();
        notify.popup(`เกิดข้อผิดพลาดในการเชื่อมต่อ: ${err.message}`, "error");
    }
}


// -----------------------------------------------------------
// EVENT LISTENERS
// -----------------------------------------------------------

// 1) ลบด้วยทะเบียน
deleteByPlateForm?.addEventListener("submit", (e) => {
    e.preventDefault();

    const plate = deletePlateInput.value.trim();
    if (!plate) return notify.popup("กรุณากรอกทะเบียนรถ", "warning");

    appConfirm({
        title: "ยืนยันการยกเลิกข้อมูล?",
        message: `คุณต้องการยกเลิก (ซ่อน) Trip ทั้งหมดของ <strong>${plate}</strong> ใช่หรือไม่?`,
        confirmText: "ยืนยันการลบ",
        icon: "warning"
    }).then(ok => {
        if (ok) {
            handleDeletion(
                { plate_delete: plate },
                `ลบข้อมูลของทะเบียน ${plate} สำเร็จ`
            );
        }
    });
});


// 2) ลบข้อมูลค้างชั่งทั้งหมด (OPEN)
deleteAllOpenBtn?.addEventListener("click", () => {

    appConfirm({
        title: "ยืนยันการลบข้อมูล?",
        message: `คุณต้องการลบ (ยกเลิก) Trip ที่มีสถานะ <strong>OPEN ทั้งหมด</strong> หรือไม่?`,
        confirmText: "ยืนยันการลบ",
        icon: "warning"
    }).then(ok => {
        if (ok) {
            handleDeletion(
                { delete_all_open: true },
                "ลบข้อมูลค้างชั่งทั้งหมดสำเร็จ"
            );
        }
    });
});


// 3) ลบด้วยเลขที่การชั่ง (Ticket Number)
deleteByTicketForm?.addEventListener("submit", (e) => {
    e.preventDefault();

    const ticket = deleteTicketInput.value.trim();
    if (!ticket) return notify.popup("กรุณากรอกเลขที่ตั๋ว", "warning");

    appConfirm({
        title: "ยืนยันการลบข้อมูล?",
        message: `คุณต้องการลบ (ซ่อน) Trip ของเลขที่ตั๋ว <strong>${ticket}</strong> หรือไม่?`,
        confirmText: "ยืนยันการลบ",
        icon: "warning"
    }).then(ok => {
        if (ok) {
            handleDeletion(
                { ticket_number_delete: ticket },
                `ลบข้อมูลของเลขที่ตั๋ว ${ticket} สำเร็จ`
            );
        }
    });
});


// 4) ลบช่วงวันที่ (Completed เท่านั้น)
deleteByDateForm?.addEventListener("submit", (e) => {
    e.preventDefault();

    const s = deleteStartDate.value;
    const eD = deleteEndDate.value;

    if (!s || !eD)
        return notify.popup("กรุณาเลือกวันที่ให้ครบถ้วน", "warning");

    appConfirm({
        title: "ยืนยันการลบข้อมูล?",
        message: `คุณต้องการลบ (ซ่อน) Trip ที่เสร็จสมบูรณ์ระหว่างวันที่ <strong>${s}</strong> ถึง <strong>${eD}</strong> หรือไม่?`,
        confirmText: "ยืนยันการลบ",
        icon: "warning"
    }).then(ok => {
        if (ok) {
            handleDeletion(
                { start_date_delete: s, end_date_delete: eD },
                `ลบข้อมูลระหว่างวันที่ ${s} ถึง ${eD} สำเร็จ`
            );
        }
    });
});
