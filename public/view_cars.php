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
    <title>Cars Management - Professional Dashboard</title>
    
    <!-- Added Bootstrap 5 CSS and modern fonts -->
    <link href="https://cdn.jsdelivr.net/npm/bootstrap@5.3.2/dist/css/bootstrap.min.css" rel="stylesheet">
    <link href="https://cdnjs.cloudflare.com/ajax/libs/font-awesome/6.5.0/css/all.min.css" rel="stylesheet">
    <link href="https://fonts.googleapis.com/css2?family=Inter:wght@300;400;500;600;700&family=Poppins:wght@400;500;600;700&display=swap" rel="stylesheet">
    
    <style>
        :root {
            --primary-gradient: linear-gradient(135deg, #667eea 0%, #764ba2 100%);
            --secondary-gradient: linear-gradient(135deg, #f093fb 0%, #f5576c 100%);
            --success-gradient: linear-gradient(135deg, #4facfe 0%, #00f2fe 100%);
            --card-shadow: 0 10px 30px rgba(0, 0, 0, 0.1);
            --hover-shadow: 0 20px 40px rgba(0, 0, 0, 0.15);
            --border-radius: 16px;
            --transition: all 0.3s cubic-bezier(0.4, 0, 0.2, 1);
        }

        * {
            margin: 0;
            padding: 0;
            box-sizing: border-box;
        }

        body {
            font-family: 'Inter', sans-serif;
            background: linear-gradient(135deg, #667eea 0%, #764ba2 100%);
            min-height: 100vh;
            color: #2d3748;
        }

        /* Enhanced header with Bootstrap and modern styling */
        .hero-header {
            background: var(--primary-gradient);
            color: white;
            padding: 4rem 0;
            position: relative;
            overflow: hidden;
        }

        .hero-header::before {
            content: '';
            position: absolute;
            top: 0;
            left: 0;
            right: 0;
            bottom: 0;
            background: url('data:image/svg+xml,<svg xmlns="http://www.w3.org/2000/svg" viewBox="0 0 100 100"><defs><pattern id="grain" width="100" height="100" patternUnits="userSpaceOnUse"><circle cx="25" cy="25" r="1" fill="white" opacity="0.1"/><circle cx="75" cy="75" r="1" fill="white" opacity="0.1"/><circle cx="50" cy="10" r="0.5" fill="white" opacity="0.1"/></pattern></defs><rect width="100" height="100" fill="url(%23grain)"/></svg>');
            animation: float 20s ease-in-out infinite;
        }

        @keyframes float {
            0%, 100% { transform: translateY(0px) rotate(0deg); }
            50% { transform: translateY(-20px) rotate(180deg); }
        }

        .hero-content {
            position: relative;
            z-index: 2;
        }

        .hero-title {
            font-family: 'Poppins', sans-serif;
            font-size: 3.5rem;
            font-weight: 700;
            margin-bottom: 1rem;
            text-shadow: 0 4px 8px rgba(0, 0, 0, 0.2);
        }

        .hero-subtitle {
            font-size: 1.25rem;
            opacity: 0.9;
            font-weight: 300;
        }

        /* Modern card design with Bootstrap */
        .dashboard-card {
            background: white;
            border-radius: var(--border-radius);
            box-shadow: var(--card-shadow);
            border: none;
            overflow: hidden;
            transition: var(--transition);
        }

        .dashboard-card:hover {
            transform: translateY(-5px);
            box-shadow: var(--hover-shadow);
        }

        /* Enhanced controls section */
        .controls-section {
            background: white;
            padding: 2rem;
            border-bottom: 1px solid #e2e8f0;
        }

        .search-wrapper {
            position: relative;
        }

        .search-input {
            border: 2px solid #e2e8f0;
            border-radius: 50px;
            padding: 0.75rem 1rem 0.75rem 3rem;
            font-size: 1rem;
            transition: var(--transition);
            box-shadow: 0 2px 4px rgba(0, 0, 0, 0.05);
        }

        .search-input:focus {
            border-color: #667eea;
            box-shadow: 0 0 0 3px rgba(102, 126, 234, 0.1);
        }

        .search-icon {
            position: absolute;
            left: 1rem;
            top: 50%;
            transform: translateY(-50%);
            color: #a0aec0;
            z-index: 5;
        }

        /* Modern button styles */
        .btn-modern {
            border-radius: 50px;
            padding: 0.75rem 1.5rem;
            font-weight: 600;
            transition: var(--transition);
            border: none;
            position: relative;
            overflow: hidden;
        }

        .btn-modern::before {
            content: '';
            position: absolute;
            top: 0;
            left: -100%;
            width: 100%;
            height: 100%;
            background: linear-gradient(90deg, transparent, rgba(255, 255, 255, 0.2), transparent);
            transition: left 0.5s;
        }

        .btn-modern:hover::before {
            left: 100%;
        }

        .btn-primary-modern {
            background: var(--primary-gradient);
            color: white;
        }

        .btn-primary-modern:hover {
            transform: translateY(-2px);
            box-shadow: 0 8px 25px rgba(102, 126, 234, 0.3);
            color: white;
        }

        .btn-secondary-modern {
            background: #6c757d;
            color: white;
        }

        .btn-secondary-modern:hover {
            background: #5a6268;
            transform: translateY(-2px);
            color: white;
        }

        /* Enhanced table with Bootstrap and modern styling */
        .table-modern {
            border-radius: var(--border-radius);
            overflow: hidden;
            box-shadow: var(--card-shadow);
        }

        .table-modern thead th {
            background: var(--primary-gradient);
            color: white;
            font-weight: 600;
            border: none;
            padding: 1.25rem 1rem;
            font-size: 0.875rem;
            text-transform: uppercase;
            letter-spacing: 0.5px;
        }

        .table-modern tbody tr {
            transition: var(--transition);
            border: none;
        }

        .table-modern tbody tr:hover {
            background: linear-gradient(135deg, #f8fafc 0%, #e2e8f0 100%);
            transform: scale(1.01);
        }

        .table-modern td {
            padding: 1.25rem 1rem;
            border-color: #f1f5f9;
            vertical-align: middle;
        }

        /* Modern badges and indicators */
        .badge-modern {
            padding: 0.5rem 1rem;
            border-radius: 50px;
            font-weight: 500;
            font-size: 0.75rem;
            text-transform: uppercase;
            letter-spacing: 0.5px;
        }

        .badge-primary-modern {
            background: linear-gradient(135deg, #667eea 0%, #764ba2 100%);
            color: white;
        }

        .badge-success-modern {
            background: linear-gradient(135deg, #4facfe 0%, #00f2fe 100%);
            color: white;
        }

        .badge-warning-modern {
            background: linear-gradient(135deg, #fa709a 0%, #fee140 100%);
            color: white;
        }

        /* Action buttons with modern styling */
        .action-btn-modern {
            padding: 0.5rem 1rem;
            border-radius: 8px;
            font-size: 0.75rem;
            font-weight: 600;
            border: none;
            transition: var(--transition);
            text-decoration: none;
            display: inline-flex;
            align-items: center;
            gap: 0.25rem;
        }

        .btn-edit-modern {
            background: linear-gradient(135deg, #48bb78 0%, #38a169 100%);
            color: white;
        }

        .btn-edit-modern:hover {
            transform: translateY(-2px);
            box-shadow: 0 4px 12px rgba(72, 187, 120, 0.3);
            color: white;
        }

        .btn-delete-modern {
            background: linear-gradient(135deg, #f56565 0%, #e53e3e 100%);
            color: white;
        }

        .btn-delete-modern:hover {
            transform: translateY(-2px);
            box-shadow: 0 4px 12px rgba(245, 101, 101, 0.3);
            color: white;
        }

        /* Enhanced empty state */
        .empty-state-modern {
            padding: 4rem 2rem;
            text-align: center;
            background: linear-gradient(135deg, #f8fafc 0%, #e2e8f0 100%);
            border-radius: var(--border-radius);
        }

        .empty-state-icon {
            font-size: 4rem;
            color: #cbd5e0;
            margin-bottom: 1.5rem;
        }

        /* Responsive improvements */
        @media (max-width: 768px) {
            .hero-title {
                font-size: 2.5rem;
            }
            
            .controls-section {
                padding: 1rem;
            }
            
            .table-responsive {
                border-radius: var(--border-radius);
            }
        }

        /* Loading animation */
        .loading-overlay {
            position: fixed;
            top: 0;
            left: 0;
            width: 100%;
            height: 100%;
            background: rgba(255, 255, 255, 0.9);
            display: flex;
            justify-content: center;
            align-items: center;
            z-index: 9999;
            opacity: 0;
            visibility: hidden;
            transition: var(--transition);
        }

        .loading-overlay.show {
            opacity: 1;
            visibility: visible;
        }

        .spinner {
            width: 3rem;
            height: 3rem;
            border: 4px solid #e2e8f0;
            border-top: 4px solid #667eea;
            border-radius: 50%;
            animation: spin 1s linear infinite;
        }

        @keyframes spin {
            0% { transform: rotate(0deg); }
            100% { transform: rotate(360deg); }
        }
    </style>
</head>
<body>
    <!-- Loading overlay -->
    <div class="loading-overlay" id="loadingOverlay">
        <div class="spinner"></div>
    </div>

    <!-- Enhanced hero header with Bootstrap -->
    <div class="hero-header">
        <div class="container">
            <div class="row justify-content-center">
                <div class="col-lg-8 text-center hero-content">
                    <h1 class="hero-title">
                        <i class="fas fa-car me-3"></i>
                        Cars Management
                    </h1>
                    <p class="hero-subtitle">Professional vehicle management dashboard</p>
                </div>
            </div>
        </div>
    </div>

    <div class="container my-5">
        <!-- Error message with Bootstrap alert -->
        <?php if (!empty($error_message)): ?>
        <div class="alert alert-danger alert-dismissible fade show" role="alert">
            <i class="fas fa-exclamation-triangle me-2"></i>
            <?php echo $error_message; ?>
            <button type="button" class="btn-close" data-bs-dismiss="alert"></button>
        </div>
        <?php endif; ?>

        <!-- Main dashboard card -->
        <div class="card dashboard-card">
            <!-- Controls Section -->
            <div class="controls-section">
                <div class="row align-items-center g-3">
                    <!-- Search -->
                    <div class="col-lg-6">
                        <div class="search-wrapper">
                            <i class="fas fa-search search-icon"></i>
                            <form method="get" class="d-inline w-100">
                                <input type="text" name="search" class="form-control search-input" 
                                       placeholder="Search cars, plates, or companies..." 
                                       value="<?php echo htmlspecialchars($search_query); ?>">
                                <input type="hidden" name="rows" value="<?php echo isset($_GET['rows']) ? htmlspecialchars($_GET['rows']) : '8'; ?>">
                            </form>
                        </div>
                    </div>

                    <!-- Controls -->
                    <div class="col-lg-6">
                        <div class="d-flex justify-content-end align-items-center gap-3 flex-wrap">
                            <!-- Rows selector -->
                            <div class="d-flex align-items-center gap-2">
                                <label class="form-label mb-0 fw-semibold">Show:</label>
                                <form method="get" class="d-inline">
                                    <select name="rows" class="form-select form-select-sm" style="width: auto;" onchange="this.form.submit()">
                                        <option value="8" <?php if ($rows_to_display === 8) echo 'selected'; ?>>8</option>
                                        <option value="16" <?php if ($rows_to_display === 16) echo 'selected'; ?>>16</option>
                                        <option value="24" <?php if ($rows_to_display === 24) echo 'selected'; ?>>24</option>
                                        <option value="32" <?php if ($rows_to_display === 32) echo 'selected'; ?>>32</option>
                                        <option value="all" <?php if ($rows_to_display === null) echo 'selected'; ?>>All</option>
                                    </select>
                                    <input type="hidden" name="search" value="<?php echo htmlspecialchars($search_query); ?>">
                                </form>
                            </div>

                            <!-- Action buttons -->
                            <div class="d-flex gap-2">
                                <a href="insert_car.php" class="btn btn-modern btn-primary-modern">
                                    <i class="fas fa-plus me-1"></i> Add Car
                                </a>
                                <a href="admin_dashboard.php" class="btn btn-modern btn-secondary-modern">
                                    <i class="fas fa-arrow-left me-1"></i> Back
                                </a>
                            </div>
                        </div>
                    </div>
                </div>
            </div>

            <!-- Table section with Bootstrap -->
            <div class="table-responsive">
                <?php if (empty($cars)): ?>
                <div class="empty-state-modern">
                    <div class="empty-state-icon">
                        <i class="fas fa-car"></i>
                    </div>
                    <h3 class="h4 mb-3">No Cars Found</h3>
                    <p class="text-muted">No cars match your search criteria. Try adjusting your search terms.</p>
                    <a href="insert_car.php" class="btn btn-modern btn-primary-modern mt-3">
                        <i class="fas fa-plus me-1"></i> Add Your First Car
                    </a>
                </div>
                <?php else: ?>
                <table class="table table-modern mb-0">
                    <thead>
                        <tr>
                            <th><i class="fas fa-hashtag me-1"></i> ID</th>
                            <th><i class="fas fa-building me-1"></i> Company</th>
                            <th><i class="fas fa-id-card me-1"></i> Plate</th>
                            <th><i class="fas fa-car me-1"></i> Vehicle</th>
                            <th><i class="fas fa-users me-1"></i> Capacity</th>
                            <th><i class="fas fa-calendar-plus me-1"></i> Created</th>
                            <th><i class="fas fa-calendar-edit me-1"></i> Updated</th>
                            <th><i class="fas fa-cogs me-1"></i> Actions</th>
                        </tr>
                    </thead>
                    <tbody>
                        <?php foreach ($cars as $index => $car): ?>
                        <tr class="table-row" style="animation-delay: <?php echo $index * 0.1; ?>s;">
                            <td>
                                <span class="badge badge-modern badge-primary-modern">
                                    #<?php echo htmlspecialchars($car['id']); ?>
                                </span>
                            </td>
                            <td>
                                <div class="d-flex align-items-center">
                                    <i class="fas fa-building text-warning me-2"></i>
                                    <span class="fw-semibold"><?php echo htmlspecialchars($car['company_name'] ?? 'N/A'); ?></span>
                                </div>
                            </td>
                            <td>
                                <span class="badge badge-modern badge-warning-modern">
                                    <?php echo htmlspecialchars($car['plate_number']); ?>
                                </span>
                            </td>
                            <td>
                                <div class="d-flex align-items-center">
                                    <i class="fas fa-car text-primary me-2"></i>
                                    <span class="fw-semibold"><?php echo htmlspecialchars($car['name']); ?></span>
                                </div>
                            </td>
                            <td>
                                <span class="badge badge-modern badge-success-modern">
                                    <i class="fas fa-users me-1"></i>
                                    <?php echo htmlspecialchars($car['capacity']); ?> seats
                                </span>
                            </td>
                            <td>
                                <small class="text-muted">
                                    <?php echo date('M j, Y', strtotime($car['created_at'])); ?>
                                </small>
                            </td>
                            <td>
                                <small class="text-muted">
                                    <?php echo date('M j, Y', strtotime($car['updated_at'])); ?>
                                </small>
                            </td>
                            <td>
                                <div class="d-flex gap-1">
                                    <a href="update_car.php?id=<?php echo $car['id']; ?>" 
                                       class="action-btn-modern btn-edit-modern"
                                       data-bs-toggle="tooltip" title="Edit Car">
                                        <i class="fas fa-edit"></i>
                                    </a>
                                    <button class="action-btn-modern btn-delete-modern" 
                                            onclick="confirmDelete(<?php echo $car['id']; ?>, '<?php echo htmlspecialchars($car['name']); ?>', '<?php echo htmlspecialchars($car['plate_number']); ?>')"
                                            data-bs-toggle="tooltip" title="Delete Car">
                                        <i class="fas fa-trash"></i>
                                    </button>
                                </div>
                            </td>
                        </tr>
                        <?php endforeach; ?>
                    </tbody>
                </table>
                <?php endif; ?>
            </div>

            <!-- Stats section with Bootstrap -->
            <?php if (!empty($cars)): ?>
            <div class="card-footer bg-light text-center py-3">
                <small class="text-muted fw-semibold" id="statsText">
                    Showing <?php echo count($cars); ?> cars
                    <?php if ($rows_to_display !== null): ?>
                    (limited to <?php echo $rows_to_display; ?> results)
                    <?php endif; ?>
                </small>
            </div>
            <?php endif; ?>
        </div>
    </div>

    <!-- Enhanced delete confirmation modal -->
    <div class="modal fade" id="deleteModal" tabindex="-1">
        <div class="modal-dialog modal-dialog-centered">
            <div class="modal-content">
                <div class="modal-header border-0">
                    <h5 class="modal-title text-danger">
                        <i class="fas fa-exclamation-triangle me-2"></i>
                        Confirm Deletion
                    </h5>
                    <button type="button" class="btn-close" data-bs-dismiss="modal"></button>
                </div>
                <div class="modal-body">
                    <p class="mb-3">Are you sure you want to delete this car?</p>
                    <div class="alert alert-warning">
                        <strong id="carDetails"></strong>
                        <br><small>This action cannot be undone.</small>
                    </div>
                </div>
                <div class="modal-footer border-0">
                    <button type="button" class="btn btn-modern btn-secondary-modern" data-bs-dismiss="modal">
                        <i class="fas fa-times me-1"></i> Cancel
                    </button>
                    <button type="button" class="btn btn-modern btn-delete-modern" id="confirmDeleteBtn">
                        <i class="fas fa-trash me-1"></i> Delete Car
                    </button>
                </div>
            </div>
        </div>
    </div>

    <!-- Bootstrap JS and enhanced JavaScript -->
    <script src="https://cdn.jsdelivr.net/npm/bootstrap@5.3.2/dist/js/bootstrap.bundle.min.js"></script>
    
    <script>
        let deleteCarId = null;
        
        function confirmDelete(carId, carName, plateNumber) {
            deleteCarId = carId;
            document.getElementById('carDetails').textContent = `${carName} (${plateNumber})`;
            
            const modal = new bootstrap.Modal(document.getElementById('deleteModal'));
            modal.show();
        }
        
        document.getElementById('confirmDeleteBtn').addEventListener('click', function() {
            if (deleteCarId) {
                showLoading();
                window.location.href = 'delete_car.php?id=' + deleteCarId;
            }
        });

        document.addEventListener('DOMContentLoaded', function() {
            const searchInput = document.querySelector('input[name="search"]');
            const tableRows = document.querySelectorAll('.table-row');
            const statsText = document.getElementById('statsText');
            let searchTimeout;
            
            if (searchInput && tableRows.length > 0) {
                searchInput.addEventListener('input', function() {
                    clearTimeout(searchTimeout);
                    const searchValue = this.value.toLowerCase().trim();
                    
                    // Add loading state
                    searchInput.classList.add('opacity-50');
                    
                    searchTimeout = setTimeout(() => {
                        let visibleCount = 0;
                        
                        tableRows.forEach(function(row, index) {
                            const text = row.textContent.toLowerCase();
                            const isVisible = text.includes(searchValue);
                            
                            if (isVisible) {
                                row.style.display = '';
                                row.style.animationDelay = `${visibleCount * 0.05}s`;
                                row.classList.add('animate__fadeIn');
                                visibleCount++;
                            } else {
                                row.style.display = 'none';
                            }
                        });
                        
                        // Update stats
                        if (statsText) {
                            if (searchValue) {
                                statsText.textContent = `Showing ${visibleCount} cars (filtered from ${tableRows.length})`;
                            } else {
                                statsText.textContent = `Showing ${tableRows.length} cars`;
                            }
                        }
                        
                        // Remove loading state
                        searchInput.classList.remove('opacity-50');
                    }, 300);
                });
            }
            
            // Initialize tooltips
            const tooltipTriggerList = [].slice.call(document.querySelectorAll('[data-bs-toggle="tooltip"]'));
            tooltipTriggerList.map(function (tooltipTriggerEl) {
                return new bootstrap.Tooltip(tooltipTriggerEl);
            });
            
            // Add entrance animations
            const rows = document.querySelectorAll('.table-row');
            rows.forEach((row, index) => {
                row.style.opacity = '0';
                row.style.transform = 'translateY(20px)';
                row.style.animation = `fadeInUp 0.6s ease-out ${index * 0.1}s forwards`;
            });
            
            // Hide loading overlay
            hideLoading();
        });

        function showLoading() {
            document.getElementById('loadingOverlay').classList.add('show');
        }
        
        function hideLoading() {
            setTimeout(() => {
                document.getElementById('loadingOverlay').classList.remove('show');
            }, 500);
        }

        const style = document.createElement('style');
        style.textContent = `
            @keyframes fadeInUp {
                from {
                    opacity: 0;
                    transform: translateY(20px);
                }
                to {
                    opacity: 1;
                    transform: translateY(0);
                }
            }
            
            .animate__fadeIn {
                animation: fadeInUp 0.3s ease-out;
            }
        `;
        document.head.appendChild(style);

        document.querySelectorAll('form').forEach(form => {
            form.addEventListener('submit', function() {
                showLoading();
            });
        });
    </script>
</body>
</html>
