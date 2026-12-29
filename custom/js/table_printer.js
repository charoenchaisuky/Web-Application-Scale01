/**
 * table_printer.js (Modern Version)
 */

window.printDataTable = function (tableId, reportTitle = "รายงาน") {
    const dt = $(tableId).DataTable();
    const rows = dt.rows().data().toArray();

    if (!rows.length) {
        return notify.popup("ไม่มีข้อมูลในตาราง", "warning");
    }

    // ดึง headers (ยกเว้นคอลัมน์ Action)
    let headers = dt.columns().header().toArray()
        .map(h => $(h).text())
        .filter(h => h !== "การดำเนินการ");

    // สร้าง HTML
    let tableHTML = `
        <h2 style="text-align:center; margin-bottom:20px;">${reportTitle}</h2>
        <table class="table table-bordered table-sm">
            <thead><tr>
                <th>ลำดับ</th>
                ${headers.map(h => `<th>${h}</th>`).join("")}
            </tr></thead>
            <tbody>
                ${rows.map((row, index) => {
                    return `
                        <tr>
                            <td>${index + 1}</td>
                            ${headers.map(h => `<td>${row[h] || ""}</td>`).join("")}
                        </tr>
                    `;
                }).join("")}
            </tbody>
        </table>
    `;

    // เปิดหน้าต่างพิมพ์
    let w = window.open("", "", "width=900,height=650");
    w.document.write(`
        <html>
        <head>
            <title>${reportTitle}</title>
            <link rel="stylesheet" href="vendor/bootstrap/css/bootstrap.min.css">
        </head>
        <body>${tableHTML}</body>
        </html>
    `);

    w.document.close();
    setTimeout(() => w.print(), 400);
};
