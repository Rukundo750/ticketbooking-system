<?php
// admin_dashboard.php

// --- START SESSION AND SECURITY CHECKS ---
// Set session cookie parameters for consistency, though login.php sets them first.
// Good practice to ensure they are set for all session-related pages.
session_set_cookie_params([
    'lifetime' => 0,            // Expires on browser close
    'path' => '/',
    'domain' => $_SERVER['HTTP_HOST'],
    'secure' => isset($_SERVER['HTTPS']) && $_SERVER['HTTPS'] === 'on', // Ensure HTTPS if available
    'httponly' => true,
    'samesite' => 'Lax'
]);

session_start();

// --- Cache Control Headers: MUST be before any HTML output ---
// These headers explicitly tell the browser and any proxies NOT to cache this page.
// This is fundamental to preventing access via back button or copied links after logout/session expiry.
header("Cache-Control: no-store, no-cache, must-revalidate, max-age=0");
header("Cache-Control: post-check=0, pre-check=0", false); // Older IE compatibility
header("Pragma: no-cache"); // HTTP 1.0 compatibility
header("Expires: 0"); // Prevents caching by proxies

// --- Authentication Check: The CORE security gate ---
// If 'admin_id' is not set or is empty in the session, the user is not logged in as an admin.
// This handles direct URL access, back button after logout, and browser close (if session cookie expires).
if (!isset($_SESSION['admin_id']) || empty($_SESSION['admin_id'])) {
    // Redirect to the admin login page
    header('Location: admin_login.php');
    exit; // STOP execution immediately to prevent any content from being displayed
}

// If execution reaches here, the admin is logged in and authenticated.
// You can optionally add more specific checks here, eg., if($_SESSION['admin_level'] < REQUIRED_LEVEL) { ... }

// Include database configuration
require '../config/database.php';

$admin_name = 'Administrator'; // Default name if not found

// Fetch admin's name from the database using admin_id
try {
    $stmt = $pdo->prepare("SELECT user_name FROM admins WHERE id = ?");
    $stmt->execute([$_SESSION['admin_id']]);
    $admin_data = $stmt->fetch(PDO::FETCH_ASSOC);

    if ($admin_data && !empty($admin_data['user_name'])) {
        $admin_name = htmlspecialchars($admin_data['user_name']);
    }
} catch (PDOException $e) {
    // Log the error or handle it gracefully, but don't expose sensitive info
    error_log("Database error fetching admin name: " . $e->getMessage());
    // Keep default admin_name
}


// Include your header, assuming it doesn't output anything before the above PHP block
// include 'admin_header.php';
?>

<!DOCTYPE html>
<html lang="en">
<head>
    <meta charset="UTF-8">
    <meta name="viewport" content="width=device-width, initial-scale=1.0">
    <title>Admin Dashboard</title>
    <!-- Added Bootstrap 5 and modern fonts -->
    <link href="https://cdn.jsdelivr.net/npm/bootstrap@5.3.2/dist/css/bootstrap.min.css" rel="stylesheet">
    <link href="https://cdn.jsdelivr.net/npm/bootstrap-icons@1.11.1/font/bootstrap-icons.css" rel="stylesheet">
    <link rel="preconnect" href="https://fonts.googleapis.com">
    <link rel="preconnect" href="https://fonts.gstatic.com" crossorigin>
    <link href="https://fonts.googleapis.com/css2?family=Inter:wght@300;400;500;600;700&family=Poppins:wght@400;500;600;700&display=swap" rel="stylesheet">
    
    <style>
        :root {
            --bs-primary: #4f46e5;
            --bs-primary-rgb: 79, 70, 229;
            --bs-secondary: #6b7280;
            --bs-success: #10b981;
            --bs-info: #06b6d4;
            --bs-warning: #f59e0b;
            --bs-danger: #ef4444;
            --bs-light: #f8fafc;
            --bs-dark: #1e293b;
            --gradient-primary: linear-gradient(135deg, #667eea 0%, #764ba2 100%);
            --gradient-secondary: linear-gradient(135deg, #f093fb 0%, #f5576c 100%);
            --gradient-success: linear-gradient(135deg, #4facfe 0%, #00f2fe 100%);
            --shadow-sm: 0 1px 2px 0 rgba(0, 0, 0, 0.05);
            --shadow: 0 1px 3px 0 rgba(0, 0, 0, 0.1), 0 1px 2px 0 rgba(0, 0, 0, 0.06);
            --shadow-md: 0 4px 6px -1px rgba(0, 0, 0, 0.1), 0 2px 4px -1px rgba(0, 0, 0, 0.06);
            --shadow-lg: 0 10px 15px -3px rgba(0, 0, 0, 0.1), 0 4px 6px -2px rgba(0, 0, 0, 0.05);
            --shadow-xl: 0 20px 25px -5px rgba(0, 0, 0, 0.1), 0 10px 10px -5px rgba(0, 0, 0, 0.04);
        }

        * {
            margin: 0;
            padding: 0;
            box-sizing: border-box;
        }

        body {
            font-family: 'Inter', sans-serif;
            background: var(--gradient-primary);
            min-height: 100vh;
            position: relative;
            overflow-x: hidden;
        }

        /* Enhanced background with animated elements */
        body::before {
            content: '';
            position: fixed;
            top: 0;
            left: 0;
            width: 100%;
            height: 100%;
            background: 
                radial-gradient(circle at 20% 80%, rgba(120, 119, 198, 0.1) 0%, transparent 50%),
                radial-gradient(circle at 80% 20%, rgba(255, 119, 198, 0.1) 0%, transparent 50%),
                radial-gradient(circle at 40% 40%, rgba(120, 219, 226, 0.08) 0%, transparent 50%);
            animation: float 20s ease-in-out infinite;
            z-index: -1;
        }

        @keyframes float {
            0%, 100% { transform: translate(0px, 0px) rotate(0deg); }
            33% { transform: translate(30px, -50px) rotate(120deg); }
            66% { transform: translate(-20px, 20px) rotate(240deg); }
        }

        /* Professional card styling with Bootstrap integration */
        .dashboard-card {
            background: rgba(255, 255, 255, 0.95);
            backdrop-filter: blur(20px);
            border: 1px solid rgba(255, 255, 255, 0.2);
            border-radius: 20px;
            box-shadow: var(--shadow-xl);
            transition: all 0.3s cubic-bezier(0.4, 0, 0.2, 1);
        }

        .dashboard-card:hover {
            transform: translateY(-5px);
            box-shadow: 0 25px 50px -12px rgba(0, 0, 0, 0.15);
        }

        .header-card {
            background: linear-gradient(135deg, rgba(255, 255, 255, 0.95) 0%, rgba(255, 255, 255, 0.9) 100%);
            border-top: 4px solid var(--bs-primary);
        }

        /* Modern avatar design */
        .admin-avatar {
            width: 70px;
            height: 70px;
            background: var(--gradient-primary);
            border-radius: 50%;
            display: flex;
            align-items: center;
            justify-content: center;
            color: white;
            font-weight: 700;
            font-size: 1.5rem;
            box-shadow: var(--shadow-lg);
            border: 4px solid rgba(255, 255, 255, 0.3);
        }

        /* Enhanced typography */
        .display-title {
            font-family: 'Poppins', sans-serif;
            font-weight: 700;
            background: linear-gradient(135deg, var(--bs-primary), #7c3aed);
            -webkit-background-clip: text;
            -webkit-text-fill-color: transparent;
            background-clip: text;
        }

        .section-title {
            font-family: 'Poppins', sans-serif;
            font-weight: 600;
            color: var(--bs-dark);
            display: flex;
            align-items: center;
            gap: 0.75rem;
            margin-bottom: 1.5rem;
        }

        .section-icon {
            width: 40px;
            height: 40px;
            background: var(--gradient-primary);
            border-radius: 12px;
            display: flex;
            align-items: center;
            justify-content: center;
            color: white;
            font-size: 1.1rem;
            box-shadow: var(--shadow-md);
        }

        /* Professional action buttons with Bootstrap styling */
        .action-btn {
            background: rgba(255, 255, 255, 0.9);
            border: 2px solid rgba(79, 70, 229, 0.1);
            border-radius: 16px;
            padding: 1.25rem;
            text-decoration: none;
            color: var(--bs-dark);
            font-weight: 500;
            transition: all 0.3s cubic-bezier(0.4, 0, 0.2, 1);
            position: relative;
            overflow: hidden;
            display: flex;
            align-items: center;
            gap: 1rem;
            box-shadow: var(--shadow-sm);
        }

        .action-btn:hover {
            background: var(--bs-primary);
            color: white;
            border-color: var(--bs-primary);
            transform: translateY(-3px);
            box-shadow: var(--shadow-lg);
            text-decoration: none;
        }

        .action-btn::before {
            content: '';
            position: absolute;
            top: 0;
            left: -100%;
            width: 100%;
            height: 100%;
            background: linear-gradient(90deg, transparent, rgba(255, 255, 255, 0.2), transparent);
            transition: left 0.5s;
        }

        .action-btn:hover::before {
            left: 100%;
        }

        .btn-icon {
            width: 45px;
            height: 45px;
            background: rgba(79, 70, 229, 0.1);
            border-radius: 12px;
            display: flex;
            align-items: center;
            justify-content: center;
            font-size: 1.2rem;
            transition: all 0.3s ease;
            flex-shrink: 0;
        }

        .action-btn:hover .btn-icon {
            background: rgba(255, 255, 255, 0.2);
            transform: scale(1.1);
        }

        /* Featured section with gradient styling */
        .featured-btn {
            background: var(--gradient-primary);
            color: white;
            border: none;
            box-shadow: var(--shadow-lg);
        }

        .featured-btn:hover {
            background: linear-gradient(135deg, #5a67d8 0%, #6b46c1 100%);
            transform: translateY(-4px) scale(1.02);
        }

        .featured-btn .btn-icon {
            background: rgba(255, 255, 255, 0.2);
        }

        /* Stats cards styling */
        .stat-card {
            background: rgba(255, 255, 255, 0.1);
            border: 1px solid rgba(255, 255, 255, 0.2);
            border-radius: 16px;
            padding: 1.5rem;
            text-align: center;
            backdrop-filter: blur(10px);
        }

        .stat-value {
            font-size: 1.75rem;
            font-weight: 700;
            color: var(--bs-primary);
            margin-bottom: 0.5rem;
        }

        .stat-label {
            font-size: 0.875rem;
            text-transform: uppercase;
            letter-spacing: 0.05em;
            color: rgba(255, 255, 255, 0.8);
            font-weight: 500;
        }

        /* Professional logout button */
        .logout-btn {
            background: linear-gradient(135deg, var(--bs-danger), #dc2626);
            border: none;
            border-radius: 12px;
            padding: 0.875rem 2.5rem;
            color: white;
            font-weight: 600;
            font-size: 1rem;
            box-shadow: var(--shadow-md);
            transition: all 0.3s cubic-bezier(0.4, 0, 0.2, 1);
        }

        .logout-btn:hover {
            background: linear-gradient(135deg, #dc2626, #b91c1c);
            transform: translateY(-2px);
            box-shadow: var(--shadow-lg);
            color: white;
        }

        /* Responsive improvements */
        @media (max-width: 768px) {
            .admin-avatar {
                width: 60px;
                height: 60px;
                font-size: 1.25rem;
            }
            
            .display-title {
                font-size: 1.75rem;
            }
            
            .action-btn {
                padding: 1rem;
            }
            
            .btn-icon {
                width: 40px;
                height: 40px;
            }
        }

        /* Loading and animation states */
        .loading {
            opacity: 0.7;
            pointer-events: none;
        }

        @keyframes pulse {
            0%, 100% { opacity: 1; }
            50% { opacity: 0.7; }
        }

        .pulse {
            animation: pulse 2s infinite;
        }
    </style>
</head>
<body>
    <!-- Bootstrap container with improved structure -->
    <div class="container-fluid py-4">
        <div class="row justify-content-center">
            <div class="col-12 col-xl-10">
                
                <!-- Header Section -->
                <div class="dashboard-card header-card mb-4">
                    <div class="card-body p-4">
                        <div class="row align-items-center">
                            <div class="col-md-8">
                                <div class="d-flex align-items-center">
                                    <div class="admin-avatar me-4">
                                        <?php echo strtoupper(substr($admin_name, 0, 1)); ?>
                                    </div>
                                    <div>
                                        <h1 class="display-title display-6 mb-1">Admin Dashboard</h1>
                                        <p class="text-muted mb-0 fs-5">Welcome back, <strong><?php echo $admin_name; ?></strong>!</p>
                                    </div>
                                </div>
                            </div>
                            <div class="col-md-4">
                                <div class="row g-3">
                                    <div class="col-6">
                                        <div class="stat-card">
                                            <div class="stat-value" id="current-time"></div>
                                            <div class="stat-label">Current Time</div>
                                        </div>
                                    </div>
                                    <div class="col-6">
                                        <div class="stat-card">
                                            <div class="stat-value">
                                                <i class="bi bi-circle-fill text-success"></i> Online
                                            </div>
                                            <div class="stat-label">Status</div>
                                        </div>
                                    </div>
                                </div>
                            </div>
                        </div>
                    </div>
                </div>

                <!-- Featured Section -->
                <div class="dashboard-card mb-4">
                    <div class="card-body p-4">
                        <h2 class="section-title">
                            <div class="section-icon">
                                <i class="bi bi-lightning-charge"></i>
                            </div>
                            Quick Access - Trip Management
                        </h2>
                        <div class="row">
                            <div class="col-12">
                                <button class="action-btn featured-btn w-100" onclick="location.href='view_trip_stop_times.php'">
                                    <div class="btn-icon">
                                        <i class="bi bi-clock"></i>
                                    </div>
                                    <div>
                                        <div class="fw-semibold">View Trip Stop Times</div>
                                        <small class="opacity-75">Monitor and manage trip schedules</small>
                                    </div>
                                </button>
                            </div>
                        </div>
                    </div>
                </div>

                <!-- Core Entities Section -->
                <div class="dashboard-card mb-4">
                    <div class="card-body p-4">
                        <h2 class="section-title">
                            <div class="section-icon">
                                <i class="bi bi-building"></i>
                            </div>
                            Core Entities Management
                        </h2>
                        <div class="row g-3">
                            <div class="col-md-4">
                                <button class="action-btn w-100" onclick="location.href='view_companies.php'">
                                    <div class="btn-icon">
                                        <i class="bi bi-building"></i>
                                    </div>
                                    <div class="text-start">
                                        <div class="fw-semibold">Companies</div>
                                        <small class="text-muted">Manage transport companies</small>
                                    </div>
                                </button>
                            </div>
                            <div class="col-md-4">
                                <button class="action-btn w-100" onclick="location.href='view_cars.php'">
                                    <div class="btn-icon">
                                        <i class="bi bi-car-front"></i>
                                    </div>
                                    <div class="text-start">
                                        <div class="fw-semibold">Vehicles</div>
                                        <small class="text-muted">Fleet management</small>
                                    </div>
                                </button>
                            </div>
                            <div class="col-md-4">
                                <button class="action-btn w-100" onclick="location.href='view_drivers.php'">
                                    <div class="btn-icon">
                                        <i class="bi bi-person-badge"></i>
                                    </div>
                                    <div class="text-start">
                                        <div class="fw-semibold">Drivers</div>
                                        <small class="text-muted">Driver profiles & assignments</small>
                                    </div>
                                </button>
                            </div>
                        </div>
                    </div>
                </div>

                <!-- Network Operations Section -->
                <div class="dashboard-card mb-4">
                    <div class="card-body p-4">
                        <h2 class="section-title">
                            <div class="section-icon">
                                <i class="bi bi-map"></i>
                            </div>
                            Network & Operations
                        </h2>
                        <div class="row g-3">
                            <div class="col-md-6 col-lg-3">
                                <button class="action-btn w-100" onclick="location.href='view_stops.php'">
                                    <div class="btn-icon">
                                        <i class="bi bi-geo-alt"></i>
                                    </div>
                                    <div class="text-start">
                                        <div class="fw-semibold">Stops</div>
                                        <small class="text-muted">Bus stop locations</small>
                                    </div>
                                </button>
                            </div>
                            <div class="col-md-6 col-lg-3">
                                <button class="action-btn w-100" onclick="location.href='view_routes.php'">
                                    <div class="btn-icon">
                                        <i class="bi bi-signpost-2"></i>
                                    </div>
                                    <div class="text-start">
                                        <div class="fw-semibold">Routes</div>
                                        <small class="text-muted">Route planning</small>
                                    </div>
                                </button>
                            </div>
                            <div class="col-md-6 col-lg-3">
                                <button class="action-btn w-100" onclick="location.href='view_route_stops.php'">
                                    <div class="btn-icon">
                                        <i class="bi bi-pin-map"></i>
                                    </div>
                                    <div class="text-start">
                                        <div class="fw-semibold">Route Stops</div>
                                        <small class="text-muted">Stop assignments</small>
                                    </div>
                                </button>
                            </div>
                            <div class="col-md-6 col-lg-3">
                                <button class="action-btn w-100" onclick="location.href='view_trips.php'">
                                    <div class="btn-icon">
                                        <i class="bi bi-bus-front"></i>
                                    </div>
                                    <div class="text-start">
                                        <div class="fw-semibold">Trips</div>
                                        <small class="text-muted">Trip scheduling</small>
                                    </div>
                                </button>
                            </div>
                        </div>
                    </div>
                </div>

                <!-- Scheduling & Bookings Section -->
                <div class="dashboard-card mb-4">
                    <div class="card-body p-4">
                        <h2 class="section-title">
                            <div class="section-icon">
                                <i class="bi bi-calendar-check"></i>
                            </div>
                            Scheduling & Bookings
                        </h2>
                        <div class="row g-3">
                            <div class="col-md-4">
                                <button class="action-btn w-100" onclick="location.href='view_daily_schedules.php'">
                                    <div class="btn-icon">
                                        <i class="bi bi-calendar3"></i>
                                    </div>
                                    <div class="text-start">
                                        <div class="fw-semibold">Daily Schedules</div>
                                        <small class="text-muted">Schedule management</small>
                                    </div>
                                </button>
                            </div>
                            <div class="col-md-4">
                                <button class="action-btn w-100" onclick="location.href='view_destination_prices.php'">
                                    <div class="btn-icon">
                                        <i class="bi bi-currency-dollar"></i>
                                    </div>
                                    <div class="text-start">
                                        <div class="fw-semibold">Pricing</div>
                                        <small class="text-muted">Destination prices</small>
                                    </div>
                                </button>
                            </div>
                            <div class="col-md-4">
                                <button class="action-btn w-100" onclick="location.href='view_tickets.php'">
                                    <div class="btn-icon">
                                        <i class="bi bi-ticket-perforated"></i>
                                    </div>
                                    <div class="text-start">
                                        <div class="fw-semibold">Bookings</div>
                                        <small class="text-muted">Ticket requests</small>
                                    </div>
                                </button>
                            </div>
                        </div>
                    </div>
                </div>

                <!-- Logout Section -->
                <div class="text-center mt-5">
                    <form action="admin_logout.php" method="post" class="d-inline">
                        <button type="submit" class="btn logout-btn" onclick="return confirmLogout()">
                            <i class="bi bi-box-arrow-right me-2"></i>
                            Logout
                        </button>
                    </form>
                </div>

            </div>
        </div>
    </div>

    <!-- Added Bootstrap JS and enhanced JavaScript -->
    <script src="https://cdn.jsdelivr.net/npm/bootstrap@5.3.2/dist/js/bootstrap.bundle.min.js"></script>
    <script>
        // Update current time
        function updateTime() {
            const now = new Date();
            const timeString = now.toLocaleTimeString('en-US', { 
                hour12: false,
                hour: '2-digit', 
                minute: '2-digit'
            });
            document.getElementById('current-time').textContent = timeString;
        }

        // Update time immediately and then every minute
        updateTime();
        setInterval(updateTime, 60000);

        function confirmLogout() {
            return confirm("Are you sure you want to leave the system?");
        }

        // Client-side prevention for back/forward (UX enhancement, not security)
        if (performance && performance.navigation.type === performance.navigation.TYPE_BACK_FORWARD) {
            location.reload(true);
        }

        // Enhanced button interactions
        document.querySelectorAll('.action-btn').forEach(button => {
            button.addEventListener('click', function() {
                if (this.onclick) {
                    this.classList.add('loading');
                    setTimeout(() => {
                        this.classList.remove('loading');
                    }, 1000);
                }
            });
        });

        // Add smooth scroll behavior
        document.documentElement.style.scrollBehavior = 'smooth';

        // Add loading animation to page
        window.addEventListener('load', function() {
            document.body.style.opacity = '0';
            document.body.style.transition = 'opacity 0.3s ease-in-out';
            setTimeout(() => {
                document.body.style.opacity = '1';
            }, 100);
        });
    </script>
</body>
</html>
