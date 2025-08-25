<?php
session_start();

require '../config/database.php';

if (!isset($_SESSION['admin_id'])) {
    header('Location: admin_login.php');
    exit;
}

$message = '';

if ($_SERVER['REQUEST_METHOD'] === 'POST') {
    $trip_id = $_POST['trip_id'] ?? '';
    $stop_id = $_POST['stop_id'] ?? '';
    $arrival_time = $_POST['arrival_time'] ?? '';
    $departure_time = $_POST['departure_time'] ?? '';

    if ($trip_id && $stop_id && $arrival_time && $departure_time) {
        $stmtTrip = $pdo->prepare("SELECT route_id, car_id, departure_time FROM trips WHERE id = ? LIMIT 1");
        $stmtTrip->execute([$trip_id]);
        $trip = $stmtTrip->fetch(PDO::FETCH_ASSOC);

        if ($trip) {
            $route_id = $trip['route_id'];
            $car_id = $trip['car_id'];
            $scheduledDepartureDateTime = $trip['departure_time'];

            $datePart = date('Y-m-d', strtotime($scheduledDepartureDateTime));

            $full_arrival_datetime = $datePart . ' ' . $arrival_time . ':00';
            $full_departure_datetime = $datePart . ' ' . $departure_time . ':00';

            $stmtRoute = $pdo->prepare("SELECT origin_stop_id FROM routes WHERE id = ? LIMIT 1");
            $stmtRoute->execute([$route_id]);
            $origin_stop_id = $stmtRoute->fetchColumn();

            $stmtCount = $pdo->prepare("SELECT COUNT(*) FROM trip_stop_times WHERE trip_id = ?");
            $stmtCount->execute([$trip_id]);
            $stopCount = $stmtCount->fetchColumn();

            if ($stopCount == 0 && $stop_id == $origin_stop_id) {
                $stmtSchedule = $pdo->prepare("SELECT departure_time FROM daily_schedules WHERE route_id = ? AND car_id = ?");
                $stmtSchedule->execute([$route_id, $car_id]);
                $schedules = $stmtSchedule->fetchAll(PDO::FETCH_COLUMN);

                $daily_schedule_time_match_found = false;
                foreach ($schedules as $time) {
                    if (date('H:i', strtotime($full_arrival_datetime)) === date('H:i', strtotime($time)) && 
                        date('H:i', strtotime($full_departure_datetime)) === date('H:i', strtotime($time))) {
                        $daily_schedule_time_match_found = true;
                        break;
                    }
                }

                if (!$daily_schedule_time_match_found) {
                    $message = "⛔ ERROR: First stop arrival & departure time must match a daily schedule time for this trip's route and car.";
                }
            }

            if (empty($message)) {
                $dupCheck = $pdo->prepare("
                    SELECT COUNT(*) FROM trip_stop_times 
                    WHERE trip_id = ? AND stop_id = ? AND arrival_time = ? AND departure_time = ?
                ");
                $dupCheck->execute([$trip_id, $stop_id, $full_arrival_datetime, $full_departure_datetime]);
                $exactDuplicate = $dupCheck->fetchColumn();

                if ($exactDuplicate > 0) {
                    $message = "⛔ This trip stop time already exists (Trip, Stop, Arrival, Departure time).";
                }
            }
        } else {
            $message = "⚠️ Error: Trip not found.";
        }

        if (empty($message)) {
            $stmt = $pdo->prepare("
                INSERT INTO trip_stop_times (trip_id, stop_id, arrival_time, departure_time, created_at, updated_at)
                VALUES (?, ?, ?, ?, NOW(), NOW())
            ");
            $result = $stmt->execute([$trip_id, $stop_id, $full_arrival_datetime, $full_departure_datetime]);

            if ($result) {
                $_SESSION['message'] = "✅ Trip stop time inserted successfully.";
                header('Location: view_trip_stop_times.php');
                exit;
            } else {
                $message = "❌ Failed to insert.";
            }
        }
    } else {
        $message = "⚠️ Please fill all fields.";
    }
}

// Fetch trips with route, daily schedule time, and car info
$stmtTrips = $pdo->query("
    SELECT 
        trips.id, 
        trips.route_id, 
        trips.car_id, 
        routes.name AS route_name,
        daily_schedules.departure_time,
        cars.plate_number,
        cars.name AS car_name
    FROM trips
    LEFT JOIN routes ON trips.route_id = routes.id
    LEFT JOIN daily_schedules 
        ON daily_schedules.route_id = trips.route_id 
        AND daily_schedules.car_id = trips.car_id
    LEFT JOIN cars ON trips.car_id = cars.id
    ORDER BY routes.name, daily_schedules.departure_time ASC
");
$trips = $stmtTrips->fetchAll(PDO::FETCH_ASSOC);

// Store the message in a session if it exists to be displayed after redirect
if (!empty($message)) {
    $_SESSION['message'] = $message;
}


?>
<!DOCTYPE html>
<html lang="en">
<head>
    <meta charset="UTF-8" />
    <meta name="viewport" content="width=device-width, initial-scale=1" />
    <title>Insert Trip Stop Time</title>
    <link rel="stylesheet" href="../public/common.css" />
    <link href="https://cdnjs.cloudflare.com/ajax/libs/font-awesome/6.5.2/css/all.min.css" rel="stylesheet" />
    <style>
        * { margin: 0; padding: 0; box-sizing: border-box; }
        body {
            font-family: 'Inter', -apple-system, BlinkMacSystemFont, 'Segoe UI', Roboto, 'Helvetica Neue', Arial, sans-serif;
            background: linear-gradient(135deg, #4facfe 0%, #00f2fe 100%);
            min-height: 100vh;
            padding: 20px;
            color: #1f2937;
        }

        .form-container {
            max-width: 760px;
            margin: 50px auto;
            background: rgba(255, 255, 255, 0.96);
            backdrop-filter: blur(20px);
            border-radius: 20px;
            padding: 40px;
            box-shadow: 0 25px 50px rgba(0, 0, 0, 0.15);
            border: 1px solid rgba(255, 255, 255, 0.25);
            animation: slideUp 0.6s ease-out;
        }
        @keyframes slideUp { from {opacity:0; transform: translateY(30px);} to {opacity:1; transform: translateY(0);} }

        .form-header { text-align: center; margin-bottom: 28px; }
        .form-header h1 {
            font-size: 2.1rem; font-weight: 800;
            background: linear-gradient(135deg, #4facfe, #00f2fe);
            -webkit-background-clip: text; background-clip: text; -webkit-text-fill-color: transparent;
            display: inline-flex; align-items: center; gap: 12px;
        }
        .form-header p { margin-top: 6px; color: #64748b; }

        .alert {
            padding: 14px 16px; border-radius: 12px; margin-bottom: 18px; font-weight: 500;
            display: flex; align-items: center; gap: 10px; border: 1px solid transparent;
        }
        .alert-error { background: linear-gradient(135deg, #fef2f2, #fecaca); color: #991b1b; border-color: #f87171; }
        .alert-success { background: linear-gradient(135deg, #eef2ff, #dcfce7); color: #166534; border-color: #4ade80; }

        .form-grid {
            display: grid;
            grid-template-columns: 1fr;
            gap: 16px;
        }
        @media (min-width: 720px) {
            .form-grid.two-col {
                grid-template-columns: 1fr 1fr;
            }
        }

        .form-group { position: relative; }

        /* Select with icon and pinned label */
        .select-wrapper { position: relative; }
        .select-icon {
            position: absolute; left: 16px; top: 50%; transform: translateY(-50%);
            color: #9ca3af; font-size: 1.05rem; z-index: 2;
        }
        .pinned-label {
            position: absolute; left: 50px; top: -8px; font-size: 0.85rem; color: #4facfe; font-weight: 700;
            background: #fff; padding: 0 8px; z-index: 3; border-radius: 6px;
        }
        select {
            width: 100%; border: 2px solid #e5e7eb; border-radius: 12px;
            padding: 16px 40px 16px 50px; font-size: 1rem; background: #fff;
            transition: all .25s ease; outline: none; color: #111827; appearance: none;
            background-image: url('data:image/svg+xml;utf8,<svg fill="%239ca3af" height="20" viewBox="0 0 20 20" width="20" xmlns="http://www.w3.org/2000/svg"><path d="M5.516 7.548a.625.625 0 10-.883.884l4.167 4.166a.625.625 0 00.883 0l4.167-4.166a.625.625 0 10-.883-.884L10 10.915 5.516 7.548z"/></svg>');
            background-repeat: no-repeat; background-position: right 12px center; background-size: 20px;
        }
        select:focus { border-color: #4facfe; box-shadow: 0 0 0 3px rgba(79,172,254,0.12); }

        /* Floating input with icon */
        .input-wrapper { position: relative; }
        .input-wrapper i {
            position: absolute; left: 16px; top: 50%; transform: translateY(-50%);
            color: #9ca3af; font-size: 1.05rem; transition: color .25s ease; z-index: 2;
        }
        .input-wrapper label {
            position: absolute; left: 50px; top: 17px; color: #9ca3af; font-weight: 400;
            transition: all .2s ease; pointer-events: none; background: #fff; padding: 0 8px; z-index: 3;
        }
        input[type="time"] {
            width: 100%; border: 2px solid #e5e7eb; border-radius: 12px;
            padding: 16px 16px 16px 50px; font-size: 1rem; background: #fff;
            transition: all .25s ease; outline: none; color: #111827;
        }
        input[type="time"]:focus { border-color: #4facfe; box-shadow: 0 0 0 3px rgba(79,172,254,0.12); }
        .input-wrapper.focused i { color: #4facfe; }
        .input-wrapper.filled label,
        .input-wrapper.focused label {
            top: -8px; left: 42px; font-size: 0.85rem; color: #4facfe; font-weight: 600;
        }
        .input-wrapper input[readonly] {
            background-color: #f3f4f6;
            cursor: not-allowed;
            color: #4b5563;
        }
        .button-group { display: flex; gap: 14px; margin-top: 26px; justify-content: center; flex-wrap: wrap; }
        .btn {
            padding: 14px 28px; border: none; border-radius: 12px; font-weight: 700; font-size: 1rem;
            cursor: pointer; transition: all .25s ease; text-decoration: none; display: inline-flex; align-items: center; gap: 10px;
        }
        .btn-primary {
            background: linear-gradient(135deg, #4facfe, #00f2fe); color: white;
            box-shadow: 0 6px 18px rgba(79,172,254,0.35);
        }
        .btn-primary:hover { transform: translateY(-2px); box-shadow: 0 10px 28px rgba(79,172,254,0.45); }
        .btn-secondary { background: #f8fafc; color: #475569; border: 2px solid #e2e8f0; }
        .btn-secondary:hover { background: #eef2f7; transform: translateY(-2px); }

        @media (max-width: 768px) {
            .form-container { padding: 24px; margin: 20px auto; }
        }
    </style>
</head>
<body>
    <div class="form-container">
        <div class="form-header">
            <h1><i class="fas fa-route" aria-hidden="true"></i> Insert Trip Stop Time</h1>
            <p>Define arrival and departure times for each stop on a trip</p>
        </div>

        <?php 
        // Display session message if it exists (from a previous redirect)
        if (isset($_SESSION['message'])): ?>
            <div class="alert <?= strpos($_SESSION['message'], 'ERROR') !== false || strpos($_SESSION['message'], '⚠️') !== false || strpos($_SESSION['message'], '❌') !== false ? 'alert-error' : 'alert-success'; ?>" role="alert" aria-live="polite">
                <i class="fas fa-info-circle" aria-hidden="true"></i>
                <?php echo htmlspecialchars($_SESSION['message']); ?>
            </div>
            <?php unset($_SESSION['message']); ?>
        <?php endif; ?>

        <form method="POST" id="tripStopForm" autocomplete="off">
            <div class="form-grid two-col">
                <div class="form-group" style="grid-column: 1 / -1;">
                    <div class="select-wrapper">
                        <span class="pinned-label">Trip</span>
                        <i class="fas fa-bus select-icon" aria-hidden="true"></i>
                        <select id="trip_id" name="trip_id" required aria-label="Trip">
                            <option value="">-- Select Trip --</option>
                            <?php foreach ($trips as $trip): 
                                $depTime = $trip['departure_time'] ? date('H:i', strtotime($trip['departure_time'])) : 'No Time';
                                $tripLabel = htmlspecialchars($trip['route_name']) . 
                                             " | Plate: " . htmlspecialchars($trip['plate_number']) . 
                                             " | Car: " . htmlspecialchars($trip['car_name']) . 
                                             " | Time: " . $depTime;
                            ?>
                                <option 
                                    value="<?= htmlspecialchars($trip['id']) ?>"
                                    data-route-id="<?= htmlspecialchars($trip['route_id']) ?>"
                                    data-car-id="<?= htmlspecialchars($trip['car_id']) ?>"
                                    data-departure-time="<?= $depTime ?>"
                                >
                                    <?= $tripLabel ?>
                                </option>
                            <?php endforeach; ?>
                        </select>
                    </div>
                </div>

                <div class="form-group" style="grid-column: 1 / -1;">
                    <div class="select-wrapper">
                        <span class="pinned-label">Stop</span>
                        <i class="fas fa-map-marker-alt select-icon" aria-hidden="true"></i>
                        <select id="stop_id" name="stop_id" required disabled aria-label="Stop">
                            <option value="">-- Select Stop --</option>
                        </select>
                    </div>
                </div>
            
                <div class="form-group">
                    <div class="input-wrapper">
                        <input type="time" id="arrival_time" name="arrival_time" placeholder=" " required />
                        <i class="fas fa-clock select-icon" aria-hidden="true"></i>
                        <label for="arrival_time">Arrival Time</label>
                    </div>
                </div>

                <div class="form-group">
                    <div class="input-wrapper">
                        <input type="time" id="departure_time" name="departure_time" placeholder=" " required />
                        <i class="fas fa-clock select-icon" aria-hidden="true"></i>
                        <label for="departure_time">Departure Time</label>
                    </div>
                </div>
            </div>

            <div class="button-group">
                <button type="submit" class="btn btn-primary">
                    <i class="fas fa-plus" aria-hidden="true"></i>
                    Insert
                </button>
                <a href="view_trip_stop_times.php" class="btn btn-secondary">
                    <i class="fas fa-arrow-left" aria-hidden="true"></i>
                    Back
                </a>
            </div>
        </form>
    </div>

    <script>
    const tripSelect = document.getElementById('trip_id');
    const stopSelect = document.getElementById('stop_id');
    const arrivalInput = document.getElementById('arrival_time');
    const departureInput = document.getElementById('departure_time');

    // Function to handle the floating label animation
    function updateFilledState(el) {
        const wrapper = el.closest('.input-wrapper');
        if (!wrapper) return;
        const hasValue = el.value && el.value.toString().trim() !== '';
        wrapper.classList.toggle('filled', hasValue);
    }

    // Event listeners for floating labels
    document.querySelectorAll('.input-wrapper input').forEach((el) => {
        updateFilledState(el);
        el.addEventListener('input', () => updateFilledState(el));
        el.addEventListener('change', () => updateFilledState(el));
        el.addEventListener('focus', () => el.closest('.input-wrapper')?.classList.add('focused'));
        el.addEventListener('blur', () => el.closest('.input-wrapper')?.classList.remove('focused'));
    });

    // Function to show/hide and enable/disable inputs based on logic
    function setTimeInputs(readonly, value = '') {
        arrivalInput.readOnly = readonly;
        departureInput.readOnly = readonly;
        
        if (readonly) {
            arrivalInput.value = value;
            departureInput.value = value;
            arrivalInput.required = true;
            departureInput.required = true;
        } else {
            arrivalInput.value = '';
            departureInput.value = '';
        }

        updateFilledState(arrivalInput);
        updateFilledState(departureInput);
    }

    // Initial state on page load
    document.addEventListener('DOMContentLoaded', () => {
        if (tripSelect.value === '') {
            stopSelect.disabled = true;
        }
        setTimeInputs(false);
    });

    tripSelect.addEventListener('change', () => {
        const selectedOption = tripSelect.options[tripSelect.selectedIndex];
        const routeId = selectedOption ? selectedOption.getAttribute('data-route-id') : null;

        if (!routeId) {
            stopSelect.innerHTML = '<option value="">-- Select Stop --</option>';
            stopSelect.disabled = true;
            setTimeInputs(false);
            return;
        }

        stopSelect.innerHTML = '<option>Loading...</option>';
        stopSelect.disabled = true;
        setTimeInputs(false);

        fetch(`get_stops_by_route.php?route_id=${routeId}`)
            .then(res => res.json())
            .then(stops => {
                stopSelect.disabled = false;
                stopSelect.innerHTML = '<option value="">-- Select Stop --</option>';
                stops.forEach(stop => {
                    const opt = document.createElement('option');
                    opt.value = stop.id;
                    opt.textContent = stop.name;
                    stopSelect.appendChild(opt);
                });
                // Trigger change event to check the selected stop
                stopSelect.dispatchEvent(new Event('change'));
            })
            .catch(() => {
                stopSelect.innerHTML = '<option value="">Error loading stops</option>';
                stopSelect.disabled = true;
            });
    });

    stopSelect.addEventListener('change', () => {
        const selectedTripOption = tripSelect.options[tripSelect.selectedIndex];
        const routeId = selectedTripOption ? selectedTripOption.getAttribute('data-route-id') : null;
        const stopId = stopSelect.value;
        const tripDepartureTime = selectedTripOption ? selectedTripOption.getAttribute('data-departure-time') : '';

        if (!routeId || !stopId) {
            setTimeInputs(false);
            return;
        }

        fetch(`get_origin_stop.php?route_id=${routeId}`)
            .then(res => res.json())
            .then(data => {
                const originStopId = data.origin_stop_id;

                if (parseInt(stopId) === parseInt(originStopId)) {
                    setTimeInputs(true, tripDepartureTime);
                } else {
                    setTimeInputs(false);
                }
            })
            .catch((error) => {
                console.error("Error fetching origin stop:", error);
                setTimeInputs(false);
            });
    });
    </script>
  
</body>
</html>