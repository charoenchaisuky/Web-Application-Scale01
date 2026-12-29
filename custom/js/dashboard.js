// BASE API (ของเดิม)
const BASE_API = (typeof window.API_BASE !== 'undefined')
    ? window.API_BASE
    : ((function () {
        const dir = window.location.pathname.replace(/\/[^/]*$/, '');
        return dir + '/services/api/';
    })()
);

// เก็บ date range ปัจจุบัน (สำหรับ drill-down)
let _currentStart = null;
let _currentEnd   = null;

// =========================
// Date Utilities (เหมือน all_reports.js)
// =========================
const dateToYMD = (d) => {
    const year  = d.getFullYear();
    const month = String(d.getMonth() + 1).padStart(2, '0');
    const day   = String(d.getDate()).padStart(2, '0');
    return `${year}-${month}-${day}`;
};

function getDateRange(type) {
    const now = new Date();
    const Y = now.getFullYear();
    let start, end = dateToYMD(now);

    switch (type) {
        case 'today':
            start = end;
            break;
        case 'this_week': {
            const dow = now.getDay() === 0 ? 7 : now.getDay();
            const monday = new Date(now);
            monday.setDate(now.getDate() - dow + 1);
            const sunday = new Date(monday);
            sunday.setDate(monday.getDate() + 6);
            start = dateToYMD(monday);
            end   = dateToYMD(sunday);
            break;
        }
        case 'this_month': {
            start = dateToYMD(new Date(Y, now.getMonth(), 1));
            end   = dateToYMD(new Date(Y, now.getMonth() + 1, 0));
            break;
        }
        case 'this_year':
            start = `${Y}-01-01`;
            end   = `${Y}-12-31`;
            break;
        case 'q1_current_year': start = `${Y}-01-01`; end = `${Y}-03-31`; break;
        case 'q2_current_year': start = `${Y}-04-01`; end = `${Y}-06-30`; break;
        case 'q3_current_year': start = `${Y}-07-01`; end = `${Y}-09-30`; break;
        case 'q4_current_year': start = `${Y}-10-01`; end = `${Y}-12-31`; break;
        default:
            start = dateToYMD(new Date(Y, now.getMonth(), 1));
            end   = dateToYMD(new Date(Y, now.getMonth() + 1, 0));
    }
    return { startDate: start, endDate: end };
}

// =========================
// โหลดข้อมูล Dashboard
// =========================
async function loadDashboardData(start = null, end = null) {

    _currentStart = start;
    _currentEnd   = end;

    let url = `${BASE_API}/dashboard_data.php`;

    if (start && end) {
        url += `?start=${start}&end=${end}`;
    }

    try {
        const response = await fetch(url);
        const result = await response.json();

        if (!result.success) throw new Error(result.error);

        const data = result.data;

        // Summary cards
        document.getElementById('summary-pending').textContent =
            data.pending_trucks;

        document.getElementById('summary-today-trips').textContent =
            data.today_completed_trips;

        document.getElementById('summary-today-net').textContent =
            parseFloat(data.today_total_net_weight || 0).toFixed(3);

        // Chart render
        renderChart(data.last_7_days_chart, data.date_range);

        // Title
        if (data.date_range) {
            const f = d => {
                const [y, m, d2] = d.split("-");
                return `${d2}/${m}/${y}`;
            };

            document.getElementById("chart-title").textContent =
                `สรุปน้ำหนักสุทธิ (${f(data.date_range.start)} ถึง ${f(data.date_range.end)})`;
        }

        // KPI cards
        renderKpiCard(
            'combined',
            data.kpi_combined,
            'bg-purple',
            '#6f42c1'
        );
        renderKpiCard(
            'finished',
            data.kpi_finished_goods,
            'bg-success',
            '#1cc88a'
        );
        renderKpiCard(
            'byproduct',
            data.kpi_byproduct,
            'bg-info',
            '#36b9cc'
        );

    } catch (err) {
        console.error("Dashboard Load Error:", err);

        document.getElementById('summary-pending').textContent = 'Error';
        document.getElementById('summary-today-trips').textContent = 'Error';
        document.getElementById('summary-today-net').textContent = 'Error';
        renderKpiCard('finished',  null, 'bg-secondary', '#858796');
        renderKpiCard('byproduct', null, 'bg-secondary', '#858796');
    }
}

// =========================
// Render KPI Card
// =========================
function renderKpiCard(key, kpi, barClass, borderColor) {

    const elPct = document.getElementById(`kpi-pct-${key}`);
    const elBar = document.getElementById(`kpi-bar-${key}`);
    const elSub = document.getElementById(`kpi-sub-${key}`);
    const elCard = document.getElementById(`kpi-card-${key}`);

    if (!kpi || kpi.total === 0) {
        if (elPct) elPct.textContent = 'ไม่มีข้อมูล';
        if (elBar) { elBar.style.width = '0%'; elBar.style.backgroundColor = borderColor; }
        if (elSub) elSub.textContent = 'ไม่มีข้อมูลในช่วงที่เลือก';
        if (elCard) elCard.style.borderLeftColor = '#d1d3e2';
        return;
    }

    const pct = kpi.percent !== null ? kpi.percent : 0;

    if (elPct) elPct.textContent = `${pct}%`;
    if (elBar) {
        elBar.style.width = `${pct}%`;
        elBar.style.backgroundColor = borderColor;
    }
    if (elSub) {
        elSub.textContent = `ตรงเวลา ${kpi.ontime} จาก ${kpi.total} เที่ยว`;
    }
    if (elCard) elCard.style.borderLeftColor = borderColor;
}

// =========================
// Render Chart
// =========================
let _chartInstance = null;

function renderChart(chartData, range = null) {

    const labels = [];
    const points = [];
    const dateMap = new Map();

    if (range) {
        const s = new Date(range.start);
        const e = new Date(range.end);

        let loop = new Date(s);

        while (loop <= e) {
            const key = `${loop.getDate()}/${loop.getMonth() + 1}`;
            dateMap.set(key, 0);
            loop.setDate(loop.getDate() + 1);
        }
    } else {
        for (let i = 6; i >= 0; i--) {
            const d = new Date();
            d.setDate(d.getDate() - i);
            const key = `${d.getDate()}/${d.getMonth() + 1}`;
            dateMap.set(key, 0);
        }
    }

    chartData.forEach(row => {
        const d = new Date(row.date);
        const key = `${d.getDate()}/${d.getMonth() + 1}`;

        if (dateMap.has(key)) dateMap.set(key, parseFloat(row.total_net));
    });

    dateMap.forEach((v, k) => {
        labels.push(k);
        points.push(v);
    });

    const ctx = document.getElementById("myAreaChart");

    // ทำลาย instance เก่าก่อน (กัน chart ซ้อน)
    if (_chartInstance) {
        _chartInstance.destroy();
        _chartInstance = null;
    }

    _chartInstance = new Chart(ctx, {
        type: 'line',
        data: {
            labels: labels,
            datasets: [{
                label: "น้ำหนักสุทธิ",
                backgroundColor: "rgba(78,115,223,0.05)",
                borderColor: "rgba(78,115,223,1)",
                data: points
            }]
        },
        options: {
            maintainAspectRatio: false,
            legend: { display: false }
        }
    });
}

// =========================
// KPI Drill-down Modal
// =========================
let _kpiDetailTable = null;
let _currentKpiNote = null;   // KPI ที่เปิดอยู่ใน Modal (ใช้กับปุ่ม Export Excel)

async function openKpiDetail(note) {

    _currentKpiNote = note;

    // fallback เป็นวันนี้ถ้ายังไม่เคยค้นหา
    const todayStr = new Date().toISOString().slice(0, 10);
    const start = _currentStart || todayStr;
    const end   = _currentEnd   || todayStr;

    // กำหนดสี/ชื่อตาม note
    let color, title;
    if (note === 'ขึ้นสินค้าสำเร็จรูป') {
        color = '#1cc88a';
        title = '📦 สินค้าสำเร็จรูป — รายละเอียด KPI';
    } else if (note === 'ขึ้นผลพลอยได้') {
        color = '#36b9cc';
        title = '♻️ ผลพลอยได้ — รายละเอียด KPI';
    } else {
        color = '#6f42c1';
        title = '🔢 สินค้าสำเร็จรูป & ผลพลอยได้ — รายละเอียด KPI (รวม)';
    }

    // ตั้งค่า modal header
    const header = document.getElementById('kpi-modal-header');
    if (header) header.style.background = color;

    const labelEl = document.getElementById('kpiDetailModalLabel');
    if (labelEl) labelEl.textContent = title;

    // reset summary
    const sumEl = document.getElementById('kpi-modal-summary-text');
    if (sumEl) sumEl.textContent = 'กำลังโหลด...';

    // reset tbody
    const tbody = document.getElementById('kpi-detail-tbody');
    if (tbody) tbody.innerHTML = '<tr><td colspan="11" class="text-center py-3"><i class="fas fa-spinner fa-spin"></i> กำลังโหลด...</td></tr>';

    // ทำลาย DataTable เก่า
    if (_kpiDetailTable) {
        _kpiDetailTable.destroy();
        _kpiDetailTable = null;
    }

    // เปิด modal
    $('#kpiDetailModal').modal('show');

    // สร้าง URL
    let url = `${BASE_API}/dashboard_data.php?type=kpi_detail&note=${encodeURIComponent(note)}`;
    if (start && end) url += `&start=${start}&end=${end}`;

    try {
        const res  = await fetch(url);
        const json = await res.json();

        if (!json.success) throw new Error(json.error);

        const rows = json.data;

        // --- summary bar ---
        const total  = rows.length;
        const ontime = rows.filter(r => r.is_ontime == 1).length;
        const pct    = total > 0 ? (ontime / total * 100).toFixed(1) : '-';

        if (sumEl) {
            sumEl.innerHTML = `
                <i class="fas fa-chart-pie fa-fw"></i>
                ตรงเวลา <strong class="text-success">${ontime}</strong> เที่ยว
                &nbsp;|&nbsp;
                ไม่ตรงเวลา <strong class="text-danger">${total - ontime}</strong> เที่ยว
                &nbsp;|&nbsp;
                รวม <strong>${total}</strong> เที่ยว
                &nbsp;|&nbsp;
                KPI = <strong>${pct}%</strong>
            `;
        }

        // --- render rows ---
        if (tbody) {
            if (total === 0) {
                tbody.innerHTML = '<tr><td colspan="11" class="text-center text-muted py-3">ไม่มีข้อมูลในช่วงที่เลือก</td></tr>';
                return;
            }

            tbody.innerHTML = rows.map((r, idx) => {

                const isOntime   = r.is_ontime == 1;
                const badge      = isOntime
                    ? `<span class="badge badge-success">ตรงเวลา</span>`
                    : `<span class="badge badge-danger">ไม่ตรงเวลา</span>`;

                const netW = parseFloat(r.net_weight || 0).toLocaleString('th-TH', {minimumFractionDigits: 3});
                const dur  = r.duration_minutes !== null ? `${r.duration_minutes}` : '-';

                const fmtDT = dt => {
                    if (!dt) return '-';
                    const d = new Date(dt);
                    const pad = n => String(n).padStart(2, '0');
                    return `${pad(d.getDate())}/${pad(d.getMonth()+1)}/${d.getFullYear()+543} ${pad(d.getHours())}:${pad(d.getMinutes())}`;
                };

                const rowClass = isOntime ? '' : 'table-danger';

                const noteLabel = r.note
                    ? `<span class="badge badge-light border">${r.note}</span>`
                    : '<span class="text-muted">-</span>';

                return `
                    <tr class="${rowClass}">
                        <td class="text-center">${idx + 1}</td>
                        <td>${r.plate || '-'}</td>
                        <td>${r.ticket_number || '-'}</td>
                        <td>${r.company_name || '-'}</td>
                        <td>${r.product_name || '-'}</td>
                        <td>${noteLabel}</td>
                        <td class="text-right">${netW}</td>
                        <td>${fmtDT(r.weigh_in_datetime)}</td>
                        <td>${fmtDT(r.weigh_out_datetime)}</td>
                        <td class="text-right ${!isOntime ? 'font-weight-bold text-danger' : ''}">${dur}</td>
                        <td class="text-center">${badge}</td>
                    </tr>
                `;
            }).join('');

            // เปิด DataTable (ภาษาไทยจาก global default ที่ตั้งใน footer_scripts.php)
            _kpiDetailTable = $('#kpi-detail-table').DataTable({
                paging:    true,
                pageLength: 25,
                ordering:  true,
                searching: true,
                order: [[8, 'desc']]   // เรียงตามระยะเวลา มากสุดก่อน
            });
        }

    } catch (err) {
        console.error("KPI Detail Error:", err);
        if (tbody) tbody.innerHTML = `<tr><td colspan="11" class="text-center text-danger py-3">เกิดข้อผิดพลาด: ${err.message}</td></tr>`;
    }
}

// =========================
// Event: DOMContentLoaded
// =========================
document.addEventListener('DOMContentLoaded', () => {

    // โหลด default = วันนี้ (preset: today)
    const { startDate, endDate } = getDateRange('today');
    loadDashboardData(startDate, endDate);

    // ---- Tab Toggle ----
    document.querySelectorAll('#dashFilterTabs .nav-link').forEach(link => {
        link.addEventListener('click', e => {
            e.preventDefault();
            document.querySelectorAll('#dashFilterTabs .nav-link')
                .forEach(el => el.classList.remove('active'));
            link.classList.add('active');
            const mode = link.dataset.mode;
            document.getElementById('dash-preset-container').style.display =
                mode === 'preset' ? 'block' : 'none';
            document.getElementById('dash-custom-container').style.display =
                mode === 'custom' ? 'block' : 'none';
        });
    });

    // ---- Preset Search ----
    document.getElementById('dash_btn_search')?.addEventListener('click', () => {
        const type = document.getElementById('dash-range-selector').value;
        const { startDate, endDate } = getDateRange(type);
        loadDashboardData(startDate, endDate);
    });

    // ---- Custom Search ----
    document.getElementById('dash-custom-search-btn')?.addEventListener('click', () => {
        const start = document.getElementById('dash_start_date').value;
        const end   = document.getElementById('dash_end_date').value;
        if (!start || !end) { alert('กรุณาเลือกช่วงวันที่ให้ครบ'); return; }
        if (start > end)    { alert('วันที่เริ่มต้นต้องไม่เกินวันที่สิ้นสุด'); return; }
        loadDashboardData(start, end);
    });

    // ---- Reset ----
    document.getElementById('dash-reset-btn')?.addEventListener('click', () => {
        document.querySelectorAll('#dashFilterTabs .nav-link')
            .forEach(el => el.classList.remove('active'));
        document.getElementById('dash-tab-preset').classList.add('active');
        document.getElementById('dash-preset-container').style.display = 'block';
        document.getElementById('dash-custom-container').style.display = 'none';
        document.getElementById('dash-range-selector').value = 'today';
        document.getElementById('dash_start_date').value     = '';
        document.getElementById('dash_end_date').value       = '';
        const { startDate, endDate } = getDateRange('today');
        loadDashboardData(startDate, endDate);
    });

    // ---- Export Excel: เฉพาะ KPI ที่เปิดอยู่ใน Modal ----
    document.getElementById('kpi-export-btn')?.addEventListener('click', e => {
        if (_currentKpiNote) exportKpiExcel(_currentKpiNote, e.currentTarget);
    });

    // ---- Export Excel: ทั้ง 3 KPI (1 ไฟล์ 3 Sheet) ----
    document.getElementById('kpi-export-all-btn')?.addEventListener('click', e => {
        exportKpiExcel('all', e.currentTarget);
    });

    // ---- KPI card click → drill-down ----
    document.querySelectorAll('.kpi-card').forEach(card => {
        card.addEventListener('click', () => {
            const note = card.dataset.note;
            if (note) openKpiDetail(note);
        });
    });
});

// =========================
// KPI Export Excel
// - ใช้ช่วงวันที่เดียวกับที่โหลด KPI ล่าสุด (_currentStart/_currentEnd)
// - note: 'combined' | 'ขึ้นสินค้าสำเร็จรูป' | 'ขึ้นผลพลอยได้' | 'all'
// - Export ทุกแถวตามช่วงวันที่ (ไม่ขึ้นกับช่องค้นหาของ DataTable ใน Modal)
// =========================
async function exportKpiExcel(note, btn) {
    const todayStr = dateToYMD(new Date());   // วันที่ตามเวลาเครื่อง (ไม่ใช่ UTC)
    const start = _currentStart || todayStr;
    const end   = _currentEnd   || todayStr;

    const url = `${BASE_API.replace(/\/+$/, '')}/kpi_export.php`
        + `?note=${encodeURIComponent(note)}`
        + `&start=${encodeURIComponent(start)}&end=${encodeURIComponent(end)}`;

    const oldHtml = btn ? btn.innerHTML : '';
    if (btn) {
        btn.disabled = true;
        btn.innerHTML = '<i class="fas fa-spinner fa-spin fa-fw"></i> กำลังสร้างไฟล์...';
    }

    try {
        const res  = await fetch(url, { credentials: 'same-origin' });
        const type = res.headers.get('Content-Type') || '';

        // Server ตอบ JSON = Error (ไม่ได้ Login / พารามิเตอร์ผิด / สร้างไฟล์ไม่สำเร็จ)
        if (!res.ok || type.indexOf('application/json') !== -1) {
            let msg = `HTTP ${res.status}`;
            try { const j = await res.json(); msg = j.error || msg; } catch (e) { /* ignore */ }
            throw new Error(msg);
        }

        const blob = await res.blob();

        let filename = `KPI_${start}_${end}.xlsx`;
        const cd = res.headers.get('Content-Disposition') || '';
        const m  = cd.match(/filename="([^"]+)"/);
        if (m) filename = m[1];

        const a = document.createElement('a');
        a.href = URL.createObjectURL(blob);
        a.download = filename;
        document.body.appendChild(a);
        a.click();
        setTimeout(() => { URL.revokeObjectURL(a.href); a.remove(); }, 1000);

    } catch (err) {
        console.error('KPI Export Error:', err);
        if (window.notify && typeof window.notify.popup === 'function') {
            window.notify.popup('Export ไม่สำเร็จ: ' + err.message, 'error');
        } else {
            alert('Export ไม่สำเร็จ: ' + err.message);
        }
    } finally {
        if (btn) {
            btn.disabled = false;
            btn.innerHTML = oldHtml;
        }
    }
}
