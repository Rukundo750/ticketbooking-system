<?php
session_start();

// Check if admin is logged in
if (!isset($_SESSION['admin_id'])) {
    header('Location: admin_login.php');
    exit;
}

// Database connection
require '../config/database.php';

$drivers = [];
$rows_to_display = 8;
$search_query = isset($_GET['search']) ? $_GET['search'] : '';

if (isset($_GET['rows'])) {
    if ($_GET['rows'] === 'all') {
        $rows_to_display = null;
    } else {
        $rows_to_display = (int)$_GET['rows'];
    }
}

try {
    // Corrected SQL query: Removed 'car_name' as it's not in the table
    $sql = "SELECT id, name, license_number, category, plate_number, phone, email, created_at, updated_at FROM drivers";
    $params = [];
    
    if (!empty($search_query)) {
        // Corrected WHERE clause: Removed 'car_name' condition
        $sql .= " WHERE name LIKE ? OR license_number LIKE ? OR category LIKE ? OR plate_number LIKE ? OR phone LIKE ? OR email LIKE ?";
        $searchParam = "%{$search_query}%";
        $params = [$searchParam, $searchParam, $searchParam, $searchParam, $searchParam, $searchParam];
    }
    
    $sql .= " ORDER BY created_at DESC";
    
    if ($rows_to_display !== null) {
        $sql .= " LIMIT ?";
        $params[] = $rows_to_display;
    }
    
    $stmt = $pdo->prepare($sql);
    
    // Bind parameters dynamically
    for ($i = 0; $i < count($params); $i++) {
        // Check if the parameter is an integer or string
        if (is_int($params[$i])) {
            $stmt->bindValue($i + 1, $params[$i], PDO::PARAM_INT);
        } else {
            $stmt->bindValue($i + 1, $params[$i], PDO::PARAM_STR);
        }
    }
    
    $stmt->execute();
    $drivers = $stmt->fetchAll(PDO::FETCH_ASSOC);

} catch (PDOException $e) {
    die("Error fetching drivers: " . $e->getMessage());
}

$error_message = '';
if (isset($_GET['error']) && $_GET['error'] == 1 && isset($_GET['message'])) {
    $error_message = htmlspecialchars($_GET['message']);
}
?>



<!DOCTYPE html>
<html lang="en">
<head>
    <meta charset="UTF-8">
    <meta name="viewport" content="width=device-width, initial-scale=1">
    <title>Drivers Management</title>
    <link rel="stylesheet" type="text/css" href="../public/common.css">
    <link href="https://cdnjs.cloudflare.com/ajax/libs/font-awesome/6.0.0/css/all.min.css" rel="stylesheet">
    <link rel="preconnect" href="https://fonts.googleapis.com">
    <link rel="preconnect" href="https://fonts.gstatic.com" crossorigin>
    <link href="https://fonts.googleapis.com/css2?family=Inter:wght@400;500;600;700&display=swap" rel="stylesheet">
    <style>
        /* General Body and Container Styling */
        * {
            margin: 0;
            padding: 0;
            box-sizing: border-box;
        }

        body {
            font-family: 'Inter', sans-serif;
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
            box-shadow: 0 20px 40px rgba(0, 0, 0, 0.1);
            overflow: hidden;
            animation: slideUp 0.6s ease-out;
        }

        @keyframes slideUp {
            from {
                opacity: 0;
                transform: translateY(30px);
            }
            to {
                opacity: 1;
                transform: translateY(0);
            }
        }

        /* Header Section */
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
            position: absolute;
            top: -50%;
            left: -50%;
            width: 200%;
            height: 200%;
            background: radial-gradient(circle, rgba(255,255,255,0.1) 0%, transparent 70%);
            animation: rotate 20s linear infinite;
        }

        @keyframes rotate {
            from { transform: rotate(0deg); }
            to { transform: rotate(360deg); }
        }

        .header-section h1 {
            font-size: 2.5rem;
            font-weight: 700;
            margin-bottom: 10px;
            position: relative;
            z-index: 2;
        }

        .header-section p {
            font-size: 1.1rem;
            opacity: 0.9;
            position: relative;
            z-index: 2;
        }

        /* Controls Section */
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
            box-shadow: 0 0 0 3px rgba(33, 150, 243, 0.1);
            outline: none;
        }

        .search-container i {
            position: absolute;
            left: 18px;
            top: 50%;
            transform: translateY(-50%);
            color: #6c757d;
            font-size: 18px;
        }

        .action-buttons {
            display: flex;
            gap: 15px;
            align-items: center;
        }

        .btn {
            padding: 12px 24px;
            border: none;
            border-radius: 50px;
            font-size: 14px;
            font-weight: 600;
            cursor: pointer;
            transition: all 0.3s ease;
            text-decoration: none;
            display: inline-flex;
            align-items: center;
            gap: 8px;
            white-space: nowrap;
        }

        .btn-primary {
            background: linear-gradient(135deg, #28a745 0%, #2dc44d 100%);
            color: white;
        }

        .btn-primary:hover {
            transform: translateY(-2px);
            box-shadow: 0 10px 25px rgba(40, 167, 69, 0.3);
        }
        
        .btn-back {
            background: #6c757d;
            color: white;
        }

        .btn-back:hover {
            background: #5a6268;
            transform: translateY(-2px);
            box-shadow: 0 8px 20px rgba(108, 117, 125, 0.3);
        }

        .rows-selector {
            display: flex;
            align-items: center;
            gap: 10px;
            font-weight: 500;
        }

        .rows-selector select {
            padding: 10px 15px;
            border: 2px solid #e9ecef;
            border-radius: 8px;
            font-size: 14px;
            cursor: pointer;
            transition: border-color 0.3s ease;
        }

        .rows-selector select:focus {
            border-color: #2196F3;
            outline: none;
        }

        /* Table Section */
        .table-container {
            background: white;
            overflow-x: auto;
            margin: 0;
        }

        .modern-table {
            width: 100%;
            border-collapse: collapse;
            font-size: 14px;
        }

        .modern-table thead {
            background: linear-gradient(135deg, #f8f9fa 0%, #e9ecef 100%);
        }

        .modern-table th {
            padding: 20px 15px;
            text-align: left;
            font-weight: 600;
            color: #495057;
            border-bottom: 2px solid #dee2e6;
            position: sticky;
            top: 0;
            background: inherit;
        }

        .modern-table td {
            padding: 18px 15px;
            border-bottom: 1px solid #f1f3f4;
            vertical-align: middle;
            transition: background-color 0.2s ease;
        }

        .modern-table tbody tr {
            transition: all 0.3s ease;
        }

        .modern-table tbody tr:hover {
            background-color: #f8f9ff;
            transform: scale(1.01);
            box-shadow: 0 4px 12px rgba(0, 0, 0, 0.05);
        }
        
        .table-row {
            opacity: 0;
        }

        .table-actions {
            display: flex;
            gap: 8px;
            align-items: center;
        }

        .action-btn {
            padding: 8px 16px;
            border: none;
            border-radius: 6px;
            font-size: 12px;
            font-weight: 500;
            cursor: pointer;
            transition: all 0.2s ease;
            text-decoration: none;
            display: inline-flex;
            align-items: center;
            gap: 4px;
        }

        .btn-edit {
            background: #2196F3;
            color: white;
        }

        .btn-edit:hover {
            background: #1976d2;
            transform: translateY(-1px);
        }

        .btn-delete {
            background: #dc3545;
            color: white;
        }

        .btn-delete:hover {
            background: #c82333;
            transform: translateY(-1px);
        }

        .badge {
            padding: 6px 12px;
            border-radius: 20px;
            font-size: 12px;
            font-weight: 500;
            text-align: center;
        }

        .badge-primary {
            background: #e3f2fd;
            color: #1976d2;
        }

        .badge-success {
            background: #e8f5e8;
            color: #2e7d32;
        }

        .badge-danger {
            background: #f8d7da;
            color: #721c24;
        }
        
        .badge-info {
            background: #e3f2fd;
            color: #1976d2;
        }

        .badge-secondary {
            background: #f0f2f5;
            color: #6c757d;
        }

        /* Stats Section */
        .stats-section {
            padding: 20px 40px;
            background: #f8f9fa;
            border-top: 1px solid #e9ecef;
            text-align: center;
            color: #6c757d;
            font-size: 14px;
        }

        /* Empty State */
        .empty-state {
            padding: 60px 40px;
            text-align: center;
            color: #6c757d;
        }

        .empty-state i {
            font-size: 64px;
            margin-bottom: 20px;
            color: #dee2e6;
        }

        .empty-state h3 {
            font-size: 24px;
            margin-bottom: 10px;
            color: #495057;
        }

        /* Error Message */
        .error-message {
            background: #f8d7da;
            color: #721c24;
            padding: 15px 40px;
            border-left: 4px solid #dc3545;
        }

        /* Modal for Delete Confirmation */
        .modal {
            display: none;
            position: fixed;
            z-index: 1000;
            left: 0;
            top: 0;
            width: 100%;
            height: 100%;
            overflow: auto;
            background-color: rgba(0,0,0,0.4);
            backdrop-filter: blur(5px);
            justify-content: center;
            align-items: center;
            animation: fadeIn 0.3s ease-in;
        }

        .modal-content {
            background-color: #fff;
            padding: 30px;
            border-radius: 10px;
            max-width: 500px;
            box-shadow: 0 10px 30px rgba(0,0,0,0.2);
            text-align: center;
            animation: popIn 0.3s ease-in-out;
        }
        
        .modal-content h3 {
            color: #dc3545;
            margin-bottom: 15px;
            font-size: 1.5rem;
            display: flex;
            align-items: center;
            justify-content: center;
            gap: 10px;
        }

        .modal-content p {
            font-size: 1rem;
            color: #6c757d;
            margin-bottom: 25px;
        }

        .modal-buttons {
            display: flex;
            justify-content: center;
            gap: 15px;
        }

        .modal-buttons .btn {
            font-size: 14px;
            padding: 10px 20px;
            border-radius: 50px;
        }
        
        @keyframes fadeIn {
            from { opacity: 0; }
            to { opacity: 1; }
        }

        @keyframes popIn {
            from { transform: scale(0.9); opacity: 0; }
            to { transform: scale(1); opacity: 1; }
        }
        
        /* Responsive Styles */
        @media (max-width: 768px) {
            body {
                padding: 10px;
            }

            .header-section {
                padding: 30px 20px;
            }

            .header-section h1 {
                font-size: 2rem;
            }

            .controls-section {
                padding: 20px;
                flex-direction: column;
                align-items: stretch;
            }

            .search-container {
                max-width: none;
            }

            .action-buttons {
                justify-content: center;
                flex-wrap: wrap;
            }

            .modern-table {
                font-size: 12px;
            }

            .modern-table th,
            .modern-table td {
                padding: 12px 8px;
            }
        }
    </style>
</head>
<body>
    <div class="main-container">
        <!-- Header Section -->
        <div class="header-section">
            <h1><i class="fas fa-user-friends"></i> Drivers Management</h1>
            <p>Manage and view all registered drivers</p>
        </div>

        <!-- Error Message -->
        <?php if (!empty($error_message)): ?>
        <div class="error-message">
            <i class="fas fa-exclamation-triangle"></i> <?php echo $error_message; ?>
        </div>
        <?php endif; ?>

        <!-- Controls Section -->
        <div class="controls-section">
            <div class="search-container">
                <i class="fas fa-search"></i>
                <form method="get" style="display: contents;">
                    <input type="text" name="search" placeholder="Search drivers..."
                            value="<?php echo htmlspecialchars($search_query); ?>"
                            oninput="realtimeSearch(this.value)">
                    <input type="hidden" name="rows" value="<?php echo isset($_GET['rows']) ? htmlspecialchars($_GET['rows']) : '8'; ?>">
                </form>
            </div>

            <div class="action-buttons">
                Rows Selector
                <div class="rows-selector">
                    <label for="rows"><b>Show</b>:</label>
                    <form method="get" style="display: contents;">
                        <select name="rows" id="rows" onchange="this.form.submit()">
                            <option value="8" <?php if ($rows_to_display === 8) echo 'selected'; ?>>8</option>
                            <option value="16" <?php if ($rows_to_display === 16) echo 'selected'; ?>>16</option>
                            <option value="24" <?php if ($rows_to_display === 24) echo 'selected'; ?>>24</option>
                            <option value="32" <?php if ($rows_to_display === 32) echo 'selected'; ?>>32</option>
                            <option value="all" <?php if ($rows_to_display === null) echo 'selected'; ?>>All</option>
                        </select>
                        <input type="hidden" name="search" value="<?php echo htmlspecialchars($search_query); ?>">
                    </form>
                </div>
                Actions
                <a href="insert_driver.php" class="btn btn-primary">
                    <i class="fas fa-plus"></i> Add Driver
                </a>

                <a href="admin_dashboard.php" class="btn btn-back">
                    <i class="fas fa-arrow-left"></i> Back
                </a>
            </div>
        </div>

        <!-- Table Section -->
        <div class="table-container">
            <?php if (empty($drivers)): ?>
            <div class="empty-state">
                <i class="fas fa-user-friends"></i>
                <h3>No Drivers Found</h3>
                <p>No drivers match your search criteria.</p>
            </div>
            <?php else: ?>
            <table class="modern-table">
                <thead>
                    <tr>
                        <th><i class="fas fa-hashtag"></i> ID</th>
                        <th><i class="fas fa-user"></i> Name</th>
                        <th><i class="fas fa-id-card"></i> License No.</th>
                        <th><i class="fas fa-tags"></i> Category</th>
                        <th><i class="fas fa-car-side"></i> Plate No.</th>
                        <!-- Removed the Car Name header as the column doesn't exist -->
                        <th><i class="fas fa-phone"></i> Phone</th>
                        <th><i class="fas fa-envelope"></i> Email</th>
                        <th><i class="fas fa-calendar-plus"></i> Created</th>
                        <th><i class="fas fa-cogs"></i> Actions</th>
                    </tr>
                </thead>
                <tbody>
                    <?php foreach ($drivers as $driver): ?>
                    <tr class="table-row">
                        <td><span class="badge badge-primary">#<?php echo htmlspecialchars($driver['id']); ?></span></td>
                        <td><strong><?php echo htmlspecialchars($driver['name']); ?></strong></td>
                        <td><span class="badge badge-info"><?php echo htmlspecialchars($driver['license_number']); ?></span></td>
                        <td><span class="badge badge-success"><?php echo htmlspecialchars($driver['category']); ?></span></td>
                        <td><span class="badge badge-secondary"><?php echo htmlspecialchars($driver['plate_number']); ?></span></td>
                        <!-- Removed the Car Name data cell -->
                        <td><?php echo htmlspecialchars($driver['phone']); ?></td>
                        <td><?php echo htmlspecialchars($driver['email']); ?></td>
                        <td><?php echo date('M j, Y', strtotime($driver['created_at'])); ?></td>
                        <td class="table-actions">
                            <a href="update_driver.php?id=<?php echo $driver['id']; ?>" class="action-btn btn-edit">
                                <i class="fas fa-edit"></i> Edit
                            </a>
                            <button class="action-btn btn-delete" 
                                onclick="showDeleteModal(<?php echo $driver['id']; ?>, '<?php echo htmlspecialchars($driver['name']); ?>', '<?php echo htmlspecialchars($driver['license_number']); ?>')">
                                <i class="fas fa-trash"></i> Delete
                            </button>
                        </td>
                    </tr>
                    <?php endforeach; ?>
                </tbody>
            </table>
            <?php endif; ?>
        </div>

        <!-- Stats Section -->
        <?php if (!empty($drivers)): ?>
        <div class="stats-section">
            Showing <?php echo count($drivers); ?> drivers
            <?php if ($rows_to_display !== null): ?>
            (limited to <?php echo $rows_to_display; ?> results)
            <?php endif; ?>
        </div>
        <?php endif; ?>
    </div>

    <!-- Custom Delete Confirmation Modal -->
    <div id="deleteModal" class="modal">
        <div class="modal-content">
            <h3><i class="fas fa-exclamation-triangle"></i> Confirm Deletion</h3>
            <p>Are you sure you want to delete the driver <strong id="modal-driver-name"></strong>?</p>
            <div class="modal-buttons">
                <button class="btn btn-secondary" onclick="hideDeleteModal()">Cancel</button>
                <a id="modal-delete-link" href="delete_drivers.php" class="btn btn-delete">Confirm Delete</a>
            </div>
        </div>
    </div>

    <script>
        // JS for the custom delete confirmation modal
        function showDeleteModal(driverId, driverName, licenseNumber) {
            const modal = document.getElementById('deleteModal');
            document.getElementById('modal-driver-name').textContent = `"${driverName}" (License: ${licenseNumber})`;
            document.getElementById('modal-delete-link').href = `delete_drivers.php?id=${driverId}`;
            modal.style.display = 'flex';
        }

        function hideDeleteModal() {
            const modal = document.getElementById('deleteModal');
            modal.style.display = 'none';
        }
        
        // This is a client-side search function to provide a responsive feel.
        function realtimeSearch(searchValue) {
            const filter = searchValue.toLowerCase();
            const tableRows = document.querySelectorAll('.table-row');
            let visibleRowCount = 0;
            const statsSection = document.querySelector('.stats-section');
            
            tableRows.forEach(function(row) {
                const text = row.textContent.toLowerCase();
                if (text.includes(filter)) {
                    row.style.display = '';
                    visibleRowCount++;
                } else {
                    row.style.display = 'none';
                }
            });
            
            if (statsSection) {
                const totalRows = tableRows.length;
                if (filter) {
                    statsSection.textContent = `Showing ${visibleRowCount} of ${totalRows} drivers (filtered)`;
                } else {
                    statsSection.textContent = `Showing ${totalRows} drivers`;
                }
            }
        }
        
        // Add a smooth fade-in animation for table rows on load
        document.addEventListener('DOMContentLoaded', function() {
            const rows = document.querySelectorAll('.table-row');
            rows.forEach((row, index) => {
                row.style.animationDelay = `${index * 0.05}s`;
                row.style.animation = 'fadeIn 0.5s ease-out forwards';
            });
        });

        // CSS keyframes for the fade-in animation
        const style = document.createElement('style');
        style.textContent = `
            @keyframes fadeIn {
                from {
                    opacity: 0;
                    transform: translateY(10px);
                }
                to {
                    opacity: 1;
                    transform: translateY(0);
                }
            }
        `;
        document.head.appendChild(style);
    </script>

    
</body>
</html>