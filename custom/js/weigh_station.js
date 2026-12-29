/**
 * weigh_station.js – Performance Architecture (Version B + Full Patch)
 * -------------------------------------------------------
 * Optimized for:
 * - Adaptive Polling (150–1500ms)
 * - Master-Data Cache (Companies, Products, Trucks)
 * - Ultra-fast Autocomplete + Datalist
 * - Smart DataTable Update
 * - SweetAlert2 notify + appConfirm
 * - Event Bus Architecture
 */

$(document).ready(() => {

    // ============================================================
    // 1. CONFIG / CONSTANTS
    // ============================================================
    const BASE_API = window.API_BASE ?? (() => {
        const dir = window.location.pathname.replace(/\/[^/]*$/, '');
        return dir + "/services/api/";
    })();

    function apiUrl(file) {
        return BASE_API + file;
    }

    const API = {
        WEIGH_READ: BASE_API + "weigh_reads.php",
        TRIPS: BASE_API + "trips.php",
        COMPANIES: BASE_API + "companies.php",
        PRODUCTS: BASE_API + "products.php",
        TRUCKS: BASE_API + "trucks.php"
    };

    const POLL = {
        normal: 250,
        stale: 500,
        disconnected: 1200,
        errorBackoff: [1000, 2000, 3000, 5000]
    };

    let pollErrorCount = 0;


    // ============================================================
    // 2. STATE
    // ============================================================
    let weight = {
        value: 0,
        status: "disconnected",
        stale: false
    };

    let master = {
        companies: {},
        companyByName: {},
        products: {},
        productByName: {},
        trucks: {},
    };

    let dtPending = null;
    let pendingSignTripId = null;


    // ============================================================
    // 3. INIT
    // ============================================================
    async function init() {
        const loader = notify.loadingSmart("กำลังโหลดข้อมูล...", 250);

        await loadMasterData();
        populateDatalists();
        initAutocomplete();
        initPendingTripsTable();
        bindEvents();

        loader.close();
        startPolling();
    }


    // ============================================================ww
    // 4. MASTER DATA CACHE
    // ============================================================
    async function loadMasterData() {
        try {
            const [cRes, pRes, tRes] = await Promise.all([
                fetch(API.COMPANIES).then(r => r.json()),
                fetch(API.PRODUCTS).then(r => r.json()),
                fetch(API.TRUCKS).then(r => r.json())
            ]);

            if (cRes.success) {
                cRes.data.forEach(c => {
                    master.companies[c.code] = c;
                    master.companyByName[c.name] = c;
                });
            }

            if (pRes.success) {
                pRes.data.forEach(p => {
                    master.products[p.code] = p;
                    master.productByName[p.name] = p;
                });
            }

            if (tRes.success) {
                tRes.data.forEach(t => {
                    master.trucks[t.plate] = t;
                });
            }

        } catch (err) {
            notify.popup("โหลดข้อมูล master ไม่สำเร็จ", "error");
        }
    }


    // ============================================================
    // 5. POPULATE DATALISTS (PATCH #1)
    // ============================================================
    function populateDatalists() {
        const dlCompanyCodes = $("#company-codes").empty();
        const dlCompanyNames = $("#company-names").empty();
        const dlProductCodes = $("#product-codes").empty();
        const dlProductNames = $("#product-names").empty();
        const dlTruckPlates = $("#truck-plates").empty();

        Object.values(master.companies).forEach(c => {
            dlCompanyCodes.append(`<option value="${c.code}"></option>`);
            dlCompanyNames.append(`<option value="${c.name}"></option>`);
        });

        Object.values(master.products).forEach(p => {
            dlProductCodes.append(`<option value="${p.code}"></option>`);
            dlProductNames.append(`<option value="${p.name}"></option>`);
        });

        Object.values(master.trucks).forEach(t => {
            dlTruckPlates.append(`<option value="${t.plate}"></option>`);
        });
    }


    // ============================================================
    // 6. AUTOCOMPLETE ENGINE
    // ============================================================
    function bindAuto(inputId, mapByKey, fields) {
        $(`#${inputId}`).on("input", function () {
            const v = $(this).val();
            const data = mapByKey[v];

            fields.forEach(f => $(f.id).val(""));

            if (!data) return;
            fields.forEach(f => {
                if (data[f.key] !== undefined) $(f.id).val(data[f.key]);
            });
        });
    }

    function initAutocomplete() {
        // ---------- AUTOCOMPLETE (WEIGH IN MODAL) ----------
        bindAuto("truck-plate", master.trucks, [
            { id: "#company-id",   key: "company_id" },
            { id: "#company-code", key: "company_code" },
            { id: "#company-name", key: "company_name" }
        ]);

        bindAuto("company-code", master.companies, [
            { id: "#company-id", key: "id" },
            { id: "#company-name", key: "name" }
        ]);

        bindAuto("company-name", master.companyByName, [
            { id: "#company-id", key: "id" },
            { id: "#company-code", key: "code" }
        ]);

        bindAuto("product-code", master.products, [
            { id: "#product-id", key: "id" },
            { id: "#product-name", key: "name" },
            { id: "#price-per-kg", key: "unit_price" }
        ]);

        bindAuto("product-name", master.productByName, [
            { id: "#product-id", key: "id" },
            { id: "#product-code", key: "code" },
            { id: "#price-per-kg", key: "unit_price" }
        ]);

        // ---------- AUTOCOMPLETE (EDIT MODAL) ----------
        // ---------- AUTOCOMPLETE (EDIT PLATE) ----------
        bindAuto("edit-plate", master.trucks, [
            { id: "#edit-company-id", key: "company_id" },
            { id: "#edit-company-code", key: "company_code" },
            { id: "#edit-company-name", key: "company_name" }
        ]);

        bindAuto("edit-company-name", master.companyByName, [
            { id: "#edit-company-id", key: "id" },
            { id: "#edit-company-code", key: "code" }
        ]);

        bindAuto("edit-company-code", master.companies, [
            { id: "#edit-company-id", key: "id" },
            { id: "#edit-company-name", key: "name" }
        ]);

        bindAuto("edit-product-name", master.productByName, [
            { id: "#edit-product-id", key: "id" },
            { id: "#edit-product-code", key: "code" },
            { id: "#edit-price-per-kg", key: "unit_price" }
        ]);

        bindAuto("edit-product-code", master.products, [
            { id: "#edit-product-id", key: "id" },
            { id: "#edit-product-name", key: "name" },
            { id: "#edit-price-per-kg", key: "unit_price" }
        ]);
    }


    // ============================================================
    // 7. POLLING ENGINE
    // ============================================================
    function startPolling() { pollWeight(); }

    async function pollWeight() {
        try {
            const r = await fetch(API.WEIGH_READ);
            if (!r.ok) throw new Error("network");

            const data = await r.json();
            if (!data.success || !data.data) throw new Error("bad data");

            const w = data.data;
            weight = {
                value: w.parsed_weight,
                status: w.status,
                stale: !!w.stale
            };

            updateWeightUI();
            pollErrorCount = 0;

        } catch (err) {
            pollErrorCount++;
            weight.status = "disconnected";
            updateWeightUI();
        }

        scheduleNextPoll();
    }

    function scheduleNextPoll() {
        let next = POLL.normal;

        if (weight.stale) next = POLL.stale;
        else if (weight.status === "disconnected") {
            next = POLL.disconnected;
            if (pollErrorCount > 0) {
                next = POLL.errorBackoff[
                    Math.min(pollErrorCount - 1, POLL.errorBackoff.length - 1)
                ];
            }
        }

        setTimeout(pollWeight, next);
    }


    // ============================================================
    // 8. UI UPDATE
    // ============================================================
    function updateWeightUI() {
        const formatted = Number(weight.value || 0)
            .toLocaleString("en-US", { minimumFractionDigits: 2 });

        $("#current-weight, #modal-current-weight").text(formatted);

        const $icon = $("#weigh-status-icon");
        const $text = $("#weigh-status-text");

        if (weight.stale) {
            $icon.attr("class", "fas fa-exclamation-triangle text-warning");
            $text.text("สัญญาณค้าง");
            disableWeighButtons(true);

        } else if (weight.status === "disconnected") {
            $icon.attr("class", "fas fa-times-circle text-danger");
            $text.text("สายหลุด / ไม่มีการเชื่อมต่อ");
            disableWeighButtons(true);

        } else {
            $icon.attr("class", "fas fa-check-circle text-success");
            $text.text("พร้อมชั่ง");
            disableWeighButtons(false);
        }
    }

    function disableWeighButtons(disabled) {
        $("#weigh-in-btn").prop("disabled", disabled);
        $("#confirm-weigh-out-btn").prop("disabled", disabled);
    }


    // ============================================================
    // 9. DATATABLE (with PATCH #2 Error-safe Data Source)
    // ============================================================
    function initPendingTripsTable() {
        dtPending = $("#pending-trips-table").DataTable({
            processing: true,
            ajax: {
                url: API.TRIPS + "?status=open&filter=today",
                dataSrc: res => {
                    if (!res || !res.success) {
                        notify.popup(res?.error || "โหลดข้อมูลรถค้างชั่งล้มเหลว", "error");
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
                { data: "company_name", render: window.DataTablesRenderers.formatDefault() },
                { data: "product_name", render: window.DataTablesRenderers.formatDefault() },
                { data: "note", render: window.DataTablesRenderers.formatDefault() },
                {
                    data: null,
                    className: "text-center",
                    render: row => `
                        <div class="btn-group" role="group" aria-label="Trip Actions">
                            <button type="button" class="btn btn-sm btn-success weigh-out-btn mr-1" data-id="${row.id}" title="ชั่งออก">
                                <i class="fas fa-arrow-up fa-fw"></i> ชั่งออก
                            </button>
                            <!--
                            <button type="button" class="btn btn-sm btn-danger cancel-trip-btn" data-id="${row.id}" data-plate="${row.plate}" title="ยกเลิกรายการ">
                                <i class="fas fa-times fa-fw"></i> ยกเลิก
                            </button>
                            -->
                        </div>
                    `
                }
            ],
            order: [[2, "desc"], [3, "desc"]]
        });
    }

    function refreshPendingRow() {
        dtPending.ajax.reload(null, false);
        $("#pending-trips-table").DataTable().columns.adjust();
    }
    

    // ============================================================
    // 10. API HELPERS
    // ============================================================
    async function postJSON(url, data) {
        const r = await fetch(url, {
            method: "POST",
            headers: { "Content-Type": "application/json" },
            body: JSON.stringify(data)
        });
        return r.json();
    }

    async function putJSON(url, data) {
        const r = await fetch(url, {
            method: "PUT",
            headers: { "Content-Type": "application/json" },
            body: JSON.stringify(data)
        });
        return r.json();
    }

    async function deleteJSON(url, data) {
        const r = await fetch(url, {
            method: "DELETE",
            headers: { "Content-Type": "application/json" },
            body: JSON.stringify(data)
        });
        return r.json();
    }


    // ============================================================
    // 11. WEIGH-IN
    // ============================================================
    async function doWeighIn() {
        if (weight.value <= 0) return notify.popup("น้ำหนักไม่ถูกต้อง", "error");

        const btn = $("#weigh-in-btn");
        btn.prop("disabled", true)
            .html(`<i class="fas fa-spinner fa-spin"></i> กำลังบันทึก...`);

        try {
            const wRes = await fetch(API.WEIGH_READ + "?save=1").then(r => r.json());
            if (!wRes.success) throw new Error(wRes.error);

            const data = {
                plate: $("#truck-plate").val(),
                note: $("#trip-note").val() || null,
                company_id: ($("#company-id").val() || "").trim() || null,
                company_code: ($("#company-code").val() || "").trim(),
                company_name: ($("#company-name").val() || "").trim(),

                product_id: ($("#product-id").val() || "").trim() || null,
                product_code: ($("#product-code").val() || "").trim(),
                product_name: ($("#product-name").val() || "").trim(),


                gross_weight_in: wRes.data.parsed_weight,
                weigh_in_id: wRes.data.id,
            };

            const tRes = await postJSON(API.TRIPS, data);
            if (!tRes.success) throw new Error(tRes.error);

            notify.popup(`บันทึกชั่งเข้า: ${data.plate}`, "success");

            $("#weigh-in-form")[0].reset();
            refreshPendingRow();
            $("#trip-note").val("");
        } catch (err) {
            notify.popup(err.message, "error");
        }

        btn.prop("disabled", false).text("บันทึกการชั่งเข้า");
    }

    // ============================================================
    // 12. WEIGH-OUT
    // ============================================================
    async function doWeighOut(tripId) {
        if (!tripId) return notify.popup("ไม่พบ Trip ID", "error");
        if (weight.value <= 0) return notify.popup("น้ำหนักไม่ถูกต้อง", "error");

        const btn = $("#confirm-weigh-out-btn");
        btn.prop("disabled", true)
            .html(`<i class="fas fa-spinner fa-spin"></i> กำลังบันทึก...`);

        try {
            const wRes = await fetch(API.WEIGH_READ + "?save=1").then(r => r.json());
            if (!wRes.success) throw new Error(wRes.error);

            const upd = {
                status: "completed",
                gross_weight_out: wRes.data.parsed_weight,
                weigh_out_id: wRes.data.id
            };

            const uRes = await putJSON(`${API.TRIPS}?id=${tripId}`, upd);
            if (!uRes.success) throw new Error(uRes.error);

            notify.popup("บันทึกชั่งออกสำเร็จ", "success");

            console.log("DEBUG: preparing to send request_sign_right");

            await fetch(apiUrl("ws_push.php"), {
                method: "POST",
                body: new URLSearchParams({
                    type: "request_sign_right",
                    trip_id: tripId
                })
            }).then(() => console.log("DEBUG: request_sign_right SENT"));

            
            openSignLeftModal(tripId, $("#auto-print-ticket").is(":checked"));
            $("#weighOutModal").modal("hide");
            refreshPendingRow();

        } catch (err) {
            notify.popup(err.message, "error");
        }

        btn.prop("disabled", false).text("ยืนยันการชั่งออก");
    }


    // แสดงรถที่กำลังจะชั่งออกในหน้าต่างยืนยัน (.text() กันข้อความแทรกโค้ด)
    function showWeighOutDetails(row) {
        const time = window.DataTablesRenderers.formatDate()(row.weigh_in_datetime, "display")
            + " " + window.DataTablesRenderers.formatTime(false)(row.weigh_in_datetime);
        const weight = Number(row.gross_weight_in || 0)
            .toLocaleString("en-US", { minimumFractionDigits: 2 }) + " กก.";

        const $box = $("#modal-trip-details").empty();
        $("<div>").addClass("h3 font-weight-bold mb-2").text(row.plate || "ไม่ระบุทะเบียน").appendTo($box);
        [
            ["ลูกค้า", row.company_name || "ไม่ระบุ"],
            ["สินค้า", row.product_name || "ไม่ระบุ"],
            ["น้ำหนักเข้า", weight],
            ["เวลาเข้า", time]
        ].forEach(([label, value]) => {
            $("<div>").text(label + ": ").append($("<strong>").text(value)).appendTo($box);
        });
    }

    // ============================================================
    // 13. CANCEL TRIP
    // ============================================================
    async function cancelTrip(tripId, plate) {
        const ok = await appConfirm({
            title: "ยืนยันการยกเลิก?",
            message: `ต้องการยกเลิกรายการของทะเบียน <strong>${plate}</strong>?`,
            icon: "warning",
            confirmText: "ยืนยันการยกเลิก"
        });

        if (!ok) return;

        try {
            const r = await deleteJSON(API.TRIPS, { trip_id_delete: tripId });
            if (!r.success) throw new Error(r.error);

            notify.popup("ยกเลิกสำเร็จ", "success");
            refreshPendingRow();

        } catch (err) {
            notify.popup(err.message, "error");
        }
    }

    // ============================================================
    // 14 EDIT TRIP MODAL (เปิด Modal แก้ไขข้อมูล)
    // ============================================================
    function openEditModal(row) {
        if (!row) return;

        // เติมค่าพื้นฐาน
        $("#edit-trip-id").val(row.id);
        $("#edit-trip-plate").text(row.plate || "");

        // ทะเบียนรถ
        $("#edit-plate").val(row.plate || "");

        // บริษัท
        $("#edit-company-id").val(row.company_id || "");
        $("#edit-company-code").val(row.company_code || "");
        $("#edit-company-name").val(row.company_name || "");

        // สินค้า
        $("#edit-product-id").val(row.product_id || "");
        $("#edit-product-code").val(row.product_code || "");
        $("#edit-product-name").val(row.product_name || "");

        // หมายเหตุ
        $("#edit-trip-note").val(row.note || "");

        // ราคาต่อกิโล ตอนนี้ปิดไว้ก่อน
        const price = parseFloat(row.price_per_kg || 0);
        $("#edit-price-per-kg").val(price.toFixed(2));

        $("#editTripModal").modal("show");
    }

    // บันทึกข้อมูลที่แก้ไขแล้วส่งไปยัง trips.php (PUT)
    async function handleEditTripDetails(tripId, updateData) {
        const btn = $("#save-trip-changes-btn");
        btn.prop("disabled", true)
           .html('<i class="fas fa-spinner fa-spin fa-fw"></i> กำลังบันทึก...');

        try {
            const res = await putJSON(`${API.TRIPS}?id=${tripId}`, updateData);
            if (!res.success) throw new Error(res.error || "อัปเดตข้อมูลไม่สำเร็จ");

            $("#editTripModal").modal("hide");
            notify.popup("อัปเดตข้อมูลเที่ยวชั่งสำเร็จ", "success");
            refreshPendingRow();

        } catch (err) {
            notify.popup(err.message, "error");
        }

        btn.prop("disabled", false)
           .html('<i class="fas fa-save fa-fw"></i> บันทึกการเปลี่ยนแปลง');
    }

    // ============================================================
    // 15. EVENT BUS (PATCH #3 & #4 included)
    // ============================================================
    function bindEvents() {

        // Weigh-In
        $("#weigh-in-form").on("submit", e => {
            e.preventDefault();
            doWeighIn();
        });

        // Filter วันนี้ / ทั้งหมด (PATCH #3)
        $("#pending-filter").on("change", function () {
            const f = $(this).val();
            dtPending.ajax.url(`${API.TRIPS}?status=open&filter=${f}`).load();
        });

        // Weigh-Out
        $("#pending-trips-table").on("click", ".weigh-out-btn", function () {
            const row = dtPending.row($(this).closest("tr")).data();
            if (!row) return notify.popup("ไม่พบข้อมูลรถ กรุณาลองใหม่", "error");
            $("#confirm-weigh-out-btn").data("id", row.id);
            showWeighOutDetails(row);
            $("#weighOutModal").modal("show");
        });

        $("#confirm-weigh-out-btn").on("click", function () {
            doWeighOut($(this).data("id"));
        });

        // Cancel
        $("#pending-trips-table").on("click", ".cancel-trip-btn", function () {
            cancelTrip($(this).data("id"), $(this).data("plate"));
        });

        // Double-click row → Edit Modal (PATCH #4)
        $("#pending-trips-table tbody").on("dblclick", "tr", function () {
            const row = dtPending.row(this).data();
            if (row) openEditModal(row);
        });

        // ฟอร์มบันทึกการแก้ไขใน Edit Modal
        $("#edit-trip-form").on("submit", function (e) {
            e.preventDefault();

            const tripId = $("#edit-trip-id").val();
            if (!tripId) {
                notify.popup("ไม่พบ Trip ID สำหรับการแก้ไข", "error");
                return;
            }

            const updateData = {
                plate: $("#edit-plate").val().trim(),
                company_id: $("#edit-company-id").val() || null,
                product_id: $("#edit-product-id").val() || null,
                note: $("#edit-trip-note").val() || null,  
                // price_per_kg: parseFloat($("#edit-price-per-kg").val() || 0)
            };

            handleEditTripDetails(tripId, updateData);
        });
    }

    // ================================
    // SIGNATURE FUNCTIONS (LEFT ONLY)
    // ================================
    let signPadLeft = null;

    function openSignLeftModal(tripId, autoPrintChecked) {
        pendingSignTripId = tripId;
        window.autoPrintAfterSign = autoPrintChecked;

        $("#signLeftModal").modal("show");

        if (!signPadLeft) {
            const canvas = document.getElementById("signCanvasLeft");
            signPadLeft = new SignaturePad(canvas, { backgroundColor: 'rgba(255,255,255,0)' });
        }
        signPadLeft.clear();
    }

    // ปุ่มบันทึก
    async function handleSubmitLeftSignature() {
        if (signPadLeft.isEmpty()) {
            notify.popup("ยังไม่ได้เซ็น!", "warning");
            return;
        }

        const base64 = signPadLeft.toDataURL();
        const loader = notify.loadingSmart("กำลังบันทึกลายเซ็น...", 300);

        const r = await fetch(apiUrl("sign_save.php"), {
            method: "POST",
            body: new URLSearchParams({
                side: "left",
                trip_id: pendingSignTripId,
                signature_base64: base64
            })
        }).then(r => r.json()).catch(() => null);

        loader.close();

        if (!r || !r.success) {
            notify.popup("บันทึกลายเซ็นล้มเหลว", "error");
            return;
        }

        $("#signLeftModal").modal("hide");
        notify.popup("บันทึกลายเซ็นสำเร็จ", "success");

        if (window.autoPrintAfterSign) {
            window.open(`print_ticket_pdf.php?trip_id=${pendingSignTripId}`, "_blank");
        }
    }
    // =====================
    // SIGNATURE MODAL EVENTS
    // =====================
    $("#btnSubmitLeft").on("click", handleSubmitLeftSignature);
    $("#btnClearLeft").on("click", () => signPadLeft && signPadLeft.clear());
    $(".btn-close-sign").on("click", warnBeforeCloseSignModal);
    $("#btnSkipSign").on("click", confirmSkipSign);

    // เตือนเมื่อพยายามปิด
    function warnBeforeCloseSignModal() {
        Swal.fire({
            title: "ยังไม่ได้บันทึกลายเซ็น",
            text: "ต้องการปิดโดยไม่เซ็นหรือไม่?",
            icon: "warning",
            showCancelButton: true,
            confirmButtonText: "ปิดโดยไม่เซ็น",
            cancelButtonText: "ยกเลิก"
        }).then(res => {
            if (res.isConfirmed) {
                $("#signLeftModal").modal("hide");
            }
        });
    }

    function confirmSkipSign() {
        Swal.fire({
            title: "ยืนยันไม่เซ็น?",
            text: "คุณสามารถเซ็นย้อนหลังได้จากรายงาน",
            icon: "warning",
            showCancelButton: true,
            confirmButtonText: "ยืนยันไม่เซ็น",
            cancelButtonText: "กลับไปเซ็น"
        }).then(res => {
            if (res.isConfirmed) {
                $("#signLeftModal").modal("hide");
            }
        });
    }

    // ============================================================
    // 16. START APP
    // ============================================================
    init();

});
