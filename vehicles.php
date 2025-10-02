<!DOCTYPE html>
<html lang="en">
<head>
  <meta charset="UTF-8" />
  <meta name="viewport" content="width=device-width, initial-scale=1" />
  <title>Motor Vehicle Registration Dashboard</title>

  <!-- Bootstrap CSS -->
  <link href="https://cdn.jsdelivr.net/npm/bootstrap@5.3.0/dist/css/bootstrap.min.css" rel="stylesheet" />

  <!-- DataTables CSS -->
  <link rel="stylesheet" href="https://cdn.datatables.net/1.13.6/css/jquery.dataTables.min.css">
  <link href="https://cdn.datatables.net/1.13.4/css/dataTables.bootstrap5.min.css" rel="stylesheet" />

  <!-- Custom CSS -->
  <link rel="stylesheet" href="style.css" />

  <!-- Font Awesome for icons -->
  <link rel="stylesheet" href="https://cdnjs.cloudflare.com/ajax/libs/font-awesome/5.15.4/css/all.min.css">
</head>
<body>
<?php include 'navigations.php'; ?>

<!-- ===================== MAIN CONTAINER ===================== -->
<div class="container-fluid mt-3">

  <!-- ========== FILTERS ========== -->
  <div class="row mb-3">
    <div class="col-md-3">
      <select class="form-select" id="division" name="division">
        <option value="">Division</option>
      </select>
    </div>
    <div class="col-md-3">
      <select class="form-select" id="financialYear" name="financialYear">
        <option value="">Financial Year</option>
      </select>
    </div>
    <div class="col-md-3">
      <select class="form-select" id="category" name="category">
        <option value="">Category</option>
      </select>
    </div>
    <div class="col-md-3 d-flex gap-2">
      <button class="btn btn-secondary" id="resetFiltersBtn" type="button">Reset</button>
      <button class="btn btn-primary" id="applyFiltersBtn" type="button">Apply</button>
    </div>
  </div>

  <!-- ========== TOTAL VEHICLES CARD ========== -->
  <div class="row mb-4">
    <div class="col">
      <div class="card text-white bg-black h-100 text-center shadow-sm">
        <div class="card-body">
          <i class="fas fa-car-side fa-2x mb-2"></i>
          <h5 class="card-title fw-bold">Total Vehicles</h5>
          <div class="mt-3">
            <h3 class="mb-0 text-warning" id="totalCountThisYear">0</h3>
            <small class="text-light">This Year</small>
          </div>
          <div class="mt-2">
            <h4 class="text-warning" id="totalCount">0</h4>
            <small class="text-light">All Registered</small>
          </div>
        </div>
      </div>
    </div>
  </div>

  <!-- ========== CATEGORY CARDS ========== -->
  <div class="category-cards">
    <div class="row row-cols-1 row-cols-sm-2 row-cols-md-4 g-3" id="card-container">
      <!-- Cards will be added dynamically -->
    </div>
  </div>

  <br> <!-- Added one line space after cards -->

  <!-- ========== CHART & TABLES ========== -->
  <div class="row mb-4">
    <!-- Bar Chart -->
    <div class="col-md-6" style="height: 500px;">
      <h5 class="mb-3 text-center">Monthly Registration by Category (This Year)</h5>
      <canvas id="monthCategoryChart" style="height: 420px !important; max-height: 100%;"></canvas>
    </div>
    <!-- This Year Table -->
    <div class="col-md-6">
      <h5 class="mb-3 text-center">This Year Registration Table</h5>
      <div class="table-responsive">
        <table class="table table-bordered table-sm" id="monthCategoryTableThisYear">
          <thead class="table-dark">
            <tr>
              <th>Month</th>
              <th>Com-Rickshaw</th>
              <th>Commercial</th>
              <th>Non-Commercial</th>
              <th>Motorcycles</th>
              <th>Total (This Year)</th>
            </tr>
          </thead>
          <tbody>
            <!-- JS will fill this -->
          </tbody>
        </table>
      </div>
    </div>
  </div>

  <!-- ========== TOTAL TABLE & PIE CHARTS ========== -->
  <div class="row mb-4">
    <!-- Total Table (All Years) -->
    <div class="col-md-6">
      <h5 class="mb-3 text-center">Cumulative Registration Table (All Years) - All Vehicles</h5>
      <div class="table-responsive">
        <table class="table table-bordered table-sm" id="divisionCumulativeTable">
          <thead class="table-dark">
            <tr>
              <th>Division</th>
              <th>Com-Rickshaw</th>
              <th>Commercial</th>
              <th>Non-Commercial</th>
              <th>Motorcycles</th>
              <th>Grand Total</th>
              <th>% of Grand Total</th>
            </tr>
          </thead>
          <tbody>
            <!-- JS will fill this -->
          </tbody>
        </table>
      </div>
    </div>
    <!-- Pie Chart: Category-wise Total (All Years) -->
    <div class="col-md-3">
      <h5 class="mb-3 text-center">Category-wise Total (All Years)</h5>
      <canvas id="pieCategoryTotal" height="200"></canvas>
    </div>
    <!-- Pie Chart: Category-wise Total (This Year) -->
    <div class="col-md-3">
      <h5 class="mb-3 text-center">Category-wise Total (This Year)</h5>
      <canvas id="pieCategoryThisYear" height="200"></canvas>
    </div>
  </div>

<!-- ===================== SCRIPTS ===================== -->

<!-- Chart.js CDN -->
<script src="https://cdn.jsdelivr.net/npm/chart.js"></script>
<script src="https://cdn.jsdelivr.net/npm/chartjs-plugin-datalabels@2.2.0"></script>
<!-- Bootstrap Bundle -->
<script src="https://cdn.jsdelivr.net/npm/bootstrap@5.3.0/dist/js/bootstrap.bundle.min.js"></script>
<!-- jQuery -->
<script src="https://code.jquery.com/jquery-3.6.0.min.js"></script>
<!-- DataTables JS -->
<script src="https://cdn.datatables.net/1.13.6/js/jquery.dataTables.min.js"></script>

<!-- SheetJS for Excel export -->
<script src="https://cdn.jsdelivr.net/npm/xlsx@0.18.5/dist/xlsx.full.min.js"></script>
<!-- jsPDF and autotable for PDF export -->
<script src="https://cdnjs.cloudflare.com/ajax/libs/jspdf/2.5.1/jspdf.umd.min.js"></script>
<script src="https://cdnjs.cloudflare.com/ajax/libs/jspdf-autotable/3.8.2/jspdf.plugin.autotable.min.js"></script>

<script>
// ===================== DASHBOARD DATA LOADER =====================
function loadDashboardData() {
  // Fetch both APIs in parallel
  Promise.all([
    $.getJSON('VehicleCategoryDivisions.php'),
    $.getJSON('VehicleCategoryMonth.php')
  ]).then(function([divisionsData, monthData]) {
    // Store globally if needed
    window._divisionsData = divisionsData;
    window._monthData = monthData;

    // Populate filters
    populateFilters(divisionsData);

    // Render cards
    renderCardsAndTotals(divisionsData);

    // Render charts and tables
    renderChartsAndTables(monthData);

    // Render division/month summary
    renderDivisionMonthSummaryTable(monthData);
  });
}

// ===================== POPULATE FILTERS =====================
function populateFilters(data) {
  const divisions = [...new Set(data.map(row => row.DIVISION).filter(Boolean))];
  const categories = [...new Set(data.map(row => row.CATEGORY).filter(Boolean))];

  // Last 5 financial years (July-June)
  const years = [];
  const now = new Date();
  let fyStart = now.getFullYear();
  if (now.getMonth() + 1 < 7) fyStart--;
  for (let i = 0; i < 5; i++) {
    const start = fyStart - i;
    const end = (start + 1).toString();
    years.push(`${start}-${end}`);
  }

  // Build options and set 2025-2026 as selected if present
  let fyOptions = '<option value="">Financial Year</option>';
  years.forEach(y => {
    if (y === '2025-2026') {
      fyOptions += `<option value="${y}" selected>${y}</option>`;
    } else {
      fyOptions += `<option value="${y}">${y}</option>`;
    }
  });
  $('#financialYear').html(fyOptions);

  $('#division').html('<option value="">Division</option>' + divisions.map(d => `<option value="${d}">${d}</option>`).join(''));
  $('#category').html('<option value="">Category</option>' + categories.map(c => `<option value="${c}">${c}</option>`).join(''));
}

// ===================== RENDER CARDS =====================
function renderCardsAndTotals() {
  // Get filter values
  var division = $('#division').val();
  var category = $('#category').val();
  var financialYear = $('#financialYear').val() || '2025-2026';
  var params = [];

  if (division) params.push('DIVISION=' + encodeURIComponent(division));
  if (category) params.push('CATEGORY=' + encodeURIComponent(category));
  if (financialYear) params.push('FYEAR=' + encodeURIComponent(financialYear));

  var url = 'VehicleCategoryDivisions.php';
  if (params.length > 0) url += '?' + params.join('&');

  // Show loading spinner
  $('#card-container').html('<div class="col-12 text-center py-5"><div class="spinner-border"></div></div>');

  $.getJSON(url, function(data) {
    // Calculate THISYEAR and TOTAL totals
    var grandThisYear = 0;
    var grandTotal = 0;
    var categorySums = {};
    data.forEach(function(row) {
      var cat = row.CATEGORY;
      if (!categorySums[cat]) categorySums[cat] = { thisYear: 0, total: 0 };
      categorySums[cat].thisYear += parseInt(row.THISYEAR) || 0;
      categorySums[cat].total += parseInt(row.TOTAL) || 0;
      grandThisYear += parseInt(row.THISYEAR) || 0;
      grandTotal += parseInt(row.TOTAL) || 0;
    });

    // Update total bar (show THISYEAR and TOTAL sum)
    $('#totalCountThisYear').text(grandThisYear.toLocaleString());
    $('#totalCount').text(grandTotal.toLocaleString());

    // Generate cards
    var colors = {
      'Non-Commercial': 'primary',
      'Commercial': 'success',
      'Com-Rickshaw': 'info',
      'Motorcycles': 'warning'
    };
    var icons = {
      'Non-Commercial': 'https://img.icons8.com/ios-filled/50/ffffff/car--v1.png',
      'Commercial': 'https://img.icons8.com/ios-filled/50/ffffff/truck.png',
      'Com-Rickshaw': 'rickshaw_1419173.png',
      'Motorcycles': 'bike-motorcycle-icon.png'
    };

    var cardsHtml = '';
    Object.keys(categorySums).forEach(function(category) {
      var color = colors[category] || 'secondary';
      var icon = icons[category] || '';
      cardsHtml += `
      <div class="col">
        <div class="card text-white bg-${color} h-100 text-center">
          <div class="card-body">
            ${icon ? `<img src="${icon}" width="80" height="80" alt="${category}" class="mb-3 prominent-icon" />` : ''}
            <h5 class="card-title">${category}</h5>
            <p><strong>This Year:</strong> <span>${categorySums[category].thisYear.toLocaleString()}</span></p>
            <p><strong>Total:</strong> <span>${categorySums[category].total.toLocaleString()}</span></p>
          </div>
        </div>
      </div>
      `;
    });

    if (!cardsHtml) {
      cardsHtml = `<div class="col-12 text-center text-muted py-5">No data available for selected filters.</div>`;
    }

    $('#card-container').html(cardsHtml);
  });
}

// ===================== RENDER CHARTS & TABLES =====================
function renderChartsAndTables() {
  // Get selected filters
  var division = $('#division').val();
  var financialYear = $('#financialYear').val() || '2025-2026';
  var category = $('#category').val();

  var params = [];
  if (division) params.push('DIVISION=' + encodeURIComponent(division));
  if (category) params.push('CATEGORY=' + encodeURIComponent(category));
  if (financialYear) params.push('FYEAR=' + encodeURIComponent(financialYear));

  var url = 'VehicleCategoryMonth.php';
  if (params.length > 0) url += '?' + params.join('&');

  $.getJSON(url, function(data) {
    // Month names array (1-based index)
    const monthNames = [
      '', 'January', 'February', 'March', 'April', 'May', 'June',
      'July', 'August', 'September', 'October', 'November', 'December'
    ];

    // Get selected division
    var division = $('#division').val();

    // Filter by division if selected
    if (division) {
      data = data.filter(row => row.DIVISION === division);
    }

    // Fiscal year order: July (7) to June (6)
    let months = [...Array(12).keys()].map(i => (i + 7 > 12 ? i - 5 : i + 7));
    months = months.filter(m => data.some(row => parseInt(row.MONTH) === m));

    // Categories and colors
    const categories = ['Com-Rickshaw', 'Commercial', 'Non-Commercial', 'Motorcycles'];
    const categoryColors = {
      'Com-Rickshaw': 'rgba(54, 162, 235, 0.7)',
      'Commercial': 'rgba(40, 167, 69, 0.7)',
      'Non-Commercial': 'rgba(255, 193, 7, 0.7)',
      'Motorcycles': 'rgba(255, 99, 132, 0.7)'
    };

    // ===== Bar Chart Data =====
    const datasets = categories.map(cat => ({
      label: cat,
      backgroundColor: categoryColors[cat],
      data: months.map(month =>
        data.filter(row => row.MONTH == month && row.CATEGORY == cat)
            .reduce((sum, row) => sum + (parseInt(row.THISYEAR) || 0), 0)
      )
    }));

    // Render Bar Chart
    if (window.monthCategoryChartObj) window.monthCategoryChartObj.destroy();
    window.monthCategoryChartObj = new Chart(document.getElementById('monthCategoryChart').getContext('2d'), {
      type: 'bar',
      data: {
        labels: months.map(m => monthNames[m] || ('Month ' + m)),
        datasets: datasets
      },
      options: {
        responsive: true,
        maintainAspectRatio: false, // Important for custom height
        plugins: {
          legend: { position: 'top' },
          title: { display: true, text: 'Month-wise Category Registration' }
        },
        scales: { x: { stacked: true }, y: { stacked: true, beginAtZero: true } }
      }
    });

    // ===== "This Year" Table with Up/Down Arrows =====
    let tbodyThisYear = '';
    // Calculate averages for each category
    let catAverages = {};
    categories.forEach(cat => {
      const vals = months.map(month =>
        data.filter(row => row.MONTH == month && row.CATEGORY == cat)
            .reduce((sum, row) => sum + (parseInt(row.THISYEAR) || 0), 0)
      );
      catAverages[cat] = vals.reduce((a, b) => a + b, 0) / (vals.length || 1);
    });

    months.forEach(month => {
      let rowThisYearTotal = 0;
      tbodyThisYear += `<tr><td>${monthNames[month] || ('Month ' + month)}</td>`;
      categories.forEach(cat => {
        const thisYearVal = data
          .filter(row => row.MONTH == month && row.CATEGORY == cat)
          .reduce((sum, row) => sum + (parseInt(row.THISYEAR) || 0), 0);
        rowThisYearTotal += thisYearVal;

        // Arrow logic
        let arrow = '';
        if (thisYearVal > catAverages[cat]) {
          arrow = `<span style="color:green;" title="Above average">&#8593;</span>`; // Up arrow
        } else if (thisYearVal < catAverages[cat]) {
          arrow = `<span style="color:red;" title="Below average">&#8595;</span>`; // Down arrow
        }
        tbodyThisYear += `<td class="text-end">${thisYearVal && thisYearVal !== 0 ? thisYearVal.toLocaleString() : '-'}</td>`;
      });
      tbodyThisYear += `<td class="text-end fw-bold">${rowThisYearTotal.toLocaleString()}</td></tr>`;
    });
    // Add total row for "This Year"
    tbodyThisYear += `<tr class="table-secondary fw-bold"><td>Total</td>`;
    let colThisYearTotals = [];
    categories.forEach(cat => {
      const catThisYearSum = data
        .filter(row => row.CATEGORY == cat)
        .reduce((sum, row) => sum + (parseInt(row.THISYEAR) || 0), 0);
      colThisYearTotals.push(catThisYearSum);
      tbodyThisYear += `<td class="text-end">${catThisYearSum.toLocaleString()}</td>`;
    });
    const allThisYear = colThisYearTotals.reduce((a, b) => a + b, 0);
    tbodyThisYear += `<td class="text-end">${allThisYear.toLocaleString()}</td></tr>`;
    $('#monthCategoryTableThisYear tbody').html(tbodyThisYear);

    // ===== "Total" Table =====
    let tbodyTotal = '';
    months.forEach(month => {
      let rowGrandTotal = 0;
      tbodyTotal += `<tr><td>${monthNames[month] || ('Month ' + month)}</td>`;
      categories.forEach(cat => {
        const totalVal = data
          .filter(row => row.MONTH == month && row.CATEGORY == cat)
          .reduce((sum, row) => sum + (parseInt(row.TOTAL) || 0), 0);
        rowGrandTotal += totalVal;
        tbodyTotal += `<td class="text-end">${totalVal && totalVal !== 0 ? totalVal.toLocaleString() : '-'}</td>`;
      });
      tbodyTotal += `<td class="text-end fw-bold">${rowGrandTotal.toLocaleString()}</td></tr>`;
    });
    // Add total row for "Total"
    tbodyTotal += `<tr class="table-secondary fw-bold"><td>Total</td>`;
    let colGrandTotals = [];
    categories.forEach(cat => {
      const catGrandSum = data
        .filter(row => row.CATEGORY == cat)
        .reduce((sum, row) => sum + (parseInt(row.TOTAL) || 0), 0);
      colGrandTotals.push(catGrandSum);
      tbodyTotal += `<td class="text-end">${catGrandSum.toLocaleString()}</td>`;
    });
    const allGrand = colGrandTotals.reduce((a, b) => a + b, 0);
    tbodyTotal += `<td class="text-end">${allGrand.toLocaleString()}</td></tr>`;
    $('#monthCategoryTableTotal tbody').html(tbodyTotal);

    // ===== Pie Charts =====
    const pieLabels = categories;
    const pieColors = [
      'rgba(54, 162, 235, 0.7)',
      'rgba(40, 167, 69, 0.7)',
      'rgba(255, 193, 7, 0.7)',
      'rgba(255, 99, 132, 0.7)'
    ];
    // Category-wise totals
    const pieDataTotal = categories.map(cat =>
      data.filter(row => row.CATEGORY == cat)
          .reduce((sum, row) => sum + (parseInt(row.TOTAL) || 0), 0)
    );
    const pieDataThisYear = categories.map(cat =>
      data.filter(row => row.CATEGORY == cat)
          .reduce((sum, row) => sum + (parseInt(row.THISYEAR) || 0), 0)
    );
    // Destroy previous pies if exist
    if (window.pieCategoryTotalObj) window.pieCategoryTotalObj.destroy();
    if (window.pieCategoryThisYearObj) window.pieCategoryThisYearObj.destroy();
    // Render Total Pie
    window.pieCategoryTotalObj = new Chart(document.getElementById('pieCategoryTotal').getContext('2d'), {
      type: 'pie',
      data: {
        labels: pieLabels,
        datasets: [{
          data: pieDataTotal,
          backgroundColor: pieColors
        }]
      },
      options: {
        plugins: {
          legend: { position: 'bottom' },
          datalabels: {
            color: '#222',
            font: { weight: 'bold' },
            formatter: function(value, context) {
              const dataArr = context.chart.data.datasets[0].data;
              const sum = dataArr.reduce((a, b) => a + b, 0);
              const pct = sum ? (value / sum * 100) : 0;
              return pct.toFixed(1) + '%';
            }
          }
        }
      },
      plugins: [ChartDataLabels]
    });

    // Render This Year Pie
    window.pieCategoryThisYearObj = new Chart(document.getElementById('pieCategoryThisYear').getContext('2d'), {
      type: 'pie',
      data: {
        labels: pieLabels,
        datasets: [{
          data: pieDataThisYear,
          backgroundColor: pieColors
        }]
      },
      options: {
        plugins: {
          legend: { position: 'bottom' },
          datalabels: {
            color: '#222',
            font: { weight: 'bold' },
            formatter: function(value, context) {
              const dataArr = context.chart.data.datasets[0].data;
              const sum = dataArr.reduce((a, b) => a + b, 0);
              const pct = sum ? (value / sum * 100) : 0;
              return pct.toFixed(1) + '%';
            }
          }
        }
      },
      plugins: [ChartDataLabels]
    });
  });
}

// ===================== RENDER DIVISION/MONTH SUMMARY TABLE =====================
function renderDivisionMonthSummaryTable(data) {
  const divisions = [...new Set(data.map(row => row.DIVISION).filter(Boolean))];
  const monthsOrder = [7,8,9,10,11,12,1,2,3,4,5,6];
  const monthNames = [
    '', 'January', 'February', 'March', 'April', 'May', 'June',
    'July', 'August', 'September', 'October', 'November', 'December'
  ];
  const categories = ['Com-Rickshaw', 'Commercial', 'Non-Commercial', 'Motorcycles'];

  let tbody = '';
  // For grand totals
  let grandTotals = Array(monthsOrder.length).fill(0);
  let grandSubTotal = 0;

  divisions.forEach(division => {
    let divisionTotals = Array(monthsOrder.length).fill(0);
    let divisionSubTotal = 0;

    categories.forEach((cat, catIdx) => {
      let row = `<tr>`;
      if (catIdx === 0) {
        row += `<td rowspan="${categories.length + 1}" class="align-middle fw-bold">${division}</td>`;
      }
      row += `<td>${cat}</td>`;
      let rowTotal = 0;
      monthsOrder.forEach((month, mIdx) => {
        const val = data
          .filter(row => row.DIVISION === division && row.MONTH == month && row.CATEGORY === cat)
          .reduce((sum, row) => sum + (parseInt(row.THISYEAR) || 0), 0);
        row += `<td class="text-end">${val && val !== 0 ? val.toLocaleString() : '-'}</td>`;
        rowTotal += val;
        divisionTotals[mIdx] += val;
        grandTotals[mIdx] += val;
      });
      row += `<td class="text-end fw-bold">${rowTotal ? rowTotal.toLocaleString() : ''}</td></tr>`;
      divisionSubTotal += rowTotal;
      grandSubTotal += rowTotal;
      tbody += row;
    });

    // Subtotal row for division
    tbody += `<tr class="table-secondary fw-bold"><td>Sub Total</td>`;
    divisionTotals.forEach(val => {
      tbody += `<td class="text-end">${val && val !== 0 ? val.toLocaleString() : '-'}</td>`;
    });
    tbody += `<td class="text-end">${divisionSubTotal ? divisionSubTotal.toLocaleString() : ''}</td></tr>`;
  });

  // Grand total row
  tbody += `<tr class="table-dark fw-bold"><td colspan="2">Grand Total</td>`;
  grandTotals.forEach(val => {
    tbody += `<td class="text-end">${val && val !== 0 ? val.toLocaleString() : '-'}</td>`;
  });
  tbody += `<td class="text-end">${grandSubTotal ? grandSubTotal.toLocaleString() : ''}</td></tr>`;

  $('#divisionMonthSummaryTable tbody').html(tbody);
}

// ===================== RENDER DIVISION-WISE CUMULATIVE TABLE =====================
function renderDivisionCumulativeTable() {
  var division = $('#division').val();
  var category = $('#category').val();
  var financialYear = $('#financialYear').val() || '2025-2026';

  var params = [];
  if (division) params.push('DIVISION=' + encodeURIComponent(division));
  if (category) params.push('CATEGORY=' + encodeURIComponent(category));
  if (financialYear) params.push('FYEAR=' + encodeURIComponent(financialYear));

  var url = 'VehicleCategoryDivisions.php';
  if (params.length > 0) url += '?' + params.join('&');

  $.getJSON(url, function(data) {
    const divisions = [...new Set(data.map(row => row.DIVISION).filter(Boolean))];
    const categories = ['Com-Rickshaw', 'Commercial', 'Non-Commercial', 'Motorcycles'];

    let tbody = '';
    let grandTotals = Array(categories.length).fill(0);
    let overallGrandTotal = 0;
    let divisionTotals = {};

    // Calculate division totals and grand totals
    divisions.forEach(division => {
      let divisionTotal = 0;
      categories.forEach((cat, idx) => {
        const val = data
          .filter(row => row.DIVISION === division && row.CATEGORY === cat)
          .reduce((sum, row) => sum + (parseInt(row.TOTAL) || 0), 0);
        divisionTotal += val;
        grandTotals[idx] += val;
      });
      divisionTotals[division] = divisionTotal;
      overallGrandTotal += divisionTotal;
    });

    // Render rows
    divisions.forEach(division => {
      let row = `<tr><td class="fw-bold">${division}</td>`;
      let divisionTotal = 0;
      categories.forEach((cat, idx) => {
        const val = data
          .filter(row => row.DIVISION === division && row.CATEGORY === cat)
          .reduce((sum, row) => sum + (parseInt(row.TOTAL) || 0), 0);
        row += `<td class="text-end">${val && val !== 0 ? val.toLocaleString() : '-'}</td>`;
        divisionTotal += val;
      });
      row += `<td class="text-end fw-bold">${divisionTotal ? divisionTotal.toLocaleString() : ''}</td>`;
      // Percentage of grand total
      let pct = overallGrandTotal ? (divisionTotal / overallGrandTotal * 100) : 0;
      row += `<td class="text-end fw-bold">${divisionTotal ? pct.toFixed(2) + '%' : ''}</td></tr>`;
      tbody += row;
    });

    // Grand total row
    tbody += `<tr class="table-dark fw-bold"><td>Grand Total</td>`;
    grandTotals.forEach(val => {
      tbody += `<td class="text-end">${val && val !== 0 ? val.toLocaleString() : '-'}</td>`;
    });
    tbody += `<td class="text-end">${overallGrandTotal ? overallGrandTotal.toLocaleString() : ''}</td>`;
    tbody += `<td></td></tr>`;

    $('#divisionCumulativeTable tbody').html(tbody);
  });
}


// Call this function in applyFilters()
function applyFilters() {
  renderCardsAndTotals();
  renderChartsAndTables();
  renderDivisionCumulativeTable();
  renderThisYearRegistrationTable();

}

// ===================== INITIAL LOAD =====================
$(document).ready(function() {
  loadDashboardData();
  $('#division').on('change', applyFilters);

  $('#financialYear').on('change', applyFilters);

  // Export to Excel
  $('#exportExcelBtn').on('click', function() {
    var wb = XLSX.utils.table_to_book(document.getElementById('divisionMonthSummaryTable'), {sheet:"Division Month Summary"});
    XLSX.writeFile(wb, 'Division_Month_Summary.xlsx');
  });

  // Export to PDF
  $('#exportPdfBtn').on('click', function() {
    var { jsPDF } = window.jspdf;
    var doc = new jsPDF('l', 'pt', 'a4');
    doc.text("Division & Month-wise Registration Summary", 40, 30);
    doc.autoTable({
      html: '#divisionMonthSummaryTable',
      startY: 50,
      theme: 'grid',
      headStyles: { fillColor: [35,37,38] }
    });
    doc.save('Division_Month_Summary.pdf');
  });

  renderDivisionCumulativeTable();
  $('#applyFiltersBtn').on('click', function() {
    applyFilters();
  });

  $('#resetFiltersBtn').on('click', function() {
    $('#division').val('');
    $('#financialYear').val('');
    $('#category').val('');
    applyFilters();
  });
});


</script>

<style>
/* Elegant Dashboard Theme */

/* Body background */
body {
  background: linear-gradient(135deg, #f8fafc 0%, #e0e7ef 100%);
  min-height: 100vh;
}

/* Navbar */
.navbar {
  background: linear-gradient(90deg, #232526 0%, #414345 100%) !important;
  box-shadow: 0 2px 8px rgba(44,62,80,0.08);
}

/* Card Styles */
.card {
  border: none;
  border-radius: 1rem;
  box-shadow: 0 4px 24px rgba(44,62,80,0.08);
  transition: transform 0.1s;
  background: linear-gradient(135deg, #fff 60%, #f0f4fa 100%);
}
.card:hover {
  transform: translateY(-4px) scale(1.02);
  box-shadow: 0 8px 32px rgba(44,62,80,0.12);
}
.card.bg-black {
  background: linear-gradient(135deg, #232526 60%, #414345 100%) !important;
}

/* Category Card Colors */
.card.bg-primary    { background: linear-gradient(135deg, #4e54c8 60%, #8f94fb 100%) !important; }
.card.bg-success    { background: linear-gradient(135deg, #11998e 60%, #38ef7d 100%) !important; }
.card.bg-info       { background: linear-gradient(135deg, #43cea2 60%, #185a9d 100%) !important; }
.card.bg-warning    { background: linear-gradient(135deg, #f7971e 60%, #ffd200 100%) !important; }
.card.bg-secondary  { background: linear-gradient(135deg, #757f9a 60%, #d7dde8 100%) !important; }
.card.bg-dark       { background: linear-gradient(135deg, #232526 60%, #414345 100%) !important; }

/* Card Titles */
.card-title {
  font-weight: 600;
  letter-spacing: 0.5px;
}

/* Table Styles */
.table {
  background: #fff;
  border-radius: 0.75rem;
  overflow: hidden;
  box-shadow: 0 2px 8px rgba(44,62,80,0.06);
}
.table thead.table-dark th {
  background: linear-gradient(90deg, #232526 0%, #414345 100%) !important;
  color: #fff;
  border: none;
}
.table tbody tr {
  border-bottom: 1px solid #e9ecef;
}
.table tbody tr:last-child {
  border-bottom: none;
}
.table-secondary {
  background: #f5f7fa !important;
  font-weight: bold;
}

/* Pie Chart Container */
canvas {
  background: #fff;
  border-radius: 1rem;
  box-shadow: 0 2px 8px rgba(44,62,80,0.06);
  padding: 1rem;
}

/* Filter Selects */
.form-select {
  border-radius: 0.5rem;
  border: 1px solid #d1d5db;
  background: #f8fafc;
  color: #232526;
  transition: border-color 0.2s;
}
.form-select:focus {
  border-color: #4e54c8;
  box-shadow: 0 0 0 2px #8f94fb33;
}

/* Filter Button */
.btn-primary {
  background: linear-gradient(90deg, #4e54c8 0%, #8f94fb 100%);
  border: none;
  border-radius: 0.5rem;
  font-weight: 600;
  letter-spacing: 0.5px;
  box-shadow: 0 2px 8px rgba(44,62,80,0.08);
  transition: background 0.2s, box-shadow 0.2s;
}
.btn-primary:hover {
  background: linear-gradient(90deg, #232526 0%, #414345 100%);
  box-shadow: 0 4px 16px rgba(44,62,80,0.12);
}

/* Custom styles */
#monthCategoryChart {
  min-height: 420px !important;
  max-height: 100% !important;
}

/* Prominent icon style */
.prominent-icon {
  display: block;
  margin-left: auto;
  margin-right: auto;
  filter: drop-shadow(0 4px 12px rgba(0,0,0,0.18));
  font-weight: bold;
  background: rgba(255,255,255,0.15);
  border-radius: 50%;
  padding: 8px;
}

/* Responsive tweaks */
@media (max-width: 767px) {
  .card, .table, canvas {
    box-shadow: none;
    border-radius: 0.5rem;
  }
}
</style>
</body>
</html>