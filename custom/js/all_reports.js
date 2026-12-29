// -----------------------------------------------------------
// all_reports.js — PRO VERSION (silent loader, no popups)
// -----------------------------------------------------------

// BASE API (มาตรฐาน)
const BASE_API = (typeof window.API_BASE !== "undefined")
  ? window.API_BASE
  : (function () {
        const dir = window.location.pathname.replace(/\/[^/]*$/, "");
        return dir + "/services/api/";
    })();

let dataTable = null;
let currentStatus = "completed";
let signPopup = null;

// -----------------------------------------------------------
// SIGN POPUP (reuse window เหมือน daily_report.js)
// -----------------------------------------------------------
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
// SEARCH ENGINE (เรียก API แบบเงียบ ๆ + loaderMini)
// -----------------------------------------------------------
async function searchReports(startDate, endDate, status = currentStatus) {
    currentStatus = status;

    const query = `&status=${currentStatus}`;
    const url = `${BASE_API}reports.php?type=all&start_date=${startDate}&end_date=${endDate}${query}`;

    // โหลดเงียบ ๆ มุมขวาล่าง
    notify.loaderMiniShow("กำลังโหลด...");

    dataTable.ajax.url(url).load(() => {
        notify.loaderMiniHide();
    }, false);
}


// -----------------------------------------------------------
// DATE UTILITIES (เหมือนเดิม)
// -----------------------------------------------------------
const dateToYMD = (d) => {
    const year  = d.getFullYear();
    const month = String(d.getMonth() + 1).padStart(2, "0");
    const day   = String(d.getDate()).padStart(2, "0");
    return `${year}-${month}-${day}`;
};

function getDateRange(type) {
    const now = new Date();
    const Y = now.getFullYear();

    let start;
    let end = dateToYMD(now); // ค่ามาตรฐานสำหรับ today, month-to-today, year-to-today

    switch (type) {

        // =========================
        // 1) TODAY
        // =========================
        case "today":
            start = end;
            break;


        // =========================
        // 2) THIS WEEK (Thai Standard)
        //    Monday → Sunday
        // =========================
        case "this_week": {
            // จันทร์ = 1 ... อาทิตย์ = 7
            const dow = now.getDay() === 0 ? 7 : now.getDay();

            const monday = new Date(now);
            monday.setDate(now.getDate() - dow + 1);

            const sunday = new Date(monday);
            sunday.setDate(monday.getDate() + 6);

            start = dateToYMD(monday);
            end   = dateToYMD(sunday);
            break;
        }


        // =========================
        // 3) THIS MONTH (Full Month)
        //    1 → สิ้นเดือน
        // =========================
        case "this_month": {
            const first = new Date(Y, now.getMonth(), 1);
            const last  = new Date(Y, now.getMonth() + 1, 0);

            start = dateToYMD(first);
            end   = dateToYMD(last);
            break;
        }


        // =========================
        // 4) THIS YEAR (Full Year)
        //    1 ม.ค. → 31 ธ.ค.
        // =========================
        case "this_year":
            start = `${Y}-01-01`;
            end   = `${Y}-12-31`;
            break;


        // =========================
        // 5) QUARTERS
        // =========================
        case "q1_current_year":
            start = `${Y}-01-01`;
            end   = `${Y}-03-31`;
            break;

        case "q2_current_year":
            start = `${Y}-04-01`;
            end   = `${Y}-06-30`;
            break;

        case "q3_current_year":
            start = `${Y}-07-01`;
            end   = `${Y}-09-30`;
            break;

        case "q4_current_year":
            start = `${Y}-10-01`;
            end   = `${Y}-12-31`;
            break;


        // =========================
        // DEFAULT → เดือนนี้
        // =========================
        default:
            const f = new Date(Y, now.getMonth(), 1);
            const l = new Date(Y, now.getMonth() + 1, 0);
            start = dateToYMD(f);
            end   = dateToYMD(l);
            break;
    }

    return { startDate: start, endDate: end };
}



// -----------------------------------------------------------
// FILTER MODE (Preset / Custom) — เหมือนไฟล์เดิม
// -----------------------------------------------------------
function toggleFilterMode(mode) {
    const presetContainer = document.getElementById('preset-mode-container');
    const customContainer = document.getElementById('custom-mode-container');
    const btnPreset = document.getElementById('btn-mode-preset');
    const btnCustom = document.getElementById('btn-mode-custom');

    if (mode === 'preset') {
        presetContainer.style.display = 'block';
        customContainer.style.display = 'none';

        btnPreset.classList.add('active', 'btn-primary');
        btnPreset.classList.remove('btn-outline-primary');
        btnCustom.classList.remove('active', 'btn-primary');
        btnCustom.classList.add('btn-outline-primary');

        // sync date to inputs
        const currentRange = document.getElementById('date-range-selector').value;
        const dates = getDateRange(currentRange);
        document.getElementById('start-date').value = dates.startDate;
        document.getElementById('end-date').value   = dates.endDate;

    } else if (mode === 'custom') {
        presetContainer.style.display = 'none';
        customContainer.style.display = 'block';

        btnCustom.classList.add('active', 'btn-primary');
        btnCustom.classList.remove('btn-outline-primary');
        btnPreset.classList.remove('active', 'btn-primary');
        btnPreset.classList.add('btn-outline-primary');
    }
}

document.querySelectorAll('#reportFilterTabs .nav-link').forEach(link => {
    link.addEventListener('click', e => {
        e.preventDefault();

        // Toggle UI
        document.querySelectorAll('#reportFilterTabs .nav-link')
            .forEach(el => el.classList.remove('active'));
        link.classList.add('active');

        const mode = link.dataset.mode;

        if (mode === 'preset') {
            document.getElementById('preset-mode-container').style.display = 'block';
            document.getElementById('custom-mode-container').style.display = 'none';
        } 
        else {
            document.getElementById('preset-mode-container').style.display = 'none';
            document.getElementById('custom-mode-container').style.display = 'block';
        }
    });
});

function resetAllCheckboxesDT() {
    // reset checkbox header
    $("#check-all").prop("checked", false);

    // reset checkbox ทุกแถวผ่าน DataTable API (สำคัญมาก)
    if (dataTable) {
        dataTable
            .rows({ search: 'applied' })
            .nodes()
            .to$()
            .find(".row-check")
            .prop("checked", false);
    }
}

// -----------------------------------------------------------
// DOM LOADED
// -----------------------------------------------------------
document.addEventListener("DOMContentLoaded", () => {

    // 1) DOM ELEMENTS
    const rangeSel   = document.getElementById("date-range-selector");
    const statusSel  = document.getElementById("status-filter");
    const startInput = document.getElementById("start-date");
    const endInput   = document.getElementById("end-date");
    const filterForm = document.getElementById("filter-form");
    const printBtn   = document.getElementById("print-report-btn");
    const resetBtn   = document.getElementById("reset-filter-btn");
    const btnPreset  = document.getElementById("btn-mode-preset");
    const btnCustom  = document.getElementById("btn-mode-custom");

    // 2) INITIAL RANGE + STATUS
    const initRange = rangeSel?.value || "this_month";
    const initDates = getDateRange(initRange);
    currentStatus   = statusSel?.value || "completed";

    startInput.value = initDates.startDate;
    endInput.value   = initDates.endDate;

    // 3) INITIALIZE DATATABLE
    const firstLoader = notify.loadingSmart("กำลังโหลดข้อมูล...", 250);

    const baseURL = `${BASE_API}reports.php?type=all`
                  + `&start_date=${initDates.startDate}`
                  + `&end_date=${initDates.endDate}`
                  + `&status=${currentStatus}`;

    dataTable = $("#dataTable").DataTable({
        processing: true,
        responsive: false,
        scrollX: true,
        order: [[3, "desc"], [5, "desc"]],
        ajax: {
            url: baseURL,
            dataSrc: res => {
                firstLoader.close();
                if (!res || !res.success) {
                    // เงียบ ๆ ถ้า error — คืน array ว่าง
                    return [];
                }
                return res.data;
            },
            error: function (xhr, error, thrown) {
                // error network → แค่ซ่อน loaderMini (ถ้ามี) ไม่ popup
                notify.loaderMiniHide();
                // console.log ไว้ให้ dev ดูก็ได้
                console.error("all_reports ajax error:", error || thrown);
            }
        },

        columns: [
             {
        data: "id",
        orderable: false,
        className: "text-center",
        render: function (id) {
            return `
                <input type="checkbox" class="row-check" value="${id}">`;}},
            { data: "ticket_number", render: window.DataTablesRenderers.formatDefault("N/A") },
            { data: "plate", render: x => x ? `<b>${x}</b>` : "N/A" },
            { data: "weigh_out_datetime", className: "text-center", render: window.DataTablesRenderers.formatDate() },
            { data: "weigh_in_datetime", className: "text-center", render: window.DataTablesRenderers.formatTime() },
            { data: "weigh_out_datetime", className: "text-center", render: window.DataTablesRenderers.formatTime() },
            { data: "gross_weight_in",  className: "text-right", render: window.DataTablesRenderers.formatWeight() },
            { data: "gross_weight_out", className: "text-right", render: window.DataTablesRenderers.formatWeight() },
            { data: "net_weight",       className: "text-right", render: window.DataTablesRenderers.formatWeight() },

            // ปุ่มเซ็น / พิมพ์ (เฉพาะ completed)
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
            // สถานะลายเซ็น (ซ่อนถ้าไม่ใช่ completed)
            {
                data: null,
                className: "text-center",
                render: function (data, type, row) {
                    if (row.status !== "completed") {
                        return `<span class="text-muted">—</span>`;
                    }

                    const leftSigned  = !!(row.signature_left_path || row.weigher_signature_path);
                    const rightSigned = !!row.signature_right_path;

                    if (leftSigned && rightSigned) {
                        return `<span class="badge badge-success">✔ เซ็นครบ</span>`;
                    }
                    if (leftSigned && !rightSigned) {
                        return `<span class="badge badge-warning">รอลูกค้า</span>`;
                    }
                    if (!leftSigned && rightSigned) {
                        return `<span class="badge badge-info">รอผู้ชั่ง</span>`;
                    }
                    return `<span class="badge badge-secondary">ยังไม่เซ็น</span>`;
                }
            },
            
            { data: "company_name", render: window.DataTablesRenderers.formatDefault() },
            { data: "product_name", render: window.DataTablesRenderers.formatDefault() },
            { data: "note", render: window.DataTablesRenderers.formatDefault() },

            { data: "status", className: "text-center", render: window.DataTablesRenderers.formatStatusBadge() },

        ],

        drawCallback: function () {
            const rows = this.api().rows().data();
            let count = 0;
            let net   = 0;

            rows.each(r => {
                if (r.status === "completed") {
                    count++;
                    net += Number(r.net_weight || 0);
                }
            });

            $("#all-summary-trips").text(count.toLocaleString());
            $("#all-summary-net").text(
                net.toLocaleString("en-US", { minimumFractionDigits: 3 }) + " กก."
            );
        }
    });


    // -----------------------------------------------------------
    // 4) EVENT: Switch to PRESET MODE
    // -----------------------------------------------------------
    btnPreset?.addEventListener("click", () => {
        toggleFilterMode("preset");

        const r  = rangeSel.value;
        const dt = getDateRange(r);

        startInput.value = dt.startDate;
        endInput.value   = dt.endDate;

        searchReports(dt.startDate, dt.endDate, currentStatus);
    });


    // -----------------------------------------------------------
    // 5) EVENT: Switch to CUSTOM MODE
    // -----------------------------------------------------------
    btnCustom?.addEventListener("click", () => {
        toggleFilterMode("custom");
        // custom mode ใช้ input type="date" + ปุ่ม search ใน form
    });


    // -----------------------------------------------------------
    // 6) EVENT: Change preset date range (dropdown)
    // -----------------------------------------------------------
    rangeSel?.addEventListener("change", (e) => {
        if (document.getElementById("preset-mode-container").style.display !== "none") {
            const dt = getDateRange(e.target.value);
            startInput.value = dt.startDate;
            endInput.value   = dt.endDate;
            searchReports(dt.startDate, dt.endDate, currentStatus);
        }
    });


    // -----------------------------------------------------------
    // 7) EVENT: Change STATUS filter
    // -----------------------------------------------------------
    statusSel?.addEventListener("change", () => {
        currentStatus = statusSel.value;
        searchReports(startInput.value, endInput.value, currentStatus);
    });


    // -----------------------------------------------------------
    // 8) EVENT: Submit Custom Range (โหมดปฏิทิน)
    // -----------------------------------------------------------
    filterForm?.addEventListener("submit", e => {
        e.preventDefault();
        searchReports(startInput.value, endInput.value, currentStatus);
    });


    // -----------------------------------------------------------
    // 9) EVENT: Print Report
    // -----------------------------------------------------------
    printBtn?.addEventListener("click", () => {

    // 1) ดึงรายการที่ถูกเลือก
    const ids = $(".row-check:checked")
        .map(function () {
            return this.value;
        })
        .get();

    // 2) ถ้ามีเลือก → พิมพ์เฉพาะที่เลือก
    if (ids.length > 0) {

        const query = ids.map(id => `trip_ids[]=${id}`).join("&");

        window.open(
            `print_ticket_pdf_batch.php?${query}`,
            "_blank"
        );
 // ✅ RESET CHECKBOX หลังสั่งพิมพ์ (ไม่ reload table)
    resetAllCheckboxesDT();
        return;
    }

    // 3) ถ้าไม่เลือกอะไรเลย → ใช้ behavior เดิม (ตามช่วงวันที่)
    window.open(
        `report_print.php?start_date=${startInput.value}`
        + `&end_date=${endInput.value}`
        + `&status=${currentStatus}`,
        "_blank"
    );
});


    // -----------------------------------------------------------
    // 10) EVENT: Reset to "this_month" (default)
    // -----------------------------------------------------------
    resetBtn?.addEventListener("click", e => {
        e.preventDefault();

        toggleFilterMode("preset");

        rangeSel.value  = "this_month";
        statusSel.value = "completed";
        currentStatus   = "completed";

        const dt = getDateRange("this_month");
        startInput.value = dt.startDate;
        endInput.value   = dt.endDate;

        searchReports(dt.startDate, dt.endDate, "completed");
    });


    // -----------------------------------------------------------
    // 11) EVENT: Print Ticket
    // -----------------------------------------------------------

    // Select all
    $("#check-all").on("change", function () {
        const checked = this.checked;
        $(".row-check").prop("checked", checked);
    });

    $("#dataTable").on("draw.dt", function () {
    $("#check-all").prop("checked", false);
    });

    // EVENT: PDF TICKET
    $("#dataTable tbody").on("click", ".pdf-ticket-btn", function () {
        const id = $(this).data("id");
        window.open(`print_ticket_pdf.php?trip_id=${id}`, "_blank");
    });

    // SIGN LEFT
    $("#dataTable tbody").on("click", ".sign-left-btn", function () {
        const id = $(this).data("id");
        openSignWindow(`sign_ticket.php?trip_id=${id}&side=left`);
    });

    // SIGN RIGHT
    $("#dataTable tbody").on("click", ".sign-right-btn", function () {
        const id = $(this).data("id");
        openSignWindow(`sign_ticket.php?trip_id=${id}&side=right`);
    });

    $("#print-selected-btn").on("click", function () {

    const ids = $(".row-check:checked")
        .map(function () {
            return this.value;
        })
        .get();

    if (ids.length === 0) {
        alert("กรุณาเลือกอย่างน้อย 1 รายการ");
        return;
    }

    const query = ids.map(id => `trip_ids[]=${id}`).join("&");

    window.open(
        `print_ticket_pdf_batch.php?${query}`,
        "_blank"
    );
});

    // 12) INITIAL MODE
    toggleFilterMode("preset");
});

function handleWSEvent(msg) {
    if (msg.type === "sign_left_done" || msg.type === "sign_right_done") {
        dataTable.ajax.reload(null, false); 
    }
}

// -----------------------------------------------------------
// รับข้อความจากหน้าต่างเซ็นลายเซ็น (เหมือน daily)
// -----------------------------------------------------------
window.addEventListener("message", event => {
    if (!event.data?.type) return;

    if (event.data.type === "sign_done") {
        notify.loaderMiniShow("อัปเดต...");
        dataTable.ajax.reload(() => notify.loaderMiniHide(), false);
    }
});
