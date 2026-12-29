$(document).ready(function () {

    $(".manage-btn").on("click", function () {

        let uid = $(this).data("user");
        let uname = $(this).data("name");

        Swal.fire({
            title: `ตั้งสิทธิ์การมองเห็นเมนู<br><small>${uname}</small>`,
            html: `<div id="perm-box" style="padding:10px;">กำลังโหลด...</div>`,
            width: 600,
            showCancelButton: true,
            confirmButtonText: "บันทึก",
            cancelButtonText: "ยกเลิก",
            didOpen: () => loadPermissions(uid),
            preConfirm: () => savePermissions(uid),
            allowOutsideClick: false
        });

    });

});

$(document).on("click", ".reset-pass-btn", function () {

    let uid = $(this).data("user");
    let uname = $(this).data("name");

    Swal.fire({
        icon: "question",
        title: `Reset Password ของ ${uname}?`,
        text: "ระบบจะสุ่มรหัสผ่านใหม่ 8 หลัก",
        showCancelButton: true,
        confirmButtonText: "ยืนยัน",
        cancelButtonText: "ยกเลิก"
    }).then(res => {

        if (!res.isConfirmed) return;

        Swal.showLoading();

        fetch(window.apiUrl("reset_password.php"), {
            method: "POST",
            body: JSON.stringify({ user_id: uid })
        })
        .then(r => r.json())
        .then(data => {
            if (!data.success) {
                Swal.fire("ผิดพลาด", data.error, "error");
                return;
            }

            Swal.fire({
                icon: "success",
                title: "รีเซ็ตรหัสผ่านสำเร็จ",
                html: `
                    <div style="font-size:18px; margin-top:4px;">
                        รหัสใหม่: <b>${data.new_password}</b>
                    </div>
                    <small>คัดลอกให้ผู้ใช้งานได้ทันที</small>
                `
            });
        });
    });
});

$(".toggle-active-btn").on("click", function () {

    let uid   = $(this).data("user");
    let uname = $(this).data("name");
    let active = $(this).data("active"); // 1 = active → disable, 0 = disabled → enable

    let nextState = active ? 0 : 1;
    let title = nextState 
        ? `เปิดการใช้งานผู้ใช้ <br><b>${uname}</b>?`
        : `ปิดการใช้งานผู้ใช้ <br><b>${uname}</b>?`;

    let confirmText = nextState ? "เปิดใช้งาน" : "ปิดการใช้งาน";

    Swal.fire({
        title: title,
        icon: "warning",
        showCancelButton: true,
        confirmButtonText: confirmText,
        cancelButtonText: "ยกเลิก"
    }).then(result => {
        if (!result.isConfirmed) return;

        fetch(window.apiUrl("toggle_user_active.php"), {
            method: "POST",
            body: JSON.stringify({
                user_id: uid,
                is_active: nextState
            })
        })
        .then(r => r.json())
        .then(res => {
            if (!res.success) {
                Swal.fire("ผิดพลาด", res.error, "error");
                return;
            }

            Swal.fire({
                icon: "success",
                title: "สำเร็จ",
                timer: 900,
                showConfirmButton: false
            }).then(() => location.reload());
        });
    });

});


function loadPermissions(uid) {
    fetch(window.apiUrl("permissions_get.php?user_id=" + uid))
        .then(r => r.json())
        .then(res => {
            $("#perm-box").html(res.html);
        });
}

function savePermissions(uid) {

    Swal.showLoading();

    let perm = {};

    $(".perm-check").each(function () {
        let key = $(this).data("key");
        perm[key] = this.checked ? 1 : 0;
    });

    return fetch(window.apiUrl("permissions_save.php"), {
        method: "POST",
        body: JSON.stringify({ user_id: uid, permissions: perm })
    })
    .then(r => r.json())
    .then(res => {
        if (!res.success) {
            Swal.showValidationMessage(res.error);
        }
    });

}
