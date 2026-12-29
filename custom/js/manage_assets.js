/**
 * manage_assets.js — Version B (Clean + notify + error-safe)
 * -----------------------------------------------------------
 * - รองรับ Logo / Signature
 * - ใช้ system_assets API
 * - ใช้ notify() แบบเดียวกับ weigh_station.js
 * - Clean code + Error-safe ทุกจุด
 */

const BASE_API = window.API_BASE || "/services/api/";

let current = {
    logo: "",
    signature: ""
};

document.addEventListener("DOMContentLoaded", () => {
    initPage();
});

async function initPage() {
    const loader = notify.loadingSmart("กำลังโหลดข้อมูล...", 250);

    await loadActiveAssets();     // โหลดค่า Active ปัจจุบัน
    initFileTable("logo");
    initFileTable("signature");

    bindUploadButtons();

    loader.close();
}

/* ============================================================
 * 1) โหลดไฟล์ที่ Active จาก system_assets
 * ============================================================ */
async function loadActiveAssets() {
    try {
        const res = await fetch(`${BASE_API}assets.php?category=ticket`);
        const json = await res.json();

        if (!json.success) return;

        const data = json.data || [];
        const logo = data.find(x => x.type === "logo" && x.is_active == 1);
        const sig  = data.find(x => x.type === "signature" && x.is_active == 1);

        current.logo = logo ? logo.file_path : "";
        current.signature = sig ? sig.file_path : "";

        // สำหรับแสดงในฟอร์ม (ถ้าต้องการ)
        $("#logo_path").val(current.logo);
        $("#signature_path").val(current.signature);

    } catch (err) {
        console.error(err);
        notify.popup("โหลดข้อมูลไฟล์ไม่สำเร็จ", "error");
    }
}

/* ============================================================
 * 2) DataTable (Logo + Signature)
 * ============================================================ */
function initFileTable(type) {
    $(`#${type}-table`).DataTable({
        ajax: {
            url: `${BASE_API}assets.php?type=${type}&category=ticket`,
            dataSrc: json => {
                if (!json.success) return [];

                const activePath = current[type];

                return json.data.map(f => ({
                    ...f,
                    is_active: f.file_path === activePath
                }));
            }
        },
        destroy: true,
        processing: true,
        responsive: true,
        columns: [
            { data: null, className: "text-center", render: (d, t, r, meta) => meta.row + 1 },

            {
                data: "file_name",
                render: (name, t, row) => {
                    const badge = row.is_active
                        ? `<span class="badge badge-success ml-2"><i class="fas fa-check"></i> ใช้งานอยู่</span>`
                        : "";
                    return `${name} ${badge}`;
                }
            },

            { data: "size_kb", className: "text-center", render: x => `${x || 0} KB` },

            {
                data: null,
                className: "text-center",
                render: row => `
                    <div class="btn-group btn-group-sm">
                        ${!row.is_active
                            ? `<button class="btn btn-success" onclick="setActive(${row.id}, '${type}')">
                                <i class="fas fa-check"></i>
                               </button>`
                            : ""
                        }
                        <button class="btn btn-info" onclick="previewImage('${row.file_path}')">
                            <i class="fas fa-eye"></i>
                        </button>
                        <button class="btn btn-danger" onclick="confirmDelete(${row.id}, '${type}')">
                            <i class="fas fa-trash"></i>
                        </button>
                    </div>
                `
            }
        ]
    });
}

/* ============================================================
 * 3) Upload Handler
 * ============================================================ */
function bindUploadButtons() {
    $("#upload-logo-btn").on("click", () => handleUpload("logo"));
    $("#upload-signature-btn").on("click", () => handleUpload("signature"));
}

function handleUpload(type) {
    const input = document.createElement("input");
    input.type = "file";
    input.accept = "image/*";
    input.multiple = true;
    input.click();

    input.onchange = () => uploadFiles(input.files, type);
}

async function uploadFiles(files, type) {
    if (!files.length) return;

    const fd = new FormData();
    for (const f of files) fd.append("image_files[]", f);
    fd.append("type", type);
    fd.append("category", "ticket");

    const loader = notify.loadingSmart("กำลังอัปโหลด...", 250);

    try {
        const res = await fetch(`${BASE_API}assets.php`, {
            method: "POST",
            body: fd
        });
        const json = await res.json();
        loader.close();

        if (!json.success) {
            return notify.popup(json.message || "อัปโหลดไม่สำเร็จ", "error");
        }

        notify.popup("อัปโหลดสำเร็จ", "success");

        await loadActiveAssets();
        $(`#${type}-table`).DataTable().ajax.reload(null, false);

    } catch (err) {
        notify.close();
        notify.popup("อัปโหลดล้มเหลว: " + err.message, "error");
    }
}

/* ============================================================
 * 4) ตั้งไฟล์ Active
 * ============================================================ */
async function setActive(id, type) {
    const loader = notify.loadingSmart("กำลังอัปเดต...", 250);

    try {
        const res = await fetch(`${BASE_API}assets.php`, {
            method: "PUT",
            headers: { "Content-Type": "application/json" },
            body: JSON.stringify({ id, type, category: "ticket" })
        });

        const json = await res.json();
        loader.close();

        if (!json.success) {
            return notify.popup(json.message || "อัปเดตไม่สำเร็จ", "error");
        }

        notify.popup("ตั้งไฟล์ใช้งานสำเร็จ", "success");

        await loadActiveAssets();
        $(`#${type}-table`).DataTable().ajax.reload(null, false);

    } catch (err) {
        notify.close();
        notify.popup("อัปเดตล้มเหลว: " + err.message, "error");
    }
}

/* ============================================================
 * 5) ลบไฟล์
 * ============================================================ */
function confirmDelete(id, type) {
    Swal.fire({
        title: "ลบไฟล์นี้หรือไม่?",
        text: "การลบนี้ไม่สามารถย้อนกลับได้",
        icon: "warning",
        showCancelButton: true,
        confirmButtonText: "ลบ",
        cancelButtonText: "ยกเลิก"
    }).then(r => {
        if (r.isConfirmed) deleteFile(id, type);
    });
}

async function deleteFile(id, type) {
    const loader = notify.loadingSmart("กำลังลบไฟล์...", 250);

    try {
        const res = await fetch(`${BASE_API}assets.php`, {
            method: "DELETE",
            headers: { "Content-Type": "application/json" },
            body: JSON.stringify({ id })
        });
        const json = await res.json();

        loader.close();

        if (!json.success) {
            return notify.popup(json.message || "ลบไฟล์ไม่สำเร็จ", "error");
        }

        notify.popup("ลบไฟล์สำเร็จ", "success");

        await loadActiveAssets();
        $(`#${type}-table`).DataTable().ajax.reload(null, false);

    } catch (err) {
        notify.close();
        notify.popup("ลบล้มเหลว: " + err.message, "error");
    }
}

/* ============================================================
 * 6) Utility: Preview Image
 * ============================================================ */
function previewImage(path) {
    Swal.fire({
        imageUrl: path,
        imageAlt: "Preview",
        showCloseButton: true,
        background: "#fff",
        width: "auto"
    });
}
