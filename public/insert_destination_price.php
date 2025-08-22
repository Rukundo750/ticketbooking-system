<?php
session_start();

if (!isset($_SESSION['admin_id'])) {
    header('Location: admin_login.php');
    exit;
}

require '../config/database.php';

// Initialize a variable to hold the message
$message = "";

// ✅ Fetch routes for dropdown
$routes = [];
try {
    $stmt_routes = $pdo->prepare("SELECT id, name FROM routes ORDER BY name");
    $stmt_routes->execute();
    $routes = $stmt_routes->fetchAll(PDO::FETCH_ASSOC);
} catch (PDOException $e) {
    error_log("Error fetching routes for dropdown: " . $e->getMessage());
    $message = "Could not load routes list. Please try again later.";
}

// ✅ Fetch all stops for the initial dropdown and for the JavaScript mapping
$stops = [];
try {
    $stmt_stops = $pdo->prepare("SELECT id, name FROM stops ORDER BY name");
    $stmt_stops->execute();
    $stops = $stmt_stops->fetchAll(PDO::FETCH_ASSOC);
} catch (PDOException $e) {
    error_log("Error fetching stops for dropdowns: " . $e->getMessage());
    $message = "Could not load stops list. Please try again later.";
}

// ✅ Fetch all route stops to be used for dynamic dropdown population
$routeStops = [];
try {
    $stmt_route_stops = $pdo->prepare("SELECT route_id, stop_id, stop_order, s.name AS stop_name FROM route_stops rs JOIN stops s ON rs.stop_id = s.id ORDER BY route_id, stop_order");
    $stmt_route_stops->execute();
    $routeStopsRaw = $stmt_route_stops->fetchAll(PDO::FETCH_ASSOC);
    
    // Structure the data for easy access in JavaScript: {route_id: [{stop_id, stop_name, stop_order}, ...]}
    foreach ($routeStopsRaw as $rs) {
        if (!isset($routeStops[$rs['route_id']])) {
            $routeStops[$rs['route_id']] = [];
        }
        $routeStops[$rs['route_id']][] = [
            'id' => $rs['stop_id'],
            'name' => $rs['stop_name'],
            'order' => $rs['stop_order']
        ];
    }
} catch (PDOException $e) {
    error_log("Error fetching route stops: " . $e->getMessage());
    $message = "Could not load stop data. Please try again later.";
}

if ($_SERVER['REQUEST_METHOD'] === 'POST') {
    $route_id = $_POST['route_id'];
    $start_stop_id = $_POST['start_stop_id'];
    $end_stop_id = $_POST['end_stop_id'];
    $price = $_POST['price'];

    // Basic validation: Ensure start and end stops are different
    if ($start_stop_id === $end_stop_id) {
        $message = 'Error: Start Stop and End Stop cannot be the same.';
    } else {
        // Check for duplicate entry (same route, start stop, and end stop)
        $check_query = "SELECT COUNT(*) FROM destination_prices WHERE route_id = ? AND start_stop_id = ? AND end_stop_id = ?";
        $check_stmt = $pdo->prepare($check_query);
        $check_stmt->execute([$route_id, $start_stop_id, $end_stop_id]);
        $count = $check_stmt->fetchColumn();

        if ($count > 0) {
            $message = 'Error: A price entry for this route, start stop, and end stop already exists.';
        } else {
            // Insert into destination_prices table
            $query = "INSERT INTO destination_prices (route_id, start_stop_id, end_stop_id, price) VALUES (?, ?, ?, ?)";
            $stmt = $pdo->prepare($query);

            try {
                if ($stmt->execute([$route_id, $start_stop_id, $end_stop_id, $price])) {
                    header('Location: view_destination_prices.php'); // Redirect to the correct view page
                    exit;
                } else {
                    $message = 'Error inserting destination price.';
                }
            } catch (PDOException $e) {
                $message = 'Database error: ' . $e->getMessage();
            }
        }
    }
    // Display error message using an alert if there was an issue
    if (!empty($message)) {
        // We'll handle this with the modern UI, no need for a JavaScript alert
        // echo "<script>alert('" . addslashes($message) . "');</script>";
    }
}
?>


<!DOCTYPE html>
<html lang="en">
<head>
    <meta charset="UTF-8" />
    <meta name="viewport" content="width=device-width, initial-scale=1" />
    <title>Insert Destination Price</title>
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
        input[type="number"] {
            width: 100%; border: 2px solid #e5e7eb; border-radius: 12px;
            padding: 16px 16px 16px 50px; font-size: 1rem; background: #fff;
            transition: all .25s ease; outline: none; color: #111827;
        }
        input[type="number"]:focus { border-color: #4facfe; box-shadow: 0 0 0 3px rgba(79,172,254,0.12); }
        .input-wrapper.focused i { color: #4facfe; }
        .input-wrapper.filled label,
        .input-wrapper.focused label {
            top: -8px; left: 42px; font-size: 0.85rem; color: #4facfe; font-weight: 600;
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
            <h1><i class="fas fa-dollar-sign" aria-hidden="true"></i> Insert Destination Price</h1>
            <p>Define the ticket price between two stops on a route</p>
        </div>

        <?php if (!empty($message)): ?>
            <div class="alert alert-error" role="alert" aria-live="polite">
                <i class="fas fa-exclamation-circle" aria-hidden="true"></i>
                <?php echo htmlspecialchars($message); ?>
            </div>
        <?php endif; ?>

        <form method="post" action="" autocomplete="off">
            <div class="form-grid">
                <div class="form-group">
                    <div class="select-wrapper">
                        <span class="pinned-label">Route</span>
                        <i class="fas fa-route select-icon" aria-hidden="true"></i>
                        <select id="route_id" name="route_id" required aria-label="Route">
                            <option value="">-- Select Route --</option>
                            <?php foreach ($routes as $route_option): ?>
                                <option value="<?php echo htmlspecialchars($route_option['id']); ?>">
                                    <?php echo htmlspecialchars($route_option['name']); ?>
                                </option>
                            <?php endforeach; ?>
                        </select>
                    </div>
                </div>

                <div class="form-group">
                    <div class="select-wrapper">
                        <span class="pinned-label">Start Stop</span>
                        <i class="fas fa-map-marker-alt select-icon" aria-hidden="true"></i>
                        <select id="start_stop_id" name="start_stop_id" required disabled aria-label="Start Stop">
                            <option value="">-- Select Start Stop --</option>
                        </select>
                    </div>
                </div>

                <div class="form-group">
                    <div class="select-wrapper">
                        <span class="pinned-label">End Stop</span>
                        <i class="fas fa-flag-checkered select-icon" aria-hidden="true"></i>
                        <select id="end_stop_id" name="end_stop_id" required disabled aria-label="End Stop">
                            <option value="">-- Select End Stop --</option>
                        </select>
                    </div>
                </div>

                <div class="form-group">
                    <div class="input-wrapper">
                        <input
                            type="number"
                            id="price"
                            name="price"
                            step="0.01"
                            placeholder=" "
                            required
                        />
                        <i class="fas fa-money-bill-wave select-icon" aria-hidden="true"></i>
                        <label for="price">Price</label>
                    </div>
                </div>
            </div>

            <div class="button-group">
                <button type="submit" class="btn btn-primary">
                    <i class="fas fa-plus" aria-hidden="true"></i>
                    Insert
                </button>
                <a href="view_destination_prices.php" class="btn btn-secondary">
                    <i class="fas fa-arrow-left" aria-hidden="true"></i>
                    Back
                </a>
            </div>
        </form>
    </div>

    <script>
        // Store the route stop data from PHP in a JavaScript variable
        const routeStops = <?php echo json_encode($routeStops); ?>;

        const routeSelect = document.getElementById('route_id');
        const startStopSelect = document.getElementById('start_stop_id');
        const endStopSelect = document.getElementById('end_stop_id');
        const priceInput = document.getElementById('price');

        // Function to populate a dropdown with options
        function populateDropdown(dropdown, options, placeholder) {
            dropdown.innerHTML = `<option value="">${placeholder}</option>`;
            options.forEach(option => {
                const newOption = document.createElement('option');
                newOption.value = option.id;
                newOption.textContent = option.name;
                dropdown.appendChild(newOption);
            });
            dropdown.disabled = !options.length;
        }

        // Event listener for when the Route dropdown changes
        routeSelect.addEventListener('change', function() {
            const selectedRouteId = this.value;
            const stopsForRoute = selectedRouteId ? routeStops[selectedRouteId] : [];

            populateDropdown(startStopSelect, stopsForRoute, '-- Select Start Stop --');
            
            // Reset end stop dropdown
            endStopSelect.innerHTML = `<option value="">-- Select End Stop --</option>`;
            endStopSelect.disabled = true;
        });

        // Event listener for when the Start Stop dropdown changes
        startStopSelect.addEventListener('change', function() {
            const selectedRouteId = routeSelect.value;
            const selectedStartStopId = this.value;

            // Find the selected start stop's order from the global data
            const stopsForRoute = selectedRouteId ? routeStops[selectedRouteId] : [];
            const startStopOrder = stopsForRoute.find(stop => stop.id == selectedStartStopId)?.order;
            
            // Filter the stops to only include those with a greater order
            const endStopsOptions = startStopOrder ? stopsForRoute.filter(stop => stop.order > startStopOrder) : [];

            // Populate the End Stop dropdown with the filtered options
            populateDropdown(endStopSelect, endStopsOptions, '-- Select End Stop --');
        });

        // Floating label handling for inputs
        function updateFilledState(el) {
            const wrapper = el.closest('.input-wrapper');
            if (!wrapper) return;
            const hasValue = el.value && el.value.toString().trim() !== '';
            wrapper.classList.toggle('filled', hasValue);
        }

        document.querySelectorAll('.input-wrapper input').forEach((el) => {
            updateFilledState(el); // initial state
            el.addEventListener('input', () => updateFilledState(el));
            el.addEventListener('change', () => updateFilledState(el));
            el.addEventListener('focus', () => el.closest('.input-wrapper')?.classList.add('focused'));
            el.addEventListener('blur', () => el.closest('.input-wrapper')?.classList.remove('focused'));
        });
    </script>
  
</body>
</html>