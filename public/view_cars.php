<?php
session_start();

// Check if admin is logged in
if (!isset($_SESSION['admin_id'])) {
    header('Location: admin_login.php');
    exit;
}

require '../config/database.php';

$cars = [];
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
    $sql = "SELECT c.id, c.company_id, c.plate_number, c.name, c.capacity, c.created_at, c.updated_at, comp.name as company_name 
            FROM cars c 
            LEFT JOIN companies comp ON c.company_id = comp.id";
    $params = [];
    
    if (!empty($search_query)) {
        $sql .= " WHERE c.name LIKE ? OR c.plate_number LIKE ? OR comp.name LIKE ?";
        $searchParam = "%{$search_query}%";
        $params = [$searchParam, $searchParam, $searchParam];
    }
    
    $sql .= " ORDER BY c.created_at DESC";
    
    if ($rows_to_display !== null) {
        $sql .= " LIMIT ?";
        $params[] = $rows_to_display;
    }
    
    $stmt = $pdo->prepare($sql);
    
    if (!empty($search_query)) {
        if ($rows_to_display !== null) {
            $stmt->bindValue(1, $searchParam, PDO::PARAM_STR);
            $stmt->bindValue(2, $searchParam, PDO::PARAM_STR);
            $stmt->bindValue(3, $searchParam, PDO::PARAM_STR);
            $stmt->bindValue(4, $rows_to_display, PDO::PARAM_INT);
        } else {
            $stmt->bindValue(1, $searchParam, PDO::PARAM_STR);
            $stmt->bindValue(2, $searchParam, PDO::PARAM_STR);
            $stmt->bindValue(3, $searchParam, PDO::PARAM_STR);
        }
    } else {
        if ($rows_to_display !== null) {
            $stmt->bindValue(1, $rows_to_display, PDO::PARAM_INT);
        }
    }
    
    $stmt->execute();
    $cars = $stmt->fetchAll(PDO::FETCH_ASSOC);
} catch (PDOException $e) {
    die("Error fetching cars: " . $e->getMessage());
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
    <title>Cars Management</title>
    <link rel="stylesheet" type="text/css" href="../public/common.css">
    <link href="https://cdnjs.cloudflare.com/ajax/libs/font-awesome/6.0.0/css/all.min.css" rel="stylesheet">
    <style>
        * {
            margin: 0;
            padding: 0;
            box-sizing: border-box;
        }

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
            background: linear-gradient(135deg, #2196F3 0%, #21CBF3 100%);
            color: white;
        }

        .btn-primary:hover {
            transform: translateY(-2px);
            box-shadow: 0 10px 25px rgba(33, 150, 243, 0.3);
        }

        .btn-secondary {
            background: #6c757d;
            color: white;
        }

        .btn-secondary:hover {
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
            background: #28a745;
            color: white;
        }

        .btn-edit:hover {
            background: #218838;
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

        .capacity-indicator {
            display: inline-flex;
            align-items: center;
            gap: 5px;
            padding: 6px 12px;
            background: #f0f8f0;
            border-radius: 15px;
            color: #2e7d32;
            font-weight: 500;
        }

        .company-badge {
            display: inline-flex;
            align-items: center;
            gap: 5px;
            padding: 6px 12px;
            background: #fff3e0;
            border-radius: 15px;
            color: #f57c00;
            font-weight: 500;
            font-size: 12px;
        }

        .stats-section {
            padding: 20px 40px;
            background: #f8f9fa;
            border-top: 1px solid #e9ecef;
            text-align: center;
            color: #6c757d;
            font-size: 14px;
        }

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

        .error-message {
            background: #f8d7da;
            color: #721c24;
            padding: 15px 40px;
            border-left: 4px solid #dc3545;
        }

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
            <h1><i class="fas fa-car"></i> Cars Management</h1>
            <p>Manage and view all registered vehicles</p>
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
                    <input type="text" name="search" placeholder="Search cars..." 
                           value="<?php echo htmlspecialchars($search_query); ?>" 
                           onchange="this.form.submit()">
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
                <a href="insert_car.php" class="btn btn-primary">
                    <i class="fas fa-plus"></i> Add Car
                </a>

                <a href="admin_dashboard.php" class="btn btn-secondary">
                    <i class="fas fa-arrow-left"></i> Back
                </a>
            </div>
        </div>

        <!-- Table Section -->
        <div class="table-container">
            <?php if (empty($cars)): ?>
            <div class="empty-state">
                <i class="fas fa-car"></i>
                <h3>No Cars Found</h3>
                <p>No cars match your search criteria.</p>
            </div>
            <?php else: ?>
            <table class="modern-table">
                <thead>
                    <tr>
                        <th><i class="fas fa-hashtag"></i> ID</th>
                        <th><i class="fas fa-building"></i> Company</th>
                        <th><i class="fas fa-id-card"></i> Plate Number</th>
                        <th><i class="fas fa-car"></i> Car Name</th>
                        <th><i class="fas fa-users"></i> Capacity</th>
                        <th><i class="fas fa-calendar-plus"></i> Created</th>
                        <th><i class="fas fa-calendar-edit"></i> Updated</th>
                        <th><i class="fas fa-cogs"></i> Actions</th>
                    </tr>
                </thead>
                <tbody>
                    <?php foreach ($cars as $car): ?>
                    <tr class="table-row">
                        <td><span class="badge badge-primary">#<?php echo htmlspecialchars($car['id']); ?></span></td>
                        <td>
                            <span class="company-badge">
                                <i class="fas fa-building"></i>
                                <?php echo htmlspecialchars($car['company_name'] ?? 'N/A'); ?>
                            </span>
                        </td>
                        <td>
                            <strong style="color: #2196F3;"><?php echo htmlspecialchars($car['plate_number']); ?></strong>
                        </td>
                        <td>
                            <i class="fas fa-car" style="color: #28a745; margin-right: 5px;"></i>
                            <strong><?php echo htmlspecialchars($car['name']); ?></strong>
                        </td>
                        <td>
                            <span class="capacity-indicator">
                                <i class="fas fa-users"></i>
                                <?php echo htmlspecialchars($car['capacity']); ?> seats
                            </span>
                        </td>
                        <td><?php echo date('M j, Y', strtotime($car['created_at'])); ?></td>
                        <td><?php echo date('M j, Y', strtotime($car['updated_at'])); ?></td>
                        <td class="table-actions">
                            <a href="update_car.php?id=<?php echo $car['id']; ?>" class="action-btn btn-edit">
                                <i class="fas fa-edit"></i> Edit
                            </a>
                            <button class="action-btn btn-delete" onclick="confirmDelete(<?php echo $car['id']; ?>, '<?php echo htmlspecialchars($car['name']); ?>', '<?php echo htmlspecialchars($car['plate_number']); ?>')">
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
        <?php if (!empty($cars)): ?>
        <div class="stats-section">
            Showing <?php echo count($cars); ?> cars
            <?php if ($rows_to_display !== null): ?>
            (limited to <?php echo $rows_to_display; ?> results)
            <?php endif; ?>
        </div>
        <?php endif; ?>
    </div>

    <script>
        function confirmDelete(carId, carName, plateNumber) {
            if (confirm(`Are you sure you want to delete "${carName}" (${plateNumber})?\n\nThis action cannot be undone.`)) {
                window.location.href = 'delete_car.php?id=' + carId;
            }
        }

        // Real-time search functionality
        document.addEventListener('DOMContentLoaded', function() {
            const searchInput = document.querySelector('input[name="search"]');
            const tableRows = document.querySelectorAll('.table-row');
            
            if (searchInput) {
                searchInput.onchange = null;
                
                searchInput.addEventListener('input', function() {
                    const searchValue = this.value.toLowerCase();
                    
                    tableRows.forEach(function(row) {
                        const text = row.textContent.toLowerCase();
                        row.style.display = text.includes(searchValue) ? '' : 'none';
                    });
                    
                    const visibleRows = Array.from(tableRows).filter(row => 
                        row.style.display !== 'none'
                    ).length;
                    
                    const statsSection = document.querySelector('.stats-section');
                    if (statsSection) {
                        if (searchValue) {
                            statsSection.textContent = `Showing ${visibleRows} cars (filtered)`;
                        } else {
                            statsSection.textContent = `Showing ${tableRows.length} cars`;
                        }
                    }
                });
            }
        });

        // Add smooth animations
        document.addEventListener('DOMContentLoaded', function() {
            const rows = document.querySelectorAll('.table-row');
            rows.forEach((row, index) => {
                row.style.animationDelay = `${index * 0.05}s`;
                row.style.animation = 'fadeIn 0.5s ease-out forwards';
            });
        });

        // Add fadeIn animation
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