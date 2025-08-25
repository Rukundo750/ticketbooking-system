<?php
session_start();
// ✅ Check if admin is logged in
if (!isset($_SESSION['admin_id'])) {
    header('Location: admin_login.php');
    exit;
}

// ✅ Include database connection
require '../config/database.php';

// ✅ Default rows count
$rows_to_display = 4;
// ✅ If user selects "All", fetch all tickets
if (isset($_GET['rows'])) {
    $rows_to_display = $_GET['rows'] === 'all' ? 'all' : (int)$_GET['rows'];
}

// ✅ Fetch tickets with detailed information
try {
    // Modify the base query to join with trips and routes tables
    $base_query = "
        SELECT 
            t.id, t.user_id, t.fullname, t.phone, t.plate_number, t.departure_time,
            t.trip_id, r.name AS route_name, t.seat_number, 
            bs.name AS boarding_stop_name, ds.name AS dropoff_stop_name,
            t.ticket_price, t.status,
            t.boarding_arrival_time, t.boarding_departure_time,
            t.dropped_off, t.drop_time,
            t.created_at, t.updated_at
        FROM tickets t
        LEFT JOIN stops bs ON t.boarding_stop_id = bs.id
        LEFT JOIN stops ds ON t.dropoff_stop_id = ds.id
        LEFT JOIN trips tr ON t.trip_id = tr.id
        LEFT JOIN routes r ON tr.route_id = r.id
        ORDER BY t.created_at DESC
    ";

    if ($rows_to_display === 'all') {
        $stmt = $pdo->prepare($base_query);
        $stmt->execute();
    } else {
        $query = $base_query . " LIMIT :rows_to_display";
        $stmt = $pdo->prepare($query);
        $stmt->bindParam(':rows_to_display', $rows_to_display, PDO::PARAM_INT);
        $stmt->execute();
    }
    
    $tickets = $stmt->fetchAll(PDO::FETCH_ASSOC);
} catch (PDOException $e) {
    $tickets = [];
    $message = "Error: " . $e->getMessage();
}
?>
<!DOCTYPE html>
<html lang="en">
<head>
<meta charset="UTF-8">
<meta name="viewport" content="width=device-width, initial-scale=1.0">
<title>Active Tickets</title>
<link rel="stylesheet" type="text/css" href="../public/common.css">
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
    max-width: 1600px;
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
    max-width: 420px;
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
  .modern-table { width: 100%; border-collapse: collapse; font-size: 14px; min-width: 1400px; }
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

  .table-actions { display: flex; gap: 8px; align-items: center; }
  .action-btn {
    padding: 8px 14px; border: none; border-radius: 6px; font-size: 12px; font-weight: 600;
    cursor: pointer; transition: all 0.2s ease; text-decoration: none; display: inline-flex; align-items: center; gap: 6px;
    color: white;
  }
  .btn-edit { background: #17a2b8; }
  .btn-edit:hover { background: #138496; transform: translateY(-1px); }
  .btn-delete { background: #dc3545; }
  .btn-delete:hover { background: #c82333; transform: translateY(-1px); }

  .badge { padding: 6px 12px; border-radius: 20px; font-size: 12px; font-weight: 600; text-align: center; }
  .badge-primary { background: #e3f2fd; color: #1976d2; }

  /* Footer stats */
  .stats-section {
    padding: 18px 34px; background: #f8f9fa; border-top: 1px solid #e9ecef;
    text-align: center; color: #6c757d; font-size: 14px;
  }

  /* Empty state */
  .empty-state { padding: 60px 40px; text-align: center; color: #6c757d; }
  .empty-state i { font-size: 64px; margin-bottom: 20px; color: #dee2e6; }
  .empty-state h3 { font-size: 22px; margin-bottom: 8px; color: #495057; }

  @media (max-width: 768px) {
    body { padding: 10px; }
    .header-section { padding: 30px 20px; }
    .header-section h1 { font-size: 1.9rem; }
    .controls-section { padding: 18px; flex-direction: column; align-items: stretch; gap: 14px; }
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
    <h1><i class="fas fa-ticket-alt"></i> Active Tickets</h1>
    <p>Manage and view all active tickets</p>
  </div>

  <div class="controls-section">
    <div class="search-container">
      <i class="fas fa-search"></i>
      <input
        type="text"
        id="searchInput"
        placeholder="Search tickets..."
        aria-label="Search tickets"
      />
    </div>

    <div class="action-buttons">
        <div class="rows-selector">
        <label for="rows">Show:</label>
        <form method="get" id="rowsForm" style="display: contents;">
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
        </form>
      </div>

        <a href="view_tickets2.php" class="btn btn-primary">
        <i class="fas fa-box-archive"></i> View Archived
      </a>
      <a href="admin_dashboard.php" class="btn btn-secondary">
        <i class="fas fa-arrow-left"></i> Back
      </a>
    </div>
  </div>

  <div class="table-container">
    <?php if (empty($tickets)): ?>
      <div class="empty-state">
        <i class="fas fa-ticket-simple"></i>
        <h3>No Active Tickets</h3>
        <p>No tickets found.</p>
      </div>
    <?php else: ?>
      <table class="modern-table" id="requestsTable">
        <thead>
          <tr>
            <th><i class="fas fa-hashtag"></i> ID</th>
            <th><i class="fas fa-user"></i> User ID</th>
            <th><i class="fas fa-id-badge"></i> Full Name</th>
            <th><i class="fas fa-phone"></i> Phone</th>
            <th><i class="fas fa-id-card"></i> Plate Number</th>
            <th><i class="fas fa-clock"></i> Departure Time</th>
            <th><i class="fas fa-route"></i> Trip</th>
            <th><i class="fas fa-chair"></i> Seat</th>
            <th><i class="fas fa-location-arrow"></i> Boarding Stop</th>
            <th><i class="fas fa-location-dot"></i> Dropoff Stop</th>
            <th><i class="fas fa-money-bill-wave"></i> Price</th>
            <th><i class="fas fa-circle-dot"></i> Status</th>
            
            <th><i class="fas fa-clock"></i> Boarding Arrival</th>
            <th><i class="fas fa-clock"></i> Boarding Departure</th>
            <th><i class="fas fa-calendar-plus"></i> Created</th>
            <th><i class="fas fa-calendar-check"></i> Updated</th>
            <th><i class="fas fa-cogs"></i> Actions</th>
          </tr>
        </thead>
        <tbody id="ticketsBody">
          <?php foreach ($tickets as $ticket): ?>
            <tr class="table-row">
              <td><span class="badge badge-primary">#<?php echo htmlspecialchars($ticket['id']); ?></span></td>
              <td><?php echo htmlspecialchars($ticket['user_id']); ?></td>
              <td><?php echo htmlspecialchars($ticket['fullname']); ?></td>
              <td><?php echo htmlspecialchars($ticket['phone']); ?></td>
              <td><?php echo htmlspecialchars($ticket['plate_number']); ?></td>
              <td><?php echo htmlspecialchars($ticket['departure_time']); ?></td>
              <td><?php echo htmlspecialchars($ticket['route_name']); ?></td> <td><?php echo htmlspecialchars($ticket['seat_number']); ?></td>
              <td><?php echo htmlspecialchars($ticket['boarding_stop_name']); ?></td>
              <td><?php echo htmlspecialchars($ticket['dropoff_stop_name']); ?></td>
              <td><?php echo htmlspecialchars($ticket['ticket_price']); ?></td>
              <td><?php echo htmlspecialchars($ticket['status']); ?></td>
              
              <td><?php echo empty($ticket['boarding_arrival_time']) ? 'N/A' : htmlspecialchars($ticket['boarding_arrival_time']); ?></td>
              <td><?php echo empty($ticket['boarding_departure_time']) ? 'N/A' : htmlspecialchars($ticket['boarding_departure_time']); ?></td>
              <td><?php echo htmlspecialchars($ticket['created_at']); ?></td>
              <td><?php echo htmlspecialchars($ticket['updated_at']); ?></td>
              <td class="table-actions">
                <a href="update_ticket.php?id=<?php echo urlencode($ticket['id']); ?>" class="action-btn btn-edit">
                  <i class="fas fa-pen-to-square"></i> Update
                </a>
                <form action="move_ticket_to_tickets2.php" method="get" onsubmit="return confirm('Are you sure you want to move this ticket to the archive?');" style="display:inline;">
                  <input type="hidden" name="id" value="<?php echo htmlspecialchars($ticket['id']); ?>">
                  <button type="submit" name="move" class="action-btn btn-delete">
                    <i class="fas fa-trash"></i> Delete
                  </button>
                </form>
              </td>
            </tr>
          <?php endforeach; ?>
        </tbody>
      </table>
    <?php endif; ?>
  </div>

  <?php if (!empty($tickets)): ?>
    <div class="stats-section" id="statsSection">
      Showing <?php echo count($tickets); ?> tickets
      <?php if ($rows_to_display !== 'all'): ?>
        (limited to <?php echo (int)$rows_to_display; ?> results)
      <?php endif; ?>
    </div>
  <?php endif; ?>
</div>

<script>
  // Row fade-in animation
  document.addEventListener('DOMContentLoaded', function () {
    const rows = document.querySelectorAll('.table-row');
    rows.forEach((row, i) => {
      setTimeout(() => row.classList.add('show'), i * 50);
    });
  });

  // Instant client-side filter
  (function () {
    const input = document.getElementById('searchInput');
    const table = document.getElementById('requestsTable');
    const stats = document.getElementById('statsSection');
    if (!input || !table) return;

    const rows = Array.from(table.querySelectorAll('tbody tr'));
    const total = rows.length;

    function filter() {
      const q = input.value.trim().toLowerCase();
      let visible = 0;
      rows.forEach((tr) => {
        const text = tr.textContent.toLowerCase();
        const show = text.includes(q);
        tr.style.display = show ? '' : 'none';
        if (show) visible++;
      });
      if (stats) {
        stats.textContent = q
          ? 'Showing ' + visible + ' tickets (filtered)'
          : 'Showing ' + total + ' tickets' + '<?php echo ($rows_to_display !== "all") ? " (limited)" : ""; ?>';
      }
    }

    input.addEventListener('input', filter);
  })();

  // Reset dropdown to "4" if page is refreshed without ?rows= param
  document.addEventListener("DOMContentLoaded", function() {
    if (!window.location.search.includes("rows=")) {
      const rowsSel = document.getElementById("rows");
      if (rowsSel) rowsSel.value = "4";
    }
  });
</script>
</body>
</html>