<?php
session_start();
// ✅ Check if admin is logged in
if (!isset($_SESSION['admin_id'])) {
    header('Location: admin_login.php');
    exit;
}

require '../config/database.php';

// ✅ Handle Hide/Unhide AJAX requests
if (isset($_POST['action']) && in_array($_POST['action'], ['hide', 'unhide'])) {
    $scheduleId = filter_var($_POST['schedule_id'], FILTER_VALIDATE_INT);
    
    if (!$scheduleId) {
        echo json_encode(['success' => false, 'message' => 'Invalid schedule ID']);
        exit;
    }
    
    $newStatus = ($_POST['action'] === 'hide') ? 0 : 1;
    
    try {
        $stmt = $pdo->prepare("UPDATE daily_schedules SET is_active = :status WHERE id = :id");
        $result = $stmt->execute([
            ':status' => $newStatus,
            ':id' => $scheduleId
        ]);
        
        if ($result) {
            $statusText = $newStatus ? 'unhidden' : 'hidden';
            echo json_encode([
                'success' => true, 
                'message' => "Schedule successfully {$statusText}!",
                'new_status' => $newStatus,
                'new_button_text' => $newStatus ? 'Hide' : 'Unhide',
                'new_button_class' => $newStatus ? 'btn-hide' : 'btn-unhide'
            ]);
        } else {
            echo json_encode(['success' => false, 'message' => 'Failed to update schedule status']);
        }
    } catch (PDOException $e) {
        echo json_encode(['success' => false, 'message' => 'Database error: ' . $e->getMessage()]);
    }
    exit;
}

// ✅ Set default rows to 4 if nothing is selected
$rows_to_display = isset($_GET['rows']) && $_GET['rows'] !== 'all'
    ? (int)$_GET['rows']
    : (isset($_GET['rows']) && $_GET['rows'] === 'all' ? 'all' : 4);

$search_query = isset($_GET['search']) ? $_GET['search'] : '';

// ✅ Fetch daily schedules, now getting car_plate_number from the cars table
function getSchedules($pdo, $search_query, $rows_to_display) {
    $query = "
        SELECT ds.id, r.name AS route_name, c.plate_number AS car_plate_number, ds.car_name,
               ds.departure_time, ds.is_active, ds.created_at, ds.updated_at
        FROM daily_schedules AS ds
        JOIN routes AS r ON ds.route_id = r.id
        JOIN cars AS c ON ds.car_id = c.id
    ";
    $params = [];

    // ✅ Search filter
    if (!empty($search_query)) {
        $query .= " WHERE ds.id LIKE :search_query
                    OR r.name LIKE :search_query
                    OR c.plate_number LIKE :search_query
                    OR ds.car_name LIKE :search_query
                    OR ds.departure_time LIKE :search_query
                    OR ds.is_active LIKE :search_query";
        $params[':search_query'] = '%' . $search_query . '%';
    }

    // ✅ Apply limit only if not 'all'
    if ($rows_to_display !== 'all') {
        $query .= " LIMIT :rows_to_display";
    }

    $stmt = $pdo->prepare($query);

    // ✅ Bind params
    if ($rows_to_display !== 'all') {
        $stmt->bindValue(':rows_to_display', (int)$rows_to_display, PDO::PARAM_INT);
    }
    foreach ($params as $k => $v) {
        $stmt->bindValue($k, $v);
    }

    $stmt->execute();
    return $stmt->fetchAll(PDO::FETCH_ASSOC);
}

// ✅ Handle AJAX request for schedules
if (isset($_SERVER['HTTP_X_REQUESTED_WITH']) && strtolower($_SERVER['HTTP_X_REQUESTED_WITH']) == 'xmlhttprequest' && !isset($_POST['action'])) {
    $schedules = getSchedules($pdo, $search_query, $rows_to_display);
    header('Content-Type: application/json');
    echo json_encode($schedules);
    exit;
}

// ✅ Regular load
$daily_schedules = getSchedules($pdo, $search_query, $rows_to_display);

?>
<!DOCTYPE html>
<html lang="en">
<head>
<meta charset="UTF-8">
<meta name="viewport" content="width=device-width, initial-scale=1">
<title>Daily Schedules</title>
<link rel="stylesheet" href="../public/common.css">
<link href="https://cdnjs.cloudflare.com/ajax/libs/font-awesome/6.5.2/css/all.min.css" rel="stylesheet" />
<style>
  * { margin: 0; padding: 0; box-sizing: border-box; }
  body {
    font-family: 'Inter', 'Segoe UI', Tahoma, Geneva, Verdana, sans-serif;
    background: linear-gradient(135deg, #2196F3 0%, #21CBF3 100%);
    min-height: 100vh;
    padding: 20px;
    color: #333;
  }

  .main-container {
    max-width: 1400px;
    margin: 0 auto;
    background: rgba(255, 255, 255, 0.95);
    backdrop-filter: blur(10px);
    border-radius: 20px;
    box-shadow: 0 20px 40px rgba(0,0,0,0.1);
    overflow: hidden;
    animation: slideUp 0.6s ease-out;
  }
  @keyframes slideUp { from {opacity:0; transform: translateY(30px);} to {opacity:1; transform: translateY(0);} }

  /* Header */
  .header-section {
    background: linear-gradient(135deg, #2196F3 0%, #21CBF3 100%);
    color: white;
    padding: 40px;
    text-align: center;
    position: relative;
    overflow: hidden;
  }
  .header-section::before {
    content: '';
    position: absolute; top: -50%; left: -50%;
    width: 200%; height: 200%;
    background: radial-gradient(circle, rgba(255,255,255,0.1) 0%, transparent 70%);
    animation: rotate 20s linear infinite;
  }
  @keyframes rotate { from { transform: rotate(0deg); } to { transform: rotate(360deg); } }
  .header-section h1 {
    font-size: 2.2rem;
    font-weight: 700;
    margin-bottom: 8px;
    position: relative; z-index: 2;
  }
  .header-section p {
    font-size: 1.05rem; opacity: 0.95; position: relative; z-index: 2;
  }

  /* Controls */
  .controls-section {
    padding: 26px 34px;
    background: white;
    border-bottom: 1px solid #e9ecef;
    display: flex;
    justify-content: space-between;
    align-items: center;
    flex-wrap: wrap;
    gap: 16px;
  }
  .search-container {
    position: relative;
    flex: 1;
    max-width: 400px;
  }
  .search-container input {
    width: 100%;
    padding: 14px 18px 14px 48px;
    border: 2px solid #e9ecef;
    border-radius: 50px;
    font-size: 16px;
    transition: all 0.3s ease;
    background: white;
  }
  .search-container input:focus {
    border-color: #2196F3;
    box-shadow: 0 0 0 3px rgba(33,150,243,0.1);
    outline: none;
  }
  .search-container i {
    position: absolute; left: 16px; top: 50%; transform: translateY(-50%);
    color: #6c757d; font-size: 17px;
  }

  .action-buttons { display: flex; gap: 12px; align-items: center; }
  .btn {
    padding: 12px 22px; border: none; border-radius: 50px; font-size: 14px; font-weight: 600;
    cursor: pointer; transition: all 0.25s ease; text-decoration: none; display: inline-flex; align-items: center; gap: 8px;
    white-space: nowrap;
  }
  .btn-primary { background: linear-gradient(135deg, #2196F3 0%, #21CBF3 100%); color: white; }
  .btn-primary:hover { transform: translateY(-2px); box-shadow: 0 10px 25px rgba(33,150,243,0.3); }
  .btn-secondary { background: #6c757d; color: white; }
  .btn-secondary:hover { background: #5a6268; transform: translateY(-2px); box-shadow: 0 8px 20px rgba(108,117,125,0.3); }

  .rows-selector { display: flex; align-items: center; gap: 8px; font-weight: 500; }
  .rows-selector select {
    padding: 10px 14px; border: 2px solid #e9ecef; border-radius: 8px; font-size: 14px; cursor: pointer;
    transition: border-color 0.3s ease; background: white;
  }
  .rows-selector select:focus { border-color: #2196F3; outline: none; }

  /* Table */
  .table-container { background: white; overflow-x: auto; margin: 0; }
  .modern-table { width: 100%; border-collapse: collapse; font-size: 14px; min-width: 1200px; }
  .modern-table thead { background: linear-gradient(135deg, #f8f9fa 0%, #e9ecef 100%); }
  .modern-table th {
    padding: 18px 14px; text-align: left; font-weight: 600; color: #495057;
    border-bottom: 2px solid #dee2e6; position: sticky; top: 0; background: inherit; z-index: 1;
  }
  .modern-table td {
    padding: 16px 14px; border-bottom: 1px solid #f1f3f4; vertical-align: middle; transition: background-color 0.2s ease;
    text-align: left;
  }
  .modern-table tbody tr { transition: all 0.3s ease; opacity: 0; transform: translateY(10px); }
  .modern-table tbody tr.show { opacity: 1; transform: translateY(0); }
  .modern-table tbody tr:hover { background-color: #f8f9ff; transform: scale(1.005); box-shadow: 0 4px 12px rgba(0,0,0,0.05); }

  .table-actions { display: flex; gap: 8px; align-items: center; flex-wrap: wrap; }
  .action-btn {
    padding: 8px 14px; border: none; border-radius: 6px; font-size: 12px; font-weight: 600;
    cursor: pointer; transition: all 0.2s ease; text-decoration: none; display: inline-flex; align-items: center; gap: 6px;
    color: white; white-space: nowrap;
  }
  .btn-edit { background: #28a745; }
  .btn-edit:hover { background: #218838; transform: translateY(-1px); }
  .btn-delete { background: #dc3545; }
  .btn-delete:hover { background: #c82333; transform: translateY(-1px); }
  
  /* New Hide/Unhide button styles */
  .btn-hide { background: #ff9800; }
  .btn-hide:hover { background: #f57c00; transform: translateY(-1px); }
  .btn-unhide { background: #4caf50; }
  .btn-unhide:hover { background: #388e3c; transform: translateY(-1px); }

  .badge { padding: 6px 12px; border-radius: 20px; font-size: 12px; font-weight: 600; text-align: center; }
  .badge-primary { background: #e3f2fd; color: #1976d2; }

  /* Status badges */
  .status-active { background: #e8f5e9; color: #2e7d32; padding: 4px 12px; border-radius: 12px; font-weight: 600; }
  .status-inactive { background: #ffebee; color: #c62828; padding: 4px 12px; border-radius: 12px; font-weight: 600; }

  /* Footer stats */
  .stats-section {
    padding: 18px 34px; background: #f8f9fa; border-top: 1px solid #e9ecef;
    text-align: center; color: #6c757d; font-size: 14px;
  }

  /* Empty state */
  .empty-state { padding: 60px 40px; text-align: center; color: #6c757d; }
  .empty-state i { font-size: 64px; margin-bottom: 20px; color: #dee2e6; }
  .empty-state h3 { font-size: 22px; margin-bottom: 8px; color: #495057; }

  /* Loading and success notifications */
  .notification {
    position: fixed;
    top: 20px;
    right: 20px;
    padding: 15px 20px;
    border-radius: 8px;
    color: white;
    font-weight: 600;
    z-index: 1000;
    transform: translateX(300px);
    transition: transform 0.3s ease;
  }
  .notification.show {
    transform: translateX(0);
  }
  .notification.success {
    background: linear-gradient(135deg, #4caf50 0%, #388e3c 100%);
  }
  .notification.error {
    background: linear-gradient(135deg, #f44336 0%, #d32f2f 100%);
  }

  @media (max-width: 768px) {
    body { padding: 10px; }
    .header-section { padding: 30px 20px; }
    .header-section h1 { font-size: 1.9rem; }
    .controls-section { padding: 18px; flex-direction: column; align-items: stretch; gap: 14px; }
    .search-container { max-width: none; }
    .action-buttons { justify-content: center; flex-wrap: wrap; }
    .modern-table { font-size: 12px; min-width: 1000px; }
    .modern-table th, .modern-table td { padding: 12px 8px; }
    .table-actions { flex-direction: column; gap: 4px; }
    .action-btn { padding: 6px 10px; font-size: 11px; }
  }
</style>
</head>
<body>
<div class="main-container">
  
  <div class="header-section">
    <h1><i class="fas fa-calendar-day"></i> Daily Schedules</h1>
    <p>Manage and view all daily schedules - Control visibility for user bookings</p>
  </div>

  <div class="controls-section">
     
    <div class="search-container">
      <i class="fas fa-search"></i>
      <input
        type="text"
        id="searchInput"
        placeholder="Search schedules..."
        value="<?php echo htmlspecialchars($search_query); ?>"
      />
    </div>

    <div class="action-buttons">
      <!-- Rows selector -->
      <div class="rows-selector">
        <label for="rowsSelect">Show:</label>
        <form method="get" class="rows-select" id="rowsForm" style="display: contents;">
          <select name="rows" id="rowsSelect">
            <?php
              $current_rows = isset($_GET['rows']) ? $_GET['rows'] : 4;
              foreach ([4,8,12,16,20,'all'] as $opt):
            ?>
              <option value="<?php echo $opt; ?>" <?php echo ($current_rows == $opt) ? 'selected' : ''; ?>>
                <?php echo ($opt==='all') ? 'All' : $opt; ?>
              </option>
            <?php endforeach; ?>
          </select>
          <!-- -->
          <input type="hidden" name="search" value="<?php echo htmlspecialchars($search_query); ?>">
        </form>
      </div>

      <!-- Actions -->
      <a href="insert_daily_schedule.php" class="btn btn-primary">
        <i class="fas fa-plus"></i> Insert Schedule
      </a>
      <a href="admin_dashboard.php" class="btn btn-secondary">
        <i class="fas fa-arrow-left"></i> Back
      </a>
    </div>
  </div>

  
  <div class="table-container">
    <?php if (empty($daily_schedules)): ?>
      <div class="empty-state">
        <i class="fas fa-calendar-xmark"></i>
        <h3>No Schedules Found</h3>
        <p>No schedules match your search criteria.</p>
      </div>
    <?php else: ?>
      <table class="modern-table" id="schedulesTable">
        <thead>
          <tr>
            <th><i class="fas fa-hashtag"></i> ID</th>
            <th><i class="fas fa-route"></i> Route</th>
            <th><i class="fas fa-id-card"></i> Car Plate No.</th>
            <th><i class="fas fa-car"></i> Car Name</th>
            <th><i class="fas fa-clock"></i> Departure Time</th>
            <th><i class="fas fa-toggle-on"></i> Status</th>
            <th><i class="fas fa-calendar-plus"></i> Created</th>
            <th><i class="fas fa-calendar-check"></i> Updated</th>
            <th><i class="fas fa-cogs"></i> Actions</th>
          </tr>
        </thead>
        <tbody id="scheduleBody">
          <?php foreach ($daily_schedules as $schedule): ?>
            <tr class="table-row" data-schedule-id="<?php echo $schedule['id']; ?>">
              <td><span class="badge badge-primary">#<?php echo htmlspecialchars($schedule['id']); ?></span></td>
              <td><strong><?php echo htmlspecialchars($schedule['route_name']); ?></strong></td>
              <td><?php echo htmlspecialchars($schedule['car_plate_number']); ?></td>
              <td><?php echo htmlspecialchars($schedule['car_name']); ?></td>
              <td><?php echo htmlspecialchars($schedule['departure_time']); ?></td>
              <td>
                <span class="<?php echo $schedule['is_active'] ? 'status-active' : 'status-inactive'; ?>" id="status-<?php echo $schedule['id']; ?>">
                  <?php echo $schedule['is_active'] ? 'Visible to Users' : 'Hidden from Users'; ?>
                </span>
              </td>
              <td><?php echo htmlspecialchars($schedule['created_at']); ?></td>
              <td><?php echo htmlspecialchars($schedule['updated_at']); ?></td>
              <td class="table-actions">
                <a href="update_daily_schedule.php?id=<?php echo urlencode($schedule['id']); ?>" class="action-btn btn-edit">
                  <i class="fas fa-edit"></i> Update
                </a>
                <button
                  class="action-btn btn-delete"
                  onclick="if(confirm('Delete schedule ID <?php echo (int)$schedule['id']; ?>?')) location.href='delete_daily_schedule.php?id=<?php echo urlencode($schedule['id']); ?>'"
                >
                  <i class="fas fa-trash"></i> Delete
                </button>
                <button
                  class="action-btn <?php echo $schedule['is_active'] ? 'btn-hide' : 'btn-unhide'; ?>"
                  id="visibility-btn-<?php echo $schedule['id']; ?>"
                  onclick="toggleVisibility(<?php echo $schedule['id']; ?>, <?php echo $schedule['is_active'] ? 'true' : 'false'; ?>)"
                >
                  <i class="fas <?php echo $schedule['is_active'] ? 'fa-eye-slash' : 'fa-eye'; ?>"></i>
                  <?php echo $schedule['is_active'] ? 'Hide' : 'Unhide'; ?>
                </button>
              </td>
            </tr>
          <?php endforeach; ?>
        </tbody>
      </table>
    <?php endif; ?>
  </div>

  <?php if (!empty($daily_schedules)): ?>
    <div class="stats-section" id="statsSection">
      Showing <?php echo count($daily_schedules); ?> schedules
      <?php if ($rows_to_display !== 'all'): ?>
        (limited to <?php echo (int)$rows_to_display; ?> results)
      <?php endif; ?>
    </div>
  <?php endif; ?>
</div>

<!-- Notification container -->
<div id="notificationContainer"></div>

<script>
  const searchInput = document.getElementById('searchInput');
  const rowsSelect = document.getElementById('rowsSelect');
  const tbody = document.getElementById('scheduleBody');
  const stats = document.getElementById('statsSection');

  // Row fade-in animation on initial load
  document.addEventListener('DOMContentLoaded', function () {
    const rows = document.querySelectorAll('.table-row');
    rows.forEach((row, i) => {
      setTimeout(() => row.classList.add('show'), i * 50);
    });
  });

  // ✅ Debounce function for smoother search
  function debounce(func, delay) {
    let timeout;
    return function(...args) {
      clearTimeout(timeout);
      timeout = setTimeout(() => func.apply(this, args), delay);
    };
  }

  // ✅ AJAX fetch function
  async function fetchData() {
    const search = searchInput.value;
    const rows = rowsSelect.value;
    const url = `<?= basename(__FILE__) ?>?search=${encodeURIComponent(search)}&rows=${encodeURIComponent(rows)}`;
    const response = await fetch(url, { headers: { 'X-Requested-With': 'XMLHttpRequest' } });
    const data = await response.json();

    tbody.innerHTML = '';
    if (data.length > 0) {
      data.forEach((schedule, i) => {
        const tr = document.createElement('tr');
        tr.className = 'table-row';
        tr.setAttribute('data-schedule-id', schedule.id);
        
        const statusClass = schedule.is_active == 1 ? 'status-active' : 'status-inactive';
        const statusText = schedule.is_active == 1 ? 'Visible to Users' : 'Hidden from Users';
        const btnClass = schedule.is_active == 1 ? 'btn-hide' : 'btn-unhide';
        const btnText = schedule.is_active == 1 ? 'Hide' : 'Unhide';
        const btnIcon = schedule.is_active == 1 ? 'fa-eye-slash' : 'fa-eye';
        
        tr.innerHTML = `
          <td><span class="badge badge-primary">#${schedule.id}</span></td>
          <td><strong>${escapeHtml(schedule.route_name)}</strong></td>
          <td>${escapeHtml(schedule.car_plate_number)}</td>
          <td>${escapeHtml(schedule.car_name)}</td>
          <td>${escapeHtml(schedule.departure_time)}</td>
          <td>
            <span class="${statusClass}" id="status-${schedule.id}">
              ${statusText}
            </span>
          </td>
          <td>${escapeHtml(schedule.created_at)}</td>
          <td>${escapeHtml(schedule.updated_at)}</td>
          <td class="table-actions">
            <a href="update_daily_schedule.php?id=${encodeURIComponent(schedule.id)}" class="action-btn btn-edit">
              <i class="fas fa-edit"></i> Update
            </a>
            <button class="action-btn btn-delete"
              onclick="if(confirm('Delete schedule ID ${schedule.id}?')) location.href='delete_daily_schedule.php?id=${encodeURIComponent(schedule.id)}'">
              <i class="fas fa-trash"></i> Delete
            </button>
            <button class="action-btn ${btnClass}"
              id="visibility-btn-${schedule.id}"
              onclick="toggleVisibility(${schedule.id}, ${schedule.is_active == 1})">
              <i class="fas ${btnIcon}"></i> ${btnText}
            </button>
          </td>
        `;
        tbody.appendChild(tr);
        // fade each row in
        setTimeout(() => tr.classList.add('show'), i * 40);
      });
      if (stats) {
        if (rows !== 'all') {
          stats.textContent = `Showing ${data.length} schedules (limited to ${rows} results)`;
        } else {
          stats.textContent = `Showing ${data.length} schedules`;
        }
      }
    } else {
      tbody.innerHTML = `<tr><td colspan="9" style="text-align:center; color:#6c757d; padding:24px;">No schedules found.</td></tr>`;
      if (stats) {
        stats.textContent = 'Showing 0 schedules';
      }
    }
  }

  // Escape helper to avoid HTML issues
  function escapeHtml(text) {
    if (text === null || text === undefined) return '';
    return String(text)
      .replace(/&/g, '&amp;')
      .replace(/</g, '&lt;')
      .replace(/>/g, '&gt;')
      .replace(/"/g, '&quot;')
      .replace(/'/g, '&#039;');
  }

  // ✅ Event listeners
  searchInput.addEventListener('input', debounce(fetchData, 400));
  rowsSelect.addEventListener('change', fetchData);

  // ✅ Show notification function
  function showNotification(message, type = 'success') {
    const notification = document.createElement('div');
    notification.className = `notification ${type}`;
    notification.innerHTML = `<i class="fas ${type === 'success' ? 'fa-check-circle' : 'fa-exclamation-triangle'}"></i> ${message}`;
    
    document.getElementById('notificationContainer').appendChild(notification);
    
    // Show notification
    setTimeout(() => notification.classList.add('show'), 100);
    
    // Hide and remove notification after 4 seconds
    setTimeout(() => {
      notification.classList.remove('show');
      setTimeout(() => notification.remove(), 300);
    }, 4000);
  }

  // ✅ Toggle visibility function
  async function toggleVisibility(scheduleId, currentStatus) {
    const button = document.getElementById(`visibility-btn-${scheduleId}`);
    const statusSpan = document.getElementById(`status-${scheduleId}`);
    
    // Disable button during request
    button.disabled = true;
    button.innerHTML = '<i class="fas fa-spinner fa-spin"></i> Processing...';
    
    const action = currentStatus ? 'hide' : 'unhide';
    
    try {
      const formData = new FormData();
      formData.append('action', action);
      formData.append('schedule_id', scheduleId);
      
      const response = await fetch('<?= basename(__FILE__) ?>', {
        method: 'POST',
        body: formData
      });
      
      const data = await response.json();
      
      if (data.success) {
        // Update button
        button.className = `action-btn ${data.new_button_class}`;
        button.innerHTML = `<i class="fas ${data.new_status ? 'fa-eye-slash' : 'fa-eye'}"></i> ${data.new_button_text}`;
        button.setAttribute('onclick', `toggleVisibility(${scheduleId}, ${data.new_status})`);
        
        // Update status
        statusSpan.className = data.new_status ? 'status-active' : 'status-inactive';
        statusSpan.textContent = data.new_status ? 'Visible to Users' : 'Hidden from Users';
        
        // Show success notification
        showNotification(data.message, 'success');
        
      } else {
        // Show error notification
        showNotification(data.message || 'An error occurred', 'error');
        
        // Reset button
        button.innerHTML = `<i class="fas ${currentStatus ? 'fa-eye-slash' : 'fa-eye'}"></i> ${currentStatus ? 'Hide' : 'Unhide'}`;
      }
      
    } catch (error) {
      console.error('Error:', error);
      showNotification('Network error occurred', 'error');
      
      // Reset button
      button.innerHTML = `<i class="fas ${currentStatus ? 'fa-eye-slash' : 'fa-eye'}"></i> ${currentStatus ? 'Hide' : 'Unhide'}`;
    } finally {
      button.disabled = false;
    }
  }
</script>

</body>
</html>