<?php include 'auth_check.php'; ?>
<?php
// Determine current FY start year (July to June fiscal year)
$currentYearStart = (date('m') >= 7) ? date('Y') : date('Y') - 1;
$currentFYLabel = $currentYearStart . '-' . ($currentYearStart + 1);

// Fetch Description-wise data (No longer fetched here for initial load, kept for structure if needed)
$descApiUrl = "http://192.168.22.51:90/dashboard/DescriptionCollection.php";
$descData = @file_get_contents($descApiUrl);
$descData = $descData ? json_decode($descData, true) : [];

// Fetch Monthly Recovery data (No longer fetched here for initial load, kept for structure if needed)
$monthApiUrl = "http://192.168.22.51:90/dashboard/CollectionMonth.php";
$monthData = @file_get_contents($monthApiUrl);
$monthData = $monthData ? json_decode($monthData, true) : [];

// Calculate total revenue (retained for initial server-side variable setup if needed, though client-side calculates it)
$totalAmount = 0;
foreach ($descData as $row) {
    $totalAmount += isset($row['AMOUNT']) ? $row['AMOUNT'] : 0;
}

// For filters (years)
$years = [];
// Use $currentYearStart defined above
for ($i = 0; $i < 5; $i++) {
    $start = $currentYearStart - $i;
    $end = $start + 1;
    $years[] = "$start-$end";
}

// Map FiscalMonthOrder to fiscal months (July = 1, ..., June = 12)
$fiscalMonths = [
    1 => 'July',
    2 => 'August',
    3 => 'September',
    4 => 'October',
    5 => 'November',
    6 => 'December',
    7 => 'January',
    8 => 'February',
    9 => 'March',
    10 => 'April',
    11 => 'May',
    12 => 'June'
];

// PHP utility function (kept, but client-side JS version is primary)
function formatAmountShort($amount) {
    if ($amount >= 1000000000) {
        return number_format($amount / 1000000000, 2) . ' B';
    } elseif ($amount >= 1000000) {
        return number_format($amount / 1000000, 2) . ' M';
    } else {
        return number_format($amount);
    }
}

// Sort description data by amount descending
usort($descData, function($a, $b) {
    return $b['AMOUNT'] <=> $a['AMOUNT'];
});
?>
<!DOCTYPE html>
<html lang="en">
<head>
  <meta charset="UTF-8" />
  <meta name="viewport" content="width=device-width, initial-scale=1" />
  <title>Revenue Dashboard</title>
  <link href="https://cdn.jsdelivr.net/npm/bootstrap@5.3.0/dist/css/bootstrap.min.css" rel="stylesheet" />
  <link rel="stylesheet" href="https://cdn.datatables.net/1.13.6/css/jquery.dataTables.min.css">
  <script src="https://cdn.jsdelivr.net/npm/chart.js"></script>
  <script src="https://code.jquery.com/jquery-3.7.1.min.js"></script>
  <script src="https://cdn.datatables.net/1.13.6/js/jquery.dataTables.min.js"></script>
  <style>
    /* Gradient and style definitions are kept for aesthetics */
    .card.bg-primary        { background: linear-gradient(135deg, #4e54c8 60%, #8f94fb 100%) !important; color: #fff; }
    .card-title { font-weight: 600; letter-spacing: 0.5px; }
    /* Ensure icon and text are aligned */
    .card-title .svg-icon { display: inline-block; vertical-align: middle; }
    .card { border-radius: 1rem; }
    .table { background: #fff; border-radius: 0.75rem; overflow: hidden; }
    .table thead.table-dark th { background: linear-gradient(90deg, #232526 0%, #414345 100%) !important; color: #fff; }
    body { background: linear-gradient(135deg, #f8fafc 0%, #e0e7ef 100%); min-height: 100vh; }
    
    /* Elegant Card Styles */
    .card-elegant {
      border-radius: 1rem;
      background: #f9fbfd;
      box-shadow: 0 2px 12px rgba(44,62,80,0.07);
      border: none;
      margin-bottom: 1.5rem;
    }
    .card-body {
      padding: 1.5rem 1rem;
    }
    .bg-blue-darkest { background: #102542 !important; color: #fff !important; }
    .bg-blue-darker { background: #274472 !important; color: #fff !important; }
    .bg-blue-dark { background: #3a6ea5 !important; color: #fff !important; }
    .bg-blue-medium { background: #5a8bd6 !important; color: #fff !important; }
    .bg-blue-light { background: #7ea1d6 !important; color: #fff !important; }
    .bg-blue-lighter { background: #a1bff7 !important; color: #22304a !important; }
    .bg-blue-lightest { background: #e3eafc !important; color: #22304a !important; }

    /* Added height constraint for responsive chart containers */
    .chart-container-wrapper {
      position: relative;
      height: 350px; /* Height for Bar/Line charts */
      margin: auto;
    }
    /* New wrapper for Pie Chart to increase size and ensure square aspect */
    .pie-chart-wrapper {
      position: relative;
      height: 450px; /* Increased height for Pie Chart */
      width: 100%; /* Default width */
      max-width: 450px; /* FORCE MAX WIDTH TO MATCH HEIGHT for perfect circle on desktop */
      margin: auto;
    }
    /* Apply canvas scaling to both wrappers */
    .chart-container-wrapper canvas, .pie-chart-wrapper canvas {
        height: 100% !important;
        width: 100% !important;
    }
    
    @media (max-width: 991px) {
      .row-cols-md-4 > * { flex: 0 0 50%; max-width: 50%; }
      .chart-container-wrapper { height: 300px; }
      .pie-chart-wrapper { 
        height: 350px; 
        max-width: 350px; /* Adjust pie chart on medium screens */
      }
    }
    @media (max-width: 575px) {
      .row-cols-md-4 > * { flex: 0 0 100%; max-width: 100%; }
      .card-elegant { border-radius: 0.5rem; }
      .chart-container-wrapper { height: 250px; }
      .pie-chart-wrapper { 
        height: 300px; 
        max-width: 300px; /* Adjust pie chart on small screens */
      }
    }
  </style>
</head>
<body>
<?php include 'navigations.php'; ?>

<div class="container-fluid mt-3">

  <!-- ========== FILTERS ========== -->
  <div class="row mb-3">
    <div class="col-md-3">
      <select class="form-select" id="financialYear" name="financialYear">
        <option value="">Financial Year</option>
        <?php foreach ($years as $y): ?>
          <option value="<?= $y ?>" <?= ($y === $currentFYLabel) ? 'selected' : '' ?>>
            <?= $y ?>
          </option>
        <?php endforeach; ?>
      </select>
    </div>
    <div class="col-md-3 d-flex gap-2 align-items-center">
      <button class="btn btn-secondary" id="resetFiltersBtn" type="button">Reset</button>
      <button class="btn btn-primary" id="applyFiltersBtn" type="button">Apply</button>
      <!-- Loading Spinner added here -->
      <div id="loadingSpinner" class="spinner-border spinner-border-sm text-primary" role="status" style="display: none;">
        <span class="visually-hidden">Loading...</span>
      </div>
    </div>
  </div>

  <!-- ========== TOTAL CARD ========== -->
  <div class="row mb-4">
    <div class="col-12">
      <div class="card text-white bg-primary shadow text-center">
        <div class="card-body">
          <h3 class="card-title mb-2">Total Revenue Collected</h3>
          <h1 class="display-4 fw-bold" id="totalRevenue">---</h1>
        </div>
      </div>
    </div>
  </div>

  <!-- ========== DESCRIPTION-WISE CARDS ========== -->
  <div class="row row-cols-1 row-cols-md-4 g-3 mb-4" id="desc-cards">
    <!-- Content loads automatically on page load via JavaScript trigger -->
  </div>

  <!-- ========== MONTHLY RECOVERY BAR CHART (NOW WATERFALL) ========== -->
  <div class="row mb-4">
    <div class="col-md-8">
      <div class="card card-elegant shadow-sm h-100">
        <div class="card-body">
          <h5 class="mb-3 text-center card-title">Monthly Recovery Waterfall Chart</h5>
          <!-- Bar Chart uses original wrapper -->
          <div class="chart-container-wrapper">
            <canvas id="monthlyRecoveryChart"></canvas>
          </div>
        </div>
      </div>
    </div>
    <div class="col-md-4">
      <div class="card card-elegant shadow-sm h-100">
        <div class="card-body">
          <h5 class="mb-3 text-center card-title">Cumulative Recovery</h5>
          <div class="table-responsive">
            <table class="table table-bordered table-sm mb-0" id="monthlyRecoveryTable">
              <thead class="table-dark">
                <tr>
                  <th>Month</th>
                  <th class="text-end">Recovery</th>
                  <th class="text-end">Cumulative</th>
                </tr>
              </thead>
              <tbody>
                <!-- Content will be rendered by JavaScript -->
              </tbody>
            </table>
          </div>
        </div>
      </div>
    </div>
  </div>

  <!-- ========== DESCRIPTION-WISE REVENUE PIE CHART & MONTHLY CUMULATIVE LINE CHART ========== -->
  <div class="row mb-4">
    <div class="col-md-6">
      <div class="card card-elegant shadow-sm h-100">
        <div class="card-body d-flex flex-column align-items-center justify-content-center">
          <h5 class="card-title text-center mb-3">Description-wise Revenue (Pie Chart)</h5>
          <!-- Pie Chart now uses the dedicated larger wrapper and max-width ensures square aspect -->
          <div class="pie-chart-wrapper">
            <canvas id="descPieChart"></canvas>
          </div>
        </div>
      </div>
    </div>
    <div class="col-md-6">
      <div class="card card-elegant shadow-sm h-100">
        <div class="card-body">
          <h5 class="card-title text-center mb-3">Monthly Cumulative Recovery (Line Chart)</h5>
          <!-- Line Chart uses original wrapper -->
          <div class="chart-container-wrapper">
            <canvas id="cumulativeLineChart"></canvas>
          </div>
        </div>
      </div>
    </div>
  </div>
</div>

<script src="https://cdn.jsdelivr.net/npm/bootstrap@5.3.0/dist/js/bootstrap.bundle.min.js"></script>
<script>
// Global Chart instances used for destruction
window.monthlyRecoveryChart = null;
window.descPieChart = null;
window.cumulativeLineChart = null;

// JavaScript function for amount formatting (used in charts)
function formatAmountShortJS(amount) {
  if (amount >= 1000000000) {
    return (amount / 1000000000).toFixed(2) + ' B';
  } else if (amount >= 1000000) {
    return (amount / 1000000).toFixed(2) + ' M';
  } else {
    return Number(amount).toLocaleString();
  }
}

/**
 * Renders the entire dashboard with new data.
 * This function is responsible for both initial load and filter updates.
 */
function renderRevenueDashboard(descData, monthData) {
  // === Data Definitions ===
  const fiscalMonths = [
    '', 'July', 'August', 'September', 'October', 'November', 'December',
    'January', 'February', 'March', 'April', 'May', 'June'
  ];
  const cardColors = [
    'bg-blue-darkest', 'bg-blue-darker', 'bg-blue-dark', 'bg-blue-medium',
    'bg-blue-light', 'bg-blue-lighter', 'bg-blue-lightest'
  ];
  const pieColors = [
    '#4e54c8', '#38ef7d', '#43cea2', '#f7971e', '#ff5858', '#757f9a', '#232526',
    '#8f94fb', '#11998e', '#185a9d', '#ffd200', '#f09819', '#d7dde8', '#414345'
  ];

  // Icon SVG (Simple Box/Category Icon)
  const categoryIconSvg = `
    <svg xmlns="http://www.w3.org/2000/svg" width="20" height="20" fill="currentColor" class="me-2 svg-icon" viewBox="0 0 16 16">
      <path d="M14 3h-2.5v1h2.5V3zm-2.5 1h-2.5v1h2.5V4zm-2.5 1h-2.5v1h2.5V5zm-2.5 1H4v1h2.5V6zm-2.5 1H4v1h2.5V7zm-2.5 1H4v1h2.5V8zm-2.5 1H4v1h2.5V9zm-2.5 1H4v1h2.5v-1zm-2.5 1H4v1h2.5v-1z"/>
      <path d="M16 8A8 8 0 1 1 0 8a8 8 0 0 1 16 0zM1 8a7 7 0 0 0 7 7 7 7 0 0 0 7-7 7 7 0 0 0-7-7 7 7 0 0 0-7 7z"/>
    </svg>
  `;

  // === Render Total Card ===
  let totalAmount = descData.reduce((sum, row) => sum + (row.AMOUNT || 0), 0);
  $('#totalRevenue').text(formatAmountShortJS(totalAmount));

  // === Render Description Cards ===
  descData.sort((a, b) => b.AMOUNT - a.AMOUNT);
  let cardsHtml = '';
  descData.forEach((row, i) => {
    let colorClass = cardColors[i % cardColors.length];
    cardsHtml += `
      <div class="col">
        <div class="card card-elegant text-center ${colorClass} border-0 shadow-sm h-100">
          <div class="card-body">
            <!-- Modified: Added d-flex and the icon SVG -->
            <h5 class="card-title mb-2 d-flex align-items-center justify-content-center">
              ${categoryIconSvg} <span>${row.DESCRIPTIONCODE}</span>
            </h5>
            <p class="mb-1"><strong>Challans:</strong> ${Number(row.NO_CHALLANS).toLocaleString()}</p>
            <p class="mb-0"><strong>Amount:</strong> ${formatAmountShortJS(row.AMOUNT)}</p>
          </div>
        </div>
      </div>
    `;
  });
  $('#desc-cards').html(cardsHtml);

  // === Render Monthly Recovery Table ===
  let tableHtml = '';
  monthData.forEach(row => {
    let order = parseInt(row.FiscalMonthOrder);
    let monthName = fiscalMonths[order] || 'Upcoming';
    tableHtml += `
      <tr>
        <td>${monthName}</td>
        <td class="text-end">${formatAmountShortJS(row.TotalAmount)}</td>
        <td class="text-end">${formatAmountShortJS(row.CumulativeAmount)}</td>
      </tr>
    `;
  });
  $('#monthlyRecoveryTable tbody').html(tableHtml);

  // === Chart Destruction and Data Preparation ===

  // Destroy previous charts if they exist before creating new ones
  if (window.monthlyRecoveryChart) window.monthlyRecoveryChart.destroy();
  if (window.descPieChart) window.descPieChart.destroy();
  if (window.cumulativeLineChart) window.cumulativeLineChart.destroy();

  // ----------------------------------------------------
  // === Prepare data for Monthly Recovery WATERFALL Chart ===
  // ----------------------------------------------------
  let monthLabels = [];
  let baseAmounts = []; // Invisible spacer (starts floating the bar)
  let recoveryAmounts = []; // Visible monthly recovery amount
  let previousCumulative = 0;

  // Sort monthData by FiscalMonthOrder (if not already sorted)
  monthData.sort((a, b) => parseInt(a.FiscalMonthOrder) - parseInt(b.FiscalMonthOrder));

  monthData.forEach(row => {
      let order = parseInt(row.FiscalMonthOrder);
      let monthName = fiscalMonths[order] || 'Upcoming';

      if (order === 1) { // July (The Starting point/Initial Total)
        // If data starts in July, the first bar represents the first month's recovery
        monthLabels.push(monthName);
        baseAmounts.push(0); // Starts from the ground
        recoveryAmounts.push(row.TotalAmount); // The bar represents the month's amount
      } else { // August onwards (Monthly increments)
          monthLabels.push(monthName);
          baseAmounts.push(previousCumulative); // Base starts where last month ended
          recoveryAmounts.push(row.TotalAmount); // The visible bar is the increment
      }
      // Update cumulative amount for the *next* base calculation
      previousCumulative = row.CumulativeAmount;
  });
  
  // --- ADD CUMULATIVE TOTAL BAR LOGIC ---
  let finalCumulative = previousCumulative;
  if (finalCumulative > 0 && monthLabels.length > 0) { // Only add if data exists
    // Remove last month's cumulative value to show the total at the end of the waterfall
    monthLabels.push('Total');
    baseAmounts.push(0); // Total bar starts from the baseline (0)
    recoveryAmounts.push(finalCumulative); // Total bar goes up to the final cumulative amount
  }
  
  // Define colors dynamically to highlight the final 'Total' bar
  let recoveryColors = recoveryAmounts.map((_, index, arr) => {
    if (index === arr.length - 1 && monthLabels[index] === 'Total') {
        return '#FF9800'; // Orange accent color for Total bar
    }
    return 'rgba(54, 162, 235, 0.9)'; // Default monthly color (Blue)
  });


  // === Render Charts ===

  // 1. Monthly Recovery Bar Chart (Now Waterfall)
  let ctxBar = document.getElementById('monthlyRecoveryChart').getContext('2d');
  window.monthlyRecoveryChart = new Chart(ctxBar, {
    type: 'bar',
    data: {
      labels: monthLabels,
      datasets: [{
        label: 'Base (Invisible)',
        data: baseAmounts,
        backgroundColor: 'rgba(0, 0, 0, 0)', // Make this dataset invisible
        stack: 'Stack 0', // Crucial for stacking
        borderColor: 'rgba(0, 0, 0, 0)'
      },
      {
        label: 'Monthly Recovery',
        data: recoveryAmounts,
        backgroundColor: recoveryColors, // Use the dynamic color array
        stack: 'Stack 0' // Crucial for stacking
      }]
    },
    options: {
      responsive: true,
      maintainAspectRatio: false,
      plugins: {
        legend: { display: false },
        title: { display: false },
        tooltip: {
            callbacks: {
              // Only show the label for the 'Monthly Recovery' dataset
              label: function(context) {
                // datasetIndex 1 is the visible bar (Monthly Recovery)
                if (context.datasetIndex === 1) { 
                  let label = context.label;
                  let value = context.parsed.y;
                  let displayLabel = 'Monthly Recovery';

                  if (label === 'Total') {
                    displayLabel = 'Total Cumulative';
                  } else if (context.dataIndex === 0 && label === 'July') {
                    // For the very first bar (July), show the monthly amount
                    displayLabel = 'Monthly Recovery'; 
                  }
                  
                  return displayLabel + ': ' + formatAmountShortJS(value);
                }
                return null; // Hide tooltip for the invisible base
              }
            }
        }
      },
      scales: {
        x: { stacked: true }, // Enable stacking on the X-axis
        y: { 
            beginAtZero: true, 
            stacked: true // Enable stacking on the Y-axis (for the waterfall effect)
        }
      }
    }
  });

  // Prepare data for Pie Chart
  let descPieLabels = descData.map(row => row.DESCRIPTIONCODE);
  let descPieAmounts = descData.map(row => row.AMOUNT);

  // Prepare data for Cumulative Line Chart
  let cumLabels = monthData.map(row => {
    let order = parseInt(row.FiscalMonthOrder);
    return fiscalMonths[order] || 'Upcoming';
  });
  let cumAmounts = monthData.map(row => row.CumulativeAmount);

  // 2. Description-wise Pie Chart
  let ctxPie = document.getElementById('descPieChart').getContext('2d');
  window.descPieChart = new Chart(ctxPie, {
    type: 'pie',
    data: {
      labels: descPieLabels,
      datasets: [{
        data: descPieAmounts,
        backgroundColor: pieColors,
        borderWidth: 1
      }]
    },
    options: {
      responsive: true,
      maintainAspectRatio: true, // Keep square shape for pie
      plugins: {
        legend: { position: 'right' },
        tooltip: {
          callbacks: {
            label: function(context) {
              var label = context.label || '';
              var value = context.parsed || 0;
              var percentage = (value / totalAmount * 100).toFixed(1);
              return label + ': ' + formatAmountShortJS(value) + ' (' + percentage + '%)';
            }
          }
        }
      }
    }
  });

  // 3. Monthly Cumulative Line Chart
  let ctxLine = document.getElementById('cumulativeLineChart').getContext('2d');
  window.cumulativeLineChart = new Chart(ctxLine, {
    type: 'line',
    data: {
      labels: cumLabels,
      datasets: [{
        label: 'Cumulative Amount',
        data: cumAmounts,
        fill: false,
        borderColor: '#4e54c8',
        backgroundColor: '#4e54c8',
        tension: 0.3,
        pointRadius: 4,
        pointBackgroundColor: '#4e54c8'
      }]
    },
    options: {
      responsive: true,
      maintainAspectRatio: false, // MaintainAspectRatio set to false to respect the height of the parent wrapper
      plugins: {
        legend: { display: false }
      },
      scales: {
        y: { beginAtZero: true }
      }
    }
  });
}

// Function to reset the dashboard state to empty/initial loading message
function resetDashboardView() {
    $('#totalRevenue').text('---');
    $('#desc-cards').html('<div class="col-12 text-center text-muted">Please select a Financial Year and click \'Apply\' to load the revenue data.</div>');
    $('#monthlyRecoveryTable tbody').empty();

    // Destroy existing charts if they exist
    if (window.monthlyRecoveryChart) { window.monthlyRecoveryChart.destroy(); window.monthlyRecoveryChart = null; }
    if (window.descPieChart) { window.descPieChart.destroy(); window.descPieChart = null; }
    if (window.cumulativeLineChart) { window.cumulativeLineChart.destroy(); window.cumulativeLineChart = null; }

    // Re-create empty canvases to ensure charts don't disappear entirely
    const ctxBar = document.getElementById('monthlyRecoveryChart').getContext('2d');
    new Chart(ctxBar, { type: 'bar', data: { labels: [], datasets: [] }, options: { maintainAspectRatio: false } });

    const ctxPie = document.getElementById('descPieChart').getContext('2d');
    new Chart(ctxPie, { type: 'pie', data: { labels: [], datasets: [] }, options: { maintainAspectRatio: true } });
    
    const ctxLine = document.getElementById('cumulativeLineChart').getContext('2d');
    new Chart(ctxLine, { type: 'line', data: { labels: [], datasets: [] }, options: { maintainAspectRatio: false } });
}

/**
 * Core function to fetch data and trigger rendering.
 * @param {string} fyear - The financial year (e.g., '2024-2025').
 */
function fetchAndRenderData(fyear) {
    if (!fyear) {
      // Don't show an alert on initial page load if no default is set, only on apply click if empty
      if ($('#financialYear').val() === '') {
        console.warn("No Financial Year selected."); 
      }
      resetDashboardView();
      return;
    }

    // Show loading spinner
    $('#loadingSpinner').show(); 

    // Fetch new data from APIs based on filter
    Promise.all([
      // NOTE: $.getJSON intelligently handles the URL construction with the query parameter
      $.getJSON('DescriptionCollection.php', { FYEAR: fyear }),
      $.getJSON('CollectionMonth.php', { FYEAR: fyear })
    ])
    .then(function([descData, monthData]) {
      // Re-render the entire dashboard with the new data
      renderRevenueDashboard(descData, monthData);
    })
    .catch(function(error) {
        // Handle API errors gracefully
        console.error("Error fetching data:", error);
        alert("Failed to load data. Please check the network connection or API endpoints.");
        // Clear previous data display on error
        resetDashboardView();
    })
    .finally(function() {
        // Hide loading spinner regardless of success or failure
        $('#loadingSpinner').hide(); 
    });
}


// Consolidated Initialization and Filter Logic
$(function() {
  
  // 1. INITIAL LOAD: Get the pre-selected financial year and load data directly.
  var defaultFyear = $('#financialYear').val();
  if (defaultFyear) {
      // Call the fetch function directly to load data without relying on click simulation.
      fetchAndRenderData(defaultFyear); 
  }
  
  // --- 2. Filter Functionality ---
  
  // Reset Button
  $('#resetFiltersBtn').on('click', function() {
    $('#financialYear').val('');
    // When resetting, clear the displayed data as well
    resetDashboardView(); 
  });

  // Apply Button (Manual Trigger)
  $('#applyFiltersBtn').on('click', function() {
    var fyear = $('#financialYear').val();
    fetchAndRenderData(fyear); // Call the core logic function
  });
});
</script>
</body>
</html>
