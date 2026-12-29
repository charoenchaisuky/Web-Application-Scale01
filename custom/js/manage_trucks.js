// -----------------------------------------------------------
// manage_trucks.js — Version B + SmartLoading
// -----------------------------------------------------------

(() => {

    const BASE_API = (typeof window.API_BASE !== "undefined")
        ? window.API_BASE
        : (function () {
            const dir = window.location.pathname.replace(/\/[^/]*$/, "");
            return dir + "/services/api/";
        })();

    const API = {
        TRUCKS: BASE_API + "trucks.php",
        COMPANIES: BASE_API + "companies.php"
    };

    let dtTrucks = null;
    let allTruckData = [];
    let allCompanyData = [];

    let isEditMode = false;

    const form = document.getElementById("truck-form");
    const modal = $("#truckModal");
    const modalTitle = document.getElementById("truckModalLabel");
    const submitBtn = document.getElementById("submit-truck-btn");
    const addBtn = document.getElementById("add-truck-modal-btn");

    const idInput = document.getElementById("truck-id");
    const plateInput = document.getElementById("truck-plate");
    const companyNameInput = document.getElementById("truck-company-name");
    const typeInput = document.getElementById("truck-type");

    const plateDatalist = document.getElementById("truck-plates");
    const companyNameDatalist = document.getElementById("company-names");
    const typeDatalist = document.getElementById("truck-types");

    function setEditMode(v) {
        isEditMode = v;
        submitBtn.textContent = v ? "อัปเดตข้อมูล" : "บันทึกข้อมูล";
        submitBtn.classList.toggle("btn-primary", !v);
        submitBtn.classList.toggle("btn-warning", v);
        plateInput.readOnly = v;
    }

    function clearForm() {
        form.reset();
        idInput.value = "";
        setEditMode(false);
        modal.modal("hide");
    }

    function getCompanyIdByName(name) {
        const c = allCompanyData.find(x => x.name === name.trim());
        return c ? c.id : null;
    }

    function rebuildPlateDatalist() {
        let html = "";
        allTruckData.forEach(t => {
            if (t.plate) html += `<option value="${t.plate}"></option>`;
        });
        plateDatalist.innerHTML = html;
    }

    function rebuildTypeDatalist() {
        const set = new Set();
        allTruckData.forEach(t => {
            if (t.truck_type) set.add(t.truck_type);
        });

        ["รถพ่วง", "10 ล้อ", "6 ล้อ"].forEach(s => set.add(s));

        let html = "";
        set.forEach(s => html += `<option value="${s}"></option>`);
        typeDatalist.innerHTML = html;
    }

    async function loadCompaniesForDatalist() {
        try {
            const res = await fetch(API.COMPANIES);
            const json = await res.json();

            if (!json.success)
                return notify.popup("โหลดข้อมูลลูกค้าไม่สำเร็จ", "error");

            allCompanyData = json.data;

            let html = "";
            allCompanyData.forEach(c => html += `<option value="${c.name}"></option>`);
            companyNameDatalist.innerHTML = html;

        } catch (err) {
            notify.popup("เกิดข้อผิดพลาดในการโหลดข้อมูลลูกค้า: " + err.message, "error");
        }
    }

    async function sendJSON(method, url, payload) {
        const r = await fetch(url, {
            method,
            headers: { "Content-Type": "application/json" },
            body: payload ? JSON.stringify(payload) : undefined
        });
        return r.json();
    }

    function reloadTrucks() {
        if (dtTrucks) dtTrucks.ajax.reload(null, false);
    }

    function initTrucksTable() {

        const loader = notify.loadingSmart("กำลังโหลดข้อมูลรถบรรทุก...", 250);

        dtTrucks = $("#dataTable").DataTable({
            processing: true,
            ajax: {
                url: API.TRUCKS,
                dataSrc: res => {
                    loader.close();

                    if (!res || !res.success) {
                        notify.popup(res?.error || "โหลดข้อมูลรถบรรทุกไม่สำเร็จ", "error");
                        return [];
                    }

                    allTruckData = res.data || [];
                    rebuildPlateDatalist();
                    rebuildTypeDatalist();
                    return allTruckData;
                },
                error: () => {
                    loader.close();
                    notify.popup("เชื่อมต่อ API รถบรรทุกไม่สำเร็จ", "error");
                }
            },
            columns: [
                { data: "plate", render: d => d || "-" },
                { data: "company_name", render: d => d || "- ไม่สังกัด -" },
                { data: "truck_type", render: d => d || "-" },
                {
                    data: null,
                    className: "text-center",
                    orderable: false,
                    render: row => `
                        <button class="btn btn-warning btn-circle btn-sm edit-btn" data-id="${row.id}">
                            <i class="fas fa-edit"></i>
                        </button>
                        <button class="btn btn-danger btn-circle btn-sm delete-btn" data-id="${row.id}">
                            <i class="fas fa-trash"></i>
                        </button>
                    `
                }
            ],
            createdRow: (row, data) => {
                row.dataset.id = data.id;
            }
        });
    }

    async function handleFormSubmit(e) {
        e.preventDefault();

        const payload = {
            id: idInput.value || null,
            plate: plateInput.value.trim(),
            truck_type: typeInput.value.trim() || null,
            company_id: getCompanyIdByName(companyNameInput.value.trim()),
        };

        if (!payload.plate)
            return notify.popup("กรุณากรอกทะเบียนรถ", "error");

        const method = isEditMode ? "PUT" : "POST";
        const loader = notify.loadingSmart("กำลังบันทึกข้อมูล...", 200);

        try {
            const json = await sendJSON(method, API.TRUCKS, payload);
            loader.close();

            if (!json.success)
                return notify.popup(json.error || "บันทึกไม่สำเร็จ", "error");

            clearForm();
            reloadTrucks();
            setTimeout(() => {
                notify.popup("บันทึกข้อมูลสำเร็จ!", "success");
            }, 80);

        } catch (err) {
            loader.close();
            notify.popup("เชื่อมต่อ API ไม่สำเร็จ", "error");
        }
    }

    async function handleDelete(id) {

        const ok = await appConfirm({
            title: "ยืนยันการลบ?",
            message: "ลบข้อมูลรถบรรทุกนี้ถาวร?",
            icon: "warning",
            confirmText: "ลบ"
        });
        if (!ok) return;

        const loader = notify.loadingSmart("กำลังลบข้อมูล...", 200);

        try {
            const json = await sendJSON("DELETE", API.TRUCKS, { id });
            loader.close();

            if (!json.success)
                return notify.popup(json.error || "ลบไม่สำเร็จ", "error");

            reloadTrucks();
            setTimeout(() => {
                notify.popup("ลบข้อมูลสำเร็จ!", "success");
            }, 80);

        } catch (err) {
            loader.close();
            notify.popup("เชื่อมต่อ API ไม่สำเร็จ", "error");
        }
    }

    document.addEventListener("DOMContentLoaded", () => {

        loadCompaniesForDatalist();
        initTrucksTable();
        setEditMode(false);

        addBtn?.addEventListener("click", () => {
            clearForm();
            modalTitle.textContent = "เพิ่มรถบรรทุกใหม่";
            modal.modal("show");
        });

        form.addEventListener("submit", handleFormSubmit);

        $("#dataTable tbody").on("click", ".edit-btn", function () {
            const id = $(this).data("id");
            const t = allTruckData.find(x => x.id == id);
            if (!t) return notify.popup("ไม่พบข้อมูลรถ", "error");

            idInput.value = t.id;
            plateInput.value = t.plate;
            companyNameInput.value = t.company_name || "";
            typeInput.value = t.truck_type || "";

            setEditMode(true);
            modalTitle.textContent = `แก้ไข (${t.plate})`;
            modal.modal("show");
        });

        $("#dataTable tbody").on("click", ".delete-btn", function () {
            handleDelete($(this).data("id"));
        });

        $("#dataTable tbody").on("dblclick", "tr", function () {
            const id = this.dataset.id;
            if (id) $(".edit-btn[data-id='" + id + "']").click();
        });
    });

})();
