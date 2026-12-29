// -----------------------------------------------------------
// manage_companies.js — Version B + SmartLoading
// -----------------------------------------------------------

(() => {

    const BASE_API = (typeof window.API_BASE !== "undefined")
        ? window.API_BASE
        : (function () {
            const dir = window.location.pathname.replace(/\/[^/]*$/, "");
            return dir + "/services/api/";
        })();

    const API = {
        COMPANIES: BASE_API + "companies.php",
    };

    let dtCompanies = null;
    let allCompanyData = [];
    let isEditMode = false;

    // DOM
    const form = document.getElementById("company-form");
    const modal = $("#companyModal");
    const modalTitle = document.getElementById("companyModalLabel");
    const submitBtn = document.getElementById("submit-company-btn");
    const addBtn = document.getElementById("add-company-modal-btn");

    const idInput = document.getElementById("company-id");
    const codeInput = document.getElementById("company-code");
    const nameInput = document.getElementById("company-name");
    const addressInput = document.getElementById("company-address");
    const phoneInput = document.getElementById("company-phone");

    const codeDatalist = document.getElementById("company-codes");
    const nameDatalist = document.getElementById("company-names");

    function setEditMode(edit) {
        isEditMode = edit;
        if (edit) {
            submitBtn.textContent = "อัปเดตข้อมูล";
            submitBtn.classList.remove("btn-primary");
            submitBtn.classList.add("btn-warning");
            codeInput.readOnly = true;
        } else {
            submitBtn.textContent = "บันทึกข้อมูล";
            submitBtn.classList.remove("btn-warning");
            submitBtn.classList.add("btn-primary");
            codeInput.readOnly = false;
        }
    }

    function clearForm() {
        form.reset();
        idInput.value = "";
        setEditMode(false);
        modalTitle.textContent = "เพิ่มข้อมูลลูกค้า";
        modal.modal("hide");
    }

    function rebuildDatalists() {
        let dlCode = "";
        let dlName = "";

        allCompanyData.forEach(c => {
            dlCode += `<option value="${c.code}"></option>`;
            dlName += `<option value="${c.name}"></option>`;
        });

        codeDatalist.innerHTML = dlCode;
        nameDatalist.innerHTML = dlName;
    }

    async function sendJSON(method, url, payload) {
        const r = await fetch(url, {
            method,
            headers: { "Content-Type": "application/json" },
            body: payload ? JSON.stringify(payload) : undefined
        });
        return r.json();
    }

    function reloadCompanies() {
        if (dtCompanies) dtCompanies.ajax.reload(null, false);
    }

    function initCompaniesTable() {

        const loader = notify.loadingSmart("กำลังโหลดข้อมูลลูกค้า...", 250);

        dtCompanies = $("#dataTable").DataTable({
            processing: true,
            ajax: {
                url: API.COMPANIES,
                dataSrc: res => {
                    loader.close();

                    if (!res || !res.success) {
                        notify.popup(res?.error || "โหลดข้อมูลลูกค้าไม่สำเร็จ", "error");
                        return [];
                    }

                    allCompanyData = res.data || [];
                    rebuildDatalists();
                    return allCompanyData;
                },
                error: (xhr) => {
                    if (xhr.status === 0) return;
                    loader.close();
                    notify.popup("เชื่อมต่อ API ลูกค้าไม่สำเร็จ", "error");
                }
            },
            columns: [
                { data: "code" },
                { data: "name" },
                { data: "address", render: d => d?.trim() || "-" },
                { data: "phone", render: d => d?.trim() || "-" },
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
            code: codeInput.value.trim(),
            name: nameInput.value.trim(),
            address: addressInput.value.trim(),
            phone: phoneInput.value.trim(),
        };

        if (!payload.code || !payload.name)
            return notify.popup("กรุณากรอกข้อมูลให้ครบ", "error");

        const method = isEditMode ? "PUT" : "POST";
        const loader = notify.loadingSmart("กำลังบันทึกข้อมูล...", 200);

        try {
            const json = await sendJSON(method, API.COMPANIES, payload);
            loader.close();

            if (!json.success)
                return notify.popup(json.error || "บันทึกไม่สำเร็จ", "error");

            clearForm();
            reloadCompanies();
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
            message: "ลบข้อมูลลูกค้านี้ถาวร?",
            icon: "warning",
            confirmText: "ลบ"
        });
        if (!ok) return;

        const loader = notify.loadingSmart("กำลังลบข้อมูล...", 200);

        try {
            const json = await sendJSON("DELETE", API.COMPANIES, { id });
            loader.close();

            if (!json.success)
                return notify.popup(json.error || "ลบไม่สำเร็จ", "error");

            reloadCompanies();
            setTimeout(() => {
            notify.popup("ลบสำเร็จ!", "success");
        }, 80);

        } catch (err) {
            loader.close();
            notify.popup("เชื่อมต่อ API ไม่สำเร็จ", "error");
        }
    }

    document.addEventListener("DOMContentLoaded", () => {

        initCompaniesTable();
        setEditMode(false);

        addBtn?.addEventListener("click", () => {
            clearForm();
            modalTitle.textContent = "เพิ่มข้อมูลลูกค้าใหม่";
            modal.modal("show");
        });

        form.addEventListener("submit", handleFormSubmit);

        $("#dataTable tbody").on("click", ".edit-btn", function () {
            const id = $(this).data("id");
            const c = allCompanyData.find(x => x.id == id);
            if (!c) return notify.popup("ไม่พบข้อมูล", "error");

            idInput.value = c.id;
            codeInput.value = c.code;
            nameInput.value = c.name;
            addressInput.value = c.address || "";
            phoneInput.value = c.phone || "";

            setEditMode(true);
            modalTitle.textContent = `แก้ไขข้อมูลลูกค้า (${c.code})`;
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
