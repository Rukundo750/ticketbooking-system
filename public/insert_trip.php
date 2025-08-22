<?php
session_start();
// Check if admin is logged in
if (!isset($_SESSION['admin_id'])) {
    header('Location: admin_login.php');
    exit;
}

// Include database connection
require '../config/database.php';

$routes = [];
$cars = [];
$drivers = [];
$message = "";

// Fetch dropdown data
try {
    // Routes
    $stmt = $pdo->prepare("SELECT id, name FROM routes ORDER BY name");
    $stmt->execute();
    $routes = $stmt->fetchAll(PDO::FETCH_ASSOC);

    // Cars (now fetches car name, plate number, and driver id/name)
    // This query now links cars to their assigned drivers via plate_number
    $stmt = $pdo->prepare("
        SELECT 
            c.id, 
            c.plate_number, 
            c.name AS car_name,
            d.id AS driver_id,
            d.name AS driver_name
        FROM cars c
        LEFT JOIN drivers d ON c.plate_number = d.plate_number
        ORDER BY c.plate_number
    ");
    $stmt->execute();
    $carsWithDrivers = $stmt->fetchAll(PDO::FETCH_ASSOC);

    // Drivers (for the dropdown list)
    $stmt = $pdo->prepare("SELECT id, name FROM drivers ORDER BY name");
    $stmt->execute();
    $drivers = $stmt->fetchAll(PDO::FETCH_ASSOC);

} catch (PDOException $e) {
    $message = "Error loading dropdowns: " . $e->getMessage();
}

// Handle form submission
if ($_SERVER['REQUEST_METHOD'] === 'POST') {
    $route_id = $_POST['route_id'] ?? null;
    $car_id = $_POST['car_id'] ?? null;
    $car_name = $_POST['car_name'] ?? null;
    $driver_id = $_POST['driver_id'] ?? null;
    $departure_time = $_POST['departure_time'] ?? null;
    $actual_departure_time = !empty($_POST['actual_departure_time']) ? $_POST['actual_departure_time'] : null;
    $actual_arrival_time = !empty($_POST['actual_arrival_time']) ? $_POST['actual_arrival_time'] : null;
    $status = $_POST['status'] ?? null;

    if (empty($route_id) || empty($car_id) || empty($driver_id) || empty($departure_time) || empty($status)) {
        $message = "Error: Route, Car, Driver, Scheduled Departure Time, and Status are required.";
    } else {
        try {
            $query = "INSERT INTO trips (route_id, car_id, car_name, driver_id, departure_time, actual_departure_time, actual_arrival_time, status)
                         VALUES (?, ?, ?, ?, ?, ?, ?, ?)";
            $stmt = $pdo->prepare($query);
            if ($stmt->execute([$route_id, $car_id, $car_name, $driver_id, $departure_time, $actual_departure_time, $actual_arrival_time, $status])) {
                header('Location: view_trips.php');
                exit;
            } else {
                $message = "Error inserting trip.";
            }
        } catch (PDOException $e) {
            $message = "Database error adding trip: " . $e->getMessage();
            error_log("Database error: " . $e->getMessage());
        }
    }
}
?>
<!DOCTYPE html>
<html lang="en">
<head>
    <meta charset="UTF-8" />
    <meta name="viewport" content="width=device-width, initial-scale=1" />
    <title>Insert Trip</title>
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
            max-width: 620px;
            margin: 50px auto;
            background: rgba(255, 255, 255, 0.96);
            backdrop-filter: blur(20px);
            border-radius: 20px;
            padding: 40px;
            box-shadow: 0 25px 50px rgba(0, 0, 0, 0.15);
            border: 1px solid rgba(255, 255, 255, 0.25);
            position: relative;
            overflow: hidden;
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

        .form-group { position: relative; margin-bottom: 20px; }
        .input-wrapper { position: relative; }

        .input-wrapper i {
            position: absolute; left: 16px; top: 50%; transform: translateY(-50%);
            color: #9ca3af; font-size: 1.05rem; transition: color .25s ease; z-index: 2;
        }

        .input-wrapper label {
            position: absolute; left: 50px; top: 17px; color: #9ca3af; font-weight: 400;
            transition: all .2s ease; pointer-events: none; background: #fff; padding: 0 8px; z-index: 3;
        }

        input[type="text"], input[type="datetime-local"], select {
            width: 100%; border: 2px solid #e5e7eb; border-radius: 12px;
            padding: 16px 16px 16px 50px; font-size: 1rem; background: #fff;
            transition: all .25s ease; outline: none; color: #111827;
        }
        input:focus, select:focus { border-color: #4facfe; box-shadow: 0 0 0 3px rgba(79,172,254,0.12); }
        .input-wrapper.focused i { color: #4facfe; }

        /* Floating label states for inputs */
        .input-wrapper.filled label,
        .input-wrapper.focused label {
            top: -8px; left: 42px; font-size: 0.85rem; color: #4facfe; font-weight: 600;
        }

        /* Select styling and label always above */
        select {
            cursor: pointer; appearance: none;
            background-image: url("data:image/svg+xml,%3csvg xmlns='http://www.w3.org/2000/svg' fill='none' viewBox='0 0 20 20'%3e%3cpath stroke='%236b7280' stroke-linecap='round' stroke-linejoin='round' stroke-width='1.5' d='m6 8 4 4 4-4'/%3e%3c/svg%3e");
            background-position: right 12px center; background-repeat: no-repeat; background-size: 16px;
        }
        .input-wrapper.has-select label {
            top: -8px; left: 42px; font-size: 0.85rem; color: #6b7280; font-weight: 600;
            pointer-events: none; z-index: 3;
        }
        .input-wrapper.has-select select { position: relative; z-index: 1; padding-top: 20px; }
        .input-wrapper.has-select.focused label { color: #4facfe; }

        /* ADDED: pin 'in-front' labels for datetime fields (no HTML changes) */
        .input-wrapper input[type="datetime-local"] ~ label {
            top: -8px;
            left: 42px;
            font-size: 0.85rem;
            color: #6b7280;
            font-weight: 600;
            pointer-events: none;
            z-index: 3;
        }
        .input-wrapper input[type="datetime-local"] {
            padding-top: 22px; /* room for pinned label */
        }
        .input-wrapper:focus-within input[type="datetime-local"] ~ label {
            color: #4facfe;
        }

        .button-group { display: flex; gap: 14px; margin-top: 26px; justify-content: center; flex-wrap: wrap; }
        .btn {
            padding: 14px 28px; border: none; border-radius: 12px; font-weight: 700; font-size: 1rem;
            cursor: pointer; transition: all .25s ease; text-decoration: none; display: inline-flex; align-items: center; gap: 10px;
            position: relative; z-index: 2;
        }
        .btn-primary {
            background: linear-gradient(135deg, #4facfe, #00f2fe); color: white;
            box-shadow: 0 6px 18px rgba(79,172,254,0.35);
        }
        .btn-primary:hover { transform: translateY(-2px); box-shadow: 0 10px 28px rgba(79,172,254,0.45); }
        .btn-secondary { background: #f8fafc; color: #475569; border: 2px solid #e2e8f0; }
        .btn-secondary:hover { background: #eef2f7; transform: translateY(-2px); text-decoration: none;}
    </style>
</head>
<body>
    <div class="form-container">
        <div class="form-header">
            <h1><i class="fas fa-bus"></i> Insert Trip</h1>
            <p>Create a new trip and assign route, car, and driver</p>
        </div>

        <?php if (!empty($message)): ?>
            <div class="alert alert-error" role="alert">
                <i class="fas fa-exclamation-circle" aria-hidden="true"></i>
                <?php echo htmlspecialchars($message); ?>
            </div>
        <?php endif; ?>

        <form id="insert-trip-form" action="insert_trip.php" method="post" novalidate>
            <div class="form-group">
                <div class="input-wrapper has-select">
                    <select id="route_id" name="route_id" required>
                        <option value="">Select Route</option>
                        <?php
                            $posted_route = $_POST['route_id'] ?? '';
                            foreach ($routes as $route_option):
                                $rid = htmlspecialchars($route_option['id']);
                                $rname = htmlspecialchars($route_option['name']);
                        ?>
                            <option value="<?php echo $rid; ?>" <?php echo ($posted_route == $route_option['id']) ? 'selected' : ''; ?>>
                                <?php echo $rname; ?>
                            </option>
                        <?php endforeach; ?>
                    </select>
                    <i class="fas fa-route" aria-hidden="true"></i>
                    <label for="route_id">Route</label>
                </div>
            </div>

            <div class="form-group">
                <div class="input-wrapper has-select">
                    <select id="car_id" name="car_id" required>
                        <option value="">Select Car (Plate)</option>
                        <?php
                            $posted_car_id = $_POST['car_id'] ?? '';
                            foreach ($carsWithDrivers as $car_option):
                                $cid = htmlspecialchars($car_option['id']);
                                $plate = htmlspecialchars($car_option['plate_number']);
                                $car_name = htmlspecialchars($car_option['car_name']);
                                $driver_id = htmlspecialchars($car_option['driver_id'] ?? '');
                        ?>
                            <option 
                                value="<?php echo $cid; ?>" 
                                data-car-name="<?php echo $car_name; ?>"
                                data-driver-id="<?php echo $driver_id; ?>"
                                <?php echo ($posted_car_id == $car_option['id']) ? 'selected' : ''; ?>
                            >
                                <?php echo $plate; ?>
                            </option>
                        <?php endforeach; ?>
                    </select>
                    <i class="fas fa-id-card" aria-hidden="true"></i>
                    <label for="car_id">Car Plate Number</label>
                </div>
            </div>

            <div class="form-group">
                <div class="input-wrapper">
                    <input
                        type="text"
                        id="car_name_display"
                        placeholder=" "
                        readonly
                        value="<?php echo htmlspecialchars($_POST['car_name'] ?? ''); ?>"
                        style="background:#f8fafc;color:#64748b;cursor:not-allowed;"
                    />
                    <i class="fas fa-car" aria-hidden="true"></i>
                    <label for="car_name_display">Car Name (Auto-filled)</label>
                    <input type="hidden" id="car_name" name="car_name" value="<?php echo htmlspecialchars($_POST['car_name'] ?? ''); ?>" />
                </div>
            </div>

            <div class="form-group">
                <div class="input-wrapper has-select">
                    <select id="driver_id" name="driver_id" required>
                        <option value="">Select Driver</option>
                        <?php
                            $posted_driver = $_POST['driver_id'] ?? '';
                            foreach ($drivers as $driver_option):
                                $did = htmlspecialchars($driver_option['id']);
                                $dname = htmlspecialchars($driver_option['name']);
                        ?>
                            <option value="<?php echo $did; ?>" <?php echo ($posted_driver == $driver_option['id']) ? 'selected' : ''; ?>>
                                <?php echo $dname; ?>
                            </option>
                        <?php endforeach; ?>
                    </select>
                    <i class="fas fa-user" aria-hidden="true"></i>
                    <label for="driver_id">Driver</label>
                </div>
            </div>

            <div class="form-group">
                <div class="input-wrapper">
                    <input
                        type="datetime-local"
                        id="departure_time"
                        name="departure_time"
                        placeholder=" "
                        required
                        value="<?php echo htmlspecialchars($_POST['departure_time'] ?? ''); ?>"
                    />
                    <i class="fas fa-clock" aria-hidden="true"></i>
                    <label for="departure_time">Scheduled Departure Time</label>
                </div>
            </div>

            <div class="form-group">
                <div class="input-wrapper">
                    <input
                        type="datetime-local"
                        id="actual_departure_time"
                        name="actual_departure_time"
                        placeholder=" "
                        value="<?php echo htmlspecialchars($_POST['actual_departure_time'] ?? ''); ?>"
                    />
                    <i class="fas fa-person-walking-arrow-right" aria-hidden="true"></i>
                    <label for="actual_departure_time">Actual Departure Time (Optional)</label>
                </div>
            </div>

            <div class="form-group">
                <div class="input-wrapper">
                    <input
                        type="datetime-local"
                        id="actual_arrival_time"
                        name="actual_arrival_time"
                        placeholder=" "
                        value="<?php echo htmlspecialchars($_POST['actual_arrival_time'] ?? ''); ?>"
                    />
                    <i class="fas fa-person-walking-arrow-loop-left" aria-hidden="true"></i>
                    <label for="actual_arrival_time">Actual Arrival Time (Optional)</label>
                </div>
            </div>

            <div class="form-group">
                <div class="input-wrapper has-select">
                    <?php $posted_status = $_POST['status'] ?? ''; ?>
                    <select id="status" name="status" required>
                        <option value="">Select Status</option>
                        <option value="Scheduled" <?php echo ($posted_status === 'Scheduled') ? 'selected' : ''; ?>>Scheduled</option>
                        <option value="In Progress" <?php echo ($posted_status === 'In Progress') ? 'selected' : ''; ?>>In Progress</option>
                        <option value="Completed" <?php echo ($posted_status === 'Completed') ? 'selected' : ''; ?>>Completed</option>
                        <option value="Cancelled" <?php echo ($posted_status === 'Cancelled') ? 'selected' : ''; ?>>Cancelled</option>
                    </select>
                    <i class="fas fa-circle-dot" aria-hidden="true"></i>
                    <label for="status">Status</label>
                </div>
            </div>

            <div class="button-group">
                <button type="submit" class="btn btn-primary">
                    <i class="fas fa-plus" aria-hidden="true"></i>
                    Insert Trip
                </button>
                <a href="view_trips.php" class="btn btn-secondary">
                    <i class="fas fa-arrow-left" aria-hidden="true"></i>
                    Back
                </a>
            </div>
        </form>
    </div>

    <script>
        // Floating label handling for inputs and selects
        function updateFilledState(el) {
            const wrapper = el.closest('.input-wrapper');
            if (!wrapper) return;
            const hasValue = el.value && el.value.trim() !== '';
            if (!wrapper.classList.contains('has-select')) {
                wrapper.classList.toggle('filled', hasValue);
            }
        }
        document.querySelectorAll('.input-wrapper input, .input-wrapper select').forEach((el) => {
            updateFilledState(el); // initial state
            el.addEventListener('input', () => updateFilledState(el));
            el.addEventListener('change', () => updateFilledState(el));
            el.addEventListener('focus', () => el.closest('.input-wrapper')?.classList.add('focused'));
            el.addEventListener('blur', () => el.closest('.input-wrapper')?.classList.remove('focused'));
        });

        // --- NEW JAVASCRIPT LOGIC ---
        const carSelect = document.getElementById('car_id');
        const carNameDisplay = document.getElementById('car_name_display');
        const carNameInput = document.getElementById('car_name');
        const driverSelect = document.getElementById('driver_id');

        function syncCarAndDriver() {
            const selectedOption = carSelect.options[carSelect.selectedIndex];
            const carName = selectedOption.getAttribute('data-car-name') || '';
            const driverId = selectedOption.getAttribute('data-driver-id') || '';

            // Update car name fields
            carNameDisplay.value = carName;
            carNameInput.value = carName;
            updateFilledState(carNameDisplay);

            // Update driver dropdown
            if (driverSelect) {
                driverSelect.value = driverId;
                updateFilledState(driverSelect);
            }
        }

        if (carSelect) {
            carSelect.addEventListener('change', syncCarAndDriver);
            // Call on page load to set initial values
            syncCarAndDriver();
        }
    </script>
</body>
</html>