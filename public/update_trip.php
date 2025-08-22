<?php
session_start();

// Check if admin is logged in
if (!isset($_SESSION['admin_id'])) {
    header('Location: admin_login.php');
    exit;
}

// Include database connection
require '../config/database.php';

// Initialize variables
$message = "";
$trip = []; // To store the fetched trip data

// Fetch routes for dropdown
$routes = [];
try {
    $stmt_routes = $pdo->prepare("SELECT id, name FROM routes ORDER BY name");
    $stmt_routes->execute();
    $routes = $stmt_routes->fetchAll(PDO::FETCH_ASSOC);
} catch (PDOException $e) {
    error_log("Error fetching routes for dropdown: " . $e->getMessage());
}

// Fetch cars and their assigned drivers for the dropdown
$carsWithDrivers = [];
try {
    // Join cars and drivers tables to get all necessary data
    $stmt_cars = $pdo->prepare("
        SELECT 
            c.id, 
            c.plate_number, 
            c.name AS car_name, 
            d.id AS driver_id
        FROM cars c
        LEFT JOIN drivers d ON c.plate_number = d.plate_number
        ORDER BY c.plate_number
    ");
    $stmt_cars->execute();
    $carsWithDrivers = $stmt_cars->fetchAll(PDO::FETCH_ASSOC);
} catch (PDOException $e) {
    error_log("Error fetching cars and drivers for dropdown: " . $e->getMessage());
}

// Fetch drivers for dropdown
$drivers = [];
try {
    $stmt_drivers = $pdo->prepare("SELECT id, name FROM drivers ORDER BY name");
    $stmt_drivers->execute();
    $drivers = $stmt_drivers->fetchAll(PDO::FETCH_ASSOC);
} catch (PDOException $e) {
    error_log("Error fetching drivers for dropdown: " . $e->getMessage());
}

// Check if 'id' parameter exists for fetching data
if (!isset($_GET['id']) || empty($_GET['id'])) {
    header('Location: view_trips.php');
    exit;
}

$trip_id = $_GET['id'];

// Fetch existing trip details for pre-filling the form
try {
    $query = "SELECT id, route_id, car_id, car_name, driver_id, departure_time, actual_departure_time, actual_arrival_time, status FROM trips WHERE id = ?";
    $stmt = $pdo->prepare($query);
    $stmt->execute([$trip_id]);
    $trip = $stmt->fetch(PDO::FETCH_ASSOC);

    // If trip not found, redirect
    if (!$trip) {
        header('Location: view_trips.php');
        exit;
    }
} catch (PDOException $e) {
    die("Error fetching trip details: " . $e->getMessage());
}


// Handle form submission for update
if ($_SERVER['REQUEST_METHOD'] === 'POST') {
    // Get data from the form
    $route_id = $_POST['route_id'] ?? null;
    $car_id = $_POST['car_id'] ?? null;
    $car_name = $_POST['car_name'] ?? null;
    $driver_id = $_POST['driver_id'] ?? null;
    $departure_time = $_POST['departure_time'] ?? null;
    $actual_departure_time = !empty($_POST['actual_departure_time']) ? $_POST['actual_departure_time'] : null;
    $actual_arrival_time = !empty($_POST['actual_arrival_time']) ? $_POST['actual_arrival_time'] : null;
    $status = $_POST['status'] ?? null;

    // Basic validation
    if (empty($route_id) || empty($car_id) || empty($driver_id) || empty($departure_time) || empty($status)) {
        $message = "Error: Route, Car, Driver, Scheduled Departure Time, and Status are required fields.";
    } else {
        try {
            // Update trip details in the database, including car_name
            $query = "UPDATE trips SET route_id = ?, car_id = ?, car_name = ?, driver_id = ?, departure_time = ?, actual_departure_time = ?, actual_arrival_time = ?, status = ? WHERE id = ?";
            $stmt = $pdo->prepare($query);
            if ($stmt->execute([$route_id, $car_id, $car_name, $driver_id, $departure_time, $actual_departure_time, $actual_arrival_time, $status, $trip_id])) {
                // Redirect to view_trips.php on successful update
                header('Location: view_trips.php');
                exit;
            } else {
                $message = "Error updating trip.";
            }
        } catch (PDOException $e) {
            // Catch any database errors during update
            $message = "Database error updating trip: " . $e->getMessage();
        }
    }
}
?>



<!DOCTYPE html>
<html lang="en">
<head>
    <meta charset="UTF-8" />
    <meta name="viewport" content="width=device-width, initial-scale=1" />
    <title>Update Trip</title>
    <link rel="stylesheet" href="../public/common.css" />
    <link href="https://cdnjs.cloudflare.com/ajax/libs/font-awesome/6.0.0/css/all.min.css" rel="stylesheet">
    <style>
        * {
            margin: 0;
            padding: 0;
            box-sizing: border-box;
        }

        body {
            font-family: 'Inter', -apple-system, BlinkMacSystemFont, 'Segoe UI', system-ui, sans-serif;
            background: linear-gradient(135deg, #f59e0b 0%, #f97316 50%, #dc2626 100%);
            min-height: 100vh;
            padding: 20px;
        }

        .container {
            max-width: 720px;
            margin: 60px auto;
            background: rgba(255, 255, 255, 0.95);
            backdrop-filter: blur(20px);
            border-radius: 24px;
            padding: 40px;
            box-shadow: 
                0 25px 50px rgba(0, 0, 0, 0.15),
                0 0 0 1px rgba(255, 255, 255, 0.2);
            border: 1px solid rgba(255, 255, 255, 0.18);
            transition: all 0.3s ease;
        }

        .container:hover {
            transform: translateY(-5px);
            box-shadow: 
                0 35px 60px rgba(0, 0, 0, 0.2),
                0 0 0 1px rgba(255, 255, 255, 0.3);
        }

        .header-section {
            text-align: center;
            margin-bottom: 40px;
        }

        .header-icon {
            width: 64px;
            height: 64px;
            background: linear-gradient(135deg, #f59e0b, #f97316);
            border-radius: 20px;
            display: flex;
            align-items: center;
            justify-content: center;
            margin: 0 auto 20px;
            box-shadow: 0 10px 30px rgba(245, 158, 11, 0.3);
        }

        .header-icon i {
            font-size: 28px;
            color: white;
        }

        h1 {
            font-size: 32px;
            font-weight: 700;
            background: linear-gradient(135deg, #f59e0b, #f97316);
            -webkit-background-clip: text;
            -webkit-text-fill-color: transparent;
            background-clip: text;
            margin-bottom: 8px;
            letter-spacing: -0.5px;
        }

        .subtitle {
            color: #64748b;
            font-size: 16px;
            font-weight: 500;
        }

        .message {
            margin-bottom: 30px;
            padding: 16px 20px;
            border: none;
            border-radius: 16px;
            font-weight: 500;
            display: flex;
            align-items: center;
            gap: 12px;
            box-shadow: 0 4px 20px rgba(0, 0, 0, 0.1);
        }

        .message.error {
            background: linear-gradient(135deg, #fee2e2, #fecaca);
            color: #dc2626;
        }

        .message.success {
            background: linear-gradient(135deg, #dcfce7, #bbf7d0);
            color: #15803d;
        }

        .message::before {
            font-family: 'Font Awesome 6 Free';
            font-weight: 900;
            font-size: 18px;
        }

        .message.error::before {
            content: '\f071';
        }

        .message.success::before {
            content: '\f00c';
        }

        .form-wrapper {
            background: rgba(248, 250, 252, 0.8);
            border-radius: 20px;
            padding: 32px;
            border: 1px solid rgba(226, 232, 240, 0.6);
        }

        .form-grid {
            display: grid;
            gap: 24px;
        }

        .form-row {
            display: grid;
            grid-template-columns: 1fr 1fr;
            gap: 20px;
        }

        .form-group {
            position: relative;
        }

        .form-group.full-width {
            grid-column: 1 / -1;
        }

        label {
            display: block;
            font-weight: 600;
            color: #334155;
            margin-bottom: 8px;
            font-size: 14px;
            letter-spacing: 0.5px;
            text-transform: uppercase;
        }

        .input-wrapper {
            position: relative;
        }

        .input-icon {
            position: absolute;
            left: 16px;
            top: 50%;
            transform: translateY(-50%);
            color: #94a3b8;
            font-size: 16px;
            z-index: 2;
        }

        input[type="datetime-local"],
        input[type="text"],
        select {
            width: 100%;
            padding: 16px 16px 16px 48px;
            font-size: 16px;
            border: 2px solid #e2e8f0;
            border-radius: 16px;
            background: white;
            transition: all 0.3s ease;
            font-weight: 500;
            color: #334155;
        }

        input[type="datetime-local"]:focus,
        input[type="text"]:focus,
        select:focus {
            outline: none;
            border-color: #f59e0b;
            box-shadow: 0 0 0 4px rgba(245, 158, 11, 0.1);
            transform: translateY(-2px);
        }

        input[readonly] {
            background-color: #f1f5f9 !important;
            color: #64748b;
            cursor: not-allowed;
        }

        select {
            cursor: pointer;
            appearance: none;
            background-image: url("data:image/svg+xml,%3csvg xmlns='http://www.w3.org/2000/svg' fill='none' viewBox='0 0 20 20'%3e%3cpath stroke='%236b7280' stroke-linecap='round' stroke-linejoin='round' stroke-width='1.5' d='m6 8 4 4 4-4'/%3e%3c/svg%3e");
            background-position: right 12px center;
            background-repeat: no-repeat;
            background-size: 16px;
        }

        select option {
            padding: 12px;
            background: white;
            color: #334155;
        }

        .status-indicator {
            display: inline-block;
            width: 8px;
            height: 8px;
            border-radius: 50%;
            margin-right: 8px;
        }

        .status-scheduled { background-color: #3b82f6; }
        .status-in-progress { background-color: #f59e0b; }
        .status-completed { background-color: #10b981; }
        .status-cancelled { background-color: #ef4444; }

        .trip-timeline {
            background: linear-gradient(135deg, rgba(245, 158, 11, 0.1), rgba(249, 115, 22, 0.1));
            border: 1px solid rgba(245, 158, 11, 0.2);
            border-radius: 16px;
            padding: 20px;
            margin: 24px 0;
            display: flex;
            align-items: center;
            justify-content: center;
            gap: 16px;
            color: #f59e0b;
            font-weight: 500;
            font-size: 14px;
        }

        .timeline-step {
            display: flex;
            align-items: center;
            gap: 8px;
        }

        .timeline-arrow {
            font-size: 16px;
        }

        .button-group {
            display: flex;
            gap: 16px;
            justify-content: center;
            margin-top: 40px;
        }

        .btn {
            padding: 16px 32px;
            font-size: 16px;
            font-weight: 600;
            border: none;
            border-radius: 16px;
            cursor: pointer;
            text-decoration: none;
            display: inline-flex;
            align-items: center;
            gap: 8px;
            transition: all 0.3s ease;
            min-width: 140px;
            justify-content: center;
            letter-spacing: 0.5px;
            position: relative;
            overflow: hidden;
        }

        .btn::before {
            content: '';
            position: absolute;
            top: 0;
            left: -100%;
            width: 100%;
            height: 100%;
            background: linear-gradient(90deg, transparent, rgba(255,255,255,0.4), transparent);
            transition: left 0.5s;
        }

        .btn:hover::before {
            left: 100%;
        }

        .btn-primary {
            background: linear-gradient(135deg, #f59e0b, #f97316);
            color: white;
            box-shadow: 0 8px 25px rgba(245, 158, 11, 0.3);
        }

        .btn-primary:hover {
            transform: translateY(-3px);
            box-shadow: 0 15px 35px rgba(245, 158, 11, 0.4);
        }

        .btn-secondary {
            background: linear-gradient(135deg, #64748b, #475569);
            color: white;
            box-shadow: 0 8px 25px rgba(100, 116, 139, 0.2);
        }

        .btn-secondary:hover {
            transform: translateY(-3px);
            box-shadow: 0 15px 35px rgba(100, 116, 139, 0.3);
        }

        .no-data-message {
            text-align: center;
            padding: 40px 20px;
            color: #64748b;
            font-size: 18px;
            background: rgba(248, 250, 252, 0.8);
            border-radius: 20px;
            border: 1px solid rgba(226, 232, 240, 0.6);
        }

        @media (max-width: 768px) {
            .container {
                margin: 20px auto;
                padding: 24px;
            }

            .form-wrapper {
                padding: 24px;
            }

            .form-row {
                grid-template-columns: 1fr;
                gap: 24px;
            }

            .button-group {
                flex-direction: column;
            }

            .btn {
                width: 100%;
            }

            h1 {
                font-size: 28px;
            }

            .trip-timeline {
                flex-direction: column;
                gap: 12px;
                text-align: center;
            }

            .timeline-arrow {
                transform: rotate(90deg);
            }
        }

        /* Smooth animations */
        .container,
        .form-group,
        .btn {
            animation: fadeInUp 0.6s ease-out;
        }

        .form-group:nth-child(1) { animation-delay: 0.1s; }
        .form-group:nth-child(2) { animation-delay: 0.2s; }
        .form-group:nth-child(3) { animation-delay: 0.3s; }
        .form-group:nth-child(4) { animation-delay: 0.4s; }

        @keyframes fadeInUp {
            from {
                opacity: 0;
                transform: translateY(30px);
            }
            to {
                opacity: 1;
                transform: translateY(0);
            }
        }
    </style>
</head>
<body>
    <div class="container">
        <div class="header-section">
            <div class="header-icon">
                <i class="fas fa-bus"></i>
            </div>
            <h1>Update Trip</h1>
            <p class="subtitle">Modify trip schedule, vehicle assignment, and status</p>
        </div>

        <?php if (!empty($message)): ?>
            <div class="message <?php echo strpos($message, 'Error') === 0 ? 'error' : 'success'; ?>">
                <?php echo htmlspecialchars($message); ?>
            </div>
        <?php endif; ?>

        <?php if (!empty($trip)): ?>
            <div class="form-wrapper">
                <div class="trip-timeline">
                    <div class="timeline-step">
                        <i class="fas fa-clock"></i>
                        <span>Scheduled</span>
                    </div>
                    <i class="fas fa-arrow-right timeline-arrow"></i>
                    <div class="timeline-step">
                        <i class="fas fa-play"></i>
                        <span>Departure</span>
                    </div>
                    <i class="fas fa-arrow-right timeline-arrow"></i>
                    <div class="timeline-step">
                        <i class="fas fa-flag-checkered"></i>
                        <span>Arrival</span>
                    </div>
                </div>

                <form id="update-trip-form" action="update_trip.php?id=<?php echo htmlspecialchars($trip['id']); ?>" method="post">
                    <div class="form-grid">
                        <div class="form-row">
                            <div class="form-group">
                                <label for="route_id">Route</label>
                                <div class="input-wrapper">
                                    <i class="fas fa-route input-icon"></i>
                                    <select id="route_id" name="route_id" required>
                                        <option value="">-- Select Route --</option>
                                        <?php foreach ($routes as $route_option): ?>
                                            <option value="<?php echo htmlspecialchars($route_option['id']); ?>"
                                                <?php echo ($route_option['id'] == $trip['route_id']) ? 'selected' : ''; ?>>
                                                <?php echo htmlspecialchars($route_option['name']); ?>
                                            </option>
                                        <?php endforeach; ?>
                                    </select>
                                </div>
                            </div>

                            <div class="form-group">
                                <label for="car_id">Car</label>
                                <div class="input-wrapper">
                                    <i class="fas fa-car input-icon"></i>
                                    <select id="car_id" name="car_id" required>
                                        <option value="">-- Select Car --</option>
                                        <?php foreach ($carsWithDrivers as $car_option): ?>
                                            <option 
                                                value="<?php echo htmlspecialchars($car_option['id']); ?>"
                                                data-car-name="<?php echo htmlspecialchars($car_option['car_name'] ?? ''); ?>"
                                                data-driver-id="<?php echo htmlspecialchars($car_option['driver_id'] ?? ''); ?>"
                                                <?php echo ($car_option['id'] == $trip['car_id']) ? 'selected' : ''; ?>>
                                                <?php echo htmlspecialchars($car_option['plate_number']); ?>
                                            </option>
                                        <?php endforeach; ?>
                                    </select>
                                </div>
                            </div>
                        </div>

                        <div class="form-row">
                            <div class="form-group">
                                <label for="car_name_display">Car Name</label>
                                <div class="input-wrapper">
                                    <i class="fas fa-tag input-icon"></i>
                                    <input type="text" id="car_name_display" readonly value="<?php echo htmlspecialchars($trip['car_name']); ?>" />
                                    <input type="hidden" id="car_name_hidden" name="car_name" value="<?php echo htmlspecialchars($trip['car_name']); ?>"/>
                                </div>
                            </div>

                            <div class="form-group">
                                <label for="driver_id">Driver</label>
                                <div class="input-wrapper">
                                    <i class="fas fa-user input-icon"></i>
                                    <select id="driver_id" name="driver_id" required>
                                        <option value="">-- Select Driver --</option>
                                        <?php foreach ($drivers as $driver_option): ?>
                                            <option value="<?php echo htmlspecialchars($driver_option['id']); ?>"
                                                <?php echo ($driver_option['id'] == $trip['driver_id']) ? 'selected' : ''; ?>>
                                                <?php echo htmlspecialchars($driver_option['name']); ?>
                                            </option>
                                        <?php endforeach; ?>
                                    </select>
                                </div>
                            </div>
                        </div>

                        <div class="form-group full-width">
                            <label for="departure_time">Scheduled Departure Time</label>
                            <div class="input-wrapper">
                                <i class="fas fa-calendar-alt input-icon"></i>
                                <input type="datetime-local" id="departure_time" name="departure_time" value="<?php echo htmlspecialchars(date('Y-m-d\TH:i', strtotime($trip['departure_time']))); ?>" required />
                            </div>
                        </div>

                        <div class="form-row">
                            <div class="form-group">
                                <label for="actual_departure_time">Actual Departure Time</label>
                                <div class="input-wrapper">
                                    <i class="fas fa-play-circle input-icon"></i>
                                    <input type="datetime-local" id="actual_departure_time" name="actual_departure_time" value="<?php echo !empty($trip['actual_departure_time']) ? htmlspecialchars(date('Y-m-d\TH:i', strtotime($trip['actual_departure_time']))) : ''; ?>" />
                                </div>
                            </div>

                            <div class="form-group">
                                <label for="actual_arrival_time">Actual Arrival Time</label>
                                <div class="input-wrapper">
                                    <i class="fas fa-stop-circle input-icon"></i>
                                    <input type="datetime-local" id="actual_arrival_time" name="actual_arrival_time" value="<?php echo !empty($trip['actual_arrival_time']) ? htmlspecialchars(date('Y-m-d\TH:i', strtotime($trip['actual_arrival_time']))) : ''; ?>" />
                                </div>
                            </div>
                        </div>

                        <div class="form-group full-width">
                            <label for="status">Status</label>
                            <div class="input-wrapper">
                                <i class="fas fa-info-circle input-icon"></i>
                                <input type="text" id="status" name="status" value="<?php echo htmlspecialchars($trip['status']); ?>" required />
                            </div>
                        </div>
                    </div>

                    <div class="button-group">
                        <button type="submit" class="btn btn-primary">
                            <i class="fas fa-save"></i>
                            Update Trip
                        </button>
                        <a href="view_trips.php" class="btn btn-secondary">
                            <i class="fas fa-arrow-left"></i>
                            Back to Trips
                        </a>
                    </div>
                </form>
            </div>
        <?php else: ?>
            <div class="no-data-message">
                <i class="fas fa-exclamation-circle" style="font-size: 48px; margin-bottom: 16px; color: #f59e0b;"></i>
                <p>No trip found for the given ID.</p>
            </div>
        <?php endif; ?>
    </div>

    <script>
        const carSelect = document.getElementById('car_id');
        const carNameDisplay = document.getElementById('car_name_display');
        const carNameHidden = document.getElementById('car_name_hidden');
        const driverSelect = document.getElementById('driver_id');

        // Function to update fields based on selected car
        function syncCarAndDriver() {
            const selectedOption = carSelect.options[carSelect.selectedIndex];
            const carName = selectedOption.getAttribute('data-car-name') || '';
            const driverId = selectedOption.getAttribute('data-driver-id') || '';
            
            // Update car name fields
            carNameDisplay.value = carName;
            carNameHidden.value = carName;

            // Update driver dropdown
            driverSelect.value = driverId;
        }

        // Add event listener to the car select element
        if (carSelect) {
            carSelect.addEventListener('change', syncCarAndDriver);
            
            // Call the function once on page load to set initial values
            syncCarAndDriver();
        }
    </script>
    
   
</body>
</html>