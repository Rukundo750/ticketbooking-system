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
$message_type = ""; // 'success' or 'error'
$daily_schedule = [];
$errors = []; // Array to hold specific validation errors

// Fetch routes for dropdown
try {
    $stmt_routes = $pdo->prepare("SELECT id, name FROM routes ORDER BY name");
    $stmt_routes->execute();
    $routes = $stmt_routes->fetchAll(PDO::FETCH_ASSOC);
} catch (PDOException $e) {
    error_log("Error fetching routes for dropdown: " . $e->getMessage());
    $routes = []; // Ensure routes is always an array
}

// Fetch cars and their assigned drivers for the dropdown
try {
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
    $carsWithDrivers = []; // Ensure carsWithDrivers is always an array
}

// Fetch drivers for dropdown
try {
    $stmt_drivers = $pdo->prepare("SELECT id, name FROM drivers ORDER BY name");
    $stmt_drivers->execute();
    $drivers = $stmt_drivers->fetchAll(PDO::FETCH_ASSOC);
} catch (PDOException $e) {
    error_log("Error fetching drivers for dropdown: " . $e->getMessage());
    $drivers = []; // Ensure drivers is always an array
}

// Check if 'id' parameter exists for fetching data
if (!isset($_GET['id']) || empty($_GET['id'])) {
    header('Location: view_daily_schedules.php');
    exit;
}

$schedule_id = $_GET['id'];

// Fetch existing daily schedule details
try {
    $query = "SELECT ds.id, ds.route_id, ds.car_id, ds.driver_id, ds.car_name, ds.departure_time, ds.is_active FROM daily_schedules ds WHERE ds.id = ?";
    $stmt = $pdo->prepare($query);
    $stmt->execute([$schedule_id]);
    $daily_schedule = $stmt->fetch(PDO::FETCH_ASSOC);

    // If daily schedule not found, redirect
    if (!$daily_schedule) {
        header('Location: view_daily_schedules.php');
        exit;
    }
} catch (PDOException $e) {
    die("Error fetching daily schedule details: " . $e->getMessage());
}

// Handle form submission for update
if ($_SERVER['REQUEST_METHOD'] === 'POST') {
    // Collect and sanitize form data
    $route_id = filter_input(INPUT_POST, 'route_id', FILTER_VALIDATE_INT);
    $car_id = filter_input(INPUT_POST, 'car_id', FILTER_VALIDATE_INT);
    $driver_id = filter_input(INPUT_POST, 'driver_id', FILTER_VALIDATE_INT);
    $car_name = trim($_POST['car_name'] ?? '');
    $departure_time_from_form = trim($_POST['departure_time'] ?? '');
    $is_active = isset($_POST['is_active']) ? 1 : 0;

    // Server-side validation
    if (!$route_id) {
        $errors[] = "Route selection is required.";
    }
    if (!$car_id) {
        $errors[] = "Vehicle selection is required.";
    }
    if (!$driver_id) {
        $errors[] = "Driver assignment is required.";
    }
    if (empty($car_name)) {
        $errors[] = "Vehicle name is required.";
    }
    if (empty($departure_time_from_form)) {
        $errors[] = "Departure time is required.";
    }

    if (empty($errors)) {
        try {
            // Correctly format the departure time for the database
            $scheduled_departure = date('Y-m-d') . ' ' . $departure_time_from_form;

            // Updated query to include all fields and the updated_at timestamp
            $query = "UPDATE daily_schedules SET route_id = ?, car_id = ?, driver_id = ?, car_name = ?, departure_time = ?, is_active = ?, updated_at = NOW() WHERE id = ?";
            $stmt = $pdo->prepare($query);

            if ($stmt->execute([$route_id, $car_id, $driver_id, $car_name, $scheduled_departure, $is_active, $schedule_id])) {
                // Redirect on success
                $_SESSION['message'] = "Daily schedule updated successfully!";
                $_SESSION['message_type'] = "success";
                header('Location: view_daily_schedules.php');
                exit;
            } else {
                $message = "Error updating daily schedule.";
                $message_type = "error";
            }
        } catch (PDOException $e) {
            $message = "Database error updating daily schedule: " . $e->getMessage();
            $message_type = "error";
        }
    } else {
        $message = "Please correct the following errors: <br>" . implode("<br>", $errors);
        $message_type = "error";
    }
}
?>
<!DOCTYPE html>
<html lang="en">
<head>
    <meta charset="UTF-8" />
    <meta name="viewport" content="width=device-width, initial-scale=1" />
    <title>Update Daily Schedule</title>
    <link rel="stylesheet" href="../public/common.css" />
    <link href="https://cdnjs.cloudflare.com/ajax/libs/font-awesome/6.0.0/css/all.min.css" rel="stylesheet">
    <style>
        /* Existing CSS from your provided code */
        * {
            margin: 0;
            padding: 0;
            box-sizing: border-box;
        }

        body {
            font-family: 'Inter', -apple-system, BlinkMacSystemFont, 'Segoe UI', sans-serif;
            background: linear-gradient(135deg, #667eea 0%, #764ba2 100%);
            min-height: 100vh;
            padding: 20px;
        }

        .container {
            max-width: 600px;
            margin: 2rem auto;
            background: rgba(255, 255, 255, 0.95);
            backdrop-filter: blur(20px);
            border-radius: 24px;
            padding: 2.5rem;
            box-shadow:
                0 25px 50px -12px rgba(0, 0, 0, 0.25),
                0 0 0 1px rgba(255, 255, 255, 0.1);
            border: 1px solid rgba(255, 255, 255, 0.2);
            position: relative;
            overflow: hidden;
        }

        .container::before {
            content: '';
            position: absolute;
            top: 0;
            left: 0;
            right: 0;
            height: 4px;
            background: linear-gradient(90deg, #667eea, #764ba2, #f093fb, #f5576c);
            background-size: 300% 300%;
            animation: gradient 3s ease infinite;
        }

        @keyframes gradient {
            0% { background-position: 0% 50%; }
            50% { background-position: 100% 50%; }
            100% { background-position: 0% 50%; }
        }

        .header-section {
            text-align: center;
            margin-bottom: 2.5rem;
        }

        .header-icon {
            width: 60px;
            height: 60px;
            background: linear-gradient(135deg, #667eea, #764ba2);
            border-radius: 20px;
            display: inline-flex;
            align-items: center;
            justify-content: center;
            margin-bottom: 1rem;
            color: white;
            font-size: 24px;
        }

        h1 {
            font-size: 2rem;
            font-weight: 700;
            background: linear-gradient(135deg, #1e3c72, #2a5298);
            -webkit-background-clip: text;
            -webkit-text-fill-color: transparent;
            background-clip: text;
            margin-bottom: 0.5rem;
        }

        .subtitle {
            color: #64748b;
            font-size: 0.95rem;
        }

        .alert {
            padding: 1rem 1.25rem;
            border-radius: 12px;
            margin-bottom: 1.5rem;
            display: flex;
            align-items: center;
            gap: 0.75rem;
            font-weight: 500;
            animation: slideDown 0.3s ease;
        }

        .alert-success {
            background: rgba(34, 197, 94, 0.1);
            color: #166534;
            border: 1px solid rgba(34, 197, 94, 0.2);
        }

        .alert-error {
            background: rgba(239, 68, 68, 0.1);
            color: #dc2626;
            border: 1px solid rgba(239, 68, 68, 0.2);
        }

        @keyframes slideDown {
            from { opacity: 0; transform: translateY(-10px); }
            to { opacity: 1; transform: translateY(0); }
        }

        .form-grid {
            display: grid;
            gap: 1.5rem;
        }

        .form-group {
            position: relative;
        }

        .form-label {
            display: block;
            font-weight: 600;
            color: #374151;
            margin-bottom: 0.5rem;
            font-size: 0.9rem;
            text-transform: uppercase;
            letter-spacing: 0.025em;
        }

        .form-control {
            width: 100%;
            padding: 0.875rem 1rem;
            font-size: 1rem;
            border: 2px solid #e5e7eb;
            border-radius: 12px;
            background: #ffffff;
            transition: all 0.2s cubic-bezier(0.4, 0, 0.2, 1);
            font-family: inherit;
        }

        .form-control:focus {
            outline: none;
            border-color: #667eea;
            box-shadow: 0 0 0 3px rgba(102, 126, 234, 0.1);
            transform: translateY(-1px);
        }

        .form-control:hover {
            border-color: #d1d5db;
        }

        .form-control[readonly] {
            background: #f8fafc;
            color: #64748b;
            cursor: not-allowed;
        }

        .select-wrapper {
            position: relative;
        }

        .select-wrapper::after {
            content: '\f107';
            font-family: 'Font Awesome 6 Free';
            font-weight: 900;
            position: absolute;
            right: 1rem;
            top: 50%;
            transform: translateY(-50%);
            color: #9ca3af;
            pointer-events: none;
        }

        select.form-control {
            appearance: none;
            background-image: none;
            padding-right: 2.5rem;
            cursor: pointer;
        }

        .checkbox-group {
            display: flex;
            align-items: center;
            gap: 0.75rem;
            padding: 1rem;
            background: #f8fafc;
            border-radius: 12px;
            border: 2px solid #e5e7eb;
            transition: all 0.2s ease;
        }

        .checkbox-group:hover {
            background: #f1f5f9;
            border-color: #d1d5db;
        }

        .custom-checkbox {
            position: relative;
            display: inline-block;
        }

        .custom-checkbox input[type="checkbox"] {
            opacity: 0;
            position: absolute;
            width: 20px;
            height: 20px;
        }

        .checkmark {
            display: inline-block;
            width: 20px;
            height: 20px;
            background: #ffffff;
            border: 2px solid #d1d5db;
            border-radius: 6px;
            position: relative;
            transition: all 0.2s ease;
        }

        .custom-checkbox input[type="checkbox"]:checked + .checkmark {
            background: linear-gradient(135deg, #667eea, #764ba2);
            border-color: #667eea;
        }

        .custom-checkbox input[type="checkbox"]:checked + .checkmark::after {
            content: '\f00c';
            font-family: 'Font Awesome 6 Free';
            font-weight: 900;
            position: absolute;
            color: white;
            font-size: 12px;
            top: 50%;
            left: 50%;
            transform: translate(-50%, -50%);
        }

        .checkbox-label {
            font-weight: 600;
            color: #374151;
            cursor: pointer;
            user-select: none;
        }

        .button-group {
            display: flex;
            gap: 1rem;
            margin-top: 2rem;
            justify-content: center;
            flex-wrap: wrap;
        }

        .btn {
            padding: 0.875rem 2rem;
            border: none;
            border-radius: 12px;
            font-size: 1rem;
            font-weight: 600;
            cursor: pointer;
            text-decoration: none;
            display: inline-flex;
            align-items: center;
            gap: 0.5rem;
            transition: all 0.2s cubic-bezier(0.4, 0, 0.2, 1);
            position: relative;
            overflow: hidden;
            text-align: center;
            min-width: 140px;
            justify-content: center;
        }

        .btn-primary {
            background: linear-gradient(135deg, #667eea, #764ba2);
            color: white;
            box-shadow: 0 4px 14px rgba(102, 126, 234, 0.3);
        }

        .btn-primary:hover {
            transform: translateY(-2px);
            box-shadow: 0 8px 25px rgba(102, 126, 234, 0.4);
        }

        .btn-secondary {
            background: #f8fafc;
            color: #64748b;
            border: 2px solid #e2e8f0;
        }

        .btn-secondary:hover {
            background: #f1f5f9;
            color: #475569;
            transform: translateY(-1px);
        }

        .loading-overlay {
            position: absolute;
            top: 0;
            left: 0;
            right: 0;
            bottom: 0;
            background: rgba(255, 255, 255, 0.8);
            display: none;
            align-items: center;
            justify-content: center;
            border-radius: 24px;
            backdrop-filter: blur(4px);
        }

        .spinner {
            width: 40px;
            height: 40px;
            border: 4px solid #f3f4f6;
            border-top: 4px solid #667eea;
            border-radius: 50%;
            animation: spin 1s linear infinite;
        }

        @keyframes spin {
            0% { transform: rotate(0deg); }
            100% { transform: rotate(360deg); }
        }

        @media (max-width: 640px) {
            .container {
                margin: 1rem;
                padding: 1.5rem;
                border-radius: 20px;
            }

            h1 {
                font-size: 1.5rem;
            }

            .button-group {
                flex-direction: column;
            }

            .btn {
                width: 100%;
            }
        }
        
        /* === New/Updated CSS for validation === */
        
        .alert-error.specific-errors {
            background: rgba(239, 68, 68, 0.1);
            color: #dc2626;
            border: 1px solid rgba(239, 68, 68, 0.2);
        }
        
        .form-control.error {
            border-color: #ef4444 !important;
            box-shadow: 0 0 0 3px rgba(239, 68, 68, 0.1);
        }

    </style>
</head>
<body>
    <div class="container">
        <div class="loading-overlay" id="loadingOverlay">
            <div class="spinner"></div>
        </div>

        <div class="header-section">
            <div class="header-icon">
                <i class="fas fa-calendar-edit"></i>
            </div>
            <h1>Update Daily Schedule</h1>
            <p class="subtitle">Modify the schedule details for optimal route management</p>
        </div>

        <?php if (!empty($message)): ?>
            <div class="alert alert-<?php echo htmlspecialchars($message_type); ?> specific-errors">
                <i class="fas <?php echo ($message_type === 'error') ? 'fa-exclamation-triangle' : 'fa-check-circle'; ?>"></i>
                <?php echo $message; ?>
            </div>
        <?php endif; ?>

        <?php if (!empty($daily_schedule)): ?>
            <form id="update-daily-schedule-form" action="update_daily_schedule.php?id=<?php echo htmlspecialchars($daily_schedule['id']); ?>" method="post">
                <div class="form-grid">
                    <div class="form-group">
                        <label class="form-label" for="route_id">
                            <i class="fas fa-route"></i> Route Selection
                        </label>
                        <div class="select-wrapper">
                            <select id="route_id" name="route_id" class="form-control <?php echo in_array('Route selection is required.', $errors) ? 'error' : ''; ?>" required>
                                <option value="">Choose a route...</option>
                                <?php foreach ($routes as $route_option): ?>
                                    <option value="<?php echo htmlspecialchars($route_option['id']); ?>"
                                        <?php echo ($route_option['id'] == $daily_schedule['route_id']) ? 'selected' : ''; ?>>
                                        <?php echo htmlspecialchars($route_option['name']); ?>
                                    </option>
                                <?php endforeach; ?>
                            </select>
                        </div>
                    </div>

                    <div class="form-group">
                        <label class="form-label" for="car_id">
                            <i class="fas fa-car"></i> Vehicle Selection
                        </label>
                        <div class="select-wrapper">
                            <select id="car_id" name="car_id" class="form-control <?php echo in_array('Vehicle selection is required.', $errors) ? 'error' : ''; ?>" required>
                                <option value="">Select vehicle...</option>
                                <?php foreach ($carsWithDrivers as $car_option): ?>
                                    <option
                                        value="<?php echo htmlspecialchars($car_option['id']); ?>"
                                        data-car-name="<?php echo htmlspecialchars($car_option['car_name'] ?? ''); ?>"
                                        data-driver-id="<?php echo htmlspecialchars($car_option['driver_id'] ?? ''); ?>"
                                        <?php echo ($car_option['id'] == $daily_schedule['car_id']) ? 'selected' : ''; ?>>
                                        <?php echo htmlspecialchars($car_option['plate_number']); ?>
                                    </option>
                                <?php endforeach; ?>
                            </select>
                        </div>
                    </div>

                    <div class="form-group">
                        <label class="form-label" for="car_name">
                            <i class="fas fa-tag"></i> Vehicle Name
                        </label>
                        <input type="text" id="car_name" name="car_name" class="form-control <?php echo in_array('Vehicle name is required.', $errors) ? 'error' : ''; ?>"
                                value="<?php echo htmlspecialchars($daily_schedule['car_name']); ?>" readonly />
                    </div>

                    <div class="form-group">
                        <label class="form-label" for="driver_id">
                            <i class="fas fa-user"></i> Driver Assignment
                        </label>
                        <div class="select-wrapper">
                            <select id="driver_id" name="driver_id" class="form-control <?php echo in_array('Driver assignment is required.', $errors) ? 'error' : ''; ?>" required>
                                <option value="">Assign driver...</option>
                                <?php foreach ($drivers as $driver_option): ?>
                                    <option value="<?php echo htmlspecialchars($driver_option['id']); ?>"
                                        <?php echo ($driver_option['id'] == $daily_schedule['driver_id']) ? 'selected' : ''; ?>>
                                        <?php echo htmlspecialchars($driver_option['name']); ?>
                                    </option>
                                <?php endforeach; ?>
                            </select>
                        </div>
                    </div>

                    <div class="form-group">
                        <label class="form-label" for="departure_time">
                            <i class="fas fa-clock"></i> Departure Time
                        </label>
                        <input type="time" id="departure_time" name="departure_time" class="form-control <?php echo in_array('Departure time is required.', $errors) ? 'error' : ''; ?>"
                                value="<?php echo htmlspecialchars(date('H:i', strtotime($daily_schedule['departure_time']))); ?>" required />
                    </div>

                    <div class="form-group">
                        <div class="checkbox-group">
                            <div class="custom-checkbox">
                                <input type="checkbox" id="is_active" name="is_active" value="1"
                                        <?php echo $daily_schedule['is_active'] ? 'checked' : ''; ?> />
                                <span class="checkmark"></span>
                            </div>
                            <label class="checkbox-label" for="is_active">
                                <i class="fas fa-power-off"></i> Schedule Active Status
                            </label>
                        </div>
                    </div>
                </div>

                <div class="button-group">
                    <button type="submit" class="btn btn-primary">
                        <i class="fas fa-save"></i>
                        Update Schedule
                    </button>
                    <a href="view_daily_schedules.php" class="btn btn-secondary">
                        <i class="fas fa-arrow-left"></i>
                        Back to List
                    </a>
                </div>
            </form>
        <?php else: ?>
            <div class="alert alert-error">
                <i class="fas fa-exclamation-triangle"></i>
                No daily schedule found for the specified ID.
            </div>
            <div class="button-group">
                <a href="view_daily_schedules.php" class="btn btn-secondary">
                    <i class="fas fa-arrow-left"></i>
                    Back to List
                </a>
            </div>
        <?php endif; ?>
    </div>

    <script>
        const carSelect = document.getElementById('car_id');
        const carNameInput = document.getElementById('car_name');
        const driverSelect = document.getElementById('driver_id');
        const form = document.getElementById('update-daily-schedule-form');
        const loadingOverlay = document.getElementById('loadingOverlay');

        function syncCarAndDriver() {
            const selectedOption = carSelect.options[carSelect.selectedIndex];
            const carName = selectedOption.getAttribute('data-car-name') || '';
            const driverId = selectedOption.getAttribute('data-driver-id') || '';

            // Update car name input field
            carNameInput.value = carName;

            // Update driver dropdown
            if (driverSelect) {
                driverSelect.value = driverId;
            }
        }

        // Form validation and submission
        if (form) {
            form.addEventListener('submit', function(e) {
                // Simple front-end validation
                let isValid = true;
                const requiredFields = ['route_id', 'car_id', 'driver_id', 'departure_time'];

                requiredFields.forEach(fieldId => {
                    const field = document.getElementById(fieldId);
                    if (!field || field.value.trim() === '') {
                        field.classList.add('error');
                        isValid = false;
                    } else {
                        field.classList.remove('error');
                    }
                });

                if (!isValid) {
                    e.preventDefault();
                    // Optional: Scroll to the first error
                    const firstErrorField = document.querySelector('.form-control.error');
                    if (firstErrorField) {
                        firstErrorField.focus();
                    }
                } else {
                    // Show loading overlay on valid submission
                    loadingOverlay.style.display = 'flex';
                }
            });
            
            // Remove error class on user input
            form.querySelectorAll('.form-control').forEach(input => {
                input.addEventListener('input', () => {
                    if (input.classList.contains('error')) {
                        input.classList.remove('error');
                    }
                });
            });
        }

        // Car selection event listener
        if (carSelect) {
            carSelect.addEventListener('change', syncCarAndDriver);
            syncCarAndDriver(); // Call on page load to set initial values
        }

        // Auto-hide alerts after 5 seconds
        const alertBox = document.querySelector('.alert');
        if (alertBox) {
            setTimeout(() => {
                alertBox.style.transition = 'opacity 0.5s ease-out';
                alertBox.style.opacity = '0';
                setTimeout(() => {
                    alertBox.style.display = 'none';
                }, 500);
            }, 5000);
        }
    </script>
</body>
</html>