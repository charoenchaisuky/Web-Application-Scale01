// -----------------------------------------------------------
// pending_trucks.js — Performance Mode (Fixed: show ALL open trips)
// -----------------------------------------------------------

const BASE_API = (typeof window.API_BASE !== "undefined")
  ? window.API_BASE
  : (function () {
        const dir = window.location.pathname.replace(/\/[^/]*$/, "");
        return dir + "/services/api/";
    })();

let dataTable = null;
let signPopup = null;

function openSignWindow(url) {
    const features = "width=900,height=700,left=200,top=80";

    if (!signPopup || signPopup.closed) {
        signPopup = window.open(url, "signWindow", features);
    } else {
        signPopup.location.href = url;
        signPopup.focus();
    }
}

$("#dataTable tbody").on("click", ".sign-left-btn", function () {
    openSignWindow(`sign_ticket.php?trip_id=${$(this).data("id")}&side=left`);
});

$("#dataTable tbody").on("click", ".sign-right-btn", function () {
    openSignWindow(`sign_ticket.php?trip_id=${$(this).data("id")}&side=right`);
});


document.addEventListener("DOMContentLoaded", () => {

    const loader = notify.loadingSmart("กำลังโหลดรถค้างชั่ง...", 250);

    dataTable = $("#dataTable").DataTable({
        destroy: true,
        processing: true,
        responsive: false,   // ❗ ปิด responsive
        scrollX: true,        // ❗ เปิด scroll แบบ daily_report
        order: [[2, "desc"], [3, "desc"]],
        ajax: {
            url: `${BASE_API}trips.php?status=open&filter=all`,
            dataSrc: res => {
                loader.close();
                if (!res || !res.success) {
                    notify.popup(res?.error || "โหลดข้อมูลล้มเหลว", "error");
                    return [];
                }
                return res.data;
            },
            error: () => notify.popup("เชื่อมต่อ API ไม่สำเร็จ", "error")
        },
        columns: [
            { data: "plate" },
            { data: "gross_weight_in", className: "text-right", render: window.DataTablesRenderers.formatWeight() },
            { data: "weigh_in_datetime", className: "text-center", render: window.DataTablesRenderers.formatDate() },
            { data: "weigh_in_datetime", className: "text-center", render: window.DataTablesRenderers.formatTime() },
            {
                data: null,
                className: "text-center",
                orderable: false,
                render: row => {
const leftSigned = !!(
    row.signature_left_path ||
    row.weigher_signature_path
);

const rightSigned = !!row.signature_right_path;

let btnLeft = "";
let btnRight = "";

// ผู้ชั่งยังไม่เซ็น → แสดงปุ่ม
if (!leftSigned) {
    btnLeft = `
        <button class="btn btn-outline-success btn-sm sign-left-btn" data-id="${row.id}">
            <i class="fas fa-pen-fancy"></i> ผู้ชั่ง
        </button>
    `;
}

// ลูกค้ายังไม่เซ็น → แสดงปุ่ม
if (!rightSigned) {
    btnRight = `
        <button class="btn btn-outline-warning btn-sm sign-right-btn" data-id="${row.id}">
            <i class="fas fa-pen-fancy"></i> ลูกค้า
        </button>
    `;
}

// เซ็นครบ → ไม่แสดงปุ่ม
if (leftSigned && rightSigned) {
    return ``;
}

return btnLeft + " " + btnRight;
                }
            },
            {
                data: null,
                className: "text-center",
render: row => {
    const left = !!(
        row.signature_left_path ||
        row.weigher_signature_path
    );
    const right = !!row.signature_right_path;

    if (left && right) return `<span class="badge badge-success">✔ เซ็นครบ</span>`;
    if (left && !right) return `<span class="badge badge-warning">รอลูกค้า</span>`;
    if (!left && right) return `<span class="badge badge-info">รอผู้ชั่ง</span>`;
    return `<span class="badge badge-secondary">ยังไม่เซ็น</span>`;
}
            },
            { data: "company_name", render: window.DataTablesRenderers.formatDefault() },
            { data: "product_name", render: window.DataTablesRenderers.formatDefault() },
            { data: "note", render: window.DataTablesRenderers.formatDefault() }
        ]
    });

});

window.addEventListener("message", event => {
    if (!event.data?.type) return;

    if (event.data.type === "sign_done") {
        notify.loaderMiniShow("อัปเดต...");
        dataTable.ajax.reload(() => notify.loaderMiniHide(), false);
    }
});
