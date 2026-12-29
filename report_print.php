<?php
require_once 'includes/auth_guard.php';
$start_date = $_GET['start_date'] ?? date('Y-m-d');
$end_date = $_GET['end_date'] ?? date('Y-m-d');
$status = $_GET['status'] ?? 'completed'; // Default to completed trips
?>
<!DOCTYPE html>
<html lang="th">
<head>
    <meta charset="UTF-8">
    <title>รายงานการชั่งน้ำหนัก</title>
    <link href="vendor/sb-admin-2/sb-admin-2.min.css" rel="stylesheet">
    <style>
        body { font-family: 'Sarabun', sans-serif; background: #fff; }
        .container { padding-top: 20px; }
        h3 { text-align: center; }
        table { font-size: 0.9em; }
        @media print {
            .no-print { display: none; }
            body { margin: 0; }
        }
    </style>
</head>
<body>
<div class="container">
    <h3>รายงานการชั่งน้ำหนัก</h3>
    <p class="text-center">
        <strong>ช่วงวันที่:</strong> <span id="report-dates"></span>
        <strong>สถานะ:</strong> <span id="report-status"></span>
    </p>

    <div id="loader" class="text-center p-5">
        <div class="spinner-border" role="status"><span class="sr-only">Loading...</span></div>
    </div>
    
    <table class="table table-bordered table-sm" id="report-table" style="display:none;">
        <thead class="thead-light">
            <tr>
                <th>วันที่</th>
                <th>ทะเบียนรถ</th>
                <th>บริษัท</th>
                <th>สินค้า</th>
                <th>น้ำหนักเข้า</th>
                <th>น้ำหนักออก</th>
                <th>น้ำหนักสุทธิ</th>
            </tr>
        </thead>
        <tbody id="report-body"></tbody>
        <tfoot id="report-footer"></tfoot>
    </table>
    
    <div class="no-print text-center mt-4">
        <button onclick="window.print()" class="btn btn-primary">พิมพ์รายงาน</button>
    </div>
</div>

<script>
    const START_DATE = '<?php echo htmlspecialchars($start_date); ?>';
    const END_DATE = '<?php echo htmlspecialchars($end_date); ?>';
    const STATUS = '<?php echo htmlspecialchars($status); ?>';
    const BASE_API = 'services/api';

    const formatDate = (dStr) => {
        if (!dStr) return '';
        const d = new Date(dStr);
        return `${String(d.getDate()).padStart(2, '0')}/${String(d.getMonth() + 1).padStart(2, '0')}/${d.getFullYear() + 543}`;
    };

    async function loadReportData() {
        document.getElementById('report-dates').textContent = `${formatDate(START_DATE)} - ${formatDate(END_DATE)}`;
        document.getElementById('report-status').textContent = STATUS;
        
        let apiUrl = '';
        if (STATUS === 'pending') {
            apiUrl = `${BASE_API}/trips.php?status=open`;
        } else {
            apiUrl = `${BASE_API}/reports.php?type=all&start_date=${START_DATE}&end_date=${END_DATE}&status=${encodeURIComponent(STATUS)}`;
        }

        try {
            const response = await fetch(apiUrl);
            const result = await response.json();
            if (!result.success) throw new Error(result.error);
            
            const reports = result.data;
            const reportBody = document.getElementById('report-body');
            let totalNet = 0;

            if (reports.length === 0) {
                reportBody.innerHTML = '<tr><td colspan="7" class="text-center">ไม่พบข้อมูล</td></tr>';
            } else {
                 reportBody.innerHTML = reports.map(r => {
                    const net = parseFloat(r.net_weight || 0);
                    totalNet += net;
                    return `<tr>
                        <td>${formatDate(r.updated_at || r.created_at)}</td>
                        <td>${r.plate}</td>
                        <td>${r.company_name || 'N/A'}</td>
                        <td>${r.product_name || 'N/A'}</td>
                        <td>${parseFloat(r.gross_weight_in || 0).toFixed(3)}</td>
                        <td>${parseFloat(r.gross_weight_out || 0).toFixed(3)}</td>
                        <td><strong>${net.toFixed(3)}</strong></td>
                    </tr>`;
                }).join('');
                
                document.getElementById('report-footer').innerHTML = `
                    <tr class="table-active font-weight-bold">
                        <td colspan="6" class="text-right">น้ำหนักสุทธิรวม:</td>
                        <td>${totalNet.toFixed(3)}</td>
                    </tr>
                `;
            }
            
            document.getElementById('loader').style.display = 'none';
            document.getElementById('report-table').style.display = 'table';
            window.print(); // Auto print on load
            
        } catch (error) {
            document.getElementById('loader').innerHTML = `<p class="text-danger">Error: ${error.message}</p>`;
        }
    }
    
    window.onload = loadReportData;
</script>

</body>
</html>