<?php include 'auth_check.php'; ?>
<?php
// filepath: d:\docker_php\mvr_dashboard\twoyears.php
// Generate last 5 financial years for dropdowns
$years = [];
// Assuming a financial year starts in July (month >= 7)
$currentYear = (date('m') >= 7) ? date('Y') : date('Y') - 1;
for ($i = 0; $i < 5; $i++) {
    $start = $currentYear - $i;
    $end = $start + 1;
    $years[] = "$start-$end";
}
// $years[0] is the Current Financial Year (e.g., 2024-2025)
// $years[1] is the Previous Financial Year (e.g., 2023-2024)
?>
<!DOCTYPE html>
<html lang="en">
<head>
    <meta charset="UTF-8">
    <meta name="viewport" content="width=device-width, initial-scale=1.0">
    <title>Monthly Collection Comparison - Two Years</title>
    <link href="https://cdn.jsdelivr.net/npm/bootstrap@5.3.2/dist/css/bootstrap.min.css" rel="stylesheet">
    <script src="https://code.jquery.com/jquery-3.7.1.min.js"></script>
    <script src="https://cdn.jsdelivr.net/npm/bootstrap@5.3.2/dist/js/bootstrap.bundle.min.js"></script>
    <script src="https://cdn.jsdelivr.net/npm/chart.js"></script>
    <style>
        body {
            font-family: 'Inter', sans-serif;
            background: linear-gradient(135deg, #f0f4f8 0%, #dbe3ed 100%);
            min-height: 100vh;
        }
        .card-elegant {
            border-radius: 1.25rem;
            background: #ffffff;
            box-shadow: 0 4px 20px rgba(0, 0, 0, 0.05);
            border: none;
            transition: transform 0.3s ease;
        }
        .card-elegant:hover {
             transform: translateY(-2px);
        }
        .table thead.table-dark th {
            background: linear-gradient(90deg, #1f2a40 0%, #2f4050 100%) !important;
            color: #fff;
            border: none;
            border-radius: 0.75rem 0.75rem 0 0;
            vertical-align: middle;
        }
        .table-responsive {
            border-radius: 0.75rem;
            overflow: hidden; /* Ensures table border radius works */
        }
        .table-bordered > :not(caption) > * > * {
            border-width: 0 0 1px 0;
        }
        .text-sm {
            font-size: 0.85rem;
        }
        .highlight-success {
            background-color: #d1e7dd; /* Light green for positive change */
            border-radius: 0.5rem;
        }
        .highlight-danger {
            background-color: #f8d7da; /* Light red for negative change */
            border-radius: 0.5rem;
        }
    </style>
</head>
<body>
<?php include 'navigations.php'; ?>

<div class="container-fluid mt-4">
    <h3 class="mb-4 text-center text-secondary">Year-on-Year Monthly Collection Comparison</h3>
    
    <!-- Filter Controls -->
    <div class="row mb-4 justify-content-center">
        <div class="col-lg-8 col-xl-6">
            <div class="card card-elegant p-3">
                <div class="row g-3 align-items-end">
                    <div class="col-md-5">
                        <label for="financialYear1" class="form-label fw-bold">Financial Year 1 (Base)</label>
                        <select class="form-select rounded-lg" id="financialYear1" name="financialYear1">
                            <option value="">Select Year</option>
                            <?php foreach ($years as $y): ?>
                                <!-- Default Base Year: Previous FY ($years[1]) -->
                                <option value="<?= $y ?>" <?= (isset($years[1]) && $y === $years[1]) ? 'selected' : '' ?>><?= $y ?></option>
                            <?php endforeach; ?>
                        </select>
                    </div>
                    <div class="col-md-5">
                        <label for="financialYear2" class="form-label fw-bold">Financial Year 2 (Compare)</label>
                        <select class="form-select rounded-lg" id="financialYear2" name="financialYear2">
                            <option value="">Select Year</option>
                            <?php foreach ($years as $y): ?>
                                <!-- Default Compare Year: Current FY ($years[0]) -->
                                <option value="<?= $y ?>" <?= ($y === $years[0]) ? 'selected' : '' ?>><?= $y ?></option>
                            <?php endforeach; ?>
                        </select>
                    </div>
                    <div class="col-md-2 d-flex gap-2">
                        <button class="btn btn-primary w-100 rounded-lg shadow-sm" id="applyFiltersBtn" type="button">Compare</button>
                    </div>
                </div>
            </div>
        </div>
    </div>

    <!-- Overall Summary Description -->
    <div class="row mb-4 justify-content-center">
        <div class="col-lg-10 col-xl-8">
            <div id="overallSummaryCard" class="card card-elegant shadow-sm p-4" style="display: none;">
                <div class="card-body p-0 text-center">
                    <h5 class="card-title mb-2">Comparison Snapshot</h5>
                    <p id="overallSummaryText" class="lead mb-0"></p>
                </div>
            </div>
        </div>
    </div>
    
    <!-- Loading Spinner -->
    <div id="loadingSpinner" class="text-center my-5" style="display: none;">
        <div class="spinner-border text-primary" role="status">
            <span class="visually-hidden">Loading...</span>
        </div>
        <p class="text-muted mt-2">Fetching comparison data...</p>
    </div>

    <!-- Chart Row -->
    <div class="row mb-4">
      <div class="col-12">
        <div class="card card-elegant shadow-sm h-100">
          <div class="card-body">
            <h5 class="card-title text-center mb-4">Monthly Collection Trend</h5>
            <canvas id="monthlyComparisonChart" height="90"></canvas>
          </div>
        </div>
      </div>
    </div>

    <!-- Table Row -->
    <div class="row mb-5">
        <div class="col-12">
            <div class="card card-elegant shadow-sm h-100">
                <div class="card-body">
                    <h5 class="card-title text-center mb-3">Detailed Monthly Comparison Table</h5>
                    <div class="table-responsive">
                        <table class="table table-bordered table-hover mb-0" id="monthlyComparisonTable">
                            <thead class="table-dark">
                                <tr>
                                    <th>Month</th>
                                    <th id="fy1Header">FY 1 (Base)</th>
                                    <th id="fy2Header">FY 2 (Compare)</th>
                                    <th>Difference (Absolute)</th>
                                    <th>% Change</th>
                                </tr>
                            </thead>
                            <tbody>
                                <!-- Filled by JS -->
                            </tbody>
                            <tfoot class="table-light fw-bold">
                                <tr id="totalRow">
                                    <td>Total</td>
                                    <td class="text-end" id="totalFY1">0</td>
                                    <td class="text-end" id="totalFY2">0</td>
                                    <td class="text-end" id="totalDiff">0</td>
                                    <td class="text-end" id="totalPercent">0%</td>
                                </tr>
                            </tfoot>
                        </table>
                        <div id="noDataMessage" class="text-center text-muted p-4" style="display: none;">
                            Select both financial years to view the comparison data.
                        </div>
                    </div>
                </div>
            </div>
        </div>
    </div>
</div>

<script>
// Icon definitions (using inline SVG)
const ARROW_UP = '<svg xmlns="http://www.w3.org/2000/svg" width="16" height="16" fill="currentColor" class="bi bi-arrow-up-right" viewBox="0 0 16 16"><path fill-rule="evenodd" d="M14 2.5a.5.5 0 0 0-.5-.5h-6a.5.5 0 0 0 0 1h4.793L2.146 13.146a.5.5 0 0 0 .708.708L13 3.707V8.5a.5.5 0 0 0 1 0z"/></svg>';
const ARROW_DOWN = '<svg xmlns="http://www.w3.org/2000/svg" width="16" height="16" fill="currentColor" class="bi bi-arrow-down-left" viewBox="0 0 16 16"><path fill-rule="evenodd" d="M2.5 14a.5.5 0 0 1-.5-.5v-6a.5.5 0 0 1 1 0v4.793L13.146 2.146a.5.5 0 0 1 .708.708L3.707 13H8.5a.5.5 0 0 1 0 1z"/></svg>';

// Global fiscal month mapping (1=July to 12=June)
const fiscalMonths = [
    '', 'July', 'August', 'September', 'October', 'November', 'December',
    'January', 'February', 'March', 'April', 'May', 'June'
];
const currentFY = '<?= $years[0] ?>';


// Calculate current fiscal month (1=July to 12=June) based on client date
function getCurrentFiscalMonthIndex() {
    const today = new Date();
    const currentMonth = today.getMonth() + 1; // 1-12 (Jan=1, Dec=12)

    // Financial year starts in July (month 7)
    if (currentMonth >= 7) {
        // July (7) -> Index 1, August (8) -> Index 2, ..., December (12) -> Index 6
        return currentMonth - 6;
    } else {
        // January (1) -> Index 7, ..., June (6) -> Index 12
        return currentMonth + 6;
    }
}

/**
 * Utility function to format numbers (e.g., to 'M' or 'B') for display in table/tooltip.
 * Shows M/B/K for amounts >= 1000 with 2 decimal places.
 * Shows full number with 2 decimal places for amounts < 1000.
 * Shows '-' if the amount is 0.
 */
function formatAmountForDisplay(amount) {
    amount = Number(amount) || 0;
    if (amount === 0) return '-';
    
    const absAmount = Math.abs(amount);
    const sign = Math.sign(amount);
    
    let value, unit;

    if (absAmount >= 1000000000) {
        value = absAmount / 1000000000;
        unit = ' B';
    } else if (absAmount >= 1000000) {
        value = absAmount / 1000000;
        unit = ' M';
    } else if (absAmount >= 1000) {
        value = absAmount / 1000;
        unit = ' K';
    } else {
        // Small amounts formatted with standard currency style
        return amount.toLocaleString(undefined, { minimumFractionDigits: 2, maximumFractionDigits: 2 });
    }
    
    return (sign * value).toFixed(2) + unit;
}


// Utility function for Chart Axis ticks (shorter M/B/K format, no zero dash)
function formatAmountShortJS(amount) {
    amount = Number(amount) || 0;
    const sign = Math.sign(amount);
    const absAmount = Math.abs(amount);

    if (absAmount >= 1000000000) {
        return (sign * (absAmount / 1000000000)).toFixed(2) + ' B';
    } else if (absAmount >= 1000000) {
        return (sign * (absAmount / 1000000)).toFixed(2) + ' M';
    } else if (absAmount >= 1000) {
        return (sign * (absAmount / 1000)).toFixed(1) + ' K';
    } else {
        return amount.toLocaleString(undefined, { maximumFractionDigits: 0 });
    }
}


function fetchAndRenderComparison(fy1, fy2) {
    if (!fy1 || !fy2) {
        $('#monthlyComparisonTable tbody').empty();
        $('#overallSummaryCard').hide();
        $('#noDataMessage').show();
        $('#totalRow').hide();
        $('#fy1Header').text('FY 1 (Base)');
        $('#fy2Header').text('FY 2 (Compare)');
        if (window.monthlyComparisonChart) window.monthlyComparisonChart.destroy();
        return;
    }
    $('#noDataMessage').hide();
    $('#loadingSpinner').show();
    $('#overallSummaryCard').hide();

    // Set headers immediately
    $('#fy1Header').text(fy1 + ' (Base)');
    $('#fy2Header').text(fy2 + ' (Compare)');

    Promise.all([
        $.getJSON('CollectionMonth.php', { FYEAR: fy1 }),
        $.getJSON('CollectionMonth.php', { FYEAR: fy2 })
    ]).then(function([data1, data2]) {
        // Map by FiscalMonthOrder (1=July, 12=June) for easy lookup
        let map1 = {}, map2 = {};
        data1.forEach(row => map1[row.FiscalMonthOrder] = Number(row.TotalAmount));
        data2.forEach(row => map2[row.FiscalMonthOrder] = Number(row.TotalAmount));

        let tableHtml = '';
        let totalAmt1 = 0;
        let totalAmt2 = 0;
        let ytdAmt2 = 0; // Cumulative total for FY2 (for live summary)
        
        // Determine the current month's fiscal index (1-12) based on today's date
        const currentFiscalMonthIndex = getCurrentFiscalMonthIndex();
        const isCurrentFY2 = (fy2 === currentFY); // Check if FY2 is the actual current financial year

        for (let i = 1; i <= 12; i++) {
            let monthName = fiscalMonths[i];
            let amt1 = map1[i] || 0; // FY1 (Base)
            let amt2 = map2[i] || 0; // FY2 (Compare)
            
            totalAmt1 += amt1;
            totalAmt2 += amt2;

            // Calculate YTD for FY2 up to the current month if FY2 is the current financial year
            if (isCurrentFY2 && i <= currentFiscalMonthIndex) {
                ytdAmt2 += amt2;
            }

            // Use the new display function for table cell values
            let amt1Display = formatAmountForDisplay(amt1);
            let amt2Display = formatAmountForDisplay(amt2);

            let diff = amt2 - amt1; // Difference is FY2 - FY1
            let diffPercent = (amt1 > 0) ? (diff / amt1) * 100 : (amt2 > 0 ? 100 : 0);
            
            let absDiffDisplay;
            let percentageDisplay;

            let diffClass = 'text-muted';
            let arrowIcon = '';
            let rowHighlightClass = '';

            if (amt1 === 0 && amt2 === 0) {
                // Display dash if both collections are zero
                absDiffDisplay = '-';
                percentageDisplay = '-';
            } else {
                absDiffDisplay = formatAmountShortJS(Math.abs(diff));
                percentageDisplay = `${diffPercent.toFixed(1)}%`;

                if (diff > 0) {
                    diffClass = 'text-success';
                    arrowIcon = ARROW_UP;
                    rowHighlightClass = 'highlight-success';
                } else if (diff < 0) {
                    diffClass = 'text-danger';
                    arrowIcon = ARROW_DOWN;
                    rowHighlightClass = 'highlight-danger';
                }
            }

            tableHtml += `
                <tr class="${rowHighlightClass}">
                    <td>${monthName}</td>
                    <td class="text-end">${amt1Display}</td>
                    <td class="text-end">${amt2Display}</td>
                    <td class="text-end ${diffClass} fw-bold">
                        ${(absDiffDisplay !== '-') ? arrowIcon : ''} ${absDiffDisplay}
                    </td>
                    <td class="text-end ${diffClass} fw-bold">${percentageDisplay}</td>
                </tr>
            `;
        }
        
        // Render Table Body
        $('#monthlyComparisonTable tbody').html(tableHtml);
        $('#totalRow').show();
        
        // Calculate and render Totals
        const totalDiff = totalAmt2 - totalAmt1;
        const totalDiffPercent = (totalAmt1 > 0) ? (totalDiff / totalAmt1) * 100 : (totalAmt2 > 0 ? 100 : 0);
        
        let totalDiffClass = 'text-muted';
        if (totalDiff > 0) totalDiffClass = 'text-success';
        else if (totalDiff < 0) totalDiffClass = 'text-danger';

        // Use the new display function for totals
        $('#totalFY1').text(formatAmountForDisplay(totalAmt1));
        $('#totalFY2').text(formatAmountForDisplay(totalAmt2));
        $('#totalDiff').html(`<span class="${totalDiffClass}">${formatAmountForDisplay(totalDiff)}</span>`);
        $('#totalPercent').html(`<span class="${totalDiffClass}">${totalDiffPercent.toFixed(2)}%</span>`);

        // Render Summary Description, passing YTD total
        renderSummaryDescription(fy1, fy2, totalAmt1, totalAmt2, totalDiffPercent, ytdAmt2);

        // Render chart
        const chartData1 = fiscalMonths.slice(1).map((_, i) => map1[i + 1] || 0);
        const chartData2 = fiscalMonths.slice(1).map((_, i) => map2[i + 1] || 0);
        renderComparisonChart(chartData1, chartData2, fy1, fy2, fiscalMonths.slice(1));
    }).catch(function(error) {
        console.error("Data fetch error:", error);
        $('#monthlyComparisonTable tbody').html('<tr><td colspan="5" class="text-center text-danger">Failed to load data. Ensure CollectionMonth.php returns valid JSON for both years.</td></tr>');
    }).always(function() {
        $('#loadingSpinner').hide();
    });
}

function renderSummaryDescription(fy1, fy2, totalAmt1, totalAmt2, totalDiffPercent, ytdAmt2) {
    const isIncrease = totalDiffPercent > 0;
    const absPercent = Math.abs(totalDiffPercent).toFixed(2);
    const growthWord = isIncrease ? 'growth' : 'decrease';
    const performanceWord = isIncrease ? 'outperformed' : 'underperformed';
    const colorClass = isIncrease ? 'text-success' : 'text-danger';
    
    // --- Overall Comparison Summary ---
    let description = `The total collection in **${fy2}** (${formatAmountForDisplay(totalAmt2)}) ${performanceWord} the base year **${fy1}** (${formatAmountForDisplay(totalAmt1)}), showing an overall <span class="${colorClass} fw-bold">${growthWord} of ${absPercent}%</span>.`;
    
    if (totalAmt1 === 0 && totalAmt2 === 0) {
        description = "No collection data available for either year selected.";
    } else if (totalAmt1 === 0 && totalAmt2 > 0) {
        description = `The collection in **${fy2}** started from zero base and achieved ${formatAmountForDisplay(totalAmt2)}.`;
    }

    // --- Live YTD Collection Summary ---
    let ytdDescription = '';
    const isCurrentFY2 = (fy2 === currentFY);
    
    if (isCurrentFY2 && totalAmt1 > 0) {
        // Calculate YTD % of FY1 TOTAL
        const ytdPercentOfFY1Total = (ytdAmt2 / totalAmt1) * 100;
        
        const currentFiscalMonthIndex = getCurrentFiscalMonthIndex();
        const currentMonthName = fiscalMonths[currentFiscalMonthIndex];
        
        ytdDescription = `
            The current collection for **${fy2}** is **${formatAmountForDisplay(ytdAmt2)}** (live up to ${currentMonthName}). 
            This represents **${ytdPercentOfFY1Total.toFixed(2)}%** of the **${fy1}** full year collection (${formatAmountForDisplay(totalAmt1)}).
        `;
    } else if (isCurrentFY2) {
         ytdDescription = `
            The current collection for **${fy2}** is **${formatAmountForDisplay(ytdAmt2)}**. 
            Comparison to ${fy1} total is not meaningful as ${fy1} total collection was zero.
        `;
    } else {
        ytdDescription = `Live YTD status is only available when **${currentFY}** is selected as the 'Compare' year.`;
    }


    $('#overallSummaryText').html(description + "<br><br><strong>Live YTD Collection Status:</strong>" + ytdDescription);
    $('#overallSummaryCard').show();
}


let monthlyComparisonChart = null;

function renderComparisonChart(data1, data2, fy1, fy2, labels) {
    const ctx = document.getElementById('monthlyComparisonChart').getContext('2d');

    // Destroy previous chart if exists
    if (monthlyComparisonChart) monthlyComparisonChart.destroy();

    monthlyComparisonChart = new Chart(ctx, {
        type: 'bar',
        data: {
            labels: labels,
            datasets: [
                {
                    label: fy1 + ' (Base)',
                    data: data1,
                    backgroundColor: 'rgba(54, 162, 235, 0.8)', // Blue
                    borderColor: 'rgba(54, 162, 235, 1)',
                    borderWidth: 1,
                    borderRadius: 4,
                    barPercentage: 0.9,
                    categoryPercentage: 0.7
                },
                {
                    label: fy2 + ' (Compare)',
                    data: data2,
                    backgroundColor: 'rgba(255, 159, 64, 0.8)', // Orange
                    borderColor: 'rgba(255, 159, 64, 1)',
                    borderWidth: 1,
                    borderRadius: 4,
                    barPercentage: 0.9,
                    categoryPercentage: 0.7
                }
            ]
        },
        options: {
            responsive: true,
            maintainAspectRatio: true,
            plugins: {
                legend: {
                    position: 'top',
                    labels: {
                        font: { size: 14 }
                    }
                },
                tooltip: {
                    callbacks: {
                        label: function(context) {
                            let label = context.dataset.label || '';
                            if (label) {
                                label += ': ';
                            }
                            // Use the display formatter for detailed tooltip, replacing '-' with '0.00'
                            label += formatAmountForDisplay(context.parsed.y).replace('-', '0.00');
                            return label;
                        }
                    },
                    backgroundColor: 'rgba(0, 0, 0, 0.75)',
                    padding: 10,
                    boxPadding: 5
                }
            },
            scales: {
                x: {
                    grid: { display: false }
                },
                y: {
                    beginAtZero: true,
                    title: {
                        display: true,
                        text: 'Total Collection Amount',
                        font: { size: 14, weight: 'bold' }
                    },
                    ticks: {
                        callback: function(value) {
                            return formatAmountShortJS(value); // Use short formatter for axis ticks
                        }
                    },
                    grid: {
                        color: 'rgba(0, 0, 0, 0.05)'
                    }
                }
            }
        }
    });
}

// Event Listeners
$('#applyFiltersBtn').on('click', function() {
    var fy1 = $('#financialYear1').val();
    var fy2 = $('#financialYear2').val();
    fetchAndRenderComparison(fy1, fy2);
});

// Auto-load with default selection
$(function() {
    // Rely on PHP to set the defaults (Prev FY vs Current FY) and simply trigger the comparison load.
    $('#applyFiltersBtn').trigger('click');
});
</script>
</body>
</html>
