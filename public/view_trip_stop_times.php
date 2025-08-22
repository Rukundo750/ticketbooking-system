<?php
// view_trip_stop_times.php
session_start();
require '../config/database.php';

// ✅ Authentication check
if (!isset($_SESSION['admin_id'])) {
    header('Location: admin_login.php');
    exit;
}

// ✅ Handle AJAX request for search and rows limit
if (isset($_GET['ajax']) && $_GET['ajax'] == '1') {
    $search = isset($_GET['search']) ? trim($_GET['search']) : '';
    $rows = isset($_GET['rows']) ? intval($_GET['rows']) : 4;
    if ($rows <= 0) {
        $rows = 4; // default rows
    }

    try {
        $query = "
            SELECT 
                tst.id,
                tst.arrival_time,
                tst.departure_time,
                s.name AS stop_name,
                t.id AS trip_id,
                t.route_id,
                r.name AS route_name
            FROM trip_stop_times tst
            LEFT JOIN stops s ON tst.stop_id = s.id
            LEFT JOIN trips t ON tst.trip_id = t.id
            LEFT JOIN routes r ON t.route_id = r.id
        ";

        $params = [];
        if ($search !== '') {
            $query .= "
                WHERE tst.id LIKE ? OR
                      s.name LIKE ? OR
                      t.id LIKE ? OR
                      r.name LIKE ? OR
                      tst.arrival_time LIKE ? OR
                      tst.departure_time LIKE ?
            ";
            $searchParam = "%$search%";
            $params = [$searchParam, $searchParam, $searchParam, $searchParam, $searchParam, $searchParam];
        }

        $query .= " ORDER BY tst.id DESC";

        // Handle 'all' rows
        if ($rows !== 1000) { // Using 1000 as 'all' flag
            $query .= " LIMIT ?";
            $params[] = $rows;
        }

        $stmt = $pdo->prepare($query);

        // Bind values
        for ($i = 0; $i < count($params); $i++) {
            $type = is_int($params[$i]) ? PDO::PARAM_INT : PDO::PARAM_STR;
            $stmt->bindParam($i + 1, $params[$i], $type);
        }

        $stmt->execute();
        $results = $stmt->fetchAll(PDO::FETCH_ASSOC);

        header('Content-Type: application/json');
        echo json_encode($results);
        exit;
    } catch (PDOException $e) {
        http_response_code(500);
        echo json_encode(['error' => 'Database error: ' . $e->getMessage()]);
        exit;
    }
}

// Fetch total count for stats
$total_count = $pdo->query("SELECT COUNT(*) FROM trip_stop_times")->fetchColumn();
$rows_to_display = isset($_GET['rows']) ? $_GET['rows'] : 4;
$search_query = isset($_GET['search']) ? htmlspecialchars($_GET['search']) : '';



?>
<!DOCTYPE html>
<html lang="en">
<head>
    <meta charset="UTF-8" />
    <meta name="viewport" content="width=device-width, initial-scale=1.0" />
    <title>View Trip Stop Times</title>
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
        .modern-table { width: 100%; border-collapse: collapse; font-size: 14px; min-width: 1000px; }
        .modern-table thead { background: linear-gradient(135deg, #f8f9fa 0%, #e9ecef 100%); }
        .modern-table th {
            padding: 18px 14px; text-align: left; font-weight: 600; color: #495057;
            border-bottom: 2px solid #dee2e6; position: sticky; top: 0; background: inherit; z-index: 1;
        }
        .modern-table td {
            padding: 16px 14px; border-bottom: 1px solid #f1f3f4; vertical-align: middle; transition: background-color 0.2s ease;
            text-align: left;
        }
        .modern-table tbody tr { transition: all 0.3s ease; }
        .modern-table tbody tr:hover { background-color: #f8f9ff; transform: scale(1.005); box-shadow: 0 4px 12px rgba(0,0,0,0.05); }

        .table-actions { display: flex; gap: 8px; align-items: center; }
        .action-btn {
            padding: 8px 14px; border: none; border-radius: 6px; font-size: 12px; font-weight: 600;
            cursor: pointer; transition: all 0.2s ease; text-decoration: none; display: inline-flex; align-items: center; gap: 6px;
            color: white;
        }
        .btn-edit { background: #28a745; }
        .btn-edit:hover { background: #218838; transform: translateY(-1px); }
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
        
        .message-container {
            padding: 1rem;
            margin: 1.5rem auto;
            border-radius: 8px;
            display: flex;
            align-items: center;
            gap: 12px;
            font-size: 1rem;
            font-weight: 500;
            max-width: 1400px;
        }
        .message-container.success {
            background-color: #d4edda;
            color: #155724;
            border: 1px solid #c3e6cb;
        }
        .message-container.error {
            background-color: #f8d7da;
            color: #721c24;
            border: 1px solid #f5c6cb;
        }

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

<?php
// Display session message if it exists
if (isset($_SESSION['message'])): ?>
    <div class="message-container <?php echo strpos($_SESSION['message'], 'successfully') !== false ? 'success' : 'error'; ?>">
        <i class="fas fa-info-circle"></i>
        <?php echo htmlspecialchars($_SESSION['message']); ?>
    </div>
    <?php unset($_SESSION['message']); // Clear the message after displaying it ?>
<?php endif; ?>

<div class="main-container">
    <div class="header-section">
        <h1><i class="fas fa-clock"></i> View Trip Stop Times</h1>
        <p>Manage all arrival and departure times for stops on trips.</p>
    </div>

    <div class="controls-section">
        <div class="search-container">
            <i class="fas fa-search"></i>
            <input
                type="text"
                id="searchInput"
                placeholder="Search trip stop times..."
                value="<?php echo $search_query; ?>"
                autocomplete="off"
            />
        </div>

        <div class="action-buttons">
            <div class="rows-selector">
                <label for="rowsPerPage">Show:</label>
                <select name="rows" id="rowsPerPage">
                    <?php
                    $options = [4, 8, 12, 16, 20];
                    foreach ($options as $opt): ?>
                        <option value="<?php echo $opt; ?>" <?php echo ($rows_to_display == $opt) ? 'selected' : ''; ?>>
                            <?php echo $opt; ?>
                        </option>
                    <?php endforeach; ?>
                    <option value="1000" <?php echo ($rows_to_display == '1000') ? 'selected' : ''; ?>>All</option>
                </select>
            </div>
            
            <a href="insert_trip_stop_time.php" class="btn btn-primary">
                <i class="fas fa-plus"></i> Insert Time
            </a>
            <a href="admin_dashboard.php" class="btn btn-secondary">
                <i class="fas fa-arrow-left"></i> Back
            </a>
        </div>
    </div>

    <div class="table-container">
        <table class="modern-table" id="timesTable">
            <thead>
                <tr>
                    <th><i class="fas fa-hashtag"></i> ID</th>
                    <th><i class="fas fa-route"></i> Trip ID / Route</th>
                    <th><i class="fas fa-location-dot"></i> Stop Name</th>
                    <th><i class="fas fa-clock"></i> Arrival Time</th>
                    <th><i class="fas fa-clock"></i> Departure Time</th>
                    <th><i class="fas fa-cogs"></i> Actions</th>
                </tr>
            </thead>
            <tbody id="tableBody">
                </tbody>
        </table>
    </div>

    <div class="stats-section" id="statsSection">
        Showing <span id="displayedCount">0</span> of <span id="totalCount"><?php echo $total_count; ?></span> total trip stop times.
    </div>

</div>

<script>
    const searchInput = document.getElementById('searchInput');
    const rowsPerPageSelect = document.getElementById('rowsPerPage');
    const tableBody = document.getElementById('tableBody');
    const displayedCountSpan = document.getElementById('displayedCount');
    const totalCountSpan = document.getElementById('totalCount');
    let totalCount = parseInt(totalCountSpan.textContent);

    function formatTime(time) {
        if (!time) return '';
        const [datePart, timePart] = time.split(' ');
        if (timePart) {
            return timePart.substring(0, 5); // Format to HH:mm
        }
        return time;
    }

    function buildTableRows(data) {
        if (!data.length) {
            tableBody.innerHTML = `<tr><td colspan="6" class="empty-state"><i class="fas fa-exclamation-circle"></i><h3>No Trip Stop Times Found</h3><p>No results match your search criteria.</p></td></tr>`;
            displayedCountSpan.textContent = 0;
            return;
        }
        
        let rowsHtml = '';
        data.forEach(row => {
            rowsHtml += `
                <tr>
                    <td><span class="badge badge-primary">#${row.id}</span></td>
                    <td><a href="view_trip_details.php?id=${row.trip_id}" title="View Trip Details"><strong>#${row.trip_id}</strong> - ${row.route_name || 'N/A'}</a></td>
                    <td>${row.stop_name || 'N/A'}</td>
                    <td>${formatTime(row.arrival_time)}</td>
                    <td>${formatTime(row.departure_time)}</td>
                    <td class="table-actions">
                        <a href="update_trip_stop_time.php?id=${row.id}" class="action-btn btn-edit"><i class="fas fa-edit"></i> Update</a>
                        <button class="action-btn btn-delete" onclick="confirmDelete(${row.id})"><i class="fas fa-trash"></i> Delete</button>
                    </td>
                </tr>
            `;
        });
        tableBody.innerHTML = rowsHtml;
        displayedCountSpan.textContent = data.length;
    }

    function fetchData(query = '', rows = rowsPerPageSelect.value) {
        const newUrl = new URL(window.location.href);
        newUrl.searchParams.set('rows', rows);
        newUrl.searchParams.set('search', query);
        window.history.replaceState({}, '', newUrl);

        tableBody.innerHTML = `<tr><td colspan="6" style="text-align:center; font-style: italic;">Loading data...</td></tr>`;
        
        fetch(`?ajax=1&search=${encodeURIComponent(query)}&rows=${encodeURIComponent(rows)}`)
            .then(response => {
                if (!response.ok) {
                    throw new Error('Network response was not ok');
                }
                return response.json();
            })
            .then(data => buildTableRows(data))
            .catch(error => {
                console.error("Fetch error:", error);
                tableBody.innerHTML = `<tr><td colspan="6" class="empty-state"><i class="fas fa-exclamation-triangle"></i><h3>Error</h3><p>Failed to load data. Please try again.</p></td></tr>`;
                displayedCountSpan.textContent = 0;
            });
    }

    function debounce(func, wait) {
        let timeout;
        return function(...args) {
            clearTimeout(timeout);
            timeout = setTimeout(() => func.apply(this, args), wait);
        };
    }

    const debouncedFetch = debounce(() => fetchData(searchInput.value.trim()), 300);

    searchInput.addEventListener('input', debouncedFetch);
    rowsPerPageSelect.addEventListener('change', () => fetchData(searchInput.value.trim()));

    function confirmDelete(id) {
        if (confirm('Are you sure you want to delete this trip stop time?')) {
            window.location.href = `delete_trip_stop_time.php?id=${id}`;
        }
    }

    document.addEventListener('DOMContentLoaded', () => {
        // Set initial rowsPerPage from URL or default
        const urlParams = new URLSearchParams(window.location.search);
        const rows = urlParams.get('rows') || '4';
        const search = urlParams.get('search') || '';
        rowsPerPageSelect.value = rows;
        searchInput.value = search;
        fetchData(search, rows);
    });
</script>

</body>
</html>