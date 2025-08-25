<?php
session_start();

// Check if admin is logged in
if (!isset($_SESSION['admin_id'])) {
    header('Location: admin_login.php');
    exit;
}

require '../config/database.php';

$message = "";
$route_stop = [];

// Fetch all routes for the dropdown
$routes = [];
try {
    $stmt_routes = $pdo->prepare("SELECT id, name FROM routes ORDER BY name");
    $stmt_routes->execute();
    $routes = $stmt_routes->fetchAll(PDO::FETCH_ASSOC);
} catch (PDOException $e) {
    error_log("Error fetching routes for dropdown: " . $e->getMessage());
}

// Fetch all stops that are associated with a route
$all_route_stops = [];
try {
    $stmt_all_stops = $pdo->prepare("
        SELECT s.id, s.name, rs.route_id, rs.stop_order
        FROM stops s
        INNER JOIN route_stops rs ON s.id = rs.stop_id
        ORDER BY rs.route_id, rs.stop_order
    ");
    $stmt_all_stops->execute();
    $all_route_stops = $stmt_all_stops->fetchAll(PDO::FETCH_ASSOC);
} catch (PDOException $e) {
    error_log("Error fetching all route stops: " . $e->getMessage());
}

// Check for route_stop id
if (!isset($_GET['id']) || empty($_GET['id'])) {
    header('Location: view_route_stops.php');
    exit;
}

$route_stop_id = $_GET['id'];

// Fetch existing route stop including travel_time
try {
    $query = "SELECT id, route_id, stop_id, stop_order, travel_time FROM route_stops WHERE id = ?";
    $stmt = $pdo->prepare($query);
    $stmt->execute([$route_stop_id]);
    $route_stop = $stmt->fetch(PDO::FETCH_ASSOC);

    if (!$route_stop) {
        header('Location: view_route_stops.php');
        exit;
    }
} catch (PDOException $e) {
    die("Error fetching route stop details: " . $e->getMessage());
}

// Handle form submission for update
if ($_SERVER['REQUEST_METHOD'] === 'POST') {
    $route_id = $_POST['route_id'] ?? '';
    $stop_id = $_POST['stop_id'] ?? '';
    $stop_order = $_POST['stop_order'] ?? '';
    $travel_time = $_POST['travel_time'] ?? '';

    $message = "";

    if (empty($route_id) || empty($stop_id) || empty($stop_order)) {
        $message = "Error: All fields except travel time are required.";
    } elseif (!is_numeric($stop_order) || $stop_order <= 0) {
        $message = "Error: Stop Order must be a positive number.";
    } elseif ($travel_time === '' || !is_numeric($travel_time) || $travel_time < 0) {
        $message = "Error: Travel time must be zero or a positive number.";
    } else {
        // Check duplicate excluding current id
        $check_query = "SELECT COUNT(*) FROM route_stops WHERE route_id = ? AND stop_id = ? AND stop_order = ? AND id != ?";
        $check_stmt = $pdo->prepare($check_query);
        $check_stmt->execute([$route_id, $stop_id, $stop_order, $route_stop_id]);
        $count = $check_stmt->fetchColumn();

        if ($count > 0) {
            $message = "Error: A route stop with this Route, Stop, and Stop Order already exists.";
        } else {
            // Update statement including travel_time
            $stmt = $pdo->prepare("UPDATE route_stops SET route_id = ?, stop_id = ?, stop_order = ?, travel_time = ? WHERE id = ?");
            try {
                if ($stmt->execute([$route_id, $stop_id, $stop_order, $travel_time, $route_stop_id])) {
                    header('Location: view_route_stops.php');
                    exit;
                } else {
                    $message = "Error updating route stop.";
                }
            } catch (PDOException $e) {
                $message = "Database error updating route stop: " . $e->getMessage();
            }
        }
    }

    if (!empty($message)) {
        // Using a better way than `alert()` to display messages
        // $message is set, but we don't display it here as the form will be rendered next
    }
}
?>



<!DOCTYPE html>
<html lang="en">
<head>
    <meta charset="UTF-8" />
    <meta name="viewport" content="width=device-width, initial-scale=1" />
    <title>Update Route Stop</title>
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
            background: linear-gradient(135deg, #0ea5e9 0%, #3b82f6 50%, #6366f1 100%);
            min-height: 100vh;
            padding: 20px;
        }

        .container {
            max-width: 620px;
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
            background: linear-gradient(135deg, #0ea5e9, #3b82f6);
            border-radius: 20px;
            display: flex;
            align-items: center;
            justify-content: center;
            margin: 0 auto 20px;
            box-shadow: 0 10px 30px rgba(14, 165, 233, 0.3);
        }

        .header-icon i {
            font-size: 28px;
            color: white;
        }

        h1 {
            font-size: 32px;
            font-weight: 700;
            background: linear-gradient(135deg, #0ea5e9, #3b82f6);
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
            background: linear-gradient(135deg, #fee2e2, #fecaca);
            border: none;
            border-radius: 16px;
            color: #dc2626;
            font-weight: 500;
            display: flex;
            align-items: center;
            gap: 12px;
            box-shadow: 0 4px 20px rgba(220, 38, 38, 0.1);
        }

        .message::before {
            content: '\f071';
            font-family: 'Font Awesome 6 Free';
            font-weight: 900;
            font-size: 18px;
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

        .form-group {
            position: relative;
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

        input[type="number"] {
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

        input[type="number"]:focus {
            outline: none;
            border-color: #0ea5e9;
            box-shadow: 0 0 0 4px rgba(14, 165, 233, 0.1);
            transform: translateY(-2px);
        }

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
            cursor: pointer;
            appearance: none;
            background-image: url("data:image/svg+xml,%3csvg xmlns='http://www.w3.org/2000/svg' fill='none' viewBox='0 0 20 20'%3e%3cpath stroke='%236b7280' stroke-linecap='round' stroke-linejoin='round' stroke-width='1.5' d='m6 8 4 4 4-4'/%3e%3c/svg%3e");
            background-position: right 12px center;
            background-repeat: no-repeat;
            background-size: 16px;
        }

        select:focus {
            outline: none;
            border-color: #0ea5e9;
            box-shadow: 0 0 0 4px rgba(14, 165, 233, 0.1);
            transform: translateY(-2px);
        }

        select:disabled {
            background-color: #f1f5f9;
            color: #94a3b8;
            cursor: not-allowed;
        }

        select option {
            padding: 12px;
            background: white;
            color: #334155;
        }

        .info-card {
            background: linear-gradient(135deg, rgba(14, 165, 233, 0.1), rgba(59, 130, 246, 0.1));
            border: 1px solid rgba(14, 165, 233, 0.2);
            border-radius: 16px;
            padding: 20px;
            margin: 24px 0;
            display: flex;
            align-items: center;
            gap: 12px;
            color: #0ea5e9;
            font-weight: 500;
            font-size: 14px;
        }

        .info-card i {
            font-size: 20px;
        }

        .two-column {
            display: grid;
            grid-template-columns: 1fr 1fr;
            gap: 20px;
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
            background: linear-gradient(135deg, #0ea5e9, #3b82f6);
            color: white;
            box-shadow: 0 8px 25px rgba(14, 165, 233, 0.3);
        }

        .btn-primary:hover {
            transform: translateY(-3px);
            box-shadow: 0 15px 35px rgba(14, 165, 233, 0.4);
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

            .two-column {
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
    <script>
        const allRoutes = <?php echo json_encode($routes); ?>;
        const allRouteStops = <?php echo json_encode($all_route_stops); ?>;
        const currentRouteStop = <?php echo json_encode($route_stop); ?>;

        window.addEventListener('DOMContentLoaded', () => {
            const routeSelect = document.getElementById('route_id');
            const stopSelect = document.getElementById('stop_id');
            const initialRouteId = currentRouteStop.route_id;
            const initialStopId = currentRouteStop.stop_id;

            /**
             * Updates the stop dropdown based on the selected route.
             */
            function updateStopDropdown() {
                // Clear existing stop options
                stopSelect.innerHTML = '<option value="">-- Select Stop --</option>';

                const selectedRouteId = routeSelect.value;
                if (!selectedRouteId) {
                    stopSelect.disabled = true;
                    return;
                }

                // Filter stops for the selected route
                const filteredStops = allRouteStops.filter(stop => stop.route_id == selectedRouteId);

                // Add the filtered stops to the dropdown
                filteredStops.forEach(stop => {
                    const option = document.createElement('option');
                    option.value = stop.id;
                    option.textContent = stop.name;
                    stopSelect.appendChild(option);
                });

                // Re-select the correct stop from the current route stop data
                if (selectedRouteId == initialRouteId) {
                    stopSelect.value = initialStopId;
                }

                stopSelect.disabled = false;
            }

            // Initial call to populate the stop dropdown with the current route's stops
            updateStopDropdown();

            // Add event listener for when the route selection changes
            routeSelect.addEventListener('change', updateStopDropdown);
        });
    </script>
</head>
<body>
    <div class="container">
        <div class="header-section">
            <div class="header-icon">
                <i class="fas fa-map-signs"></i>
            </div>
            <h1>Update Route Stop</h1>
            <p class="subtitle">Modify route stop sequence and timing information</p>
        </div>

        <?php if (!empty($message)): ?>
            <div class="message"><?php echo htmlspecialchars($message); ?></div>
        <?php endif; ?>

        <?php if (!empty($route_stop)): ?>
            <div class="form-wrapper">
                <div class="info-card">
                    <i class="fas fa-info-circle"></i>
                    <span>Configure the stop position within the route and travel time from the previous stop</span>
                </div>

                <form id="update-route-stop-form" action="update_route_stop.php?id=<?php echo htmlspecialchars($route_stop['id']); ?>" method="post">
                    <div class="form-grid">
                        <div class="form-group">
                            <label for="route_id">Route</label>
                            <div class="input-wrapper">
                                <i class="fas fa-route input-icon"></i>
                                <select id="route_id" name="route_id" required>
                                    <option value="">-- Select Route --</option>
                                    <?php foreach ($routes as $route_option): ?>
                                        <option value="<?php echo htmlspecialchars($route_option['id']); ?>"
                                            <?php echo ($route_option['id'] == $route_stop['route_id']) ? 'selected' : ''; ?>>
                                            <?php echo htmlspecialchars($route_option['name']); ?>
                                        </option>
                                    <?php endforeach; ?>
                                </select>
                            </div>
                        </div>

                        <div class="form-group">
                            <label for="stop_id">Stop</label>
                            <div class="input-wrapper">
                                <i class="fas fa-map-marker-alt input-icon"></i>
                                <select id="stop_id" name="stop_id" required>
                                    <option value="">-- Select Stop --</option>
                                    <?php // The stops will be populated by JavaScript ?>
                                </select>
                            </div>
                        </div>

                        <div class="two-column">
                            <div class="form-group">
                                <label for="stop_order">Stop Order</label>
                                <div class="input-wrapper">
                                    <i class="fas fa-sort-numeric-up input-icon"></i>
                                    <input type="number" id="stop_order" name="stop_order" min="1" value="<?php echo htmlspecialchars($route_stop['stop_order']); ?>" required />
                                </div>
                            </div>

                            <div class="form-group">
                                <label for="travel_time">Travel Time (minutes)</label>
                                <div class="input-wrapper">
                                    <i class="fas fa-clock input-icon"></i>
                                    <input type="number" id="travel_time" name="travel_time" min="0" value="<?php echo htmlspecialchars($route_stop['travel_time']); ?>" required />
                                </div>
                            </div>
                        </div>
                    </div>

                    <div class="button-group">
                        <button type="submit" class="btn btn-primary">
                            <i class="fas fa-save"></i>
                            Update Route Stop
                        </button>
                        <a href="view_route_stops.php" class="btn btn-secondary">
                            <i class="fas fa-arrow-left"></i>
                            Back to Route Stops
                        </a>
                    </div>
                </form>
            </div>
        <?php else: ?>
            <div class="no-data-message">
                <i class="fas fa-exclamation-circle" style="font-size: 48px; margin-bottom: 16px; color: #f59e0b;"></i>
                <p>No route stop found for the given ID.</p>
            </div>
        <?php endif; ?>
    </div>

   
</body>
</html>