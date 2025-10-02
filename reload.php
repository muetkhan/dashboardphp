<?php include 'auth_check.php'; ?>
<!DOCTYPE html>
<html lang="en">
<head>
  <meta charset="UTF-8" />
  <meta name="viewport" content="width=device-width, initial-scale=1" />
  <title>Data Refresh & Task Dashboard</title>

  <!-- Bootstrap CSS -->
  <link href="https://cdn.jsdelivr.net/npm/bootstrap@5.3.0/dist/css/bootstrap.min.css" rel="stylesheet" />

  <!-- Font Awesome for icons -->
  <link rel="stylesheet" href="https://cdnjs.cloudflare.com/ajax/libs/font-awesome/5.15.4/css/all.min.css">
</head>
<body>
<?php include 'navigations.php'; ?>

<!-- ===================== MAIN CONTAINER ===================== -->
<div class="container mt-5">
  <div class="row justify-content-center">
    <div class="col-lg-10">
      <div class="card p-4 shadow-lg">
        <h2 class="card-title text-center mb-4">
          <i class="fas fa-sync-alt me-2 text-primary"></i> Data Warehouse Refresh
        </h2>
        <p class="text-muted text-center mb-4">
          This process fetches and re-aggregates data from source systems to ensure the dashboard reflects the latest figures. Click 'Full Data Reload' to start all tasks, or use the individual reload buttons.
        </p>

        <!-- Global Progress Bar -->
        <div class="mb-4">
          <div class="d-flex justify-content-between align-items-center mb-2">
            <h5 class="mb-0">Overall Progress</h5>
            <span id="overall-status" class="badge bg-secondary">Pending</span>
          </div>
          <div class="progress" style="height: 30px;">
            <div 
              id="globalProgressBar" 
              class="progress-bar progress-bar-striped progress-bar-animated" 
              role="progressbar" 
              style="width: 0%" 
              aria-valuenow="0" 
              aria-valuemin="0" 
              aria-valuemax="100">
            </div>
          </div>
        </div>

        <!-- Main Action Button -->
        <div class="d-grid mb-5">
          <button id="fullReloadBtn" class="btn btn-primary btn-lg custom-btn" type="button">
            <i class="fas fa-database me-2"></i> Full Data Reload
          </button>
        </div>

        <!-- Task List -->
        <h4 class="mb-3"><i class="fas fa-list-ul me-2 text-dark"></i> Individual Tasks (10 Total)</h4>
        <ul class="list-group" id="taskList">
          <!-- Tasks will be injected by JS -->
        </ul>

        <!-- Completion Message -->
        <div id="completionMessage" class="alert alert-success text-center mt-4 d-none">
          <i class="fas fa-check-circle me-2"></i> Data reload complete! Dashboard data is up-to-date.
        </div>

      </div>
      </div>
    </div>
</div>

<!-- ===================== SCRIPTS ===================== -->
<!-- jQuery -->
<script src="https://code.jquery.com/jquery-3.6.0.min.js"></script>
<!-- Bootstrap Bundle -->
<script src="https://cdn.jsdelivr.net/npm/bootstrap@5.3.0/dist/js/bootstrap.bundle.min.js"></script>

<script>
$(document).ready(function() {
  // Define the 10 tasks and their simulated PHP service paths
  // Task names are slightly modified for clarity, including the PHP file names as reference
  const tasks = [
    { id: 1, name: 'Load Vehicle Count Data (VehicleCategoryDivisions.php)', service: 'service/load_vehicle_count.php' },
    { id: 2, name: 'Load Revenue Collection Data (revenuedash.php)', service: 'service/load_revenue.php' },
    { id: 3, name: 'Load Number Plate Data (Number plate date)', service: 'service/load_number_plates.php' },
    { id: 4, name: 'Load Driver License Data', service: 'service/load_licenses.php' },
    { id: 5, name: 'Load Monthly Vehicle Categories (VehicleCategoryMonth.php)', service: 'service/load_monthly_categories.php' },
    { id: 6, name: 'Load Quarterly Revenue Summary', service: 'service/load_quarterly_revenue.php' },
    { id: 7, name: 'Aggregate Division-wise Totals', service: 'service/aggregate_divisions.php' },
    { id: 8, name: 'Generate Geo-Location Data Cache', service: 'service/cache_geo_data.php' },
    { id: 9, name: 'Optimize Database Indexes', service: 'service/optimize_db.php' },
    { id: 10, name: 'System Sanity Check & Final Report', service: 'service/final_report.php' }
  ];

  let currentProgress = 0;
  const totalTasks = tasks.length;
  const progressPerTask = 100 / totalTasks;
  let isReloading = false;

  // Function to initialize or reset the task list UI
  function initializeTasks() {
    const taskList = $('#taskList');
    taskList.empty();
    tasks.forEach(task => {
      const taskName = task.name.includes('(Vehicle') || task.name.includes('(Number') || task.name.includes('(revenuedash') ? `<b>${task.name}</b>` : task.name;
       
      taskList.append(`
        <li class="list-group-item d-flex justify-content-between align-items-center" id="task-${task.id}" data-status="pending">
          <span><i id="icon-${task.id}" class="fas fa-hourglass-half me-3 text-secondary"></i> ${taskName}</span>
          <button class="btn btn-sm btn-outline-secondary reload-task-btn" data-task-id="${task.id}" type="button">
            <i class="fas fa-redo"></i> Reload
          </button>
        </li>
      `);
    });
    // Reset global state
    currentProgress = 0;
    $('#globalProgressBar').css('width', '0%').attr('aria-valuenow', 0).removeClass('bg-success bg-danger').addClass('bg-primary progress-bar-animated').text('');
    $('#overall-status').text('Pending').removeClass('bg-success bg-danger bg-primary').addClass('bg-secondary');
    $('#fullReloadBtn').prop('disabled', false).removeClass('btn-danger').addClass('btn-primary').html('<i class="fas fa-database me-2"></i> Full Data Reload');
    $('#completionMessage').addClass('d-none');
    isReloading = false;
  }

  // Function to update the global progress bar
  function updateGlobalProgress(newProgress) {
    currentProgress = Math.min(newProgress, 100);
    $('#globalProgressBar')
      .css('width', currentProgress + '%')
      .attr('aria-valuenow', currentProgress)
      .text(currentProgress.toFixed(0) + '%');
  }

  // Function to run a single task (simulated PHP service call)
  async function runTask(task, isFullReload = false) {
    const taskElement = $(`#task-${task.id}`);
    const iconElement = $(`#icon-${task.id}`);
    const reloadButton = taskElement.find('.reload-task-btn');

    // 1. Start state (Processing)
    taskElement.attr('data-status', 'processing').removeClass('list-group-item-success list-group-item-danger');
    iconElement.removeClass().addClass('fas fa-spinner fa-spin me-3 text-warning');
    reloadButton.prop('disabled', true).html('<i class="fas fa-hourglass-half"></i> Running');
    if (isFullReload) {
      $('.reload-task-btn').prop('disabled', true);
      $('#fullReloadBtn').prop('disabled', true);
    }


    // --- SIMULATED ASYNC OPERATION ---
    return new Promise(resolve => {
      // Simulate API call and latency (1 to 2 seconds)
      const delay = Math.floor(Math.random() * 1000) + 1000;
      // Simulate success (90% chance) or failure (10% chance)
      const isSuccess = Math.random() < 0.9; 

      setTimeout(() => {
        // 2. End state (Success or Failure)
        if (isSuccess) {
          taskElement.attr('data-status', 'success').addClass('list-group-item-success');
          iconElement.removeClass().addClass('fas fa-check-circle me-3 text-success');
          reloadButton.html('<i class="fas fa-check"></i> Done');
        } else {
          taskElement.attr('data-status', 'failed').addClass('list-group-item-danger');
          iconElement.removeClass().addClass('fas fa-times-circle me-3 text-danger');
          reloadButton.html('<i class="fas fa-exclamation-triangle"></i> Failed');
        }
        
        // Re-enable reload button for individual runs or failed tasks in full reload
        if (!isFullReload || !isSuccess) {
          reloadButton.prop('disabled', false).removeClass('btn-outline-secondary btn-outline-success').addClass('btn-outline-primary');
        } else {
          // For a successful task in a full reload, change styling but keep disabled until full reload finishes
          reloadButton.removeClass('btn-outline-secondary').addClass('btn-outline-success');
        }

        resolve(isSuccess);
      }, delay);
    });
  }

  // Function to run the entire sequence of tasks
  async function startFullReload() {
    if (isReloading) return;
    isReloading = true;
    initializeTasks(); // Reset UI
    
    $('#overall-status').text('Running...').removeClass('bg-secondary bg-success bg-danger').addClass('bg-primary');
    $('#fullReloadBtn').prop('disabled', true).html('<i class="fas fa-cog fa-spin me-2"></i> Reloading...');

    let failedTasks = 0;
    for (let i = 0; i < totalTasks; i++) {
      const task = tasks[i];
      const success = await runTask(task, true);

      if (!success) {
        failedTasks++;
      }
      
      // Update global progress
      const newProgress = (i + 1) * progressPerTask;
      updateGlobalProgress(newProgress);
    }

    // Final state update
    isReloading = false;
    $('#fullReloadBtn').prop('disabled', false);

    // Re-enable all individual buttons
    $('.reload-task-btn').each(function() {
      const taskStatus = $(this).closest('li').attr('data-status');
      $(this).prop('disabled', false);
      // Reset styling for successful tasks to the default reload look
      if (taskStatus === 'success') {
        $(this).removeClass('btn-outline-success').addClass('btn-outline-secondary').html('<i class="fas fa-redo"></i> Reload');
      }
    });


    if (failedTasks === 0) {
      $('#overall-status').text('Completed').removeClass('bg-primary').addClass('bg-success');
      $('#globalProgressBar').removeClass('progress-bar-animated bg-primary').addClass('bg-success');
      $('#fullReloadBtn').html('<i class="fas fa-check-double me-2"></i> Full Reload Completed');
      $('#completionMessage').removeClass('d-none').removeClass('alert-danger').addClass('alert-success').html('<i class="fas fa-check-circle me-2"></i> Data reload complete! Dashboard data is up-to-date. ');
    } else {
      $('#overall-status').text('Completed with Errors').removeClass('bg-primary').addClass('bg-danger');
      $('#globalProgressBar').removeClass('progress-bar-animated bg-primary').addClass('bg-danger');
      $('#fullReloadBtn').html('<i class="fas fa-redo me-2"></i> Re-Attempt Failed Tasks');
      $('#fullReloadBtn').removeClass('btn-primary').addClass('btn-danger');
      $('#completionMessage').removeClass('d-none').removeClass('alert-success').addClass('alert-danger').html(`<i class="fas fa-exclamation-triangle me-2"></i> Data reload finished with ${failedTasks} failure(s). Please review and manually reload failed tasks.`);
    }
  }

  // Event listeners
  $('#fullReloadBtn').on('click', startFullReload);

  $('#taskList').on('click', '.reload-task-btn', function() {
    if (isReloading) return; // Prevent individual reload during a full reload
    const taskId = $(this).data('taskId');
    const task = tasks.find(t => t.id === taskId);
    if (task) {
      runTask(task, false); // Run individual task
    }
  });

  // Initialize the UI on load
  initializeTasks();
});
</script>

<style>
/* Replicating the custom CSS from the original dashboard for consistency */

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
  min-height: 56px;
  padding-top: 0;
  padding-bottom: 0;
}

/* Card Styles */
.card {
  border: none;
  border-radius: 1rem;
  box-shadow: 0 4px 24px rgba(44,62,80,0.08);
  transition: transform 0.1s;
  background: linear-gradient(135deg, #fff 60%, #f0f4fa 100%);
}

/* Card Titles */
.card-title {
  font-weight: 600;
  letter-spacing: 0.5px;
}

/* Primary Button Style */
.btn-primary, .custom-btn {
  background: linear-gradient(90deg, #4e54c8 0%, #8f94fb 100%);
  border: none;
  border-radius: 0.5rem;
  font-weight: 600;
  letter-spacing: 0.5px;
  box-shadow: 0 2px 8px rgba(44,62,80,0.08);
  transition: background 0.2s, box-shadow 0.2s;
}
.btn-primary:hover, .custom-btn:hover {
  background: linear-gradient(90deg, #232526 0%, #414345 100%);
  box-shadow: 0 4px 16px rgba(44,62,80,0.12);
}

/* List Item Custom Styling */
.list-group-item {
  border-radius: 0.5rem;
  margin-bottom: 0.5rem;
  padding: 1rem 1.5rem;
  box-shadow: 0 1px 4px rgba(44,62,80,0.04);
  font-weight: 500;
}

/* Task Status Styling */
.list-group-item-success {
  background-color: #e6ffed; /* Light green */
}
.list-group-item-danger {
  background-color: #ffeded; /* Light red */
}
</style>
</body>
</html>
