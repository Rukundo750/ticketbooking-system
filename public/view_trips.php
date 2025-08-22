<?php
session_start();
// Check if admin is logged in
if (!isset($_SESSION['admin_id'])) {
    header('Location: admin_login.php');
    exit;
}

// Include database connection
require '../config/database.php';

// Params
$trips = [];
$rows_to_display = 4; // default
if (isset($_GET['rows'])) {
    if ($_GET['rows'] === 'all') {
        $rows_to_display = null; // No LIMIT
    } else {
        $rows_to_display = (int)$_GET['rows'];
    }
}
$search_query = isset($_GET['search']) ? $_GET['search'] : '';

// Fetch trips with joins
try {
    $query = "
        SELECT
            t.id,
            r.name AS route_name,
            c.plate_number AS car_plate_number,
            t.car_name AS car_name,
            d.name AS driver_name,
            t.departure_time AS scheduled_departure_time,
            t.actual_departure_time,
            t.actual_arrival_time,
            t.status,
            t.created_at,
            t.updated_at
        FROM trips AS t
        JOIN routes  AS r ON t.route_id  = r.id
        JOIN cars    AS c ON t.car_id    = c.id
        JOIN drivers AS d ON t.driver_id = d.id
    ";
    $params = [];

    if (!empty($search_query)) {
        $query .= "
            WHERE t.id LIKE :q_id
               OR r.name LIKE :q_route
               OR c.plate_number LIKE :q_plate
               OR t.car_name LIKE :q_car
               OR d.name LIKE :q_driver
               OR t.departure_time LIKE :q_sched
               OR t.actual_departure_time LIKE :q_act_dep
               OR t.actual_arrival_time LIKE :q_act_arr
               OR t.status LIKE :q_status
        ";
        $like = '%' . $search_query . '%';
        $params[':q_id']      = $like;
        $params[':q_route']   = $like;
        $params[':q_plate']   = $like;
        $params[':q_car']     = $like;
        $params[':q_driver']  = $like;
        $params[':q_sched']   = $like;
        $params[':q_act_dep'] = $like;
        $params[':q_act_arr'] = $like;
        $params[':q_status']  = $like;
    }

    $query .= " ORDER BY t.created_at DESC";

    if ($rows_to_display !== null) {
        $query .= " LIMIT :limit_rows";
    }

    $stmt = $pdo->prepare($query);

    foreach ($params as $k => $v) {
        $stmt->bindValue($k, $v);
    }
    if ($rows_to_display !== null) {
        $stmt->bindValue(':limit_rows', (int)$rows_to_display, PDO::PARAM_INT);
    }

    $stmt->execute();
    $trips = $stmt->fetchAll(PDO::FETCH_ASSOC);
} catch (PDOException $e) {
    die("Error fetching trips: " . $e->getMessage());
}

// Error message from delete (optional)
$error_message = '';
if (isset($_GET['error']) && $_GET['error'] == 1 && isset($_GET['message'])) {
    $error_message = htmlspecialchars($_GET['message']);
}
?>


<!DOCTYPE html>
<html lang="en">
<head>
  <meta charset="UTF-8" />
  <meta name="viewport" content="width=device-width, initial-scale=1" />
  <title>Trips Management</title>
  <link rel="stylesheet" href="../public/common.css" />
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
      font-size: 2.5rem;
      font-weight: 700;
      margin-bottom: 10px;
      position: relative; z-index: 2;
    }
    .header-section p {
      font-size: 1.1rem; opacity: 0.9; position: relative; z-index: 2;
    }

    /* Controls */
    .controls-section {
      padding: 30px 40px;
      background: white;
      border-bottom: 1px solid #e9ecef;
      display: flex;
      justify-content: space-between;
      align-items: center;
      flex-wrap: wrap;
      gap: 20px;
    }
    .search-container {
      position: relative;
      flex: 1;
      max-width: 400px;
    }
    .search-container input {
      width: 100%;
      padding: 15px 20px 15px 50px;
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
      position: absolute; left: 18px; top: 50%; transform: translateY(-50%);
      color: #6c757d; font-size: 18px;
    }

    .action-buttons { display: flex; gap: 15px; align-items: center; }
    .btn {
      padding: 12px 24px; border: none; border-radius: 50px; font-size: 14px; font-weight: 600;
      cursor: pointer; transition: all 0.3s ease; text-decoration: none; display: inline-flex; align-items: center; gap: 8px;
      white-space: nowrap;
    }
    .btn-primary { background: linear-gradient(135deg, #2196F3 0%, #21CBF3 100%); color: white; }
    .btn-primary:hover { transform: translateY(-2px); box-shadow: 0 10px 25px rgba(33,150,243,0.3); }
    .btn-secondary { background: #6c757d; color: white; }
    .btn-secondary:hover { background: #5a6268; transform: translateY(-2px); box-shadow: 0 8px 20px rgba(108,117,125,0.3); }

    .rows-selector { display: flex; align-items: center; gap: 10px; font-weight: 500; }
    .rows-selector select {
      padding: 10px 15px; border: 2px solid #e9ecef; border-radius: 8px; font-size: 14px; cursor: pointer;
      transition: border-color 0.3s ease; background: white;
    }
    .rows-selector select:focus { border-color: #2196F3; outline: none; }

    /* Table */
    .table-container { background: white; overflow-x: auto; margin: 0; }
    .modern-table { width: 100%; border-collapse: collapse; font-size: 14px; min-width: 1100px; }
    .modern-table thead { background: linear-gradient(135deg, #f8f9fa 0%, #e9ecef 100%); }
    .modern-table th {
      padding: 20px 15px; text-align: left; font-weight: 600; color: #495057;
      border-bottom: 2px solid #dee2e6; position: sticky; top: 0; background: inherit; z-index: 1;
    }
    .modern-table td {
      padding: 18px 15px; border-bottom: 1px solid #f1f3f4; vertical-align: middle; transition: background-color 0.2s ease;
    }
    .modern-table tbody tr { transition: all 0.3s ease; opacity: 0; transform: translateY(10px); }
    .modern-table tbody tr.show { opacity: 1; transform: translateY(0); }
    .modern-table tbody tr:hover { background-color: #f8f9ff; transform: scale(1.01); box-shadow: 0 4px 12px rgba(0,0,0,0.05); }

    .table-actions { display: flex; gap: 8px; align-items: center; }
    .action-btn {
      padding: 8px 16px; border: none; border-radius: 6px; font-size: 12px; font-weight: 500;
      cursor: pointer; transition: all 0.2s ease; text-decoration: none; display: inline-flex; align-items: center; gap: 4px;
    }
    .btn-edit { background: #28a745; color: white; }
    .btn-edit:hover { background: #218838; transform: translateY(-1px); }
    .btn-delete { background: #dc3545; color: white; }
    .btn-delete:hover { background: #c82333; transform: translateY(-1px); }

    .badge { padding: 6px 12px; border-radius: 20px; font-size: 12px; font-weight: 500; text-align: center; }
    .badge-primary { background: #e3f2fd; color: #1976d2; }

    /* Status pills */
    .status-pill {
      display: inline-flex; align-items: center; gap: 6px;
      padding: 6px 12px; border-radius: 999px; font-size: 12px; font-weight: 600;
    }
    .status-scheduled { background: #fff7ed; color: #c2410c; }  /* amber */
    .status-in-progress { background: #ecfeff; color: #0369a1; } /* sky */
    .status-completed { background: #ecfdf5; color: #065f46; }   /* emerald */
    .status-cancelled { background: #fef2f2; color: #991b1b; }   /* red */

    /* Footer stats */
    .stats-section {
      padding: 20px 40px; background: #f8f9fa; border-top: 1px solid #e9ecef;
      text-align: center; color: #6c757d; font-size: 14px;
    }

    /* Empty state */
    .empty-state { padding: 60px 40px; text-align: center; color: #6c757d; }
    .empty-state i { font-size: 64px; margin-bottom: 20px; color: #dee2e6; }
    .empty-state h3 { font-size: 24px; margin-bottom: 10px; color: #495057; }

    /* Error message */
    .error-message {
      background: #f8d7da; color: #721c24; padding: 15px 40px; border-left: 4px solid #dc3545;
    }

    @media (max-width: 768px) {
      body { padding: 10px; }
      .header-section { padding: 30px 20px; }
      .header-section h1 { font-size: 2rem; }
      .controls-section { padding: 20px; flex-direction: column; align-items: stretch; }
      .search-container { max-width: none; }
      .action-buttons { justify-content: center; flex-wrap: wrap; }
      .modern-table { font-size: 12px; }
      .modern-table th, .modern-table td { padding: 12px 8px; }
    }
  </style>
</head>
<body>
  <div class="main-container">
     
    <div class="header-section">
      <h1><i class="fas fa-bus"></i> Trips Management</h1>
      <p>Manage and view all trips</p>
    </div>

    
    <?php if (!empty($error_message)): ?>
      <div class="error-message">
        <i class="fas fa-exclamation-triangle"></i>
        <?php echo $error_message; ?>
      </div>
    <?php endif; ?>

     
    <div class="controls-section">
       
      <div class="search-container">
        <i class="fas fa-search"></i>
        <form method="get" style="display: contents;">
          <input
            type="text"
            name="search"
            placeholder="Search trips..."
            value="<?php echo htmlspecialchars($search_query); ?>"
            onchange="this.form.submit()"
            id="searchInput"
          >
          <input type="hidden" name="rows" value="<?php echo isset($_GET['rows']) ? htmlspecialchars($_GET['rows']) : '4'; ?>">
        </form>
      </div>

      <div class="action-buttons">
         Rows selector 
        <div class="rows-selector">
          <label for="rows">Show:</label>
          <form method="get" style="display: contents;">
            <select name="rows" id="rows" onchange="this.form.submit()">
              <?php
                $current_rows = isset($_GET['rows']) ? $_GET['rows'] : 4;
                foreach ([4,8,12,16,20,'all'] as $opt):
              ?>
                <option value="<?php echo $opt; ?>" <?php echo ($current_rows == $opt) ? 'selected' : ''; ?>>
                  <?php echo ($opt === 'all') ? 'All' : $opt; ?>
                </option>
              <?php endforeach; ?>
            </select>
            <input type="hidden" name="search" value="<?php echo htmlspecialchars($search_query); ?>">
          </form>
        </div>

         Actions 
        <a href="insert_trip.php" class="btn btn-primary">
          <i class="fas fa-plus"></i> Insert Trip
        </a>
        <a href="admin_dashboard.php" class="btn btn-secondary">
          <i class="fas fa-arrow-left"></i> Back
        </a>
      </div>
    </div>

   
    <div class="table-container">
      <?php if (empty($trips)): ?>
        <div class="empty-state">
          <i class="fas fa-bus-simple"></i>
          <h3>No Trips Found</h3>
          <p>No trips match your search criteria.</p>
        </div>
      <?php else: ?>
        <table class="modern-table" id="tripsTable">
          <thead>
            <tr>
              <th><i class="fas fa-hashtag"></i> ID</th>
              <th><i class="fas fa-route"></i> Route</th>
              <th><i class="fas fa-id-card"></i> Car Plate No.</th>
              <th><i class="fas fa-car"></i> Car Name</th>
              <th><i class="fas fa-user"></i> Driver</th>
              <th><i class="fas fa-clock"></i> Scheduled Departure</th>
              <th><i class="fas fa-person-walking-arrow-right"></i> Actual Departure</th>
              <th><i class="fas fa-person-walking-arrow-loop-left"></i> Actual Arrival</th>
              <th><i class="fas fa-circle-dot"></i> Status</th>
              <th><i class="fas fa-calendar-plus"></i> Created</th>
              <th><i class="fas fa-calendar-check"></i> Updated</th>
              <th><i class="fas fa-cogs"></i> Actions</th>
            </tr>
          </thead>
          <tbody>
            <?php foreach ($trips as $trip): ?>
              <tr class="table-row">
                <td><span class="badge badge-primary">#<?php echo htmlspecialchars($trip['id']); ?></span></td>
                <td><strong><?php echo htmlspecialchars($trip['route_name']); ?></strong></td>
                <td><?php echo htmlspecialchars($trip['car_plate_number']); ?></td>
                <td><?php echo htmlspecialchars($trip['car_name']); ?></td>
                <td><?php echo htmlspecialchars($trip['driver_name']); ?></td>
                <td>
                  <?php
                    echo $trip['scheduled_departure_time']
                      ? date('M j, Y g:i A', strtotime($trip['scheduled_departure_time']))
                      : '—';
                  ?>
                </td>
                <td>
                  <?php
                    echo $trip['actual_departure_time']
                      ? date('M j, Y g:i A', strtotime($trip['actual_departure_time']))
                      : '—';
                  ?>
                </td>
                <td>
                  <?php
                    echo $trip['actual_arrival_time']
                      ? date('M j, Y g:i A', strtotime($trip['actual_arrival_time']))
                      : '—';
                  ?>
                </td>
                <td>
                  <?php
                    $status = strtolower(trim((string)$trip['status']));
                    $class = 'status-scheduled';
                    if ($status === 'in progress' || $status === 'in_progress' || $status === 'ongoing') $class = 'status-in-progress';
                    if ($status === 'completed' || $status === 'done') $class = 'status-completed';
                    if ($status === 'cancelled' || $status === 'canceled') $class = 'status-cancelled';
                  ?>
                  <span class="status-pill <?php echo $class; ?>">
                    <i class="fas fa-circle" style="font-size: 8px;"></i>
                    <?php echo htmlspecialchars($trip['status']); ?>
                  </span>
                </td>
                <td><?php echo $trip['created_at'] ? date('M j, Y', strtotime($trip['created_at'])) : '—'; ?></td>
                <td><?php echo $trip['updated_at'] ? date('M j, Y', strtotime($trip['updated_at'])) : '—'; ?></td>
                <td class="table-actions">
                  <a href="update_trip.php?id=<?php echo urlencode($trip['id']); ?>" class="action-btn btn-edit">
                    <i class="fas fa-edit"></i> Edit
                  </a>
                  <button
                    class="action-btn btn-delete"
                    onclick="confirmDelete(<?php echo (int)$trip['id']; ?>, '<?php echo htmlspecialchars(addslashes($trip['route_name'])); ?>')"
                  >
                    <i class="fas fa-trash"></i> Delete
                  </button>
                </td>
              </tr>
            <?php endforeach; ?>
          </tbody>
        </table>
      <?php endif; ?>
    </div>

    
    <?php if (!empty($trips)): ?>
      <div class="stats-section" id="statsSection">
        Showing <?php echo count($trips); ?> trips
        <?php if ($rows_to_display !== null): ?>
          (limited to <?php echo (int)$rows_to_display; ?> results)
        <?php endif; ?>
      </div>
    <?php endif; ?>
  </div>

  <script>
    function confirmDelete(tripId, routeName) {
      if (confirm('Delete trip on route "' + routeName + '" (ID: ' + tripId + ')?\n\nThis action cannot be undone.')) {
        window.location.href = 'delete_trip.php?id=' + encodeURIComponent(tripId);
      }
    }

    // Row fade-in animation
    document.addEventListener('DOMContentLoaded', function () {
      const rows = document.querySelectorAll('.table-row');
      rows.forEach((row, i) => {
        setTimeout(() => row.classList.add('show'), i * 50);
      });
    });

    // Client-side real-time filter (instant feedback; server still filters on submit)
    document.addEventListener('DOMContentLoaded', function () {
      const input = document.getElementById('searchInput');
      const table = document.getElementById('tripsTable');
      if (!input || !table) return;

      const rows = Array.from(table.querySelectorAll('tbody tr'));
      const stats = document.getElementById('statsSection');

      input.addEventListener('input', function () {
        const q = this.value.trim().toLowerCase();
        let visible = 0;
        rows.forEach((tr) => {
          const text = tr.textContent.toLowerCase();
          const show = text.includes(q);
          tr.style.display = show ? '' : 'none';
          if (show) visible++;
        });
        if (stats) {
          if (q) {
            stats.textContent = 'Showing ' + visible + ' trips (filtered)';
          } else {
            stats.textContent = 'Showing ' + rows.length + ' trips' + '<?php echo ($rows_to_display !== "all") ? " (limited)" : ""; ?>';
          }
        }
      });
    });
  </script>

 
</body>
</html>