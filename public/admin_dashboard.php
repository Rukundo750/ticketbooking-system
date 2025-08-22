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
    <link rel="preconnect" href="https://fonts.googleapis.com">
    <link rel="preconnect" href="https://fonts.gstatic.com" crossorigin>
    <link href="https://fonts.googleapis.com/css2?family=Inter:wght@300;400;500;600;700&family=Space+Grotesk:wght@600;700&display=swap" rel="stylesheet">
    <style>
        :root {
            --primary: #2563eb;
            --primary-dark: #1d4ed8;
            --secondary: #64748b;
            --accent: #f59e0b;
            --success: #10b981;
            --warning: #f59e0b;
            --error: #ef4444;
            --background: #f8fafc;
            --surface: #ffffff;
            --surface-elevated: #ffffff;
            --text-primary: #0f172a;
            --text-secondary: #64748b;
            --text-muted: #94a3b8;
            --border: #e2e8f0;
            --border-light: #f1f5f9;
            --shadow-sm: 0 1px 2px 0 rgba(0, 0, 0, 0.05);
            --shadow-md: 0 4px 6px -1px rgba(0, 0, 0, 0.1), 0 2px 4px -1px rgba(0, 0, 0, 0.06);
            --shadow-lg: 0 10px 15px -3px rgba(0, 0, 0, 0.1), 0 4px 6px -2px rgba(0, 0, 0, 0.05);
            --shadow-xl: 0 20px 25px -5px rgba(0, 0, 0, 0.1), 0 10px 10px -5px rgba(0, 0, 0, 0.04);
            --radius-sm: 6px;
            --radius: 8px;
            --radius-md: 12px;
            --radius-lg: 16px;
            --radius-xl: 24px;
            --font-sans: 'Inter', system-ui, -apple-system, sans-serif;
            --font-display: 'Space Grotesk', system-ui, sans-serif;
        }

        *, *::before, *::after {
            box-sizing: border-box;
            margin: 0;
            padding: 0;
        }

        body {
            font-family: var(--font-sans);
            background: linear-gradient(135deg, #667eea 0%, #764ba2 100%);
            min-height: 100vh;
            color: var(--text-primary);
            line-height: 1.6;
            -webkit-font-smoothing: antialiased;
            -moz-osx-font-smoothing: grayscale;
            padding: 2rem 1rem;
            position: relative;
            overflow-x: hidden;
        }

        /* Animated background elements */
        body::before {
            content: '';
            position: fixed;
            top: -50%;
            left: -50%;
            width: 200%;
            height: 200%;
            background: 
                radial-gradient(circle at 20% 80%, rgba(120, 119, 198, 0.15) 0%, transparent 50%),
                radial-gradient(circle at 80% 20%, rgba(255, 119, 198, 0.15) 0%, transparent 50%),
                radial-gradient(circle at 40% 40%, rgba(120, 219, 226, 0.1) 0%, transparent 50%);
            animation: float 20s ease-in-out infinite;
            z-index: -1;
        }

        @keyframes float {
            0%, 100% { transform: translate(0px, 0px) rotate(0deg); }
            33% { transform: translate(30px, -50px) rotate(120deg); }
            66% { transform: translate(-20px, 20px) rotate(240deg); }
        }

        .dashboard-container {
            max-width: 1400px;
            margin: 0 auto;
            padding: 0;
        }

        .header-section {
            background: var(--surface);
            border-radius: var(--radius-xl);
            padding: 2rem;
            margin-bottom: 2rem;
            box-shadow: var(--shadow-lg);
            backdrop-filter: blur(10px);
            border: 1px solid rgba(255, 255, 255, 0.2);
            position: relative;
            overflow: hidden;
        }

        .header-section::before {
            content: '';
            position: absolute;
            top: 0;
            left: 0;
            right: 0;
            height: 4px;
            background: linear-gradient(90deg, var(--primary), var(--accent), var(--success));
            border-radius: var(--radius-xl) var(--radius-xl) 0 0;
        }

        .header-content {
            display: flex;
            align-items: center;
            justify-content: space-between;
            flex-wrap: wrap;
            gap: 1rem;
        }

        .welcome-section {
            display: flex;
            align-items: center;
            gap: 1rem;
        }

        .admin-avatar {
            width: 3.5rem;
            height: 3.5rem;
            background: linear-gradient(135deg, var(--primary), var(--accent));
            border-radius: 50%;
            display: flex;
            align-items: center;
            justify-content: center;
            color: white;
            font-weight: 700;
            font-size: 1.25rem;
            box-shadow: var(--shadow-md);
        }

        .welcome-text h1 {
            font-family: var(--font-display);
            font-size: 2rem;
            font-weight: 700;
            color: var(--text-primary);
            margin-bottom: 0.25rem;
        }

        .welcome-text p {
            color: var(--text-secondary);
            font-size: 1rem;
        }

        .header-stats {
            display: flex;
            gap: 2rem;
            align-items: center;
        }

        .stat-item {
            text-align: center;
        }

        .stat-value {
            font-size: 1.5rem;
            font-weight: 700;
            color: var(--primary);
        }

        .stat-label {
            font-size: 0.75rem;
            text-transform: uppercase;
            letter-spacing: 0.05em;
            color: var(--text-muted);
            margin-top: 0.25rem;
        }

        .main-content {
            display: grid;
            gap: 2rem;
        }

        .section-card {
            background: var(--surface);
            border-radius: var(--radius-lg);
            padding: 1.5rem;
            box-shadow: var(--shadow-md);
            border: 1px solid var(--border-light);
            backdrop-filter: blur(10px);
            transition: all 0.3s cubic-bezier(0.4, 0, 0.2, 1);
        }

        .section-card:hover {
            transform: translateY(-4px);
            box-shadow: var(--shadow-xl);
            border-color: rgba(37, 99, 235, 0.2);
        }

        .section-title {
            font-family: var(--font-display);
            font-size: 1.25rem;
            font-weight: 600;
            color: var(--text-primary);
            margin-bottom: 1rem;
            display: flex;
            align-items: center;
            gap: 0.5rem;
        }

        .section-icon {
            width: 1.5rem;
            height: 1.5rem;
            background: linear-gradient(135deg, var(--primary), var(--accent));
            border-radius: var(--radius-sm);
            display: flex;
            align-items: center;
            justify-content: center;
            color: white;
            font-size: 0.75rem;
        }

        .button-grid {
            display: grid;
            grid-template-columns: repeat(auto-fit, minmax(280px, 1fr));
            gap: 1rem;
        }

        .action-button {
            display: flex;
            align-items: center;
            gap: 0.75rem;
            padding: 1rem 1.25rem;
            background: var(--surface-elevated);
            border: 2px solid var(--border);
            border-radius: var(--radius-md);
            color: var(--text-primary);
            text-decoration: none;
            font-weight: 500;
            font-size: 0.9rem;
            transition: all 0.3s cubic-bezier(0.4, 0, 0.2, 1);
            cursor: pointer;
            position: relative;
            overflow: hidden;
        }

        .action-button:hover {
            border-color: var(--primary);
            background: var(--primary);
            color: white;
            transform: translateY(-2px);
            box-shadow: var(--shadow-lg);
        }

        .action-button::before {
            content: '';
            position: absolute;
            top: 0;
            left: -100%;
            width: 100%;
            height: 100%;
            background: linear-gradient(90deg, transparent, rgba(255, 255, 255, 0.2), transparent);
            transition: left 0.5s;
        }

        .action-button:hover::before {
            left: 100%;
        }

        .button-icon {
            width: 1.25rem;
            height: 1.25rem;
            background: var(--primary);
            border-radius: var(--radius-sm);
            display: flex;
            align-items: center;
            justify-content: center;
            color: white;
            font-size: 0.7rem;
            transition: background-color 0.3s ease;
        }

        .action-button:hover .button-icon {
            background: rgba(255, 255, 255, 0.2);
        }

        .featured-section {
            grid-column: 1 / -1;
        }

        .featured-section .button-grid {
            grid-template-columns: repeat(auto-fit, minmax(320px, 1fr));
        }

        .featured-section .action-button {
            padding: 1.5rem;
            font-size: 1rem;
            background: linear-gradient(135deg, #667eea 0%, #764ba2 100%);
            color: white;
            border: none;
        }

        .featured-section .action-button:hover {
            background: linear-gradient(135deg, #5a67d8 0%, #6b46c1 100%);
            transform: translateY(-4px) scale(1.02);
        }

        .featured-section .button-icon {
            background: rgba(255, 255, 255, 0.2);
        }

        .logout-section {
            margin-top: 3rem;
            text-align: center;
        }

        .logout-button {
            background: linear-gradient(135deg, var(--error), #dc2626);
            color: white;
            border: none;
            padding: 0.875rem 2rem;
            border-radius: var(--radius-md);
            font-weight: 600;
            font-size: 0.95rem;
            cursor: pointer;
            transition: all 0.3s cubic-bezier(0.4, 0, 0.2, 1);
            box-shadow: var(--shadow-md);
        }

        .logout-button:hover {
            background: linear-gradient(135deg, #dc2626, #b91c1c);
            transform: translateY(-2px);
            box-shadow: var(--shadow-lg);
        }

        /* Responsive design */
        @media (max-width: 768px) {
            body {
                padding: 1rem;
            }

            .header-content {
                flex-direction: column;
                text-align: center;
            }

            .header-stats {
                flex-wrap: wrap;
                justify-content: center;
                gap: 1rem;
            }

            .welcome-text h1 {
                font-size: 1.5rem;
            }

            .button-grid {
                grid-template-columns: 1fr;
            }

            .featured-section .button-grid {
                grid-template-columns: 1fr;
            }
        }

        @media (max-width: 480px) {
            .header-section {
                padding: 1.5rem;
            }

            .section-card {
                padding: 1rem;
            }

            .action-button {
                padding: 0.875rem 1rem;
            }

            .featured-section .action-button {
                padding: 1.25rem;
            }
        }

        /* Loading animation */
        .loading {
            opacity: 0.7;
            pointer-events: none;
        }

        /* Success animation for clicks */
        @keyframes ripple {
            from {
                transform: scale(0);
                opacity: 1;
            }
            to {
                transform: scale(4);
                opacity: 0;
            }
        }

        .action-button::after {
            content: '';
            position: absolute;
            border-radius: 50%;
            background: rgba(255, 255, 255, 0.6);
            width: 100px;
            height: 100px;
            margin-left: -50px;
            margin-top: -50px;
            animation: ripple 0.6s;
            opacity: 0;
            pointer-events: none;
        }

        .action-button:active::after {
            opacity: 1;
            transform: scale(0);
            transition: 0s;
        }
    </style>
</head>
<body>
    <div class="dashboard-container">
        <!-- Header Section -->
        <div class="header-section">
            <div class="header-content">
                <div class="welcome-section">
                    <div class="admin-avatar">
                        <?php echo strtoupper(substr($admin_name, 0, 1)); ?>
                    </div>
                    <div class="welcome-text">
                        <h1>Admin Dashboard</h1>
                        <p>Welcome back, <?php echo $admin_name; ?>!</p>
                    </div>
                </div>
                <div class="header-stats">
                    <div class="stat-item">
                        <div class="stat-value" id="current-time"></div>
                        <div class="stat-label">Current Time</div>
                    </div>
                    <div class="stat-item">
                        <div class="stat-value">Online</div>
                        <div class="stat-label">Status</div>
                    </div>
                </div>
            </div>
        </div>

        <div class="main-content">
            <!-- Featured Section -->
            <div class="section-card featured-section">
                <div class="section-title">
                    <div class="section-icon">⚡</div>
                    Quick Access - Trip Management
                </div>
                <div class="button-grid">
                    <button class="action-button" onclick="location.href='view_trip_stop_times.php'">
                        <div class="button-icon">🕐</div>
                        View Trip Stop Times
                    </button>
                </div>
            </div>

            <!-- Core Entities Section -->
            <div class="section-card">
                <div class="section-title">
                    <div class="section-icon">🏢</div>
                    Core Entities Management
                </div>
                <div class="button-grid">
                    <button class="action-button" onclick="location.href='view_companies.php'">
                        <div class="button-icon">🏢</div>
                        View Companies
                    </button>
                    <button class="action-button" onclick="location.href='view_cars.php'">
                        <div class="button-icon">🚗</div>
                        View Cars
                    </button>
                    <button class="action-button" onclick="location.href='view_drivers.php'">
                        <div class="button-icon">👨‍💼</div>
                        View Drivers
                    </button>
                </div>
            </div>

            <!-- Network Operations Section -->
            <div class="section-card">
                <div class="section-title">
                    <div class="section-icon">🗺️</div>
                    Network & Operations
                </div>
                <div class="button-grid">
                    <button class="action-button" onclick="location.href='view_stops.php'">
                        <div class="button-icon">🚏</div>
                        View Stops
                    </button>
                    <button class="action-button" onclick="location.href='view_routes.php'">
                        <div class="button-icon">🛤️</div>
                        View Routes
                    </button>
                    <button class="action-button" onclick="location.href='view_route_stops.php'">
                        <div class="button-icon">📍</div>
                        View Route Stops
                    </button>
                    <button class="action-button" onclick="location.href='view_trips.php'">
                        <div class="button-icon">🚌</div>
                        View Trips
                    </button>
                </div>
            </div>

            <!-- Scheduling & Bookings Section -->
            <div class="section-card">
                <div class="section-title">
                    <div class="section-icon">📅</div>
                    Scheduling & Bookings
                </div>
                <div class="button-grid">
                    <button class="action-button" onclick="location.href='view_daily_schedules.php'">
                        <div class="button-icon">📅</div>
                        View Daily Schedules
                    </button>
                    <button class="action-button" onclick="location.href='view_destination_prices.php'">
                        <div class="button-icon">💰</div>
                        View Destination Prices
                    </button>
                    <button class="action-button" onclick="location.href='view_tickets.php'">
                        <div class="button-icon">🎫</div>
                        View Ticket Booking Requests
                    </button>
                </div>
            </div>
        </div>

        <!-- Logout Section -->
        <div class="logout-section">
            <form action="admin_logout.php" method="post">
                <button type="submit" class="logout-button" onclick="return confirmLogout()">
                    🚪 Logout
                </button>
            </form>
        </div>
    </div>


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
        // This forces a full page reload if accessed via browser history,
        // ensuring the PHP session checks are always performed.
        if (performance && performance.navigation.type === performance.navigation.TYPE_BACK_FORWARD) {
            location.reload(true);
        }

        // Add click animations to buttons
        document.querySelectorAll('.action-button').forEach(button => {
            button.addEventListener('click', function(e) {
                // Create ripple effect
                const ripple = document.createElement('span');
                const rect = this.getBoundingClientRect();
                const size = Math.max(rect.height, rect.width);
                const x = e.clientX - rect.left - size / 2;
                const y = e.clientY - rect.top - size / 2;
                
                ripple.style.width = ripple.style.height = size + 'px';
                ripple.style.left = x + 'px';
                ripple.style.top = y + 'px';
                ripple.classList.add('ripple');
                
                this.appendChild(ripple);
                
                setTimeout(() => {
                    ripple.remove();
                }, 600);
            });
        });

        // Add loading state to buttons when clicked
        document.querySelectorAll('.action-button').forEach(button => {
            button.addEventListener('click', function() {
                if (this.onclick) {
                    this.classList.add('loading');
                    setTimeout(() => {
                        this.classList.remove('loading');
                    }, 1000);
                }
            });
        });
    </script>
</body>
</html>