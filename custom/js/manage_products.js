// -----------------------------------------------------------
// manage_products.js — Version B + SmartLoading
// -----------------------------------------------------------

(() => {

    const BASE_API = (typeof window.API_BASE !== "undefined")
        ? window.API_BASE
        : (function () {
            const dir = window.location.pathname.replace(/\/[^/]*$/, "");
            return dir + "/services/api/";
        })();

    const API = {
        PRODUCTS: BASE_API + "products.php",
    };

    let dtProducts = null;
    let allProductData = [];
    let isEditMode = false;

    const form = document.getElementById("product-form");
    const modal = $("#productModal");
    const modalTitle = document.getElementById("productModalLabel");
    const submitBtn = document.getElementById("submit-product-btn");
    const addBtn = document.getElementById("add-product-modal-btn");

    const idInput = document.getElementById("product-id");
    const codeInput = document.getElementById("product-code");
    const nameInput = document.getElementById("product-name");
    const priceInput = document.getElementById("product-unit-price");

    const codeDatalist = document.getElementById("product-codes");
    const nameDatalist = document.getElementById("product-names");

    function setEditMode(v) {
        isEditMode = v;
        submitBtn.textContent = v ? "อัปเดตข้อมูล" : "บันทึกข้อมูล";
        submitBtn.classList.toggle("btn-primary", !v);
        submitBtn.classList.toggle("btn-warning", v);
        codeInput.readOnly = v;
    }

    function clearForm() {
        form.reset();
        idInput.value = "";
        // priceInput.value = "0.00";
        setEditMode(false);
        modal.modal("hide");
    }

    function rebuildDatalists() {
        let dlCode = "";
        let dlName = "";

        allProductData.forEach(p => {
            dlCode += `<option value="${p.code}"></option>`;
            dlName += `<option value="${p.name}"></option>`;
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

    function reloadProducts() {
        if (dtProducts) dtProducts.ajax.reload(null, false);
    }

    function initProductsTable() {

        const loader = notify.loadingSmart("กำลังโหลดข้อมูลสินค้า...", 250);

        dtProducts = $("#dataTable").DataTable({
            processing: true,
            ajax: {
                url: API.PRODUCTS,
                dataSrc: res => {
                    loader.close();

                    if (!res || !res.success) {
                        notify.popup(res?.error || "โหลดข้อมูลสินค้าไม่สำเร็จ", "error");
                        return [];
                    }

                    allProductData = res.data || [];
                    rebuildDatalists();
                    return allProductData;
                },
                error: () => {
                    loader.close();
                    notify.popup("เชื่อมต่อ API สินค้าไม่สำเร็จ", "error");
                }
            },
            columns: [
                { data: "code" },
                { data: "name" },
                // {
                //     data: "unit_price",
                //     className: "text-right",
                //     render: v => Number(v).toLocaleString("th-TH", {
                //         minimumFractionDigits: 2,
                //         maximumFractionDigits: 2
                //     })
                // },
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
            // unit_price: Number(priceInput.value || 0)
        };

        if (!payload.code || !payload.name)
            return notify.popup("กรุณากรอกข้อมูลให้ครบ", "error");

        const method = isEditMode ? "PUT" : "POST";
        const loader = notify.loadingSmart("กำลังบันทึกข้อมูล...", 200);

        try {
            const json = await sendJSON(method, API.PRODUCTS, payload);
            loader.close();

            if (!json.success)
                return notify.popup(json.error || "บันทึกไม่สำเร็จ", "error");

            clearForm();
            reloadProducts();
            setTimeout(() => {
                notify.popup("บันทึกรายการสำเร็จ!", "success");
            }, 80);

        } catch (err) {
            loader.close();
            notify.popup("เชื่อมต่อ API ไม่สำเร็จ", "error");
        }
    }

    async function handleDelete(id) {

        const ok = await appConfirm({
            title: "ยืนยันการลบ?",
            message: "ลบข้อมูลสินค้านี้ถาวร?",
            confirmText: "ลบ",
            icon: "warning"
        });
        if (!ok) return;

        const loader = notify.loadingSmart("กำลังลบ...", 200);

        try {
            const json = await sendJSON("DELETE", API.PRODUCTS, { id });
            loader.close();

            if (!json.success)
                return notify.popup(json.error || "ลบไม่สำเร็จ", "error");

            reloadProducts();
            setTimeout(() => {
                notify.popup("ลบสำเร็จ!", "success");
            }, 80);

        } catch (err) {
            loader.close();
            notify.popup("เชื่อมต่อ API ไม่สำเร็จ", "error");
        }
    }

    document.addEventListener("DOMContentLoaded", () => {

        initProductsTable();
        setEditMode(false);

        addBtn?.addEventListener("click", () => {
            clearForm();
            modalTitle.textContent = "เพิ่มสินค้าใหม่";
            modal.modal("show");
        });

        form.addEventListener("submit", handleFormSubmit);

        $("#dataTable tbody").on("click", ".edit-btn", function () {
            const id = $(this).data("id");
            const p = allProductData.find(x => x.id == id);
            if (!p) return notify.popup("ไม่พบข้อมูล", "error");

            idInput.value = p.id;
            codeInput.value = p.code;
            nameInput.value = p.name;
            // priceInput.value = Number(p.unit_price).toFixed(2);

            setEditMode(true);
            modalTitle.textContent = `แก้ไขสินค้า (${p.code})`;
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
