/**
 * app_notifier.js — Unified Notification System
 * (Popup + Banner + Loading + SmartLoading + LoaderMini)
 */

// สร้าง container สำหรับ loaderMini (มุมขวาล่าง)
(function initLoaderMiniContainer() {
  const div = document.createElement("div");
  div.id = "loader-mini-container";
  div.style.position = "fixed";
  div.style.bottom = "18px";
  div.style.right = "18px";
  div.style.zIndex = "999999";
  div.style.display = "none";
  div.innerHTML = `
    <div id="loader-mini" style="
        padding: 10px 14px;
        background: rgba(0,0,0,0.75);
        color: #fff;
        border-radius: 8px;
        font-size: 13px;
        display: flex;
        align-items: center;
        gap: 8px;
        box-shadow: 0 3px 12px rgba(0,0,0,0.3);
    ">
        <div class="spinner-border spinner-border-sm text-light"></div>
        <span>กำลังโหลด...</span>
    </div>
  `;
  document.body.appendChild(div);
})();


/* =============================================================
 * MAIN NOTIFIER OBJECT
 * ============================================================= */
window.notify = {

  /* -------------------------------------------------------------
   * Popup (SweetAlert2)
   * ------------------------------------------------------------- */
  popup(message, type = "info") {
    Swal.fire({
      icon: type,
      title: message,
      timer: 1800,
      showConfirmButton: false,
      allowOutsideClick: false,
      allowEscapeKey: false,
      backdrop: false,
      timerProgressBar: true,

      didOpen: () => {
        // ป้องกัน DataTables รีเฟรชจน popup หายเร็ว
        Swal.stopTimer();
        setTimeout(() => Swal.resumeTimer(), 150);
      }
    });
  },


  /* -------------------------------------------------------------
   * Banner (Bootstrap Alert)
   * ------------------------------------------------------------- */
  banner(message, type = "info") {
    const container = document.getElementById("status-message-container");
    if (!container) {
      console.warn("Missing #status-message-container → fallback to popup()");
      return this.popup(message, type);
    }

    container.innerHTML = `
      <div class="alert alert-${type} alert-dismissible fade show" role="alert">
        ${message}
        <button type="button" class="close" data-dismiss="alert">
          <span>&times;</span>
        </button>
      </div>
    `;

    setTimeout(() => {
      $(container.querySelector(".alert")).alert("close");
    }, 5000);
  },


  /* -------------------------------------------------------------
   * Loading Immediate (SweetAlert2)
   * ------------------------------------------------------------- */
  loading(text = "กำลังดำเนินการ...") {
    Swal.fire({
      title: text,
      allowOutsideClick: false,
      allowEscapeKey: false,
      didOpen: () => Swal.showLoading(),
    });
  },


  /* -------------------------------------------------------------
   * Close SweetAlert2 Loader
   * ------------------------------------------------------------- */
  close() {
    Swal.close();
  },


  /* -------------------------------------------------------------
   * Loader MINI — มุมขวาล่างแบบ Odoo
   * ------------------------------------------------------------- */
  loaderMiniShow(text = "กำลังโหลด...") {
    const box = document.getElementById("loader-mini-container");
    if (!box) return;
    box.querySelector("span").textContent = text;
    box.style.display = "block";
  },

  loaderMiniHide() {
    const box = document.getElementById("loader-mini-container");
    if (!box) return;
    box.style.display = "none";
  },


  /* -------------------------------------------------------------
   * Smart Loading (delay ก่อนโชว์)
   * ------------------------------------------------------------- */
  loadingSmart(text = "กำลังดำเนินการ...", delayMs = 250) {
    let timer = setTimeout(() => {
      Swal.fire({
        title: text,
        allowOutsideClick: false,
        allowEscapeKey: false,
        didOpen: () => Swal.showLoading()
      });
    }, delayMs);

    return {
      close() {
        clearTimeout(timer);
        Swal.close();
      }
    };
  }

};

/**
 * appConfirm — กล่องยืนยัน
 * ใช้ SweetAlert2 แทน Bootstrap Modal
 */

window.appConfirm = function ({
    title = "ยืนยันการทำรายการ",
    message = "คุณต้องการดำเนินการต่อหรือไม่?",
    confirmText = "ยืนยัน",
    cancelText = "ยกเลิก",
    icon = "warning"
} = {}) {

    return Swal.fire({
        title: title,
        html: message,
        icon: icon,
        showCancelButton: true,
        confirmButtonText: confirmText,
        cancelButtonText: cancelText,
        reverseButtons: true,
        allowOutsideClick: false,
        allowEscapeKey: false
    }).then(result => result.isConfirmed);
};
