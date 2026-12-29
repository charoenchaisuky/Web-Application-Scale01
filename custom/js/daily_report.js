// -----------------------------------------------------------
// daily_report.js — PRO VERSION (No alerts, No popups)
// -----------------------------------------------------------

// BASE API
const BASE_API = (typeof window.API_BASE !== "undefined")
  ? window.API_BASE
  : (function () {
        const dir = window.location.pathname.replace(/\/[^/]*$/, "");
        return dir + "/services/api/";
    })();

let dataTable = null;
let signPopup = null;

// ป๊อปอัพเซ็นแบบ Reuse
function openSignWindow(url) {
    const features = "width=900,height=700,left=200,top=80";

    if (!signPopup || signPopup.closed) {
        signPopup = window.open(url, "signWindow", features);
    } else {
        signPopup.location.href = url;
        signPopup.focus();
    }
}


// -----------------------------------------------------------
// MAIN
// -----------------------------------------------------------
document.addEventListener("DOMContentLoaded", () => {
    
    const loader = notify.loadingSmart("กำลังโหลดรายงานประจำวัน...", 250);

    dataTable = $("#dataTable").DataTable({
        processing: true,
        responsive: false,
        scrollX: true,
        order: [[2, "desc"], [4, "desc"]],

        ajax: {
            url: `${BASE_API}reports.php?type=daily`,
            dataSrc: res => {
                loader.close();
                if (!res || !res.success) return [];
                return res.data;
            },
            error: () => {
                loader.close();
            }
        },

        columns: [
            { data: "ticket_number", render: window.DataTablesRenderers.formatDefault("N/A") },
            { data: "plate", render: d => d ? `<strong>${d}</strong>` : "N/A" },
            { data: "weigh_out_datetime", className: "text-center", render: window.DataTablesRenderers.formatDate() },
            { data: "weigh_in_datetime", className: "text-center", render: window.DataTablesRenderers.formatTime() },
            { data: "weigh_out_datetime", className: "text-center", render: window.DataTablesRenderers.formatTime() },
            { data: "gross_weight_in",  className: "text-right", render: window.DataTablesRenderers.formatWeight() },
            { data: "gross_weight_out", className: "text-right", render: window.DataTablesRenderers.formatWeight() },
            { data: "net_weight",       className: "text-right", render: window.DataTablesRenderers.formatWeight() },

            // ปุ่มเซ็น + พิมพ์
           {
                data: "id",
                className: "text-center",
                orderable: false,
                render: (id, type, row) => {

                    const left  = !!(row.signature_left_path || row.weigher_signature_path);
                    const right = !!row.signature_right_path;

                    return `
                        ${!left ? `
                            <button class="btn btn-outline-success btn-sm sign-left-btn" data-id="${id}">
                                <i class="fas fa-pen-fancy"></i> ผู้ชั่ง
                            </button>
                        ` : ``}

                        ${!right ? `
                            <button class="btn btn-outline-warning btn-sm sign-right-btn" data-id="${id}">
                                <i class="fas fa-pen-fancy"></i> ลูกค้า
                            </button>
                        ` : ``}

                        <button class="btn btn-outline-info btn-sm pdf-ticket-btn" data-id="${id}">
                            <i class="fas fa-file-pdf"></i>
                        </button>
                    `;
                }
            },

            // สถานะลายเซ็น
            {
                data: null,
                className: "text-center",
                render: row => {
                    const left  = !!(row.signature_left_path || row.weigher_signature_path);
                    const right = row.signature_right_path;

                    if (left && right) return `<span class="badge badge-success">✔ เซ็นครบ</span>`;
                    if (left && !right) return `<span class="badge badge-warning">รอลูกค้า</span>`;
                    if (!left && right) return `<span class="badge badge-info">รอผู้ชั่ง</span>`;
                    return `<span class="badge badge-secondary">ยังไม่เซ็น</span>`;
                }
            },

            { data: "company_name", render: window.DataTablesRenderers.formatDefault() },
            { data: "product_name", render: window.DataTablesRenderers.formatDefault() },
            { data: "note", render: window.DataTablesRenderers.formatDefault() },

        ],

        drawCallback: function () {
            const rows = this.api().rows().data();
            const totalTrips = rows.length;
            const totalNetWeight = rows.reduce((sum, r) => sum + Number(r.net_weight || 0), 0);

            $("#daily-summary-trips").text(totalTrips.toLocaleString());
            $("#daily-summary-net").text(
                totalNetWeight.toLocaleString("en-US", { minimumFractionDigits: 3 }) + " กก."
            );
        }
    });

    // PRINT DAILY REPORT
    $("#print-daily-btn").on("click", () => {
        const today = new Date().toISOString().split("T")[0];
        window.open(`report_print.php?start_date=${today}&end_date=${today}`, "_blank");
    });

    // PDF TICKET
    $("#dataTable tbody").on("click", ".pdf-ticket-btn", function () {
        const id = $(this).data("id");
        window.open(`print_ticket_pdf.php?trip_id=${id}`, "_blank");
    });

    // SIGN LEFT
    $("#dataTable tbody").on("click", ".sign-left-btn", function () {
        openSignWindow(`sign_ticket.php?trip_id=${$(this).data("id")}&side=left`);
    });

    // SIGN RIGHT
    $("#dataTable tbody").on("click", ".sign-right-btn", function () {
        openSignWindow(`sign_ticket.php?trip_id=${$(this).data("id")}&side=right`);
    });

});

function handleWSEvent(msg) {
    if (msg.type === "sign_left_done" || msg.type === "sign_right_done") {
        dataTable.ajax.reload(null, false);
    }
}

// -----------------------------------------------------------
// รับข้อความจากหน้าต่างเซ็นลายเซ็น
// -----------------------------------------------------------
window.addEventListener("message", event => {
    if (!event.data?.type) return;

    if (event.data.type === "sign_done") {
        notify.loaderMiniShow("อัปเดต...");
        dataTable.ajax.reload(() => notify.loaderMiniHide(), false);
    }
});
