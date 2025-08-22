<?php
// Ensure session_start() is only called once and at the very beginning
// Always set session cookie parameters for security best practices
if (session_status() == PHP_SESSION_NONE) {
    session_set_cookie_params([
        'lifetime' => 0, // Session cookie lives until browser is closed
        'path' => '/', // Available across the entire domain
        'domain' => $_SERVER['HTTP_HOST'], // Restrict to current domain
        'secure' => isset($_SERVER['HTTPS']) && $_SERVER['HTTPS'] === 'on', // Only send over HTTPS if applicable
        'httponly' => true, // Prevent JavaScript access to session cookie
        'samesite' => 'Lax' // Mitigate CSRF attacks
    ]);
    session_start();
}

// Set HTTP headers to prevent caching, crucial for dynamic interfaces
header("Cache-Control: no-store, no-cache, must-revalidate, max-age=0");
header("Cache-Control: post-check=0, pre-check=0", false);
header("Pragma: no-cache");
header("Expires: 0");

// Include database configuration
// Adjust the path as per your project structure
require_once '../config/database.php'; // Ensure this path is correct for your setup

// Set default timezone for date functions to Rwanda's timezone (Central Africa Time)
date_default_timezone_set('Africa/Kigali');

// --- Helper Functions ---

/**
 * Fetches all available routes that have at least one stop.
 * @param PDO $pdo The PDO database connection object.
 * @return array An array of route records.
 */
function getAllRoutesForSelection(PDO $pdo): array {
    $stmt = $pdo->prepare("SELECT DISTINCT r.id, r.name FROM routes r JOIN route_stops rs ON r.id = rs.route_id ORDER BY r.name ASC");
    $stmt->execute();
    return $stmt->fetchAll(PDO::FETCH_ASSOC);
}

/**
 * Fetches all stops for a given route.
 * @param PDO $pdo The PDO database connection object.
 * @param int $routeId The ID of the route.
 * @return array An array of stop records.
 */
function getAllStopsForRoute(PDO $pdo, int $routeId): array {
    $stmt = $pdo->prepare("
        SELECT rs.stop_id, s.name AS stop_name, rs.stop_order
        FROM route_stops rs
        JOIN stops s ON rs.stop_id = s.id
        WHERE rs.route_id = ?
        ORDER BY rs.stop_order ASC
    ");
    $stmt->execute([$routeId]);
    return $stmt->fetchAll(PDO::FETCH_ASSOC);
}

/**
 * Fetches passengers for a given car plate number, route, date, and specific drop-off stop.
 * @param PDO $pdo The PDO database connection object.
 * @param string $carPlateNumber The plate number of the car (from tickets table).
 * @param int $routeId The ID of the route (from trips table).
 * @param string $date The date of the trip (Y-m-d).
 * @param int $dropoffStopId The ID of the drop-off stop to filter by.
 * @return array An array of passenger records.
 */
function getPassengersForStop(PDO $pdo, string $carPlateNumber, int $routeId, string $date, int $dropoffStopId): array {
    // Updated query to handle both date-only and datetime comparisons
    $sql = "
        SELECT t.id, t.fullname, t.phone, t.ticket_price, t.seat_number, t.user_id, t.departure_time, t.boarding_stop_id, t.dropoff_stop_id, t.trip_id,
               s_boarding.name AS boarding_stop_name,
               s_dropoff.name AS dropoff_stop_name
        FROM tickets t
        LEFT JOIN trips tr ON t.trip_id = tr.id
        JOIN stops s_boarding ON t.boarding_stop_id = s_boarding.id
        JOIN stops s_dropoff ON t.dropoff_stop_id = s_dropoff.id
        WHERE t.plate_number = ?
          AND (tr.route_id = ? OR tr.route_id IS NULL)
          AND t.status = 'Pending'
          AND (DATE(t.created_at) = ? OR DATE(t.departure_time) = ? OR ? = CURDATE())
          AND t.dropoff_stop_id = ?
        ORDER BY t.departure_time ASC, t.seat_number ASC
    ";
    
    $stmt = $pdo->prepare($sql);
    $stmt->execute([$carPlateNumber, $routeId, $date, $date, $date, $dropoffStopId]);
    return $stmt->fetchAll(PDO::FETCH_ASSOC);
}

/**
 * Updates trip information with the last stop and time when driver confirms arrival.
 * @param PDO $pdo The PDO database connection object.
 * @param string $carPlateNumber The plate number of the car.
 * @param int $routeId The ID of the route.
 * @param int $stopId The ID of the selected stop.
 * @param int $driverId The ID of the driver.
 * @return bool Success status
 */
function updateTripStopInfo(PDO $pdo, string $carPlateNumber, int $routeId, int $stopId, int $driverId): bool {
    try {
        $now = date('Y-m-d H:i:s');
        
        // First, get the car_id from the cars table using plate_number
        $stmt = $pdo->prepare("SELECT id FROM cars WHERE plate_number = ?");
        $stmt->execute([$carPlateNumber]);
        $carId = $stmt->fetchColumn();
        
        if (!$carId) {
            error_log("Car not found for plate number: " . $carPlateNumber);
            return false;
        }
        
        // Debug: Check if trip exists with different conditions
        $debug_stmt = $pdo->prepare("
            SELECT id, car_id, route_id, driver_id, departure_time, is_active, trip_status 
            FROM trips 
            WHERE car_id = ? AND route_id = ? AND driver_id = ?
            ORDER BY created_at DESC LIMIT 5
        ");
        $debug_stmt->execute([$carId, $routeId, $driverId]);
        $debug_trips = $debug_stmt->fetchAll(PDO::FETCH_ASSOC);
        error_log("Debug - Found trips for car_id: {$carId}, route_id: {$routeId}, driver_id: {$driverId}: " . json_encode($debug_trips));
        
        // Try to update existing trip first (today's active trip)
        $stmt = $pdo->prepare("
            UPDATE trips 
            SET last_stop_id = ?, 
                last_stop_time = ?, 
                updated_at = ?,
                trip_status = 'in_progress'
            WHERE car_id = ? 
              AND route_id = ? 
              AND driver_id = ? 
              AND DATE(departure_time) = CURDATE()
              AND is_active = 1
        ");
        
        $result = $stmt->execute([$stopId, $now, $now, $carId, $routeId, $driverId]);
        
        if ($result && $stmt->rowCount() > 0) {
            error_log("Trip updated successfully for car_id: {$carId}, route_id: {$routeId}, driver_id: {$driverId}, stop_id: {$stopId}");
            return true;
        } else {
            // If no active trip found for today, try to update the most recent trip
            error_log("No active trip found for today. Attempting to update most recent trip.");
            
            $stmt2 = $pdo->prepare("
                UPDATE trips 
                SET last_stop_id = ?, 
                    last_stop_time = ?, 
                    updated_at = ?,
                    trip_status = 'in_progress'
                WHERE car_id = ? 
                  AND route_id = ? 
                  AND driver_id = ?
                ORDER BY created_at DESC 
                LIMIT 1
            ");
            
            $result2 = $stmt2->execute([$stopId, $now, $now, $carId, $routeId, $driverId]);
            
            if ($result2 && $stmt2->rowCount() > 0) {
                error_log("Updated most recent trip for car_id: {$carId}, route_id: {$routeId}, driver_id: {$driverId}, stop_id: {$stopId}");
                return true;
            } else {
                // Create new trip if none exists
                error_log("Creating new trip for car_id: {$carId}, route_id: {$routeId}, driver_id: {$driverId}");
                
                $stmt3 = $pdo->prepare("
                    INSERT INTO trips (car_id, route_id, driver_id, departure_time, last_stop_id, last_stop_time, trip_status, is_active, created_at, updated_at)
                    VALUES (?, ?, ?, ?, ?, ?, 'in_progress', 1, ?, ?)
                ");
                
                $result3 = $stmt3->execute([$carId, $routeId, $driverId, $now, $stopId, $now, $now, $now]);
                
                if ($result3) {
                    error_log("New trip created for car_id: {$carId}, route_id: {$routeId}, driver_id: {$driverId}, stop_id: {$stopId}");
                    return true;
                } else {
                    error_log("Failed to create new trip for car_id: {$carId}, route_id: {$routeId}, driver_id: {$driverId}");
                    return false;
                }
            }
        }
        
    } catch (PDOException $e) {
        error_log("Error updating trip stop info: " . $e->getMessage());
        return false;
    }
}

// --- Initialize Variables ---
$message = '';
$error_message = '';
$companies = [];
$cars = []; // Holds car and associated driver data for dropdowns
$all_routes_for_selection = [];
$all_stops_data = []; // All stops for the selected route
$passengers_for_stop = []; // Passengers for the selected stop
$fixed_schedule_date = date('Y-m-d'); // Today's date for trip lookup

// Check for and display session messages from previous requests, then clear them
if (isset($_SESSION['message'])) {
    $message = $_SESSION['message'];
    unset($_SESSION['message']);
}
if (isset($_SESSION['error_message'])) {
    $error_message = $_SESSION['error_message'];
    unset($_SESSION['error_message']);
}

try {
    // Fetch companies for the login form dropdown
    $stmt = $pdo->prepare("SELECT id, name FROM companies ORDER BY name ASC");
    $stmt->execute();
    $companies = $stmt->fetchAll(PDO::FETCH_ASSOC);

    // Fetch cars and their associated driver info for the login form dropdowns
    // Join cars with drivers on plate_number to get driver details for pre-filling
    $stmt = $pdo->prepare("SELECT c.id AS car_db_id, c.plate_number, c.company_id, d.name AS driver_name, d.license_number, d.email FROM cars c JOIN drivers d ON c.plate_number = d.plate_number");
    $stmt->execute();
    $cars = $stmt->fetchAll(PDO::FETCH_ASSOC);

    // If driver is logged in, fetch all routes for selection
    if (isset($_SESSION['is_driver']) && $_SESSION['is_driver']) {
        // Fetch all routes for driver to select from
        $all_routes_for_selection = getAllRoutesForSelection($pdo);
        
        // If a route is selected, fetch all stops for that route
        if (isset($_SESSION['selected_route_id'])) {
            $all_stops_data = getAllStopsForRoute($pdo, $_SESSION['selected_route_id']);
        }
    }

} catch (PDOException $e) {
    // Log the error for debugging, but show a user-friendly message
    error_log("Database error: " . $e->getMessage());
    die("A database error occurred. Please try again later. If the problem persists, contact support.");
}

// --- Handle POST Requests (Login, Logout, Trip Management) ---
if (!empty($_POST) && isset($_POST['action'])) {
    $action = $_POST['action'];

    switch ($action) {
        case 'verify_login': // This action now handles the full login verification
            $company_id = $_POST['company_id'] ?? null;
            $plate_number = $_POST['plate_number'] ?? null;
            $license_number = $_POST['license_number'] ?? null;
            $driver_name_input = $_POST['driver_name'] ?? null; // Renamed to avoid conflict with DB field
            $driver_email = $_POST['driver_email'] ?? null;
            $driver_password = $_POST['driver_password'] ?? null;

            if ($company_id && $plate_number && $license_number && $driver_name_input && $driver_email && $driver_password) {
                // 1. Verify email and password first
                $stmt = $pdo->prepare("SELECT
                    d.id AS driver_id, d.license_number, d.name AS driver_name,
                    d.email AS driver_email, d.password, c.id AS car_db_id, c.plate_number,
                    comp.id AS company_id, comp.name AS company_name
                FROM drivers d
                JOIN cars c ON d.plate_number = c.plate_number
                JOIN companies comp ON c.company_id = comp.id
                WHERE d.email = ?"); // Only query by email initially

                $stmt->execute([$driver_email]);
                $driver = $stmt->fetch(PDO::FETCH_ASSOC);

                if ($driver && password_verify($driver_password, $driver['password'])) {
                    // 2. Password correct, now cross-reference with initial form data
                    if ($driver['company_id'] == $company_id &&
                        $driver['plate_number'] == $plate_number &&
                        $driver['license_number'] == $license_number &&
                        $driver['driver_name'] == $driver_name_input) {
                        
                        $_SESSION['is_driver'] = true;
                        $_SESSION['driver_id'] = $driver['driver_id'];
                        $_SESSION['driver_name'] = $driver['driver_name'];
                        $_SESSION['car_plate_number'] = $driver['plate_number']; // Storing plate_number
                        $_SESSION['car_db_id'] = $driver['car_db_id']; // Storing car's actual ID
                        $_SESSION['company_id'] = $driver['company_id'];
                        $_SESSION['company_name'] = $driver['company_name'];
                        
                        $_SESSION['message'] = "Login successful. Welcome, " . htmlspecialchars($driver['driver_name']) . "!";
                        
                    } else {
                        $_SESSION['error_message'] = "Driver details do not match the selected car/company. Please check your inputs.";
                    }
                } else {
                    $_SESSION['error_message'] = "Invalid email or password.";
                }
            } else {
                $_SESSION['error_message'] = "All login fields are required.";
            }
            break;

        case 'logout':
            // Clear all session variables
            $_SESSION = [];
            session_destroy();
            break; // Break here, the header redirect handles the rest

        case 'select_route':
            if (isset($_POST['route_id']) && isset($_SESSION['is_driver']) && $_SESSION['is_driver']) {
                $route_id = (int)$_POST['route_id'];
                
                // Store selected route in session
                $_SESSION['selected_route_id'] = $route_id;
                
                // Get route name for display
                $stmt = $pdo->prepare("SELECT name FROM routes WHERE id = ?");
                $stmt->execute([$route_id]);
                $_SESSION['selected_route_name'] = $stmt->fetchColumn();
                
                $_SESSION['message'] = "Route selected: " . htmlspecialchars($_SESSION['selected_route_name']);
            } else {
                $_SESSION['error_message'] = "Please select a valid route.";
            }
            break;

        case 'fetch_passengers_for_stop':
            if (isset($_POST['stop_id']) && isset($_SESSION['is_driver']) && $_SESSION['is_driver'] && isset($_SESSION['selected_route_id'])) {
                $stop_id = (int)$_POST['stop_id'];
                $current_car_plate_number = $_SESSION['car_plate_number'];
                $selected_route_id = $_SESSION['selected_route_id'];

                // Get stop name
                $stmt = $pdo->prepare("SELECT name FROM stops WHERE id = ?");
                $stmt->execute([$stop_id]);
                $stop_name = $stmt->fetchColumn();

                // Debug: Let's first check what tickets exist for this car
                $debug_stmt = $pdo->prepare("SELECT * FROM tickets WHERE plate_number = ? AND status = 'Pending' LIMIT 5");
                $debug_stmt->execute([$current_car_plate_number]);
                $debug_tickets = $debug_stmt->fetchAll(PDO::FETCH_ASSOC);
                
                error_log("Debug - Found tickets for car {$current_car_plate_number}: " . json_encode($debug_tickets));

                // Fetch passengers for this specific stop
                $passengers_for_stop = getPassengersForStop(
                    $pdo,
                    $current_car_plate_number,
                    $selected_route_id,
                    $fixed_schedule_date,
                    $stop_id
                );

                // Store data in session for displaying and confirmation
                $_SESSION['passengers_for_current_stop'] = $passengers_for_stop;
                $_SESSION['current_stop_id'] = $stop_id;
                $_SESSION['current_stop_name'] = $stop_name;
                $_SESSION['awaiting_trip_confirmation'] = true; // Show confirmation panel

                // Set message based on whether passengers are found
                if (empty($passengers_for_stop)) {
                    $_SESSION['message'] = "No passengers found for stop: " . htmlspecialchars($stop_name);
                } else {
                    $_SESSION['message'] = "Found " . count($passengers_for_stop) . " passengers for stop: " . htmlspecialchars($stop_name);
                }
            } else {
                $_SESSION['error_message'] = "Please select a route and stop first.";
            }
            break;

        case 'confirm_car_arrival': // Handle confirmation - different actions based on passengers
            if (isset($_SESSION['awaiting_trip_confirmation']) && $_SESSION['awaiting_trip_confirmation'] && 
                isset($_SESSION['current_stop_id']) && isset($_SESSION['is_driver']) && $_SESSION['is_driver']) {
                
                $stop_id = $_SESSION['current_stop_id'];
                $current_car_plate_number = $_SESSION['car_plate_number'];
                $selected_route_id = $_SESSION['selected_route_id'];
                $driver_id = $_SESSION['driver_id'];

                // Update trip information with current stop
                $tripUpdateResult = updateTripStopInfo(
                    $pdo,
                    $current_car_plate_number,
                    $selected_route_id,
                    $stop_id,
                    $driver_id
                );

                if ($tripUpdateResult) {
                    // Check if passengers were found
                    if (isset($_SESSION['passengers_for_current_stop']) && !empty($_SESSION['passengers_for_current_stop'])) {
                        // Passengers found - drop them off automatically
                        $pdo->beginTransaction();
                        try {
                            $now = date('Y-m-d H:i:s');
                            $current_car_plate_number = $_SESSION['car_plate_number'];

                            foreach ($_SESSION['passengers_for_current_stop'] as $passenger) {
                                // 1. Insert into the tickets2 table (transaction history)
                                $stmt_insert = $pdo->prepare("
                                    INSERT INTO tickets2 (
                                        ticket_price, seat_number, user_id, fullname, phone, plate_number, trip_id,
                                        boarding_stop_id, dropoff_stop_id, departure_time,
                                        drop_time, status, dropped_off
                                    ) VALUES (
                                        :ticket_price, :seat_number, :user_id, :fullname, :phone, :plate_number, :trip_id,
                                        :boarding_stop_id, :dropoff_stop_id, :departure_time,
                                        :drop_time, :status, :dropped_off
                                    )
                                ");
                                $stmt_insert->execute([
                                    ':ticket_price' => $passenger['ticket_price'],
                                    ':seat_number' => $passenger['seat_number'],
                                    ':user_id' => $passenger['user_id'],
                                    ':fullname' => $passenger['fullname'],
                                    ':phone' => $passenger['phone'],
                                    ':plate_number' => $current_car_plate_number,
                                    ':trip_id' => $passenger['trip_id'],
                                    ':boarding_stop_id' => $passenger['boarding_stop_id'],
                                    ':dropoff_stop_id' => $passenger['dropoff_stop_id'],
                                    ':departure_time' => $passenger['departure_time'],
                                    ':drop_time' => $now,
                                    ':status' => 'completed',
                                    ':dropped_off' => 1,
                                ]);

                                // 2. Delete from the tickets table
                                $stmt_delete = $pdo->prepare("DELETE FROM tickets WHERE id = ?");
                                $stmt_delete->execute([$passenger['id']]);
                            }

                            $pdo->commit();
                            $_SESSION['message'] = count($_SESSION['passengers_for_current_stop']) . " passengers successfully dropped off at " . htmlspecialchars($_SESSION['current_stop_name']) . ".";

                        } catch (PDOException $e) {
                            $pdo->rollBack();
                            error_log("Confirm passengers transaction failed: " . $e->getMessage());
                            $_SESSION['error_message'] = "Failed to confirm passengers. Transaction failed.";
                        }
                    } else {
                        // No passengers - just confirm arrival
                        $_SESSION['message'] = "Car arrival confirmed at " . htmlspecialchars($_SESSION['current_stop_name']) . ". No passengers to drop off.";
                    }

                    // Clear all session data for this stop
                    unset($_SESSION['passengers_for_current_stop']);
                    unset($_SESSION['current_stop_id']);
                    unset($_SESSION['current_stop_name']);
                    unset($_SESSION['awaiting_trip_confirmation']);
                } else {
                    $_SESSION['error_message'] = "Failed to update trip information. Please try again.";
                }
            } else {
                $_SESSION['error_message'] = "No pending trip confirmation found.";
            }
            break;

        case 'cancel_stop_selection': // Cancel stop selection
            unset($_SESSION['passengers_for_current_stop']);
            unset($_SESSION['current_stop_id']);
            unset($_SESSION['current_stop_name']);
            unset($_SESSION['awaiting_trip_confirmation']);
            $_SESSION['message'] = "Stop selection cancelled.";
            break;
    }
    // Redirect after any POST request to prevent form resubmission
    header("Location: " . $_SERVER['PHP_SELF']);
    exit;
}
?>
<!DOCTYPE html>
<html lang="en">
<head>
    <meta charset="UTF-8">
    <meta name="viewport" content="width=device-width, initial-scale=1.0">
    <title>Driver's Trip Management</title>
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
            --background: linear-gradient(135deg, #667eea 0%, #764ba2 100%);
            --surface: rgba(255, 255, 255, 0.95);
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
            background: var(--background);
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

        .main-container {
            max-width: 1200px;
            margin: 0 auto;
            padding: 0;
        }

        .card {
            background: var(--surface);
            border-radius: var(--radius-xl);
            padding: 2rem;
            margin-bottom: 2rem;
            box-shadow: var(--shadow-xl);
            backdrop-filter: blur(20px);
            border: 1px solid rgba(255, 255, 255, 0.2);
            position: relative;
            overflow: hidden;
            transition: all 0.3s cubic-bezier(0.4, 0, 0.2, 1);
        }

        .card:hover {
            transform: translateY(-4px);
            box-shadow: 0 32px 64px rgba(0, 0, 0, 0.15);
        }

        .card::before {
            content: '';
            position: absolute;
            top: 0;
            left: 0;
            right: 0;
            height: 4px;
            background: linear-gradient(90deg, var(--primary), var(--accent), var(--success));
            border-radius: var(--radius-xl) var(--radius-xl) 0 0;
        }

        .card-title {
            font-family: var(--font-display);
            font-size: 1.875rem;
            font-weight: 700;
            color: var(--text-primary);
            margin-bottom: 1.5rem;
            text-align: center;
            background: linear-gradient(135deg, var(--primary), var(--accent));
            -webkit-background-clip: text;
            -webkit-text-fill-color: transparent;
            background-clip: text;
        }

        .form-section {
            max-width: 500px;
            margin: 0 auto;
        }

        .form-group {
            margin-bottom: 1.5rem;
        }

        label {
            display: block;
            font-weight: 600;
            color: var(--text-primary);
            margin-bottom: 0.5rem;
            font-size: 0.875rem;
            letter-spacing: -0.025em;
        }

        select, input[type="text"], input[type="password"], input[type="email"] {
            width: 100%;
            padding: 1rem 1.25rem;
            font-size: 1rem;
            border: 2px solid var(--border);
            border-radius: var(--radius-md);
            background: var(--surface-elevated);
            color: var(--text-primary);
            transition: all 0.3s cubic-bezier(0.4, 0, 0.2, 1);
            font-family: var(--font-sans);
        }

        select:focus, input[type="text"]:focus, input[type="password"]:focus, input[type="email"]:focus {
            border-color: var(--primary);
            background: white;
            outline: none;
            box-shadow: 
                0 0 0 4px rgba(37, 99, 235, 0.1),
                0 4px 12px rgba(0, 0, 0, 0.05);
            transform: translateY(-1px);
        }

        .btn {
            display: inline-flex;
            align-items: center;
            justify-content: center;
            gap: 0.5rem;
            padding: 1rem 2rem;
            font-size: 1rem;
            font-weight: 600;
            font-family: var(--font-sans);
            border-radius: var(--radius-md);
            border: none;
            cursor: pointer;
            transition: all 0.3s cubic-bezier(0.4, 0, 0.2, 1);
            text-decoration: none;
            position: relative;
            overflow: hidden;
            box-shadow: var(--shadow-md);
        }

        .btn:hover {
            transform: translateY(-2px);
            box-shadow: var(--shadow-xl);
        }

        .btn-primary {
            background: linear-gradient(135deg, var(--primary), var(--primary-dark));
            color: white;
        }

        .btn-success {
            background: linear-gradient(135deg, var(--success), #059669);
            color: white;
        }

        .btn-secondary {
            background: var(--secondary);
            color: white;
        }

        .btn-danger {
            background: linear-gradient(135deg, var(--error), #dc2626);
            color: white;
        }

        .btn-warning {
            background: linear-gradient(135deg, var(--warning), #d97706);
            color: white;
        }

        .btn::before {
            content: '';
            position: absolute;
            top: 0;
            left: -100%;
            width: 100%;
            height: 100%;
            background: linear-gradient(90deg, transparent, rgba(255, 255, 255, 0.2), transparent);
            transition: left 0.5s;
        }

        .btn:hover::before {
            left: 100%;
        }

        .alert {
            padding: 1rem 1.5rem;
            margin-bottom: 1.5rem;
            border-radius: var(--radius-md);
            font-weight: 500;
            display: flex;
            align-items: center;
            gap: 0.75rem;
            box-shadow: var(--shadow-sm);
            border: 1px solid;
        }

        .alert-success {
            background: linear-gradient(135deg, #d1fae5 0%, #a7f3d0 100%);
            color: #065f46;
            border-color: #10b981;
        }

        .alert-error {
            background: linear-gradient(135deg, #fef2f2 0%, #fecaca 100%);
            color: #991b1b;
            border-color: #ef4444;
        }

        .alert-warning {
            background: linear-gradient(135deg, #fef3c7 0%, #fde68a 100%);
            color: #92400e;
            border-color: #f59e0b;
        }

        .driver-header {
            display: flex;
            justify-content: space-between;
            align-items: center;
            flex-wrap: wrap;
            gap: 1rem;
            margin-bottom: 2rem;
            padding: 1.5rem;
            background: var(--surface);
            border-radius: var(--radius-lg);
            box-shadow: var(--shadow-md);
        }

        .driver-info {
            display: flex;
            align-items: center;
            gap: 1rem;
        }

        .driver-avatar {
            width: 3rem;
            height: 3rem;
            background: linear-gradient(135deg, var(--primary), var(--accent));
            border-radius: 50%;
            display: flex;
            align-items: center;
            justify-content: center;
            color: white;
            font-weight: 700;
            font-size: 1.25rem;
        }

        .driver-details h3 {
            font-size: 1.125rem;
            font-weight: 600;
            color: var(--text-primary);
        }

        .driver-details p {
            color: var(--text-secondary);
            font-size: 0.875rem;
        }

        .route-selection {
            display: grid;
            grid-template-columns: repeat(auto-fit, minmax(300px, 1fr));
            gap: 2rem;
            margin-bottom: 2rem;
        }

        .stops-grid {
            display: grid;
            grid-template-columns: repeat(auto-fill, minmax(250px, 1fr));
            gap: 1rem;
            margin-top: 1.5rem;
        }

        .stop-card {
            background: var(--surface-elevated);
            border: 2px solid var(--border);
            border-radius: var(--radius-md);
            padding: 1.5rem;
            text-align: center;
            cursor: pointer;
            transition: all 0.3s cubic-bezier(0.4, 0, 0.2, 1);
            position: relative;
            overflow: hidden;
        }

        .stop-card:hover {
            border-color: var(--primary);
            background: var(--primary);
            color: white;
            transform: translateY(-4px);
            box-shadow: var(--shadow-lg);
        }

        .stop-icon {
            width: 2.5rem;
            height: 2.5rem;
            background: var(--primary);
            border-radius: 50%;
            display: flex;
            align-items: center;
            justify-content: center;
            margin: 0 auto 1rem;
            font-size: 1.25rem;
            transition: background-color 0.3s ease;
        }

        .stop-card:hover .stop-icon {
            background: rgba(255, 255, 255, 0.2);
        }

        .stop-name {
            font-weight: 600;
            font-size: 1rem;
        }

        .passengers-table {
            background: var(--surface-elevated);
            border-radius: var(--radius-lg);
            overflow: hidden;
            box-shadow: var(--shadow-md);
            margin-top: 1.5rem;
        }

        .table-header {
            background: linear-gradient(135deg, var(--primary), var(--primary-dark));
            color: white;
            padding: 1rem;
            text-align: center;
            font-weight: 600;
        }

        table {
            width: 100%;
            border-collapse: collapse;
        }

        th, td {
            padding: 1rem;
            text-align: left;
            border-bottom: 1px solid var(--border);
        }

        th {
            background: #f8fafc;
            font-weight: 600;
            color: var(--text-primary);
        }

        tr:nth-child(even) {
            background: #f8fafc;
        }

        tr:hover {
            background: #e2e8f0;
        }

        .empty-state {
            text-align: center;
            padding: 3rem 1rem;
            color: var(--text-muted);
        }

        .empty-state-icon {
            font-size: 3rem;
            margin-bottom: 1rem;
        }

        /* Confirmation panel styles */
        .confirmation-panel {
            background: linear-gradient(135deg, #fef3c7 0%, #fde68a 100%);
            border: 2px solid var(--warning);
            border-radius: var(--radius-lg);
            padding: 2rem;
            margin: 2rem 0;
            text-align: center;
            animation: pulse 2s infinite;
        }

        @keyframes pulse {
            0%, 100% { transform: scale(1); }
            50% { transform: scale(1.02); }
        }

        .confirmation-title {
            font-size: 1.5rem;
            font-weight: 700;
            color: #92400e;
            margin-bottom: 1rem;
            display: flex;
            align-items: center;
            justify-content: center;
            gap: 0.5rem;
        }

        .confirmation-message {
            color: #92400e;
            margin-bottom: 2rem;
            font-size: 1.1rem;
            line-height: 1.6;
        }

        .confirmation-actions {
            display: flex;
            gap: 1rem;
            justify-content: center;
            flex-wrap: wrap;
        }

        .status-indicator {
            display: inline-flex;
            align-items: center;
            gap: 0.5rem;
            padding: 0.5rem 1rem;
            border-radius: var(--radius);
            font-size: 0.875rem;
            font-weight: 600;
            margin-bottom: 1rem;
        }

        .status-waiting {
            background: #fef3c7;
            color: #92400e;
            border: 1px solid var(--warning);
        }

        .status-confirmed {
            background: #d1fae5;
            color: #065f46;
            border: 1px solid var(--success);
        }

        /* Two-stage login styles */
        .login-stage {
            transition: all 0.4s cubic-bezier(0.4, 0, 0.2, 1);
        }

        .login-stage.hidden {
            display: none;
        }

        .login-progress {
            display: flex;
            justify-content: center;
            align-items: center;
            gap: 0.5rem;
            margin-bottom: 2rem;
        }

        .progress-step {
            width: 2rem;
            height: 2rem;
            border-radius: 50%;
            background: var(--border);
            display: flex;
            align-items: center;
            justify-content: center;
            font-size: 0.875rem;
            font-weight: 600;
            transition: all 0.3s ease;
        }

        .progress-step.active {
            background: var(--primary);
            color: white;
        }

        .progress-step.completed {
            background: var(--success);
            color: white;
        }

        .progress-line {
            width: 3rem;
            height: 2px;
            background: var(--border);
            transition: all 0.3s ease;
        }

        .progress-line.active {
            background: var(--primary);
        }

        /* Responsive design */
        @media (max-width: 768px) {
            body {
                padding: 1rem;
            }

            .card {
                padding: 1.5rem;
            }

            .driver-header {
                flex-direction: column;
                text-align: center;
            }

            .route-selection {
                grid-template-columns: 1fr;
            }

            .stops-grid {
                grid-template-columns: 1fr;
            }

            th, td {
                padding: 0.75rem 0.5rem;
                font-size: 0.875rem;
            }

            .confirmation-actions {
                flex-direction: column;
                align-items: center;
            }

            .confirmation-actions .btn {
                width: 100%;
                max-width: 300px;
            }
        }

        /* Loading states */
        .loading {
            opacity: 0.7;
            pointer-events: none;
        }

        /* Animation for step transitions */
        .fade-transition {
            transition: opacity 0.3s ease-in-out;
        }

        .fade-out {
            opacity: 0;
        }

        .fade-in {
            opacity: 1;
        }
    </style>
</head>
<body>
    <div class="main-container">
        <?php if (!empty($message)): ?>
            <div class="alert alert-success">
                <span>✅</span>
                <?php echo htmlspecialchars($message); ?>
            </div>
        <?php endif; ?>

        <?php if (!empty($error_message)): ?>
            <div class="alert alert-error">
                <span>❌</span>
                <?php echo htmlspecialchars($error_message); ?>
            </div>
        <?php endif; ?>

        <?php if (!isset($_SESSION['is_driver']) || !$_SESSION['is_driver']): ?>
            <!-- Two-Stage Login Section -->
            <div class="card">
                <h1 class="card-title">🚌 Driver Portal</h1>
                
                <!-- Login Progress Indicator -->
                <div class="login-progress">
                    <div class="progress-step active" id="step1-indicator">1</div>
                    <div class="progress-line" id="progress-line"></div>
                    <div class="progress-step" id="step2-indicator">2</div>
                </div>

                <div class="form-section">
                    <form method="post" action="" id="driverLoginForm">
                        <input type="hidden" name="action" value="verify_login">
                        
                        <!-- Stage 1: Driver Identification -->
                        <div id="stage1" class="login-stage">
                            <div class="form-group">
                                <label for="company_id">Select Company</label>
                                <select id="company_id" name="company_id" required>
                                    <option value="">-- Choose Company --</option>
                                    <?php foreach ($companies as $company): ?>
                                        <option value="<?php echo htmlspecialchars($company['id']); ?>">
                                            <?php echo htmlspecialchars($company['name']); ?>
                                        </option>
                                    <?php endforeach; ?>
                                </select>
                            </div>

                            <div class="form-group">
                                <label for="plate_number">Select Car Plate Number</label>
                                <select id="plate_number" name="plate_number" required disabled>
                                    <option value="">-- Choose Car Plate Number --</option>
                                </select>
                            </div>

                            <div class="form-group">
                                <label for="license_number">Driver's License Number</label>
                                <input type="text" id="license_number" name="license_number" readonly required>
                            </div>

                            <div class="form-group">
                                <label for="driver_name">Driver Name</label>
                                <input type="text" id="driver_name" name="driver_name" readonly required>
                            </div>

                            <div style="text-align: center;">
                                <button type="button" id="nextStageBtn" class="btn btn-primary">
                                    Next Step →
                                </button>
                            </div>
                        </div>

                        <!-- Stage 2: Authentication -->
                        <div id="stage2" class="login-stage hidden">
                            <div class="form-group">
                                <label for="driver_email">Email Address</label>
                                <input type="email" id="driver_email" name="driver_email" required>
                            </div>

                            <div class="form-group">
                                <label for="driver_password">Password</label>
                                <input type="password" id="driver_password" name="driver_password" required>
                            </div>

                            <div style="text-align: center; display: flex; gap: 1rem; justify-content: center;">
                                <button type="button" id="backStageBtn" class="btn btn-secondary">
                                    ← Back
                                </button>
                                <button type="submit" class="btn btn-success">
                                    🔑 Login
                                </button>
                            </div>
                        </div>
                    </form>
                </div>
            </div>

        <?php else: ?>
            <!-- Driver Dashboard -->
            <div class="driver-header">
                <div class="driver-info">
                    <div class="driver-avatar">
                        <?php echo strtoupper(substr($_SESSION['driver_name'], 0, 1)); ?>
                    </div>
                    <div class="driver-details">
                        <h3><?php echo htmlspecialchars($_SESSION['driver_name']); ?></h3>
                        <p>Car: <?php echo htmlspecialchars($_SESSION['car_plate_number'] ?? 'N/A'); ?> | <?php echo htmlspecialchars($_SESSION['company_name'] ?? 'N/A'); ?></p>
                    </div>
                </div>
                <form method="post" style="margin: 0;">
                    <input type="hidden" name="action" value="logout">
                    <button type="submit" class="btn btn-danger">
                        🚪 Logout
                    </button>
                </form>
            </div>

            <div class="route-selection">
                <!-- Route Selection -->
                <div class="card">
                    <h2 class="card-title">📍 Select Route</h2>
                    <form method="post" action="">
                        <input type="hidden" name="action" value="select_route">
                        <div class="form-group">
                            <label for="route_select">Choose Your Route</label>
                            <select id="route_select" name="route_id" required>
                                <option value="">-- Select Route --</option>
                                <?php foreach ($all_routes_for_selection as $route): ?>
                                    <option value="<?php echo htmlspecialchars($route['id']); ?>"
                                        <?php echo (isset($_SESSION['selected_route_id']) && $_SESSION['selected_route_id'] == $route['id']) ? 'selected' : ''; ?>>
                                        <?php echo htmlspecialchars($route['name']); ?>
                                    </option>
                                <?php endforeach; ?>
                            </select>
                        </div>
                        <div style="text-align: center;">
                            <button type="submit" class="btn btn-primary">
                                ✅ Confirm Route
                            </button>
                        </div>
                    </form>
                </div>

                <!-- Current Route Info -->
                <?php if (isset($_SESSION['selected_route_name'])): ?>
                <div class="card">
                    <h2 class="card-title">🛤️ Current Route</h2>
                    <div style="text-align: center; padding: 1rem;">
                        <h3 style="font-size: 1.5rem; color: var(--primary); margin-bottom: 0.5rem;">
                            <?php echo htmlspecialchars($_SESSION['selected_route_name']); ?>
                        </h3>
                        <p style="color: var(--text-secondary);">
                            📅 <?php echo date('F j, Y'); ?>
                        </p>
                        
                        <?php if (isset($_SESSION['awaiting_trip_confirmation']) && $_SESSION['awaiting_trip_confirmation']): ?>
                            <div class="status-indicator status-waiting">
                                ⏳ Waiting for arrival confirmation at <?php echo htmlspecialchars($_SESSION['current_stop_name'] ?? 'selected stop'); ?>
                            </div>
                        <?php endif; ?>
                    </div>
                </div>
                <?php endif; ?>
            </div>

            <!-- Stops Selection -->
            <?php if (isset($_SESSION['selected_route_id']) && !empty($all_stops_data) && 
                      (!isset($_SESSION['awaiting_trip_confirmation']) || !$_SESSION['awaiting_trip_confirmation'])): ?>
            <div class="card">
                <h2 class="card-title">🚏 Select Current Stop</h2>
                <p style="text-align: center; color: var(--text-secondary); margin-bottom: 1.5rem;">
                    Click on the stop where your bus has arrived to see passengers getting off
                </p>
                
                <div class="stops-grid">
                    <?php foreach ($all_stops_data as $stop): ?>
                        <form method="post" action="" style="display: contents;">
                            <input type="hidden" name="action" value="fetch_passengers_for_stop">
                            <input type="hidden" name="stop_id" value="<?php echo htmlspecialchars($stop['stop_id']); ?>">
                            <button type="submit" class="stop-card">
                                <div class="stop-icon">🚏</div>
                                <div class="stop-name"><?php echo htmlspecialchars($stop['stop_name']); ?></div>
                                <div style="font-size: 0.75rem; color: var(--text-muted); margin-top: 0.5rem;">
                                    Stop #<?php echo htmlspecialchars($stop['stop_order']); ?>
                                </div>
                            </button>
                        </form>
                    <?php endforeach; ?>
                </div>
            </div>
            <?php endif; ?>

            <!-- Passengers Display and Confirmation Panel -->
            <?php if (isset($_SESSION['passengers_for_current_stop']) && isset($_SESSION['awaiting_trip_confirmation']) && $_SESSION['awaiting_trip_confirmation']): ?>
            <div class="card">
                <h2 class="card-title">👥 Passengers at <?php echo htmlspecialchars($_SESSION['current_stop_name'] ?? 'Selected Stop'); ?></h2>
                
                <?php if (!empty($_SESSION['passengers_for_current_stop'])): ?>
                    <div class="passengers-table">
                        <div class="table-header">
                            Found <?php echo count($_SESSION['passengers_for_current_stop']); ?> passengers getting off at this stop
                        </div>
                        <table>
                            <thead>
                                <tr>
                                    <th>👤 Name</th>
                                    <th>📞 Phone</th>
                                    <th>💺 Seat</th>
                                    <th>🚏 From</th>
                                    <th>🎯 To</th>
                                    <th>💰 Fare</th>
                                </tr>
                            </thead>
                            <tbody>
                                <?php foreach ($_SESSION['passengers_for_current_stop'] as $passenger): ?>
                                    <tr>
                                        <td><?php echo htmlspecialchars($passenger['fullname']); ?></td>
                                        <td><?php echo htmlspecialchars($passenger['phone']); ?></td>
                                        <td><?php echo htmlspecialchars($passenger['seat_number']); ?></td>
                                        <td><?php echo htmlspecialchars($passenger['boarding_stop_name']); ?></td>
                                        <td><?php echo htmlspecialchars($passenger['dropoff_stop_name']); ?></td>
                                        <td><?php echo htmlspecialchars($passenger['ticket_price']); ?> RWF</td>
                                    </tr>
                                <?php endforeach; ?>
                            </tbody>
                        </table>
                    </div>
                <?php else: ?>
                    <div class="empty-state">
                        <div class="empty-state-icon">🚫</div>
                        <h3>No Passengers Found</h3>
                        <p>No passengers are scheduled to get off at this stop.</p>
                    </div>
                <?php endif; ?>

                <!-- Confirmation Panel - Always shown when awaiting confirmation -->
                <div class="confirmation-panel">
                    <div class="confirmation-title">
                        🚌 Confirm Car Arrival
                    </div>
                    <div class="confirmation-message">
                        Your car is at <strong><?php echo htmlspecialchars($_SESSION['current_stop_name'] ?? 'the selected stop'); ?></strong>.<br>
                        <?php if (!empty($_SESSION['passengers_for_current_stop'])): ?>
                            Click "OK - Car Has Arrived" to confirm arrival and automatically drop off all <?php echo count($_SESSION['passengers_for_current_stop']); ?> passenger(s).
                        <?php else: ?>
                            Click "OK - Car Has Arrived" to confirm arrival at this stop.
                        <?php endif; ?>
                        <br><em>Note: This action will update trip information and process passengers if any are found.</em>
                    </div>
                    <div class="confirmation-actions">
                        <form method="post" style="display: inline;">
                            <input type="hidden" name="action" value="confirm_car_arrival">
                            <button type="submit" class="btn btn-success">
                                ✅ OK - Car Has Arrived
                            </button>
                        </form>
                        <form method="post" style="display: inline;">
                            <input type="hidden" name="action" value="cancel_stop_selection">
                            <button type="submit" class="btn btn-secondary">
                                ❌ Cancel
                            </button>
                        </form>
                    </div>
                </div>
            </div>
            <?php endif; ?>

        <?php endif; ?>
    </div>

    <script>
        document.addEventListener('DOMContentLoaded', function() {
            // Login form elements
            const companySelect = document.getElementById('company_id');
            const plateNumberSelect = document.getElementById('plate_number');
            const licenseNumberInput = document.getElementById('license_number');
            const driverNameInput = document.getElementById('driver_name');
            const nextStageBtn = document.getElementById('nextStageBtn');
            const backStageBtn = document.getElementById('backStageBtn');
            const stage1 = document.getElementById('stage1');
            const stage2 = document.getElementById('stage2');
            const step1Indicator = document.getElementById('step1-indicator');
            const step2Indicator = document.getElementById('step2-indicator');
            const progressLine = document.getElementById('progress-line');
            const driverEmailInput = document.getElementById('driver_email');

            // PHP data for JavaScript
            const allCarsData = <?php echo json_encode($cars); ?>;

            // Company selection handler
            if (companySelect) {
                companySelect.addEventListener('change', function() {
                    const selectedCompanyId = this.value;
                    plateNumberSelect.innerHTML = '<option value="">-- Choose Car Plate Number --</option>';
                    licenseNumberInput.value = '';
                    driverNameInput.value = '';
                    plateNumberSelect.disabled = true;

                    if (selectedCompanyId) {
                        const filteredCars = allCarsData.filter(car => car.company_id == selectedCompanyId);
                        filteredCars.forEach(car => {
                            const option = document.createElement('option');
                            option.value = car.plate_number;
                            option.textContent = car.plate_number;
                            plateNumberSelect.appendChild(option);
                        });
                        plateNumberSelect.disabled = false;
                    }
                });
            }

            // Plate number selection handler
            if (plateNumberSelect) {
                plateNumberSelect.addEventListener('change', function() {
                    const selectedPlateNumber = this.value;
                    licenseNumberInput.value = '';
                    driverNameInput.value = '';

                    if (selectedPlateNumber) {
                        const selectedCar = allCarsData.find(car => car.plate_number === selectedPlateNumber);
                        if (selectedCar) {
                            licenseNumberInput.value = selectedCar.license_number;
                            driverNameInput.value = selectedCar.driver_name;
                        }
                    }
                });
            }

            // Next stage button handler
            if (nextStageBtn) {
                nextStageBtn.addEventListener('click', function() {
                    // Validate stage 1 fields
                    if (!companySelect.value || !plateNumberSelect.value || !licenseNumberInput.value || !driverNameInput.value) {
                        showAlert('error', 'Please fill all fields before proceeding.');
                        return;
                    }

                    // Pre-fill email from selected driver's data
                    const selectedCar = allCarsData.find(car => car.plate_number === plateNumberSelect.value);
                    if (selectedCar && selectedCar.email) {
                        driverEmailInput.value = selectedCar.email;
                    }

                    // Transition to stage 2
                    stage1.classList.add('hidden');
                    stage2.classList.remove('hidden');
                    step1Indicator.classList.remove('active');
                    step1Indicator.classList.add('completed');
                    step1Indicator.innerHTML = '✓';
                    step2Indicator.classList.add('active');
                    progressLine.classList.add('active');
                });
            }

            // Back stage button handler
            if (backStageBtn) {
                backStageBtn.addEventListener('click', function() {
                    stage2.classList.add('hidden');
                    stage1.classList.remove('hidden');
                    step1Indicator.classList.add('active');
                    step1Indicator.classList.remove('completed');
                    step1Indicator.innerHTML = '1';
                    step2Indicator.classList.remove('active');
                    progressLine.classList.remove('active');
                });
            }

            // Custom alert function
            function showAlert(type, message) {
                const existingAlert = document.querySelector('.alert');
                if (existingAlert) {
                    existingAlert.remove();
                }

                const alert = document.createElement('div');
                alert.className = `alert alert-${type}`;
                alert.innerHTML = `
                    <span>${type === 'error' ? '❌' : '✅'}</span>
                    ${message}
                `;

                const mainContainer = document.querySelector('.main-container');
                mainContainer.insertBefore(alert, mainContainer.firstChild);

                // Auto remove after 5 seconds
                setTimeout(() => {
                    alert.remove();
                }, 5000);

                // Scroll to top to show alert
                window.scrollTo({ top: 0, behavior: 'smooth' });
            }

            // Add loading states to buttons
            document.querySelectorAll('button[type="submit"]').forEach(button => {
                button.addEventListener('click', function() {
                    this.classList.add('loading');
                    this.style.pointerEvents = 'none';
                    
                    // Remove loading state after 3 seconds as fallback
                    setTimeout(() => {
                        this.classList.remove('loading');
                        this.style.pointerEvents = 'auto';
                    }, 3000);
                });
            });

            // Auto-hide alerts after 5 seconds
            document.querySelectorAll('.alert').forEach(alert => {
                setTimeout(() => {
                    alert.style.opacity = '0';
                    alert.style.transform = 'translateY(-20px)';
                    setTimeout(() => alert.remove(), 300);
                }, 5000);
            });

            // Add ripple effect to stop cards
            document.querySelectorAll('.stop-card').forEach(card => {
                card.addEventListener('click', function(e) {
                    const ripple = document.createElement('span');
                    const rect = this.getBoundingClientRect();
                    const size = Math.max(rect.height, rect.width);
                    const x = e.clientX - rect.left - size / 2;
                    const y = e.clientY - rect.top - size / 2;
                    
                    ripple.style.width = ripple.style.height = size + 'px';
                    ripple.style.left = x + 'px';
                    ripple.style.top = y + 'px';
                    ripple.style.position = 'absolute';
                    ripple.style.borderRadius = '50%';
                    ripple.style.background = 'rgba(255, 255, 255, 0.6)';
                    ripple.style.transform = 'scale(0)';
                    ripple.style.animation = 'ripple 0.6s linear';
                    ripple.style.pointerEvents = 'none';
                    
                    this.style.position = 'relative';
                    this.appendChild(ripple);
                    
                    setTimeout(() => ripple.remove(), 600);
                });
            });

            // Enhanced confirmation dialog for car arrival
            document.querySelectorAll('button[onclick*="confirm"]').forEach(button => {
                button.addEventListener('click', function(e) {
                    e.preventDefault();
                    
                    const passengerCount = <?php echo isset($_SESSION['passengers_for_current_stop']) ? count($_SESSION['passengers_for_current_stop']) : 0; ?>;
                    const stopName = "<?php echo htmlspecialchars($_SESSION['current_stop_name'] ?? '', ENT_QUOTES); ?>";
                    
                    let confirmMessage;
                    if (passengerCount > 0) {
                        confirmMessage = `Are you sure the car has arrived at ${stopName}?\n\nThis will automatically drop off ${passengerCount} passenger(s) and cannot be undone.`;
                    } else {
                        confirmMessage = `Confirm that the car has arrived at ${stopName}?`;
                    }
                    
                    if (confirm(confirmMessage)) {
                        this.closest('form').submit();
                    }
                });
            });

            // Add visual feedback for confirmation panel
            const confirmationPanel = document.querySelector('.confirmation-panel');
            if (confirmationPanel) {
                // Add attention-grabbing animation
                confirmationPanel.addEventListener('mouseenter', function() {
                    this.style.transform = 'scale(1.02)';
                });
                
                confirmationPanel.addEventListener('mouseleave', function() {
                    this.style.transform = 'scale(1)';
                });
            }

            // Status indicator animations
            document.querySelectorAll('.status-indicator').forEach(indicator => {
                if (indicator.classList.contains('status-waiting')) {
                    indicator.style.animation = 'pulse 2s infinite';
                }
            });

            // Smooth scroll to confirmation panel when it appears
            if (confirmationPanel) {
                setTimeout(() => {
                    confirmationPanel.scrollIntoView({ 
                        behavior: 'smooth', 
                        block: 'center' 
                    });
                }, 500);
            }
        });

        // Add ripple animation
        const style = document.createElement('style');
        style.textContent = `
            @keyframes ripple {
                to {
                    transform: scale(4);
                    opacity: 0;
                }
            }
            
            @keyframes pulse {
                0%, 100% { 
                    opacity: 1; 
                    transform: scale(1);
                }
                50% { 
                    opacity: 0.7; 
                    transform: scale(1.05);
                }
            }
        `;
        document.head.appendChild(style);

        // Auto-refresh functionality for real-time updates (optional)
        // Uncomment the following if you want periodic updates
        /*
        setInterval(function() {
            // Only refresh if not in a critical state
            if (!document.querySelector('.confirmation-panel') && 
                !document.querySelector('input[type="password"]:focus')) {
                // Silently check for updates without full page reload
                // You could implement AJAX calls here for real-time passenger updates
            }
        }, 30000); // Check every 30 seconds
        */
    </script>
</body>
</html>