// -----------------------------------------------------------
// manage_ticket_settings.js (ข้อมูลทั่วไปของใบชั่งน้ำหนัก)
// -----------------------------------------------------------

const BASE_API = (typeof window.API_BASE !== "undefined")
  ? window.API_BASE
  : (function () {
      const dir = window.location.pathname.replace(/\/[^/]*$/, "");
      return dir + "/services/api/";
    })();

document.addEventListener('DOMContentLoaded', () => {
  loadTicketSettings();
  document.getElementById('ticket-settings-form').addEventListener('submit', saveTicketSettings);
});

// -----------------------------------------------------------
// โหลดข้อมูลตั้งค่าปัจจุบัน
// -----------------------------------------------------------
async function loadTicketSettings() {
  try {
    const res = await fetch(`${BASE_API}settings_ticket.php`);
    const json = await res.json();

    if (!json.success || !json.data) {
      notify.popup("โหลดข้อมูลไม่สำเร็จ", "error");
      return;
    }

    const s = json.data;
    document.getElementById('company_name').value = s.company_name || '';
    document.getElementById('address').value = s.address || '';
    document.getElementById('phone').value = s.phone || '';
    document.getElementById('signature_label_left').value = s.signature_label_left || '';
    document.getElementById('signature_label_right').value = s.signature_label_right || '';
    document.getElementById('print_datetime_option').value = s.print_datetime_option || 'always';
    document.getElementById('date_format').value = s.date_format || 'thai_long';
    document.getElementById('use_assets_signature').value = s.use_assets_signature || 'yes';

  } catch (err) {
    notify.popup("เกิดข้อผิดพลาด: " + err.message, "error");
  }
}

// -----------------------------------------------------------
// บันทึกค่าที่ตั้งไว้
// -----------------------------------------------------------
async function saveTicketSettings(e) {
  e.preventDefault();
  const loader = notify.loadingSmart("กำลังบันทึก...", 250)

  const data = {
    company_name: document.getElementById('company_name').value.trim(),
    address: document.getElementById('address').value.trim(),
    phone: document.getElementById('phone').value.trim(),
    signature_label_left: document.getElementById('signature_label_left').value.trim(),
    signature_label_right: document.getElementById('signature_label_right').value.trim(),
    print_datetime_option: document.getElementById('print_datetime_option').value,
    date_format: document.getElementById('date_format').value,
    use_assets_signature: document.getElementById('use_assets_signature').value
  };

  try {
    const res = await fetch(`${BASE_API}settings_ticket.php`, {
      method: 'POST',
      headers: { 'Content-Type': 'application/json' },
      body: JSON.stringify(data)
    });
    const json = await res.json();

    loader.close();

    if (json.success) {
      notify.popup("บันทึกสำเร็จ", "success");
    } else {
      notify.popup(json.message || "บันทึกไม่สำเร็จ", "error");
    }

  } catch (err) {
      loader.close();
      notify.popup("เกิดข้อผิดพลาด: " + err.message, "error");
  }

}


