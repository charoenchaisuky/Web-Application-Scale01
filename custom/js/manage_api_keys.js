// -----------------------------------------------------------
// manage_api_keys.js — สร้าง/แก้ไข/ปิด/ลบ API key
// -----------------------------------------------------------
$(function () {

    const API_URL  = window.apiUrl("api_keys.php");
    const BASE_URL = window.location.origin + window.API_BASE;   // เปลี่ยนตามเครื่องที่เปิดเอง (localhost / production)
    const LEVEL_TEXT  = { read: "อ่าน", write: "เขียน", readwrite: "อ่าน + เขียน" };
    const STATUS_HTML = {
        active:   '<span class="badge badge-success">ใช้งาน</span>',
        expired:  '<span class="badge badge-warning">หมดอายุ</span>',
        disabled: '<span class="badge badge-secondary">ปิดใช้งาน</span>'
    };

    const esc = s => $("<i>").text(s ?? "").html().replace(/"/g, "&quot;");
    const pad = n => String(n).padStart(2, "0");
    const toInput = d => `${d.getFullYear()}-${pad(d.getMonth() + 1)}-${pad(d.getDate())}T${pad(d.getHours())}:${pad(d.getMinutes())}`;

    // "2026-12-31 17:00:00" → "31/12/2569 17:00"
    function thaiDateTime(s) {
        const m = /^(\d+)-(\d+)-(\d+) (\d+:\d+)/.exec(s || "");
        return m ? `${m[3]}/${m[2]}/${+m[1] + 543} ${m[4]}` : "";
    }

    $("#api-base-url").text(BASE_URL);

    async function send(method, payload) {
        try {
            const res = await fetch(API_URL, {
                method,
                headers: { "Content-Type": "application/json" },
                body: JSON.stringify(payload)
            });
            const json = await res.json();
            if (json.success) return json;
            notify.popup(json.error || "ทำรายการไม่สำเร็จ", "error");
        } catch (err) {
            notify.popup("เชื่อมต่อ API ไม่สำเร็จ", "error");
        }
        return null;
    }

    // ------------------------- ตาราง -------------------------
    const table = $("#api-keys-table").DataTable({
        ajax: {
            url: API_URL,
            dataSrc: "data",
            error: xhr => {
                $("#api-keys-table_processing").hide();
                const msg = xhr.responseJSON?.error || "โหลดข้อมูลไม่สำเร็จ";
                $("#api-keys-table tbody").html(`<tr><td colspan="7" class="text-center py-4">${esc(msg)}</td></tr>`);
            }
        },
        order: [],
        columns: [
            { data: "name", render: (d, t) => t === "display" ? `<strong>${esc(d)}</strong>` : d },
            { data: "key_prefix", orderable: false, render: d => `<span class="key-text">${esc(d)}…</span>` },
            {
                data: "permissions", orderable: false,
                render: p => Object.entries(p).map(([menu, level]) => {
                    const label = $(`.perm-row[data-menu="${menu}"]`).data("label") || menu;
                    return `<span class="badge badge-light">${esc(label)}: ${LEVEL_TEXT[level]}</span>`;
                }).join(" ")
            },
            { data: "expires_at", render: (d, t) => t === "display" ? (thaiDateTime(d) || "ไม่หมดอายุ") : (d || "9999") },
            {
                data: "last_used_at",
                render: (d, t, row) => t !== "display" ? (d || "")
                    : d ? `${thaiDateTime(d)}<br><small>${esc(row.last_used_ip)}</small>` : "ยังไม่เคยใช้"
            },
            { data: "status", className: "text-center", render: d => STATUS_HTML[d] },
            {
                data: null, orderable: false, className: "text-center text-nowrap",
                render: row => {
                    const on = row.is_active == 1;
                    return `
                        <button class="btn btn-warning btn-sm edit-btn" title="แก้ไข" aria-label="แก้ไข"><i class="fas fa-edit"></i></button>
                        <button class="btn btn-${on ? "secondary" : "success"} btn-sm toggle-btn" title="${on ? "ปิดใช้งาน" : "เปิดใช้งาน"}" aria-label="${on ? "ปิดใช้งาน" : "เปิดใช้งาน"}"><i class="fas fa-${on ? "ban" : "check"}"></i></button>
                        <button class="btn btn-danger btn-sm delete-btn" title="ลบ" aria-label="ลบ"><i class="fas fa-trash"></i></button>`;
                }
            }
        ]
    });

    const reload = () => table.ajax.reload(null, false);
    const rowOf  = el => table.row($(el).closest("tr")).data();

    // ------------------------- ฟอร์ม -------------------------
    function openForm(row = null) {
        $("#key-id").val(row ? row.id : "");
        $("#key-name").val(row ? row.name : "");
        $("#key-expires").val(row && row.expires_at ? row.expires_at.slice(0, 16).replace(" ", "T") : "");
        $(".perm-row").each(function () {
            const level = (row && row.permissions[this.dataset.menu]) || "none";
            $(this).find(`input[value="${level}"]`).prop("checked", true);
        });
        $("#keyModalLabel").text(row ? "แก้ไข API key" : "สร้าง API key");
        $("#submit-key-btn").text(row ? "บันทึก" : "สร้าง key");
        $("#keyModal").modal("show");
    }

    $("#add-key-btn").on("click", () => openForm());

    $(".expiry-quick").on("click", function () {
        const days = $(this).data("days");
        if (days === "") return $("#key-expires").val("");
        const d = new Date();
        d.setDate(d.getDate() + days);
        $("#key-expires").val(toInput(d));
    });

    $("#key-form").on("submit", async function (e) {
        e.preventDefault();

        const id = $("#key-id").val();
        const permissions = {};
        $(".perm-row").each(function () {
            permissions[this.dataset.menu] = $(this).find("input:checked").val();
        });
        const payload = { name: $("#key-name").val().trim(), expires_at: $("#key-expires").val(), permissions };

        if (!payload.name) return notify.popup("กรุณากรอกชื่อ", "warning");
        if ($("#key-expires")[0].validity.badInput) return notify.popup("กรุณาเลือกวันและเวลาหมดอายุให้ครบ", "warning");
        if (Object.values(permissions).every(v => v === "none")) return notify.popup("กรุณาให้สิทธิ์อย่างน้อย 1 เมนู", "warning");
        if (id) payload.id = id;

        const btn = $("#submit-key-btn").prop("disabled", true);
        const res = await send(id ? "PUT" : "POST", payload);
        btn.prop("disabled", false);
        if (!res) return;

        reload();
        if (id) {
            $("#keyModal").modal("hide");
            notify.popup("บันทึกสำเร็จ", "success");
        } else {
            // รอ modal แรกปิดก่อน ไม่งั้น Bootstrap จะปลดล็อก scroll ผิด
            $("#keyModal").one("hidden.bs.modal", () => showNewKey(res.api_key, permissions)).modal("hide");
        }
    });

    // ------------------------- แสดง key ใหม่ -------------------------
    function showNewKey(key, permissions) {
        const readable = Object.keys(permissions).find(m => permissions[m] === "read" || permissions[m] === "readwrite");
        $("#new-key-value").val(key);
        $("#new-key-example-box").toggle(!!readable);
        if (readable) {
            const path = $(`.perm-row[data-menu="${readable}"]`).data("example");
            $("#new-key-example").val(`curl -H "X-API-Key: ${key}" "${BASE_URL}${path}"`);
        }
        $("#copy-key-btn span").text("คัดลอก");
        $("#newKeyModal").modal("show");
    }

    $("#copy-key-btn").on("click", function () {
        // ใช้ execCommand เพราะ navigator.clipboard ใช้ไม่ได้บน http://192.168.x.x (ไม่ใช่ HTTPS)
        $("#new-key-value").trigger("focus")[0].select();
        $(this).find("span").text(document.execCommand("copy") ? "คัดลอกแล้ว" : "กด Ctrl+C");
    });

    // ไม่ทิ้ง key ไว้ในหน้าเว็บหลังปิด
    $("#newKeyModal").on("hidden.bs.modal", () => $("#new-key-value, #new-key-example").val(""));

    // ------------------------- ปุ่มในตาราง -------------------------
    $("#api-keys-table tbody")
        .on("click", ".edit-btn", function () { openForm(rowOf(this)); })
        .on("click", ".toggle-btn", async function () {
            const row = rowOf(this);
            const enable = row.is_active != 1;
            const ok = await appConfirm({
                title: enable ? "เปิดใช้งาน key?" : "ปิดใช้งาน key?",
                message: `<strong>${esc(row.name)}</strong>` + (enable ? "" : "<br>แอปที่ใช้ key นี้จะเรียก API ไม่ได้ทันที"),
                confirmText: enable ? "เปิดใช้งาน" : "ปิดใช้งาน"
            });
            if (ok && await send("PUT", { id: row.id, is_active: enable ? 1 : 0 })) reload();
        })
        .on("click", ".delete-btn", async function () {
            const row = rowOf(this);
            const ok = await appConfirm({
                title: "ลบ API key?",
                message: `<strong>${esc(row.name)}</strong><br>ลบถาวร กู้คืนไม่ได้ ถ้าต้องการหยุดชั่วคราวให้ใช้ "ปิดใช้งาน"`,
                confirmText: "ลบ"
            });
            if (ok && await send("DELETE", { id: row.id })) reload();
        });
});
