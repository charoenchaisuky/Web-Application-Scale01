$(document).ready(function () {

    // โหลดข้อมูลผู้ใช้
    fetch(window.apiUrl("user_profile.php"))
        .then(r => r.json())
        .then(res => {
            if (res.success) {
                $("#pf_fullname").text(res.data.fullname);
                $("#pf_username").text(res.data.username);
                $("#pf_role").text(res.data.role);
            }
        });

    // อัปโหลด avatar
    $("#btnUploadAvatar").on("click", function(){
        $("#avatarFile").click();
    });
    $("#avatarFile").on("change", function(){
        const file = this.files[0];
        if (!file) return;

        let fd = new FormData();
        fd.append("avatar", file);

        Swal.fire({
            title: "กำลังอัปโหลด...",
            didOpen: () => Swal.showLoading()
        });

        fetch(window.apiUrl("user_profile.php?action=avatar"), {
            method: "POST",
            body: fd
        })
        .then(r=>r.json())
        .then(res=>{
            Swal.close();
            if (res.success) {
                Swal.fire("สำเร็จ", "อัปเดตรูปโปรไฟล์แล้ว", "success");
                $("#profileAvatar").attr("src", res.file + "?v=" + Date.now());
            } else {
                Swal.fire("ผิดพลาด", res.message, "error");
            }
        });
    });

    $("#btnUploadSignature").on("click", function(){
        $("#signatureFile").click();
    });

    $("#signatureFile").on("change", function(){
        const file = this.files[0];
        if (!file) return;

        let fd = new FormData();
        fd.append("signature", file);

        Swal.fire({ title: "กำลังอัปโหลด...", didOpen: () => Swal.showLoading() });

        fetch(window.apiUrl("user_profile.php?action=signature"), {
            method: "POST",
            body: fd
        })
        .then(r => r.json())
        .then(res => {
            Swal.close();
            if (res.success) {
                Swal.fire("สำเร็จ", "อัปโหลดลายเซ็นแล้ว", "success");
            } else {
                Swal.fire("ผิดพลาด", res.message, "error");
            }
        });
    });

    // แก้ไขข้อมูลส่วนตัว
    $("#btnEditProfile").on("click", function () {

        Swal.fire({
            title: '<span style="font-size:22px; font-weight:700;">แก้ไขข้อมูลส่วนตัว</span>',
            width: 520,
            confirmButtonText: "บันทึก",
            confirmButtonColor: "#4F46E5",
            html: `
                <div style="display:flex; align-items:center; margin-bottom:15px;">
                    <div style="width:120px; font-weight:600; text-align:right; padding-right:15px;">
                        ชื่อ–นามสกุล
                    </div>
                    <input id="sw_fullname" class="swal2-input" style="margin:0; width:260px;" placeholder="กรอกชื่อ–นามสกุล">
                </div>

                <div style="display:flex; align-items:center;">
                    <div style="width:120px; font-weight:600; text-align:right; padding-right:15px;">
                        ชื่อผู้ใช้
                    </div>
                    <input id="sw_username" class="swal2-input" style="margin:0; width:260px;" placeholder="กรอกชื่อผู้ใช้">
                </div>
            `,
            focusConfirm: false,

            didOpen: () => {
                $("#sw_fullname").val($("#pf_fullname").text().trim());
                $("#sw_username").val($("#pf_username").text().trim());
            },

            preConfirm: () => {
                const fullname = $("#sw_fullname").val().trim();
                const username = $("#sw_username").val().trim();

                if (!fullname || !username) {
                    Swal.showValidationMessage("กรุณากรอกข้อมูลให้ครบถ้วน");
                    return false;
                }

                return { fullname, username };
            }
        }).then(result => {
            if (!result.value) return;

            fetch(window.apiUrl("user_profile.php?action=update"), {
                method: "POST",
                headers: { "Content-Type": "application/json" },
                body: JSON.stringify(result.value)
            })
            .then(r => r.json())
            .then(res => {
                if (res.success) {
                    Swal.fire("สำเร็จ", "บันทึกข้อมูลแล้ว", "success")
                        .then(() => location.reload());
                } else {
                    Swal.fire("ผิดพลาด", res.error, "error");
                }
            })
            .catch(err => Swal.fire("ผิดพลาด", "ไม่สามารถเชื่อมต่อเซิร์ฟเวอร์ได้", "error"));
        });

    });



    // เปลี่ยนรหัสผ่าน
    $("#btnChangePassword").on("click", function () {

        Swal.fire({
            title: 'เปลี่ยนรหัสผ่าน',
            html: `
                <div class="sw-field">
                    <input type="password" id="sw_old" class="swal2-input" placeholder="รหัสผ่านเดิม">
                    <i id="eye_old" class="fas fa-eye-slash sw-eye"></i>
                </div>

                <div class="sw-field">
                    <input type="password" id="sw_new" class="swal2-input" placeholder="รหัสผ่านใหม่">
                    <i id="eye_new" class="fas fa-eye-slash sw-eye"></i>
                </div>
            `,
            didOpen: () => {
                const popup = Swal.getPopup();

                popup.querySelector("#eye_old").addEventListener("click", () => {
                    toggleEye(popup.querySelector("#sw_old"), popup.querySelector("#eye_old"));
                });

                popup.querySelector("#eye_new").addEventListener("click", () => {
                    toggleEye(popup.querySelector("#sw_new"), popup.querySelector("#eye_new"));
                });
            },
            preConfirm: () => {
                return {
                    old_password: $("#sw_old").val(),
                    new_password: $("#sw_new").val()
                };
            }
        }).then(result => {
            if (!result.value) return;

            fetch(window.apiUrl("user_profile.php?action=password"), {
                method: "POST",
                body: JSON.stringify(result.value)
            })
            .then(r => r.json())
            .then(res => {
                if (res.success) {
                    Swal.fire("สำเร็จ", "เปลี่ยนรหัสผ่านแล้ว", "success");
                } else {
                    Swal.fire("ผิดพลาด", res.error, "error");
                }
            });
        });

    });


});
function toggleEye(input, icon) {
    const hidden = input.type === "password";
    input.type = hidden ? "text" : "password";

    icon.classList.toggle("fa-eye");
    icon.classList.toggle("fa-eye-slash");
}
