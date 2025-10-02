<?php include 'auth_check.php'; ?>
<?php
// filepath: d:\docker_php\mvr_dashboard\challanType.php
$startFY = 2021;
$endFY = 2026; // Now includes 2025-2026
$years = [];
for ($fy = $startFY; $fy < $endFY; $fy++) {
    $years[] = "$fy-" . ($fy+1);
}
// For current year card: get current month name
$currentMonthName = date('F');
$currentFY = $years[count($years)-1];
?>
<!DOCTYPE html>
<html lang="en">
<head>
    <meta charset="UTF-8">
    <title>Description-wise Challan Count & Amount (All Years)</title>
    <link href="https://cdn.jsdelivr.net/npm/bootstrap@5.3.2/dist/css/bootstrap.min.css" rel="stylesheet">
    <script src="https://code.jquery.com/jquery-3.7.1.min.js"></script>
    <script src="https://cdn.jsdelivr.net/npm/chart.js"></script>
    <style>
        body { background: linear-gradient(135deg, #f8fafc 0%, #e0e7ef 100%); min-height: 100vh; }
        .card-elegant {
            border-radius: 1rem;
            background: #f9fbfd;
            box-shadow: 0 2px 12px rgba(44,62,80,0.07);
            border: none;
        }
        .table thead th, .table thead td {
            background: linear-gradient(90deg, #232526 0%, #414345 100%) !important;
            color: #fff;
            border: none;
            font-size: 1.15rem;
            white-space: nowrap;
        }
        .table tbody td, .table tbody th {
            font-size: 1.1rem;
            vertical-align: middle;
        }
        .table tfoot td {
            font-size: 1.15rem;
            font-weight: bold;
            background: #e3eafc;
            color: #232526;
            border-top: 2px solid #232526;
        }
        .arrow-up { color: #28a745; font-size: 1.1em; font-weight: bold; }
        .arrow-down { color: #dc3545; font-size: 1.1em; font-weight: bold; }
        .sticky-col { position: sticky; left: 0; background: #f9fbfd; z-index: 2; }
        .desc-row { font-weight: 500; }
        .year-card {
            border-radius: 1rem;
            background: linear-gradient(135deg, #4e54c8 60%, #8f94fb 100%);
            color: #fff;
            box-shadow: 0 2px 12px rgba(44,62,80,0.07);
            border: none;
            min-width: 180px;
        }
        .year-card .card-title {
            font-size: 1.1rem;
            font-weight: 600;
            margin-bottom: 0.25rem;
        }
        .year-card .card-text {
            font-size: 1.5rem;
            font-weight: bold;
        }
        .year-card .card-subtitle {
            font-size: 0.95rem;
            color: #e3eafc;
        }
    </style>
</head>
<body>
<?php include 'navigations.php'; ?>

<div class="container-fluid mt-4">

    <!-- Year Cards Row -->
    <div class="row mb-4 g-3 justify-content-center" id="yearCardsRow">
        <?php foreach ($years as $i => $year): ?>
        <div class="col-6 col-md-2">
            <div class="card year-card text-center">
                <div class="card-body py-3">
                    <div class="card-title"><?= $year ?></div>
                    <div class="card-text" id="card-challans-<?= $year ?>">---</div>
                    <div class="card-subtitle" id="card-amount-<?= $year ?>">---</div>
                    <?php if ($i === count($years)-1): ?>
                        <div class="mt-1 small fst-italic">Upto <?= $currentMonthName ?></div>
                    <?php endif; ?>
                </div>
            </div>
        </div>
        <?php endforeach; ?>
    </div>

    <div class="row mb-4">
        <div class="col-12">
            <div class="card card-elegant shadow-sm h-100">
                <div class="card-body">
                    <h5 class="card-title text-center mb-3">Description-wise Challan Count & Amount (2021-2022 to 2025-2026)</h5>
                    <div class="table-responsive">
                        <table class="table table-bordered table-sm mb-0" id="descChallanTable">
                            <thead>
                                <tr>
                                    <th class="sticky-col">Description</th>
                                    <?php foreach ($years as $year): ?>
                                        <th><?= $year ?></th>
                                    <?php endforeach; ?>
                                </tr>
                            </thead>
                            <tbody>
                                <!-- Filled by JS -->
                            </tbody>
                        </table>
                    </div>
                    <div class="form-check mt-3">
                        <input class="form-check-input" type="checkbox" value="" id="showAmountChk">
                        <label class="form-check-label" for="showAmountChk">
                            Show Amount Instead of Challan Count
                        </label>
                    </div>
                </div>
            </div>
        </div>
    </div>
    <!-- Chart -->
    <div class="row mb-4">
        <div class="col-md-6">
            <div class="card card-elegant shadow-sm h-100">
                <div class="card-body">
                    <h5 class="card-title text-center mb-3">Description-wise Challan Trend (Multi-Line)</h5>
                    <div class="chart-container-wrapper">
                        <canvas id="descChallanLineChart"></canvas>
                    </div>
                </div>
            </div>
        </div>
        <div class="col-md-6">
            <div class="card card-elegant shadow-sm h-100">
                <div class="card-body">
                    <h5 class="card-title text-center mb-3">Description-wise Challan Trend (Bar)</h5>
                    <div class="chart-container-wrapper">
                        <canvas id="descChallanBarChart"></canvas>
                    </div>
                </div>
            </div>
        </div>
    </div>
</div>

<script>
const yearLabels = <?= json_encode($years) ?>;
let descChallanLineChart = null;
let descChallanBarChart = null;
let allDescData = {}; // { DESCRIPTIONCODE: { '2021-2022': {NO_CHALLANS, AMOUNT}, ... }, ... }
let descCodes = [];

function fetchAllYearsData() {
    let ajaxCalls = yearLabels.map(fy =>
        $.getJSON('DescriptionCollection.php', { FYEAR: fy })
            .then(data => ({ fy, data }))
    );
    Promise.all(ajaxCalls).then(results => {
        allDescData = {};
        descCodes = [];
        results.forEach(({ fy, data }) => {
            data.forEach(row => {
                let code = row.DESCRIPTIONCODE;
                if (!allDescData[code]) allDescData[code] = {};
                allDescData[code][fy] = {
                    NO_CHALLANS: row.NO_CHALLANS || 0,
                    AMOUNT: row.AMOUNT || 0
                };
                if (!descCodes.includes(code)) descCodes.push(code);
            });
        });
        renderDescChallanTable();
        renderDescChallanLineChart();
        renderDescChallanBarChart();
        updateYearCards();
    });
}

function renderDescChallanTable() {
    let showAmount = $('#showAmountChk').is(':checked');
    let tbody = '';
    let totals = Array(yearLabels.length).fill(0);

    descCodes.forEach(code => {
        tbody += `<tr class="desc-row"><td class="sticky-col fw-bold">${code}</td>`;
        let prevVal = null;
        yearLabels.forEach((year, idx) => {
            let val = allDescData[code][year] ? (showAmount ? allDescData[code][year].AMOUNT : allDescData[code][year].NO_CHALLANS) : '';
            let displayVal = '';
            if (val) {
                displayVal = showAmount ? formatAmountShortJS(val) : val.toLocaleString();
                // Arrow logic
                if (prevVal !== null && prevVal !== '') {
                    if (val > prevVal) {
                        displayVal = `<span class="arrow-up">&#9650;</span> ` + displayVal;
                    } else if (val < prevVal) {
                        displayVal = `<span class="arrow-down">&#9660;</span> ` + displayVal;
                    }
                }
                totals[idx] += Number(val);
                prevVal = val;
            } else {
                prevVal = '';
            }
            tbody += `<td class="text-end">${displayVal}</td>`;
        });
        tbody += '</tr>';
    });

    // Add total row
    let totalLabel = showAmount ? 'Total Amount' : 'Total Challans';
    tbody += `<tr class="table-primary"><td class="sticky-col fw-bold">${totalLabel}</td>`;
    totals.forEach(val => {
        let displayVal = showAmount ? formatAmountShortJS(val) : val.toLocaleString();
        tbody += `<td class="text-end fw-bold">${displayVal}</td>`;
    });
    tbody += '</tr>';

    $('#descChallanTable tbody').html(tbody);
}

function renderDescChallanLineChart() {
    if (descChallanLineChart) descChallanLineChart.destroy();
    let showAmount = $('#showAmountChk').is(':checked');
    // Show top 5 codes by total
    let codeTotals = descCodes.map(code => {
        let total = yearLabels.reduce((sum, year) =>
            sum + (allDescData[code][year] ? (showAmount ? allDescData[code][year].AMOUNT : allDescData[code][year].NO_CHALLANS) : 0), 0);
        return { code, total };
    });
    codeTotals.sort((a, b) => b.total - a.total);
    let topCodes = codeTotals.slice(0, 5).map(x => x.code);

    let colors = ['#4e54c8', '#38ef7d', '#ff5858', '#f7971e', '#757f9a', '#232526', '#8f94fb'];
    let datasets = topCodes.map((code, idx) => ({
        label: code,
        data: yearLabels.map(year => allDescData[code][year] ? (showAmount ? allDescData[code][year].AMOUNT : allDescData[code][year].NO_CHALLANS) : 0),
        borderColor: colors[idx % colors.length],
        backgroundColor: colors[idx % colors.length],
        fill: false,
        tension: 0.3,
        pointRadius: 2
    }));

    let ctx = document.getElementById('descChallanLineChart').getContext('2d');
    descChallanLineChart = new Chart(ctx, {
        type: 'line',
        data: {
            labels: yearLabels,
            datasets: datasets
        },
        options: {
            responsive: true,
            plugins: {
                legend: { position: 'top' },
                tooltip: {
                    callbacks: {
                        label: function(context) {
                            let val = context.parsed.y || 0;
                            return context.dataset.label + ': ' + (showAmount ? formatAmountShortJS(val) : val.toLocaleString());
                        }
                    }
                }
            },
            scales: {
                x: { },
                y: { beginAtZero: true, title: { display: true, text: showAmount ? 'Amount' : 'Challan Count' } }
            }
        }
    });
}

function renderDescChallanBarChart() {
    if (descChallanBarChart) descChallanBarChart.destroy();
    let showAmount = $('#showAmountChk').is(':checked');
    // Show top 5 codes by total
    let codeTotals = descCodes.map(code => {
        let total = yearLabels.reduce((sum, year) =>
            sum + (allDescData[code][year] ? (showAmount ? allDescData[code][year].AMOUNT : allDescData[code][year].NO_CHALLANS) : 0), 0);
        return { code, total };
    });
    codeTotals.sort((a, b) => b.total - a.total);
    let topCodes = codeTotals.slice(0, 5).map(x => x.code);

    let colors = ['#4e54c8', '#38ef7d', '#ff5858', '#f7971e', '#757f9a', '#232526', '#8f94fb'];
    let datasets = topCodes.map((code, idx) => ({
        label: code,
        data: yearLabels.map(year => allDescData[code][year] ? (showAmount ? allDescData[code][year].AMOUNT : allDescData[code][year].NO_CHALLANS) : 0),
        backgroundColor: colors[idx % colors.length],
        borderColor: colors[idx % colors.length],
        borderWidth: 2
    }));

    let ctx = document.getElementById('descChallanBarChart').getContext('2d');
    descChallanBarChart = new Chart(ctx, {
        type: 'bar',
        data: {
            labels: yearLabels,
            datasets: datasets
        },
        options: {
            responsive: true,
            plugins: {
                legend: { position: 'top' },
                tooltip: {
                    callbacks: {
                        label: function(context) {
                            let val = context.parsed.y || 0;
                            return context.dataset.label + ': ' + (showAmount ? formatAmountShortJS(val) : val.toLocaleString());
                        }
                    }
                }
            },
            scales: {
                x: { },
                y: { beginAtZero: true, title: { display: true, text: showAmount ? 'Amount' : 'Challan Count' } }
            }
        }
    });
}

function formatAmountShortJS(amount) {
    amount = Number(amount) || 0;
    if (amount >= 1000000000) {
        return (amount / 1000000000).toFixed(2) + ' B';
    } else if (amount >= 1000000) {
        return (amount / 1000000).toFixed(2) + ' M';
    } else {
        return amount.toLocaleString();
    }
}

function updateYearCards() {
    // For each year, sum all challans and amount
    yearLabels.forEach(function(year) {
        let totalChallans = 0, totalAmount = 0;
        descCodes.forEach(function(code) {
            if (allDescData[code][year]) {
                totalChallans += Number(allDescData[code][year].NO_CHALLANS || 0);
                totalAmount += Number(allDescData[code][year].AMOUNT || 0);
            }
        });
        $('#card-challans-' + year).text(totalChallans.toLocaleString());
        $('#card-amount-' + year).text('PKR ' + formatAmountShortJS(totalAmount));
    });
}

$('#showAmountChk').on('change', function() {
    renderDescChallanTable();
    renderDescChallanLineChart();
    renderDescChallanBarChart();
});

$(function() {
    fetchAllYearsData();
});
</script>
</body>
</html>