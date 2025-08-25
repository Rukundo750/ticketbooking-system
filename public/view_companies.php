<?php
session_start();

// Check if admin is logged in
if (!isset($_SESSION['admin_id'])) {
    header('Location: admin_login.php');
    exit;
}

require '../config/database.php';

$companies = [];
$rows_to_display = 8; // Default 8 rows
$search_query = isset($_GET['search']) ? $_GET['search'] : '';

if (isset($_GET['rows'])) {
    if ($_GET['rows'] === 'all') {
        $rows_to_display = null;
    } else {
        $rows_to_display = (int)$_GET['rows'];
    }
}

try {
    $sql = "SELECT id, name, phone, email, created_at, updated_at FROM companies";
    $params = [];
    
    if (!empty($search_query)) {
        $sql .= " WHERE name LIKE ? OR email LIKE ? OR phone LIKE ?";
        $searchParam = "%{$search_query}%";
        $params = [$searchParam, $searchParam, $searchParam];
    }
    
    $sql .= " ORDER BY created_at DESC";
    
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
    $companies = $stmt->fetchAll(PDO::FETCH_ASSOC);
} catch (PDOException $e) {
    die("Error fetching companies: " . $e->getMessage());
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
    <title>Companies Management</title>
    <!-- Added Bootstrap 5 CSS and JS -->
    <link href="https://cdn.jsdelivr.net/npm/bootstrap@5.3.2/dist/css/bootstrap.min.css" rel="stylesheet">
    <link href="https://cdnjs.cloudflare.com/ajax/libs/font-awesome/6.4.0/css/all.min.css" rel="stylesheet">
    <link href="https://fonts.googleapis.com/css2?family=Inter:wght@300;400;500;600;700&family=Poppins:wght@300;400;500;600;700&display=swap" rel="stylesheet">
    
    <style>
        :root {
            --primary-gradient: linear-gradient(135deg, #667eea 0%, #764ba2 100%);
            --secondary-gradient: linear-gradient(135deg, #f093fb 0%, #f5576c 100%);
            --success-gradient: linear-gradient(135deg, #4facfe 0%, #00f2fe 100%);
            --warning-gradient: linear-gradient(135deg, #43e97b 0%, #38f9d7 100%);
            --danger-gradient: linear-gradient(135deg, #fa709a 0%, #fee140 100%);
            --dark-gradient: linear-gradient(135deg, #434343 0%, #000000 100%);
            --glass-bg: rgba(255, 255, 255, 0.25);
            --glass-border: rgba(255, 255, 255, 0.18);
        }

        * {
            margin: 0;
            padding: 0;
            box-sizing: border-box;
        }

        body {
            font-family: 'Inter', sans-serif;
            background: var(--primary-gradient);
            min-height: 100vh;
            position: relative;
            overflow-x: hidden;
        }

        /* Added animated background elements */
        body::before {
            content: '';
            position: fixed;
            top: -50%;
            left: -50%;
            width: 200%;
            height: 200%;
            background: radial-gradient(circle, rgba(255,255,255,0.1) 0%, transparent 50%);
            animation: rotate 30s linear infinite;
            z-index: -1;
        }

        @keyframes rotate {
            from { transform: rotate(0deg); }
            to { transform: rotate(360deg); }
        }

        /* Modern glass morphism container */
        .glass-container {
            background: var(--glass-bg);
            backdrop-filter: blur(20px);
            border: 1px solid var(--glass-border);
            border-radius: 20px;
            box-shadow: 0 25px 45px rgba(0, 0, 0, 0.1);
        }

        /* Enhanced hero section with Bootstrap */
        .hero-section {
            background: var(--primary-gradient);
            color: white;
            padding: 4rem 0;
            position: relative;
            overflow: hidden;
        }

        .hero-section::before {
            content: '';
            position: absolute;
            top: 0;
            left: 0;
            right: 0;
            bottom: 0;
            background: url('data:image/svg+xml,<svg xmlns="http://www.w3.org/2000/svg" viewBox="0 0 100 100"><defs><pattern id="grain" width="100" height="100" patternUnits="userSpaceOnUse"><circle cx="25" cy="25" r="1" fill="rgba(255,255,255,0.1)"/><circle cx="75" cy="75" r="1" fill="rgba(255,255,255,0.1)"/><circle cx="50" cy="10" r="0.5" fill="rgba(255,255,255,0.05)"/></pattern></defs><rect width="100" height="100" fill="url(%23grain)"/></svg>');
            opacity: 0.3;
        }

        .hero-content {
            position: relative;
            z-index: 2;
        }

        /* Modern card styling with Bootstrap */
        .modern-card {
            background: white;
            border-radius: 15px;
            box-shadow: 0 10px 30px rgba(0, 0, 0, 0.1);
            border: none;
            transition: all 0.3s ease;
        }

        .modern-card:hover {
            transform: translateY(-5px);
            box-shadow: 0 20px 40px rgba(0, 0, 0, 0.15);
        }

        /* Enhanced search input with Bootstrap */
        .search-wrapper {
            position: relative;
        }

        .search-input {
            border-radius: 50px;
            border: 2px solid #e9ecef;
            padding: 15px 20px 15px 55px;
            font-size: 16px;
            transition: all 0.3s ease;
            box-shadow: 0 2px 10px rgba(0, 0, 0, 0.05);
        }

        .search-input:focus {
            border-color: #667eea;
            box-shadow: 0 0 0 0.2rem rgba(102, 126, 234, 0.25);
        }

        .search-icon {
            position: absolute;
            left: 20px;
            top: 50%;
            transform: translateY(-50%);
            color: #6c757d;
            font-size: 18px;
        }

        /* Modern gradient buttons */
        .btn-gradient-primary {
            background: var(--primary-gradient);
            border: none;
            color: white;
            border-radius: 50px;
            padding: 12px 30px;
            font-weight: 600;
            transition: all 0.3s ease;
            box-shadow: 0 4px 15px rgba(102, 126, 234, 0.3);
        }

        .btn-gradient-primary:hover {
            transform: translateY(-2px);
            box-shadow: 0 8px 25px rgba(102, 126, 234, 0.4);
            color: white;
        }

        .btn-gradient-success {
            background: var(--success-gradient);
            border: none;
            color: white;
            border-radius: 8px;
            padding: 8px 16px;
            font-size: 12px;
            font-weight: 500;
            transition: all 0.3s ease;
        }

        .btn-gradient-success:hover {
            transform: translateY(-1px);
            box-shadow: 0 4px 12px rgba(79, 172, 254, 0.3);
            color: white;
        }

        .btn-gradient-danger {
            background: var(--danger-gradient);
            border: none;
            color: white;
            border-radius: 8px;
            padding: 8px 16px;
            font-size: 12px;
            font-weight: 500;
            transition: all 0.3s ease;
        }

        .btn-gradient-danger:hover {
            transform: translateY(-1px);
            box-shadow: 0 4px 12px rgba(250, 112, 154, 0.3);
            color: white;
        }

        /* Enhanced table styling */
        .modern-table {
            border-radius: 15px;
            overflow: hidden;
            box-shadow: 0 5px 15px rgba(0, 0, 0, 0.08);
        }

        .modern-table thead th {
            background: linear-gradient(135deg, #f8f9fa 0%, #e9ecef 100%);
            border: none;
            padding: 20px 15px;
            font-weight: 600;
            color: #495057;
            font-size: 14px;
            text-transform: uppercase;
            letter-spacing: 0.5px;
        }

        .modern-table tbody tr {
            transition: all 0.3s ease;
            border: none;
        }

        .modern-table tbody tr:hover {
            background: linear-gradient(135deg, #f8f9ff 0%, #e3f2fd 100%);
            transform: scale(1.01);
        }

        .modern-table tbody td {
            padding: 18px 15px;
            border: none;
            border-bottom: 1px solid #f1f3f4;
            vertical-align: middle;
        }

        /* Modern badge styling */
        .badge-modern {
            background: var(--primary-gradient);
            color: white;
            border-radius: 20px;
            padding: 8px 16px;
            font-size: 12px;
            font-weight: 600;
            letter-spacing: 0.5px;
        }

        /* Loading animation */
        .loading-spinner {
            display: none;
            width: 20px;
            height: 20px;
            border: 2px solid #f3f3f3;
            border-top: 2px solid #667eea;
            border-radius: 50%;
            animation: spin 1s linear infinite;
        }

        @keyframes spin {
            0% { transform: rotate(0deg); }
            100% { transform: rotate(360deg); }
        }

        /* Responsive improvements */
        @media (max-width: 768px) {
            .hero-section {
                padding: 2rem 0;
            }
            
            .hero-section h1 {
                font-size: 2rem;
            }
            
            .modern-table {
                font-size: 12px;
            }
            
            .modern-table th,
            .modern-table td {
                padding: 10px 8px;
            }
        }

        /* Animation classes */
        .fade-in {
            animation: fadeIn 0.6s ease-out;
        }

        @keyframes fadeIn {
            from {
                opacity: 0;
                transform: translateY(20px);
            }
            to {
                opacity: 1;
                transform: translateY(0);
            }
        }

        .slide-up {
            animation: slideUp 0.8s ease-out;
        }

        @keyframes slideUp {
            from {
                opacity: 0;
                transform: translateY(40px);
            }
            to {
                opacity: 1;
                transform: translateY(0);
            }
        }
    </style>
</head>
<body>
    <!-- Bootstrap container with modern hero section -->
    <div class="container-fluid px-0">
        <!-- Hero Section -->
        <div class="hero-section">
            <div class="container">
                <div class="row justify-content-center">
                    <div class="col-lg-8 text-center hero-content">
                        <h1 class="display-4 fw-bold mb-3">
                            <i class="fas fa-building me-3"></i>Companies Management
                        </h1>
                        <p class="lead mb-0">Manage and view all registered companies with advanced controls</p>
                    </div>
                </div>
            </div>
        </div>

        <!-- Main Content -->
        <div class="container my-5">
            <div class="row justify-content-center">
                <div class="col-12">
                    <div class="modern-card glass-container fade-in">
                        
                        <!-- Error Alert with Bootstrap -->
                        <?php if (!empty($error_message)): ?>
                        <div class="alert alert-danger alert-dismissible fade show m-4" role="alert">
                            <i class="fas fa-exclamation-triangle me-2"></i>
                            <?php echo $error_message; ?>
                            <button type="button" class="btn-close" data-bs-dismiss="alert"></button>
                        </div>
                        <?php endif; ?>

                        <!-- Controls Section with Bootstrap Grid -->
                        <div class="card-body p-4">
                            <div class="row align-items-center mb-4">
                                <div class="col-lg-6 mb-3 mb-lg-0">
                                    <div class="search-wrapper">
                                        <i class="fas fa-search search-icon"></i>
                                        <form method="get" class="d-inline-block w-100">
                                            <input type="text" name="search" class="form-control search-input" 
                                                   placeholder="Search companies by name, email, or phone..." 
                                                   value="<?php echo htmlspecialchars($search_query); ?>" 
                                                   id="searchInput">
                                            <input type="hidden" name="rows" value="<?php echo isset($_GET['rows']) ? htmlspecialchars($_GET['rows']) : '8'; ?>">
                                        </form>
                                        <div class="loading-spinner position-absolute" style="right: 20px; top: 50%; transform: translateY(-50%);"></div>
                                    </div>
                                </div>

                                <div class="col-lg-6">
                                    <div class="d-flex justify-content-lg-end justify-content-center align-items-center gap-3 flex-wrap">
                                        <!-- Rows Selector -->
                                        <div class="d-flex align-items-center gap-2">
                                            <label for="rows" class="form-label mb-0 fw-semibold">Show:</label>
                                            <form method="get" class="d-inline-block">
                                                <select name="rows" id="rows" class="form-select form-select-sm" onchange="this.form.submit()" style="width: auto;">
                                                    <option value="8" <?php if ($rows_to_display === 8) echo 'selected'; ?>>8</option>
                                                    <option value="16" <?php if ($rows_to_display === 16) echo 'selected'; ?>>16</option>
                                                    <option value="24" <?php if ($rows_to_display === 24) echo 'selected'; ?>>24</option>
                                                    <option value="32" <?php if ($rows_to_display === 32) echo 'selected'; ?>>32</option>
                                                    <option value="all" <?php if ($rows_to_display === null) echo 'selected'; ?>>All</option>
                                                </select>
                                                <input type="hidden" name="search" value="<?php echo htmlspecialchars($search_query); ?>">
                                            </form>
                                        </div>

                                        <!-- Action Buttons -->
                                        <a href="insert_company.php" class="btn btn-gradient-primary">
                                            <i class="fas fa-plus me-2"></i>Add Company
                                        </a>

                                        <a href="admin_dashboard.php" class="btn btn-outline-secondary">
                                            <i class="fas fa-arrow-left me-2"></i>Back
                                        </a>
                                    </div>
                                </div>
                            </div>

                            <!-- Table Section with Bootstrap -->
                            <?php if (empty($companies)): ?>
                            <div class="text-center py-5">
                                <div class="mb-4">
                                    <i class="fas fa-building display-1 text-muted"></i>
                                </div>
                                <h3 class="text-muted mb-3">No Companies Found</h3>
                                <p class="text-muted">No companies match your search criteria.</p>
                                <a href="insert_company.php" class="btn btn-gradient-primary mt-3">
                                    <i class="fas fa-plus me-2"></i>Add First Company
                                </a>
                            </div>
                            <?php else: ?>
                            <div class="table-responsive">
                                <table class="table modern-table mb-0">
                                    <thead>
                                        <tr>
                                            <th><i class="fas fa-hashtag me-2"></i>ID</th>
                                            <th><i class="fas fa-building me-2"></i>Company Name</th>
                                            <th><i class="fas fa-phone me-2"></i>Phone</th>
                                            <th><i class="fas fa-envelope me-2"></i>Email</th>
                                            <th><i class="fas fa-calendar-plus me-2"></i>Created</th>
                                            <th><i class="fas fa-calendar-edit me-2"></i>Updated</th>
                                            <th><i class="fas fa-cogs me-2"></i>Actions</th>
                                        </tr>
                                    </thead>
                                    <tbody id="companiesTableBody">
                                        <?php foreach ($companies as $company): ?>
                                        <tr class="table-row slide-up">
                                            <td>
                                                <span class="badge badge-modern">#<?php echo htmlspecialchars($company['id']); ?></span>
                                            </td>
                                            <td>
                                                <div class="fw-bold text-dark"><?php echo htmlspecialchars($company['name']); ?></div>
                                            </td>
                                            <td>
                                                <div class="d-flex align-items-center">
                                                    <i class="fas fa-phone text-success me-2"></i>
                                                    <span><?php echo htmlspecialchars($company['phone']); ?></span>
                                                </div>
                                            </td>
                                            <td>
                                                <div class="d-flex align-items-center">
                                                    <i class="fas fa-envelope text-primary me-2"></i>
                                                    <span><?php echo htmlspecialchars($company['email']); ?></span>
                                                </div>
                                            </td>
                                            <td>
                                                <small class="text-muted"><?php echo date('M j, Y', strtotime($company['created_at'])); ?></small>
                                            </td>
                                            <td>
                                                <small class="text-muted"><?php echo date('M j, Y', strtotime($company['updated_at'])); ?></small>
                                            </td>
                                            <td>
                                                <div class="d-flex gap-2">
                                                    <a href="update_company.php?id=<?php echo $company['id']; ?>" 
                                                       class="btn btn-gradient-success btn-sm" 
                                                       data-bs-toggle="tooltip" 
                                                       title="Edit Company">
                                                        <i class="fas fa-edit"></i>
                                                    </a>
                                                    <button class="btn btn-gradient-danger btn-sm" 
                                                            onclick="showDeleteModal(<?php echo $company['id']; ?>, '<?php echo htmlspecialchars($company['name']); ?>')"
                                                            data-bs-toggle="tooltip" 
                                                            title="Delete Company">
                                                        <i class="fas fa-trash"></i>
                                                    </button>
                                                </div>
                                            </td>
                                        </tr>
                                        <?php endforeach; ?>
                                    </tbody>
                                </table>
                            </div>
                            <?php endif; ?>

                            <!-- Stats Section with Bootstrap -->
                            <?php if (!empty($companies)): ?>
                            <div class="card-footer bg-light text-center py-3">
                                <small class="text-muted" id="statsText">
                                    Showing <?php echo count($companies); ?> companies
                                    <?php if ($rows_to_display !== null): ?>
                                    (limited to <?php echo $rows_to_display; ?> results)
                                    <?php endif; ?>
                                </small>
                            </div>
                            <?php endif; ?>
                        </div>
                    </div>
                </div>
            </div>
        </div>
    </div>

    <!-- Bootstrap Delete Confirmation Modal -->
    <div class="modal fade" id="deleteModal" tabindex="-1" aria-labelledby="deleteModalLabel" aria-hidden="true">
        <div class="modal-dialog modal-dialog-centered">
            <div class="modal-content border-0 shadow-lg">
                <div class="modal-header bg-danger text-white">
                    <h5 class="modal-title" id="deleteModalLabel">
                        <i class="fas fa-exclamation-triangle me-2"></i>Confirm Deletion
                    </h5>
                    <button type="button" class="btn-close btn-close-white" data-bs-dismiss="modal"></button>
                </div>
                <div class="modal-body text-center py-4">
                    <div class="mb-3">
                        <i class="fas fa-trash-alt display-4 text-danger"></i>
                    </div>
                    <h5 class="mb-3">Are you sure you want to delete this company?</h5>
                    <p class="text-muted mb-0" id="companyNameText"></p>
                    <small class="text-danger">This action cannot be undone.</small>
                </div>
                <div class="modal-footer justify-content-center border-0">
                    <button type="button" class="btn btn-outline-secondary" data-bs-dismiss="modal">
                        <i class="fas fa-times me-2"></i>Cancel
                    </button>
                    <button type="button" class="btn btn-danger" id="confirmDeleteBtn">
                        <i class="fas fa-trash me-2"></i>Delete Company
                    </button>
                </div>
            </div>
        </div>
    </div>

    <!-- Bootstrap 5 JavaScript and enhanced functionality -->
    <script src="https://cdn.jsdelivr.net/npm/bootstrap@5.3.2/dist/js/bootstrap.bundle.min.js"></script>
    
    <script>
        let companyToDelete = null;
        
        function showDeleteModal(companyId, companyName) {
            companyToDelete = companyId;
            document.getElementById('companyNameText').textContent = `"${companyName}"`;
            
            const modal = new bootstrap.Modal(document.getElementById('deleteModal'));
            modal.show();
        }
        
        document.getElementById('confirmDeleteBtn').addEventListener('click', function() {
            if (companyToDelete) {
                // Add loading state
                this.innerHTML = '<span class="spinner-border spinner-border-sm me-2"></span>Deleting...';
                this.disabled = true;
                
                // Redirect after short delay for better UX
                setTimeout(() => {
                    window.location.href = 'delete_company.php?id=' + companyToDelete;
                }, 500);
            }
        });

        document.addEventListener('DOMContentLoaded', function() {
            const searchInput = document.getElementById('searchInput');
            const tableRows = document.querySelectorAll('.table-row');
            const loadingSpinner = document.querySelector('.loading-spinner');
            const statsText = document.getElementById('statsText');
            let searchTimeout;
            
            if (searchInput && tableRows.length > 0) {
                searchInput.addEventListener('input', function() {
                    const searchValue = this.value.toLowerCase().trim();
                    
                    // Show loading spinner
                    loadingSpinner.style.display = 'block';
                    
                    // Clear previous timeout
                    clearTimeout(searchTimeout);
                    
                    // Debounce search
                    searchTimeout = setTimeout(() => {
                        let visibleCount = 0;
                        
                        tableRows.forEach(function(row, index) {
                            const text = row.textContent.toLowerCase();
                            const isVisible = text.includes(searchValue);
                            
                            if (isVisible) {
                                row.style.display = '';
                                row.style.animationDelay = `${index * 0.05}s`;
                                row.classList.add('fade-in');
                                visibleCount++;
                            } else {
                                row.style.display = 'none';
                                row.classList.remove('fade-in');
                            }
                        });
                        
                        // Update stats
                        if (statsText) {
                            if (searchValue) {
                                statsText.textContent = `Showing ${visibleCount} companies (filtered from ${tableRows.length})`;
                            } else {
                                statsText.textContent = `Showing ${tableRows.length} companies`;
                            }
                        }
                        
                        // Hide loading spinner
                        loadingSpinner.style.display = 'none';
                    }, 300);
                });
            }
            
            // Initialize tooltips
            const tooltipTriggerList = [].slice.call(document.querySelectorAll('[data-bs-toggle="tooltip"]'));
            tooltipTriggerList.map(function (tooltipTriggerEl) {
                return new bootstrap.Tooltip(tooltipTriggerEl);
            });
            
            // Add staggered animation to table rows
            tableRows.forEach((row, index) => {
                row.style.animationDelay = `${index * 0.1}s`;
            });
        });

        document.querySelectorAll('form').forEach(form => {
            form.addEventListener('submit', function() {
                const submitBtn = this.querySelector('button[type="submit"], input[type="submit"]');
                if (submitBtn) {
                    submitBtn.disabled = true;
                    submitBtn.innerHTML = '<span class="spinner-border spinner-border-sm me-2"></span>Loading...';
                }
            });
        });

        document.addEventListener('DOMContentLoaded', function() {
            // Add smooth transitions to all interactive elements
            const interactiveElements = document.querySelectorAll('button, .btn, input, select');
            interactiveElements.forEach(element => {
                element.style.transition = 'all 0.3s ease';
            });
            
            // Add hover effects to cards
            const cards = document.querySelectorAll('.modern-card');
            cards.forEach(card => {
                card.addEventListener('mouseenter', function() {
                    this.style.transform = 'translateY(-2px)';
                });
                
                card.addEventListener('mouseleave', function() {
                    this.style.transform = 'translateY(0)';
                });
            });
        });
    </script>
</body>
</html>
