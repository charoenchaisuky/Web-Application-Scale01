/**
 * manage_trips_restore.js
 * ระบบคืนค่าข้อมูล Trip ที่ถูกซ่อน
 */

const BASE_API = (typeof window.API_BASE !== "undefined")
  ? window.API_BASE
  : (function () {
        const dir = window.location.pathname.replace(/\/[^/]*$/, "");
        return dir + "/services/api/";
    })();

let restoreTable = null;

// ----------------------------------------------------------------------
// โหลดข้อมูล cancelled ทั้งหมด
// ----------------------------------------------------------------------
function loadRestoreTable() {

    const loader = notify.loadingSmart("กำลังโหลดข้อมูลที่ถูกซ่อน...", 250);

    restoreTable = $("#restoreTable").DataTable({
        processing: true,
        destroy: true,
        responsive: true,

        ajax: {
            url: `${BASE_API}trips.php?action=deleted_list`,

            dataSrc: res => {
                loader.close();

                if (!res || !res.success) {
                    notify.popup(res?.error || "โหลดข้อมูลล้มเหลว", "error");
                    return [];
                }

                // อัปเดตสรุปด้านบน
                $("#restore-summary-count").text(
                    (res.data.length).toLocaleString()
                );

                return res.data;
            },

            error: () => {
                notify.close();
                notify.popup("เชื่อมต่อ API ไม่สำเร็จ", "error");
            }
        },

        order: [[5, "desc"]],

        columns: [
            { data: "trip_code", render: window.DataTablesRenderers.formatDefault("N/A") },
            { data: "plate", render: d => `<strong>${d}</strong>` },
            { data: "company_name", render: window.DataTablesRenderers.formatDefault("N/A") },
            { data: "product_name", render: window.DataTablesRenderers.formatDefault("N/A") },
            { 
                data: "status",
                className: "text-center",
                render: d => `<span class="badge badge-secondary">${d}</span>`
            },
            { 
                data: "updated_at",
                className: "text-center",
                render: window.DataTablesRenderers.formatDate()
            },

            // ปุ่มกู้คืน
            {
                data: "id",
                orderable: false,
                className: "text-center",
                render: id => `
                    <button 
                        class="btn btn-sm btn-success restore-btn"
                        data-id="${id}"
                    >
                        <i class="fas fa-undo"></i>
                    </button>`
            }
        ]
    });
}



// ----------------------------------------------------------------------
// ฟังก์ชันกู้คืน trip เดี่ยว
// ----------------------------------------------------------------------
async function restoreSingle(id) {

    const loader = notify.loadingSmart("กำลังกู้คืน Trip...", 250);

    try {
        const res = await fetch(`${BASE_API}trips.php?action=restore&id=${id}`, {
            method: "PUT"
        }).then(r => r.json());

        loader.close();

        if (!res.success) {
            notify.popup(res?.error || "กู้คืนไม่สำเร็จ", "error");
            return;
        }

        loadRestoreTable();
        setTimeout(() => {
            notify.popup("กู้คืน Trip สำเร็จ!", "success");
        }, 80);

    } catch (err) {
        notify.close();
        notify.popup("เชื่อมต่อ API ล้มเหลว", "error");
    }
}



// ----------------------------------------------------------------------
// ฟังก์ชันกู้คืนทั้งหมด
// ----------------------------------------------------------------------
async function restoreAll() {

    const ok = await appConfirm({
        title: "กู้คืนทั้งหมด?",
        message: "คุณต้องการกู้คืนทุกรายการที่ถูกซ่อนหรือไม่?",
        icon: "warning",
        confirmText: "กู้คืนทั้งหมด"
    });

    if (!ok) return;

    const loader = notify.loadingSmart("กำลังกู้คืนทั้งหมด...", 250);

    try {
        const res = await fetch(`${BASE_API}trips.php?action=restore_all`, {
            method: "PUT"
        }).then(r => r.json());

        loader.close();

        if (!res.success) {
            notify.popup(res?.error || "กู้คืนไม่สำเร็จ", "error");
            return;
        }

        loadRestoreTable();
        setTimeout(() => {
            notify.popup(`กู้คืนทั้งหมดสำเร็จ (${res.restored} รายการ)`, "success");
        }, 80);

    } catch (err) {
        notify.close();
        notify.popup("เชื่อมต่อ API ล้มเหลว", "error");
    }
}



// ----------------------------------------------------------------------
// MAIN
// ----------------------------------------------------------------------
document.addEventListener("DOMContentLoaded", () => {

    loadRestoreTable();

    // Restore ONE
    $("#restoreTable").on("click", ".restore-btn", function () {
        const id = $(this).data("id");
        restoreSingle(id);
    });

    // Restore ALL
    $("#restore-all-btn").on("click", restoreAll);
});
