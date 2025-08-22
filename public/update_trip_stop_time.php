<?php
// Enable error reporting for debugging
error_reporting(E_ALL);
ini_set('display_errors', 1);

session_start();
require '../config/database.php';

// Check if admin is logged in
if (!isset($_SESSION['admin_id'])) {
    header('Location: admin_login.php'); // Redirect to admin_login.php if not logged in
    exit;
}

// Ensure an ID is provided in the URL
if (!isset($_GET['id'])) {
    $_SESSION['message'] = "<p style='color:red;'>No record ID provided!</p>";
    header('Location: view_trip_stop_times.php');
    exit;
}

$id = intval($_GET['id']); // Sanitize the ID

// Fetch the trip_stop_time record to be edited
$stmt = $pdo->prepare("SELECT * FROM trip_stop_times WHERE id = ?");
$stmt->execute([$id]);
$record = $stmt->fetch(PDO::FETCH_ASSOC);

if (!$record) {
    // Set a session message for redirection if record not found
    $_SESSION['message'] = "<p style='color:red;'>Record not found!</p>";
    header('Location: view_trip_stop_times.php');
    exit;
}

$message = ""; // Initialize message variable for displaying feedback

// Fetch trips with detailed info for the dropdown
// CORRECTED SQL: Changed 'scheduled_departure_time' to 'departure_time'
$stmtTrips = $pdo->query("
    SELECT
        t.id,
        t.route_id,
        t.car_id,
        t.departure_time,
        r.name AS route_name,
        ds.departure_time AS daily_schedule_departure_time, -- Renamed to avoid confusion
        c.plate_number,
        c.name AS car_name
    FROM trips t
    LEFT JOIN routes r ON t.route_id = r.id
    LEFT JOIN daily_schedules ds ON ds.route_id = t.route_id AND ds.car_id = t.car_id
    LEFT JOIN cars c ON t.car_id = c.id
    ORDER BY r.name, ds.departure_time
");
$trips = $stmtTrips->fetchAll(PDO::FETCH_ASSOC);

// Handle update POST request
if ($_SERVER['REQUEST_METHOD'] === 'POST') {
    $trip_id = $_POST['trip_id'] ?? '';
    $stop_id = $_POST['stop_id'] ?? '';
    $arrival_time_str = $_POST['arrival_time'] ?? '';    // HH:MM string from form
    $departure_time_str = $_POST['departure_time'] ?? ''; // HH:MM string from form

    if (empty($trip_id) || empty($stop_id) || empty($arrival_time_str) || empty($departure_time_str)) {
        $message = "⚠️ Please fill all required fields.";
    } else {
        // Get trip info (route, car, and departure_time) for the selected trip
        // CORRECTED SQL: Changed 'scheduled_departure_time' to 'departure_time'
        $stmtTrip = $pdo->prepare("SELECT route_id, car_id, departure_time FROM trips WHERE id = ? LIMIT 1");
        $stmtTrip->execute([$trip_id]);
        $selectedTripData = $stmtTrip->fetch(PDO::FETCH_ASSOC);

        if (!$selectedTripData) {
            $message = "⚠️ Error: Selected trip not found.";
        } else {
            $route_id = $selectedTripData['route_id'];
            $car_id   = $selectedTripData['car_id'];
            $scheduledDepartureDateTime = $selectedTripData['departure_time'];

            // Validate the time strings received from POST (HH:MM format)
            if (!preg_match('/^([01]\d|2[0-3]):([0-5]\d)$/', $arrival_time_str) || !preg_match('/^([01]\d|2[0-3]):([0-5]\d)$/', $departure_time_str)) {
                $message = "⛔ ERROR: Invalid time format submitted. Please ensure times are in HH:MM format (e.g., 08:30).";
            } else {
                // Extract the date part from the trip's departure_time (e.g., '2025-08-03')
                // This ensures we save a full datetime string to the database while working with just HH:MM from form
                $datePart = date('Y-m-d', strtotime($scheduledDepartureDateTime));

                // Combine the date part with the submitted time parts (HH:MM) to get full datetime strings
                $full_arrival_datetime = $datePart . ' ' . $arrival_time_str . ':00'; // Add ':00' for seconds
                $full_departure_datetime = $datePart . ' ' . $departure_time_str . ':00'; // Add ':00' for seconds
            }

            // If no errors so far, proceed with origin stop validation and duplicate check
            if (empty($message)) {
                // Get origin stop for the selected route
                $stmtRoute = $pdo->prepare("SELECT origin_stop_id FROM routes WHERE id = ? LIMIT 1");
                $stmtRoute->execute([$route_id]);
                $origin_stop_id = $stmtRoute->fetchColumn();

                // Validate origin stop time (if the selected stop is the origin stop)
                if ($stop_id == $origin_stop_id) {
                    $stmtSchedule = $pdo->prepare("SELECT departure_time FROM daily_schedules WHERE route_id = ? AND car_id = ?");
                    $stmtSchedule->execute([$route_id, $car_id]);
                    $schedules = $stmtSchedule->fetchAll(PDO::FETCH_COLUMN);

                    $daily_schedule_time_match_found = false;
                    foreach ($schedules as $time) {
                        // Compare HH:MM from the submitted full datetime strings with daily schedule HH:MM
                        // We use strtotime on $time as well in case it's stored as datetime in daily_schedules
                        if (date('H:i', strtotime($full_arrival_datetime)) === date('H:i', strtotime($time)) &&
                            date('H:i', strtotime($full_departure_datetime)) === date('H:i', strtotime($time))) {
                            $daily_schedule_time_match_found = true;
                            break;
                        }
                    }

                    if (!$daily_schedule_time_match_found) {
                        $message = "⛔ ERROR: For the origin stop, arrival & departure time must match the trip's scheduled departure time.";
                    }
                }
            }

            // Check for duplicate record (excluding the current record being updated)
            if (empty($message)) {
                $stmtDup = $pdo->prepare("
                    SELECT COUNT(*) FROM trip_stop_times
                    WHERE trip_id = ? AND stop_id = ? AND arrival_time = ? AND departure_time = ? AND id != ?
                ");
                $stmtDup->execute([$trip_id, $stop_id, $full_arrival_datetime, $full_departure_datetime, $id]);
                $dupCount = $stmtDup->fetchColumn();

                if ($dupCount > 0) {
                    $message = "⛔ ERROR: This exact trip stop time combination already exists for another record.";
                }
            }

            // If all validations pass, perform the update
            if (empty($message)) {
                $update_stmt = $pdo->prepare("
                    UPDATE trip_stop_times
                    SET trip_id = ?, stop_id = ?, arrival_time = ?, departure_time = ?, updated_at = NOW()
                    WHERE id = ?
                ");
                $result = $update_stmt->execute([$trip_id, $stop_id, $full_arrival_datetime, $full_departure_datetime, $id]);

                if ($result) {
                    $_SESSION['message'] = "✅ Trip stop time updated successfully.";
                    header("Location: view_trip_stop_times.php");
                    exit;
                } else {
                    $message = "❌ Error updating record in the database.";
                }
            }
        }
    }
}

// --- PHP variables for JavaScript initialization (FIXED - Robust handling of potentially empty times) ---
$jsInitialRecordTripId = htmlspecialchars($record['trip_id']);
$jsInitialRecordStopId = htmlspecialchars($record['stop_id']);

// Safely format arrival/departure times for JavaScript - FIXED VERSION
$jsArrivalTimestamp = false;
if (!empty($record['arrival_time']) && $record['arrival_time'] !== null) {
    $jsArrivalTimestamp = strtotime($record['arrival_time']);
}
$jsInitialRecordArrival = ($jsArrivalTimestamp !== false) ? date('H:i', $jsArrivalTimestamp) : '';

$jsDepartureTimestamp = false;
if (!empty($record['departure_time']) && $record['departure_time'] !== null) {
    $jsDepartureTimestamp = strtotime($record['departure_time']);
}
$jsInitialRecordDeparture = ($jsDepartureTimestamp !== false) ? date('H:i', $jsDepartureTimestamp) : '';

?>



<!DOCTYPE html>
<html lang="en">
<head>
    <meta charset="UTF-8">
    <meta name="viewport" content="width=device-width, initial-scale=1.0">
    <title>Update Trip Stop Time</title>
    <link href="https://cdnjs.cloudflare.com/ajax/libs/font-awesome/6.4.0/css/all.min.css" rel="stylesheet">
    <style>
        * {
            margin: 0;
            padding: 0;
            box-sizing: border-box;
        }

        body {
            font-family: 'Inter', -apple-system, BlinkMacSystemFont, 'Segoe UI', Roboto, sans-serif;
            background: linear-gradient(135deg, #667eea 0%, #764ba2 100%);
            min-height: 100vh;
            display: flex;
            align-items: center;
            justify-content: center;
            padding: 20px;
        }

        .form-container {
            background: rgba(255, 255, 255, 0.95);
            backdrop-filter: blur(20px);
            border-radius: 24px;
            padding: 48px;
            width: 100%;
            max-width: 650px;
            box-shadow: 0 32px 64px rgba(0, 0, 0, 0.12);
            border: 1px solid rgba(255, 255, 255, 0.2);
            position: relative;
            overflow: hidden;
        }

        .form-container::before {
            content: '';
            position: absolute;
            top: 0;
            left: 0;
            right: 0;
            height: 4px;
            background: linear-gradient(90deg, #667eea, #764ba2, #f093fb, #f5576c);
            background-size: 400% 400%;
            animation: gradientShift 3s ease infinite;
        }

        @keyframes gradientShift {
            0%, 100% { background-position: 0% 50%; }
            50% { background-position: 100% 50%; }
        }

        .form-header {
            text-align: center;
            margin-bottom: 40px;
        }

        .form-header h2 {
            font-size: 32px;
            font-weight: 700;
            color: #1f2937;
            margin-bottom: 8px;
            letter-spacing: -0.5px;
            display: flex;
            align-items: center;
            justify-content: center;
            gap: 12px;
        }

        .form-header .header-icon {
            font-size: 28px;
            color: #667eea;
        }

        .form-header p {
            color: #6b7280;
            font-size: 16px;
            font-weight: 400;
        }

        .message {
            margin-bottom: 32px;
            padding: 16px 20px;
            border-radius: 12px;
            display: flex;
            align-items: center;
            gap: 12px;
            font-weight: 500;
            animation: slideIn 0.3s ease-out;
        }

        .message.success {
            background: linear-gradient(135deg, #10b981, #059669);
            color: white;
            box-shadow: 0 8px 32px rgba(16, 185, 129, 0.2);
        }

        .message.error {
            background: linear-gradient(135deg, #ef4444, #dc2626);
            color: white;
            box-shadow: 0 8px 32px rgba(239, 68, 68, 0.2);
        }

        @keyframes slideIn {
            from { opacity: 0; transform: translateY(-10px); }
            to { opacity: 1; transform: translateY(0); }
        }

        .form-group {
            margin-bottom: 32px;
            position: relative;
        }

        .input-group {
            position: relative;
        }

        .input-icon {
            position: absolute;
            left: 16px;
            top: 50%;
            transform: translateY(-50%);
            color: #9ca3af;
            font-size: 18px;
            z-index: 2;
        }

        label {
            display: block;
            font-weight: 600;
            color: #374151;
            margin-bottom: 12px;
            font-size: 15px;
            letter-spacing: 0.3px;
            display: flex;
            align-items: center;
            gap: 8px;
        }

        label i {
            color: #667eea;
            font-size: 14px;
        }

        select,
        input[type="time"] {
            width: 100%;
            padding: 16px 16px 16px 52px;
            font-size: 16px;
            border: 2px solid #e5e7eb;
            border-radius: 16px;
            background: #ffffff;
            transition: all 0.3s cubic-bezier(0.4, 0, 0.2, 1);
            font-weight: 500;
            color: #1f2937;
            appearance: none;
        }

        select {
            cursor: pointer;
            background-image: url("data:image/svg+xml,%3csvg xmlns='http://www.w3.org/2000/svg' fill='none' viewBox='0 0 20 20'%3e%3cpath stroke='%236b7280' stroke-linecap='round' stroke-linejoin='round' stroke-width='1.5' d='M6 8l4 4 4-4'/%3e%3c/svg%3e");
            background-position: right 12px center;
            background-repeat: no-repeat;
            background-size: 16px;
            padding-right: 48px;
        }

        select:disabled {
            background-color: #f9fafb;
            color: #9ca3af;
            cursor: not-allowed;
            opacity: 0.6;
        }

        select:focus,
        input[type="time"]:focus {
            outline: none;
            border-color: #667eea;
            box-shadow: 0 0 0 4px rgba(102, 126, 234, 0.1);
            transform: translateY(-2px);
        }

        select:focus + .input-icon,
        input[type="time"]:focus + .input-icon {
            color: #667eea;
        }

        /* Time inputs */
        .time-grid {
            display: grid;
            grid-template-columns: 1fr 1fr;
            gap: 24px;
        }

        /* Loading state for dropdowns */
        .loading-dropdown {
            background: linear-gradient(90deg, #f3f4f6, #e5e7eb, #f3f4f6);
            background-size: 200% 100%;
            animation: shimmer 1.5s infinite;
        }

        @keyframes shimmer {
            0% { background-position: -200% 0; }
            100% { background-position: 200% 0; }
        }

        .button-group {
            display: flex;
            gap: 16px;
            margin-top: 40px;
        }

        .btn {
            flex: 1;
            padding: 16px 32px;
            font-size: 16px;
            font-weight: 600;
            border: none;
            border-radius: 16px;
            cursor: pointer;
            transition: all 0.3s cubic-bezier(0.4, 0, 0.2, 1);
            text-decoration: none;
            display: inline-flex;
            align-items: center;
            justify-content: center;
            gap: 8px;
            letter-spacing: 0.3px;
            position: relative;
            overflow: hidden;
        }

        .btn-primary {
            background: linear-gradient(135deg, #667eea 0%, #764ba2 100%);
            color: white;
            box-shadow: 0 8px 32px rgba(102, 126, 234, 0.3);
        }

        .btn-primary:hover {
            transform: translateY(-3px);
            box-shadow: 0 16px 48px rgba(102, 126, 234, 0.4);
        }

        .btn-secondary {
            background: #f8fafc;
            color: #64748b;
            border: 2px solid #e2e8f0;
            box-shadow: 0 4px 16px rgba(0, 0, 0, 0.04);
        }

        .btn-secondary:hover {
            background: #f1f5f9;
            border-color: #cbd5e1;
            transform: translateY(-2px);
            box-shadow: 0 8px 24px rgba(0, 0, 0, 0.08);
        }

        .btn i {
            font-size: 16px;
        }

        /* Loading state */
        .btn-loading {
            pointer-events: none;
            opacity: 0.7;
        }

        .btn-loading::before {
            content: '';
            position: absolute;
            top: 50%;
            left: 50%;
            width: 20px;
            height: 20px;
            margin-top: -10px;
            margin-left: -10px;
            border: 2px solid transparent;
            border-top: 2px solid currentColor;
            border-radius: 50%;
            animation: spin 1s linear infinite;
        }

        @keyframes spin {
            0% { transform: rotate(0deg); }
            100% { transform: rotate(360deg); }
        }

        /* Responsive design */
        @media (max-width: 768px) {
            .time-grid {
                grid-template-columns: 1fr;
                gap: 20px;
            }
            
            .form-container {
                padding: 32px 24px;
                margin: 16px;
                border-radius: 20px;
            }

            .form-header h2 {
                font-size: 28px;
            }

            .button-group {
                flex-direction: column;
            }

            .btn {
                width: 100%;
            }
        }

        /* Custom animations */
        .form-group {
            animation: fadeInUp 0.6s ease-out;
            animation-fill-mode: backwards;
        }

        .form-group:nth-child(1) { animation-delay: 0.1s; }
        .form-group:nth-child(2) { animation-delay: 0.2s; }
        .form-group:nth-child(3) { animation-delay: 0.3s; }
        .form-group:nth-child(4) { animation-delay: 0.4s; }
        .form-group:nth-child(5) { animation-delay: 0.5s; }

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

        /* Status indicators */
        .status-indicator {
            position: absolute;
            right: 16px;
            top: 50%;
            transform: translateY(-50%);
            font-size: 14px;
            z-index: 3;
        }

        .status-loading {
            color: #f59e0b;
            animation: pulse 2s infinite;
        }

        .status-success {
            color: #10b981;
        }

        .status-error {
            color: #ef4444;
        }

        @keyframes pulse {
            0%, 100% { opacity: 1; }
            50% { opacity: 0.5; }
        }

        /* Enhanced time input styling */
        input[type="time"]::-webkit-calendar-picker-indicator {
            background: url("data:image/svg+xml,%3csvg xmlns='http://www.w3.org/2000/svg' fill='none' viewBox='0 0 24 24' stroke='%23667eea'%3e%3cpath stroke-linecap='round' stroke-linejoin='round' stroke-width='2' d='M12 8v4l3 3m6-3a9 9 0 11-18 0 9 9 0 0118 0z'/%3e%3c/svg%3e") no-repeat;
            background-size: 20px;
            cursor: pointer;
        }
    </style>
</head>
<body>
    <div class="form-container">
        <div class="form-header">
            <h2>
                <i class="fas fa-clock header-icon"></i>
                Update Trip Stop Time
            </h2>
            <p>Modify trip schedule and stop timing information</p>
        </div>

        <?php if ($message): ?>
        <div class="message <?= strpos($message, 'ERROR') !== false || strpos($message, '⚠️') !== false || strpos($message, '❌') !== false ? 'error' : 'success'; ?>">
            <i class="fas <?= strpos($message, 'ERROR') !== false || strpos($message, '⚠️') !== false || strpos($message, '❌') !== false ? 'fa-exclamation-triangle' : 'fa-check-circle'; ?>"></i>
            <span><?= htmlspecialchars($message); ?></span>
        </div>
        <?php endif; ?>

        <form method="POST" id="updateForm">
            <div class="form-group">
                <label for="trip_id">
                    <i class="fas fa-route"></i> Trip
                </label>
                <div class="input-group">
                    <select id="trip_id" name="trip_id" required>
                        <option value="">-- Select Trip --</option>
                        <?php foreach ($trips as $trip):
                            // Use daily_schedule_departure_time if available, otherwise fallback to departure_time for data-attribute
                            $tripDepartureTime = '';
                            if (!empty($trip['daily_schedule_departure_time'])) {
                                $tripDepartureTime = date('H:i', strtotime($trip['daily_schedule_departure_time']));
                            } elseif (!empty($trip['departure_time'])) {
                                // Fallback in case daily_schedules link is missing, though daily_schedules is preferred
                                $tripDepartureTime = date('H:i', strtotime($trip['departure_time']));
                            }

                            $displayDepartureTime = $tripDepartureTime ?: 'No Time';

                            $tripLabel = htmlspecialchars($trip['route_name']) .
                                         " | Plate: " . htmlspecialchars($trip['plate_number']) .
                                         " | Car: " . htmlspecialchars($trip['car_name']) .
                                         " | Time: " . $displayDepartureTime;
                        ?>
                            <option
                                value="<?= htmlspecialchars($trip['id']) ?>"
                                data-route-id="<?= htmlspecialchars($trip['route_id']) ?>"
                                data-car-id="<?= htmlspecialchars($trip['car_id']) ?>"
                                data-departure-time="<?= $tripDepartureTime ?>"
                                <?= ($trip['id'] == $record['trip_id']) ? 'selected' : '' ?>
                            >
                                <?= $tripLabel ?>
                            </option>
                        <?php endforeach; ?>
                    </select>
                    <i class="fas fa-route input-icon"></i>
                    <i class="fas fa-spinner fa-spin status-indicator status-loading" id="trip-loading" style="display: none;"></i>
                </div>
            </div>

            <div class="form-group">
                <label for="stop_id">
                    <i class="fas fa-map-marker-alt"></i> Stop
                </label>
                <div class="input-group">
                    <select id="stop_id" name="stop_id" required disabled>
                        <option value="">-- Select Stop --</option>
                    </select>
                    <i class="fas fa-map-marker-alt input-icon"></i>
                    <i class="fas fa-spinner fa-spin status-indicator status-loading" id="stop-loading" style="display: none;"></i>
                </div>
            </div>

            <div class="time-grid">
                <div class="form-group">
                    <label for="arrival_time">
                        <i class="fas fa-clock"></i> Arrival Time
                    </label>
                    <div class="input-group">
                        <select id="arrival_time_dropdown" name="arrival_time" style="display:none;" disabled></select>
                        <input type="time" id="arrival_time_manual" name="arrival_time" value="" required />
                        <i class="fas fa-clock input-icon"></i>
                    </div>
                </div>

                <div class="form-group">
                    <label for="departure_time">
                        <i class="fas fa-clock"></i> Departure Time
                    </label>
                    <div class="input-group">
                        <select id="departure_time_dropdown" name="departure_time" style="display:none;" disabled></select>
                        <input type="time" id="departure_time_manual" name="departure_time" value="" required />
                        <i class="fas fa-clock input-icon"></i>
                    </div>
                </div>
            </div>

            <div class="button-group">
                <button type="submit" class="btn btn-primary" id="updateBtn">
                    <i class="fas fa-save"></i>
                    Update Schedule
                </button>
                <button type="button" onclick="window.location.href='view_trip_stop_times.php'" class="btn btn-secondary">
                    <i class="fas fa-arrow-left"></i>
                    Go Back
                </button>
            </div>
        </form>
    </div>

    <script>
        const tripSelect = document.getElementById('trip_id');
        const stopSelect = document.getElementById('stop_id');
        const arrivalDropdown = document.getElementById('arrival_time_dropdown');
        const departureDropdown = document.getElementById('departure_time_dropdown');
        const arrivalManual = document.getElementById('arrival_time_manual');
        const departureManual = document.getElementById('departure_time_manual');
        const tripLoading = document.getElementById('trip-loading');
        const stopLoading = document.getElementById('stop-loading');

        // Store the initial record values from PHP for initial load
        const initialRecordTripId = "<?= $jsInitialRecordTripId ?>";
        const initialRecordStopId = "<?= $jsInitialRecordStopId ?>";
        const initialRecordArrival = "<?= $jsInitialRecordArrival ?>"; // This will be HH:MM or empty string
        const initialRecordDeparture = "<?= $jsInitialRecordDeparture ?>"; // This will be HH:MM or empty string

        // Flag to indicate if it's the initial page load (before user interaction)
        let isInitialLoad = true;

        /**
         * Shows the manual time input fields and hides/disables the dropdowns.
         * @param {string} arrivalValue - The value to set for the manual arrival time input (HH:MM).
         * @param {string} departureValue - The value to set for the manual departure time input (HH:MM).
         */
        function showManualInputs(arrivalValue = '', departureValue = '') {
            // Show and enable manual inputs
            arrivalManual.style.display = 'block';
            departureManual.style.display = 'block';
            arrivalManual.disabled = false;
            departureManual.disabled = false;
            arrivalManual.required = true;
            departureManual.required = true;

            // Set values for manual inputs
            arrivalManual.value = arrivalValue;
            departureManual.value = departureValue;

            // Hide and disable dropdowns
            arrivalDropdown.style.display = 'none';
            departureDropdown.style.display = 'none';
            arrivalDropdown.innerHTML = ''; // Clear options
            departureDropdown.innerHTML = '';
            arrivalDropdown.disabled = true; // IMPORTANT: Disable to prevent submission
            departureDropdown.disabled = true; // IMPORTANT: Disable to prevent submission
            arrivalDropdown.required = false;
            departureDropdown.required = false;
        }

        /**
         * Shows the dropdown time input fields populated with a single time,
         * and hides/disables the manual inputs.
         * @param {string} time - The single time value (HH:MM) to set for both dropdowns.
         */
        function showDropdownWithSingleValue(time) {
            // Populate and show dropdowns. Ensure label is not empty.
            const displayTime = time || '00:00'; // If time is empty, display 00:00 in the dropdown
            arrivalDropdown.innerHTML = `<option value="${time}">${displayTime}</option>`;
            departureDropdown.innerHTML = `<option value="${time}">${displayTime}</option>`;

            arrivalDropdown.style.display = 'block';
            departureDropdown.style.display = 'block';
            arrivalDropdown.disabled = false; // IMPORTANT: Enable for submission
            departureDropdown.disabled = false; // IMPORTANT: Enable for submission
            arrivalDropdown.required = true;
            departureDropdown.required = true;

            // Hide and disable manual inputs
            arrivalManual.style.display = 'none';
            departureManual.style.display = 'none';
            arrivalManual.value = ''; // Clear value when hiding
            departureManual.value = ''; // Clear value when hiding
            arrivalManual.disabled = true; // IMPORTANT: Disable to prevent submission
            departureManual.disabled = true; // IMPORTANT: Disable to prevent submission
            arrivalManual.required = false;
            departureManual.required = false;
        }

        /**
         * Fetches and loads stops for a given route, then pre-selects a stop if provided.
         * After loading, it triggers the origin stop check.
         * @param {string} routeId - The ID of the route to fetch stops for.
         * @param {string|null} preselectStopId - The ID of the stop to pre-select, or null if none.
         */
        function loadStops(routeId, preselectStopId) {
            if (!routeId) {
                stopSelect.innerHTML = '<option value="">-- Select Stop --</option>';
                stopSelect.disabled = true;
                showManualInputs('', ''); // Clear and show manual if no route selected
                return;
            }

            stopSelect.innerHTML = '<option>Loading...</option>';
            stopSelect.disabled = true;
            stopSelect.classList.add('loading-dropdown');
            stopLoading.style.display = 'block';

            fetch(`get_stops_by_route.php?route_id=${routeId}`)
                .then(res => {
                    if (!res.ok) {
                        throw new Error(`HTTP error! status: ${res.status}`);
                    }
                    return res.json();
                })
                .then(stops => {
                    stopSelect.disabled = false;
                    stopSelect.classList.remove('loading-dropdown');
                    stopLoading.style.display = 'none';
                    stopSelect.innerHTML = '<option value="">-- Select Stop --</option>';
                    stops.forEach(stop => {
                        const opt = document.createElement('option');
                        opt.value = stop.id;
                        opt.textContent = stop.name;
                        if (stop.id == preselectStopId) { // Use loose comparison if preselectStopId might be string
                            opt.selected = true;
                        }
                        stopSelect.appendChild(opt);
                    });
                    // After stops are loaded and potentially pre-selected,
                    // trigger the check for origin stop logic
                    checkOriginStop();
                })
                .catch((error) => {
                    console.error("Error loading stops:", error);
                    stopSelect.innerHTML = '<option value="">Error loading stops</option>';
                    stopSelect.disabled = true;
                    stopSelect.classList.remove('loading-dropdown');
                    stopLoading.style.display = 'none';
                    showManualInputs('', ''); // Fallback to manual if fetch fails
                });
        }

        /**
         * Checks if the currently selected stop is the origin stop for the selected trip's route.
         * Manages display and values of time input fields accordingly.
         */
        function checkOriginStop() {
            const selectedTripOption = tripSelect.options[tripSelect.selectedIndex];
            if (!selectedTripOption || !tripSelect.value) {
                showManualInputs('', ''); // Clear if no trip selected
                return;
            }

            const routeId = selectedTripOption.getAttribute('data-route-id');
            const tripTime = selectedTripOption.getAttribute('data-departure-time'); // This can now be ""

            const currentSelectedStopId = stopSelect.value;

            if (!routeId || !currentSelectedStopId) {
                // If no stop selected (e.g., stops haven't loaded yet or user de-selected)
                // If it's the initial load AND the trip matches the record's trip, show record's times
                if (isInitialLoad && tripSelect.value === initialRecordTripId && currentSelectedStopId === initialRecordStopId) {
                     showManualInputs(initialRecordArrival, initialRecordDeparture);
                } else {
                     showManualInputs('', ''); // Otherwise, clear
                }
                return;
            }

            fetch(`get_origin_stop.php?route_id=${routeId}`)
                .then(res => {
                    if (!res.ok) {
                        throw new Error(`HTTP error! status: ${res.status}`);
                    }
                    return res.json();
                })
                .then(data => {
                    const originStopId = data.origin_stop_id;

                    // Decide whether to show dropdown (for origin stop with a time) or manual input
                    if (parseInt(currentSelectedStopId) === parseInt(originStopId) && tripTime !== "") {
                        showDropdownWithSingleValue(tripTime);
                    } else {
                        // Not an origin stop OR (it is an origin stop but tripTime is empty)
                        // In both cases, manual input is needed/preferred.
                        if (isInitialLoad &&
                            tripSelect.value === initialRecordTripId &&
                            currentSelectedStopId === initialRecordStopId) {
                            showManualInputs(initialRecordArrival, initialRecordDeparture);
                        } else {
                            showManualInputs('', ''); // Clear for user input if not the initial, specific record
                        }
                    }
                    // After processing initial display, set flag to false
                    isInitialLoad = false;
                })
                .catch((error) => {
                    console.error("Error fetching origin stop:", error);
                    showManualInputs('', ''); // Fallback to manual if fetch fails
                    isInitialLoad = false; // Ensure flag is set to false even on error
                });
        }

        // Event Listeners
        tripSelect.addEventListener('change', () => {
            // When trip changes, reset the initialLoad flag to allow fresh display logic
            isInitialLoad = false;
            // Clear stops, disable, and load new stops for the selected route.
            const selectedTrip = tripSelect.options[tripSelect.selectedIndex];
            const routeId = selectedTrip ? selectedTrip.getAttribute('data-route-id') : null;
            stopSelect.innerHTML = '<option value="">-- Select Stop --</option>'; // Clear stops
            stopSelect.disabled = true; // Disable until loaded
            loadStops(routeId, null); // Don't preselect any stop when trip changes
        });

        stopSelect.addEventListener('change', checkOriginStop);

        // Form submission handling
        document.getElementById('updateForm').addEventListener('submit', function(e) {
            const submitBtn = document.getElementById('updateBtn');
            submitBtn.classList.add('btn-loading');
            submitBtn.innerHTML = '<i class="fas fa-spinner fa-spin"></i> Updating...';
        });

        // Enhanced input interactions
        const inputs = document.querySelectorAll('select, input[type="time"]');
        inputs.forEach(input => {
            input.addEventListener('focus', function() {
                if (!this.disabled) {
                    this.parentElement.style.transform = 'scale(1.02)';
                }
            });
            
            input.addEventListener('blur', function() {
                this.parentElement.style.transform = 'scale(1)';
            });
        });

        // On page load: This is the critical part for initial display
        window.addEventListener('DOMContentLoaded', () => {
            console.log('DOMContentLoaded fired.');

            // Add entrance animation
            const container = document.querySelector('.form-container');
            container.style.opacity = '0';
            container.style.transform = 'translateY(30px)';
            
            setTimeout(() => {
                container.style.transition = 'all 0.6s cubic-bezier(0.4, 0, 0.2, 1)';
                container.style.opacity = '1';
                container.style.transform = 'translateY(0)';
            }, 100);

            let preSelectedTripOption = null;
            // Find the option that PHP marked as 'selected' to ensure we get the correct starting point
            for (let i = 0; i < tripSelect.options.length; i++) {
                if (tripSelect.options[i].selected) {
                    preSelectedTripOption = tripSelect.options[i];
                    break;
                }
            }

            if (preSelectedTripOption) {
                const routeId = preSelectedTripOption.getAttribute('data-route-id');
                console.log('  Initial pre-selected trip option routeId:', routeId);
                // Call loadStops with the initial record's route and stop ID to populate and pre-select correctly
                loadStops(routeId, initialRecordStopId);
            } else {
                console.log('  No trip option initially found as selected by PHP. This should not happen for an existing record.');
                // Fallback: If for some reason no trip is selected (e.g., data inconsistency),
                // ensure manual inputs show original record times as a last resort.
                stopSelect.disabled = true;
                showManualInputs(initialRecordArrival, initialRecordDeparture);
                isInitialLoad = false; // Mark initial load as complete
            }
        });
    </script>

   
</body>
</html>