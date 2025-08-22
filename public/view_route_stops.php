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
$route_stops = [];
$rows_to_display = 4; // default
if (isset($_GET['rows'])) {
    if ($_GET['rows'] === 'all') {
        $rows_to_display = null; // No LIMIT
    } else {
        $rows_to_display = (int)$_GET['rows'];
    }
}
$search_query = isset($_GET['search']) ? $_GET['search'] : '';

// Fetch route stops with joins
try {
    $query = "
        SELECT
            rs.id,
            r.name AS route_name,
            s.name AS stop_name,
            rs.stop_order,
            rs.created_at,
            rs.updated_at
        FROM route_stops AS rs
        JOIN routes AS r ON rs.route_id = r.id
        JOIN stops  AS s ON rs.stop_id  = s.id
    ";
    $params = [];

    if (!empty($search_query)) {
        $query .= "
            WHERE rs.id LIKE :q_id
               OR r.name LIKE :q_route
               OR s.name LIKE :q_stop
               OR rs.stop_order LIKE :q_order
        ";
        $like = '%' . $search_query . '%';
        $params[':q_id']    = $like;
        $params[':q_route'] = $like;
        $params[':q_stop']  = $like;
        $params[':q_order'] = $like;
    }

    // Sort by route then stop order for nicer grouping
    $query .= " ORDER BY r.name ASC, rs.stop_order ASC";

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
    $route_stops = $stmt->fetchAll(PDO::FETCH_ASSOC);
} catch (PDOException $e) {
    die("Error fetching route stops: " . $e->getMessage());
}

// Error message for deletes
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
  <title>Route Stops Management</title>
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
    .modern-table { width: 100%; border-collapse: collapse; font-size: 14px; min-width: 900px; }
    .modern-table thead { background: linear-gradient(135deg, #f8f9fa 0%, #e9ecef 100%); }
    .modern-table th {
      padding: 20px 15px; text-align: left; font-weight: 600; color: #495057;
      border-bottom: 2px solid #dee2e6; position: sticky; top: 0; background: inherit; z-index: 1;
    }
    .modern-table td {
      padding: 18px 15px; border-bottom: 1px solid #f1f3f4; vertical-align: middle; transition: background-color 0.2s ease;
      text-align: left;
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
      <h1><i class="fas fa-timeline"></i> Route Stops Management</h1>
      <p>Manage and view all route stops</p>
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
            placeholder="Search route stops..."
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
        <a href="insert_route_stop.php" class="btn btn-primary">
          <i class="fas fa-plus"></i> Insert Route Stop
        </a>
        <a href="admin_dashboard.php" class="btn btn-secondary">
          <i class="fas fa-arrow-left"></i> Back
        </a>
      </div>
    </div>

     
    <div class="table-container">
      <?php if (empty($route_stops)): ?>
        <div class="empty-state">
          <i class="fas fa-timeline"></i>
          <h3>No Route Stops Found</h3>
          <p>No route stops match your search criteria.</p>
        </div>
      <?php else: ?>
        <table class="modern-table" id="routeStopsTable">
          <thead>
            <tr>
              <th><i class="fas fa-hashtag"></i> ID</th>
              <th><i class="fas fa-route"></i> Route</th>
              <th><i class="fas fa-location-dot"></i> Stop</th>
              <th><i class="fas fa-list-ol"></i> Stop Order</th>
              <th><i class="fas fa-calendar-plus"></i> Created</th>
              <th><i class="fas fa-calendar-check"></i> Updated</th>
              <th><i class="fas fa-cogs"></i> Actions</th>
            </tr>
          </thead>
          <tbody>
            <?php foreach ($route_stops as $rs): ?>
              <tr class="table-row">
                <td><span class="badge badge-primary">#<?php echo htmlspecialchars($rs['id']); ?></span></td>
                <td><strong><?php echo htmlspecialchars($rs['route_name']); ?></strong></td>
                <td><?php echo htmlspecialchars($rs['stop_name']); ?></td>
                <td><?php echo htmlspecialchars($rs['stop_order']); ?></td>
                <td><?php echo $rs['created_at'] ? date('M j, Y', strtotime($rs['created_at'])) : '—'; ?></td>
                <td><?php echo $rs['updated_at'] ? date('M j, Y', strtotime($rs['updated_at'])) : '—'; ?></td>
                <td class="table-actions">
                  <a href="update_route_stop.php?id=<?php echo urlencode($rs['id']); ?>" class="action-btn btn-edit">
                    <i class="fas fa-edit"></i> Edit
                  </a>
                  <button
                    class="action-btn btn-delete"
                    onclick="confirmDelete(<?php echo (int)$rs['id']; ?>, '<?php echo htmlspecialchars(addslashes($rs['route_name'])); ?>', '<?php echo htmlspecialchars(addslashes($rs['stop_name'])); ?>')"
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

    
    <?php if (!empty($route_stops)): ?>
      <div class="stats-section" id="statsSection">
        Showing <?php echo count($route_stops); ?> route stops
        <?php if ($rows_to_display !== null): ?>
          (limited to <?php echo (int)$rows_to_display; ?> results)
        <?php endif; ?>
      </div>
    <?php endif; ?>
  </div>

  <script>
    function confirmDelete(id, routeName, stopName) {
      if (confirm('Delete route stop for "' + routeName + '" at "' + stopName + '" (ID: ' + id + ')?\n\nThis action cannot be undone.')) {
        window.location.href = 'delete_route_stop.php?id=' + encodeURIComponent(id);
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
      const table = document.getElementById('routeStopsTable');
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
            stats.textContent = 'Showing ' + visible + ' route stops (filtered)';
          } else {
            stats.textContent = 'Showing ' + rows.length + ' route stops' + '<?php echo ($rows_to_display !== "all") ? " (limited)" : ""; ?>';
          }
        }
      });
    });
  </script>

  
</body>
</html>