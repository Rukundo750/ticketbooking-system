<?php
session_start();

// Check if admin is logged in
if (!isset($_SESSION['admin_id'])) {
    header('Location: admin_login.php');
    exit;
}

// Include DB connection
require '../config/database.php';


// Get ticket ID from URL
if (!isset($_GET['id'])) {
    die("❌ No ticket ID provided.");
}
$ticket_id = intval($_GET['id']);
$message = "";

// 1. Fetch ticket details
try {
    $stmt = $pdo->prepare("SELECT * FROM tickets WHERE id = ?");
    $stmt->execute([$ticket_id]);
    $ticket = $stmt->fetch(PDO::FETCH_ASSOC);

    if (!$ticket) {
        die("❌ Ticket not found.");
    }
} catch (PDOException $e) {
    die("❌ Error fetching ticket: " . $e->getMessage());
}

// 2. Fetch ALL routes for the dropdown
try {
    $routes_stmt = $pdo->prepare("
        SELECT id, name
        FROM routes
        ORDER BY name ASC
    ");
    $routes_stmt->execute();
    $all_routes = $routes_stmt->fetchAll(PDO::FETCH_ASSOC);

    // Get the current route ID from the ticket's trip
    $current_route_id = null;
    if ($ticket['trip_id']) {
        $trip_route_stmt = $pdo->prepare("SELECT route_id FROM trips WHERE id = ?");
        $trip_route_stmt->execute([$ticket['trip_id']]);
        $current_route_id = $trip_route_stmt->fetchColumn();
    }

} catch (PDOException $e) {
    die("❌ Error fetching routes: " . $e->getMessage());
}

// 3. Fetch ALL route stops to be used for dynamic dropdown population
$routeStops = [];
try {
    $stops_stmt = $pdo->prepare("
        SELECT rs.route_id, s.id, s.name, rs.stop_order
        FROM stops s
        INNER JOIN route_stops rs ON s.id = rs.stop_id
        ORDER BY rs.route_id, rs.stop_order
    ");
    $stops_stmt->execute();
    $all_stops_raw = $stops_stmt->fetchAll(PDO::FETCH_ASSOC);
    
    // Structure the data for easy access in JavaScript
    foreach ($all_stops_raw as $stop) {
        if (!isset($routeStops[$stop['route_id']])) {
            $routeStops[$stop['route_id']] = [];
        }
        $routeStops[$stop['route_id']][] = [
            'id' => $stop['id'],
            'name' => $stop['name']
        ];
    }
} catch (PDOException $e) {
    die("❌ Error fetching all stops: " . $e->getMessage());
}

// 4. Fetch all cars for the plate number dropdown.
try {
    $cars_stmt = $pdo->prepare("SELECT id, plate_number, name FROM cars ORDER BY plate_number ASC");
    $cars_stmt->execute();
    $cars = $cars_stmt->fetchAll(PDO::FETCH_ASSOC);
} catch (PDOException $e) {
    die("❌ Error fetching cars: " . $e->getMessage());
}

// Handle form submit (update ticket)
if ($_SERVER['REQUEST_METHOD'] === 'POST') {
    try {
        $stmt = $pdo->prepare("
            UPDATE tickets SET
                user_id = :user_id,
                fullname = :fullname,
                phone = :phone,
                plate_number = :plate_number,
                departure_time = :departure_time,
                trip_id = :trip_id,
                seat_number = :seat_number,
                boarding_stop_id = :boarding_stop_id,
                dropoff_stop_id = :dropoff_stop_id,
                ticket_price = :ticket_price,
                status = :status,
                boarding_arrival_time = :boarding_arrival_time,
                boarding_departure_time = :boarding_departure_time,
                updated_at = NOW()
            WHERE id = :id
        ");

        $stmt->execute([
            ':user_id' => $_POST['user_id'],
            ':fullname' => $_POST['fullname'],
            ':phone' => $_POST['phone'],
            ':plate_number' => $_POST['plate_number'],
            ':departure_time' => $_POST['departure_time'],
            ':trip_id' => $_POST['trip_id'],
            ':seat_number' => $_POST['seat_number'],
            ':boarding_stop_id' => $_POST['boarding_stop_id'],
            ':dropoff_stop_id' => $_POST['dropoff_stop_id'],
            ':ticket_price' => $_POST['ticket_price'],
            ':status' => $_POST['status'],
            ':boarding_arrival_time' => !empty($_POST['boarding_arrival_time']) ? $_POST['boarding_arrival_time'] : null,
            ':boarding_departure_time' => !empty($_POST['boarding_departure_time']) ? $_POST['boarding_departure_time'] : null,
            ':id' => $ticket_id
        ]);
        
        header('Location: view_tickets.php');
        exit;
    } catch (PDOException $e) {
        $message = "❌ Update failed: " . $e->getMessage();
    }
}
?>

<!DOCTYPE html>
<html lang="en">
<head>
    <meta charset="UTF-8">
    <meta name="viewport" content="width=device-width, initial-scale=1.0">
    <title>Update Ticket</title>
    <link rel="stylesheet" href="https://cdnjs.cloudflare.com/ajax/libs/font-awesome/6.4.0/css/all.min.css">
    <link href="https://fonts.googleapis.com/css2?family=Inter:wght@300;400;500;600;700;800&display=swap" rel="stylesheet">
    <style>
        :root {
            --primary: linear-gradient(135deg, #667eea 0%, #764ba2 100%);
            --primary-solid: #667eea;
            --primary-dark: #5a67d8;
            --secondary: #f093fb;
            --success: #4ade80;
            --danger: #f87171;
            --warning: #fbbf24;
            --info: #60a5fa;
            --dark: #0f172a;
            --gray-50: #f8fafc;
            --gray-100: #f1f5f9;
            --gray-200: #e2e8f0;
            --gray-300: #cbd5e1;
            --gray-400: #94a3b8;
            --gray-500: #64748b;
            --gray-600: #475569;
            --gray-700: #334155;
            --gray-800: #1e293b;
            --gray-900: #0f172a;
            --white: #ffffff;
            --card-shadow: 0 20px 25px -5px rgba(0, 0, 0, 0.1), 0 10px 10px -5px rgba(0, 0, 0, 0.04);
            --card-shadow-hover: 0 25px 50px -12px rgba(0, 0, 0, 0.25);
            --transition: all 0.3s cubic-bezier(0.4, 0, 0.2, 1);
            --border-radius: 16px;
            --glass-bg: rgba(255, 255, 255, 0.95);
            --glass-border: rgba(255, 255, 255, 0.2);
        }
        
        * {
            margin: 0;
            padding: 0;
            box-sizing: border-box;
        }
        
        body {
            font-family: 'Inter', -apple-system, BlinkMacSystemFont, sans-serif;
            background: linear-gradient(135deg, #667eea 0%, #764ba2 50%, #f093fb 100%);
            min-height: 100vh;
            color: var(--gray-900);
            line-height: 1.6;
            position: relative;
            overflow-x: hidden;
        }
        
        body::before {
            content: '';
            position: fixed;
            top: 0;
            left: 0;
            width: 100%;
            height: 100%;
            background: 
                radial-gradient(circle at 20% 80%, rgba(120, 119, 198, 0.3) 0%, transparent 50%),
                radial-gradient(circle at 80% 20%, rgba(255, 119, 198, 0.3) 0%, transparent 50%),
                radial-gradient(circle at 40% 40%, rgba(120, 219, 255, 0.2) 0%, transparent 50%);
            z-index: -1;
            pointer-events: none;
        }
        
        .admin-container {
            max-width: 1000px;
            margin: 2rem auto;
            padding: 2.5rem;
            background: var(--glass-bg);
            backdrop-filter: blur(20px);
            border-radius: var(--border-radius);
            border: 1px solid var(--glass-border);
            box-shadow: var(--card-shadow);
            position: relative;
            transition: var(--transition);
        }
        
        .admin-container::before {
            content: '';
            position: absolute;
            top: 0;
            left: 0;
            right: 0;
            height: 4px;
            background: var(--primary);
            border-radius: var(--border-radius) var(--border-radius) 0 0;
        }
        
        .admin-container:hover {
            box-shadow: var(--card-shadow-hover);
            transform: translateY(-2px);
        }
        
        .header {
            display: flex;
            justify-content: space-between;
            align-items: center;
            margin-bottom: 3rem;
            padding-bottom: 1.5rem;
            border-bottom: 2px solid var(--gray-100);
            position: relative;
        }
        
        .header::after {
            content: '';
            position: absolute;
            bottom: -2px;
            left: 0;
            width: 60px;
            height: 2px;
            background: var(--primary);
        }
        
        .header h1 {
            background: var(--primary);
            background-clip: text;
            -webkit-background-clip: text;
            -webkit-text-fill-color: transparent;
            font-size: 2.5rem;
            font-weight: 800;
            letter-spacing: -0.025em;
            display: flex;
            align-items: center;
            gap: 1rem;
        }
        
        .header h1 i {
            background: var(--primary);
            background-clip: text;
            -webkit-background-clip: text;
            -webkit-text-fill-color: transparent;
            font-size: 2rem;
        }
        
        .ticket-id {
            background: var(--primary);
            color: white;
            padding: 0.75rem 1.5rem;
            border-radius: 50px;
            font-size: 1rem;
            font-weight: 600;
            box-shadow: 0 4px 15px rgba(102, 126, 234, 0.4);
            position: relative;
            overflow: hidden;
        }
        
        .ticket-id::before {
            content: '';
            position: absolute;
            top: 0;
            left: -100%;
            width: 100%;
            height: 100%;
            background: linear-gradient(90deg, transparent, rgba(255,255,255,0.2), transparent);
            transition: var(--transition);
        }
        
        .ticket-id:hover::before {
            left: 100%;
        }
        
        .form-grid {
            display: grid;
            grid-template-columns: repeat(auto-fit, minmax(300px, 1fr));
            gap: 2rem;
        }
        
        .form-group {
            margin-bottom: 1.5rem;
            position: relative;
        }
        
        .form-group label {
            display: flex;
            align-items: center;
            gap: 0.5rem;
            margin-bottom: 0.75rem;
            font-weight: 600;
            color: var(--gray-700);
            font-size: 0.95rem;
            letter-spacing: -0.01em;
        }
        
        .form-group label i {
            color: var(--primary-solid);
            font-size: 1.1rem;
        }
        
        .form-control {
            width: 100%;
            padding: 1rem 1.25rem;
            font-size: 1rem;
            border: 2px solid var(--gray-200);
            border-radius: 12px;
            transition: var(--transition);
            background: var(--white);
            font-family: inherit;
            color: var(--gray-800);
            position: relative;
        }
        
        .form-control:hover {
            border-color: var(--gray-300);
            box-shadow: 0 4px 6px rgba(0, 0, 0, 0.05);
        }
        
        .form-control:focus {
            border-color: var(--primary-solid);
            outline: none;
            box-shadow: 0 0 0 4px rgba(102, 126, 234, 0.1), 0 4px 12px rgba(102, 126, 234, 0.15);
            transform: translateY(-1px);
        }
        
        select.form-control {
            appearance: none;
            background-image: url("data:image/svg+xml,%3Csvg xmlns='http://www.w3.org/2000/svg' width='16' height='16' fill='%23667eea' viewBox='0 0 16 16'%3E%3Cpath d='M7.247 11.14 2.451 5.658C1.885 5.013 2.345 4 3.204 4h9.592a1 1 0 0 1 .753 1.659l-4.796 5.48a1 1 0 0 1-1.506 0z'/%3E%3C/svg%3E");
            background-repeat: no-repeat;
            background-position: right 1.25rem center;
            background-size: 16px 12px;
            cursor: pointer;
        }
        
        .btn {
            display: inline-flex;
            align-items: center;
            justify-content: center;
            gap: 0.75rem;
            padding: 1rem 2rem;
            font-size: 1rem;
            font-weight: 600;
            border-radius: 12px;
            cursor: pointer;
            transition: var(--transition);
            border: none;
            position: relative;
            overflow: hidden;
            text-decoration: none;
            letter-spacing: -0.01em;
        }
        
        .btn::before {
            content: '';
            position: absolute;
            top: 0;
            left: -100%;
            width: 100%;
            height: 100%;
            background: linear-gradient(90deg, transparent, rgba(255,255,255,0.2), transparent);
            transition: var(--transition);
        }
        
        .btn:hover::before {
            left: 100%;
        }
        
        .btn-primary {
            background: var(--primary);
            color: var(--white);
            box-shadow: 0 4px 15px rgba(102, 126, 234, 0.4);
        }
        
        .btn-primary:hover {
            transform: translateY(-2px);
            box-shadow: 0 8px 25px rgba(102, 126, 234, 0.6);
        }
        
        .btn-secondary {
            background: var(--white);
            color: var(--gray-700);
            border: 2px solid var(--gray-200);
            box-shadow: 0 4px 6px rgba(0, 0, 0, 0.05);
        }
        
        .btn-secondary:hover {
            background: var(--gray-50);
            border-color: var(--gray-300);
            transform: translateY(-2px);
            box-shadow: 0 8px 15px rgba(0, 0, 0, 0.1);
        }
        
        .btn i {
            font-size: 1.1rem;
        }
        
        .form-actions {
            display: flex;
            justify-content: space-between;
            align-items: center;
            margin-top: 3rem;
            padding-top: 2rem;
            border-top: 2px solid var(--gray-100);
            grid-column: 1 / -1;
        }
        
        .alert {
            padding: 1.5rem 2rem;
            margin-bottom: 2rem;
            border-radius: 12px;
            font-size: 1rem;
            font-weight: 500;
            border: none;
            position: relative;
            overflow: hidden;
        }
        
        .alert::before {
            content: '';
            position: absolute;
            left: 0;
            top: 0;
            bottom: 0;
            width: 4px;
            background: currentColor;
        }
        
        .alert-danger {
            background: linear-gradient(135deg, rgba(248, 113, 113, 0.1) 0%, rgba(239, 68, 68, 0.05) 100%);
            color: var(--danger);
            backdrop-filter: blur(10px);
        }
        
        .full-width {
            grid-column: 1 / -1;
        }
        
        /* Micro-interactions and animations */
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
        
        .form-group {
            animation: fadeInUp 0.6s ease-out;
        }
        
        .form-group:nth-child(even) {
            animation-delay: 0.1s;
        }
        
        .form-group:nth-child(3n) {
            animation-delay: 0.2s;
        }
        
        /* Enhanced focus states */
        .form-control:focus + .form-focus-ring {
            opacity: 1;
            transform: scale(1);
        }
        
        /* Status-specific styling */
        select[name="status"] option[value="confirmed"] {
            color: var(--success);
        }
        
        select[name="status"] option[value="cancelled"] {
            color: var(--danger);
        }
        
        select[name="status"] option[value="booked"] {
            color: var(--warning);
        }
        
        @media (max-width: 768px) {
            .form-grid {
                grid-template-columns: 1fr;
                gap: 1.5rem;
            }
            
            .admin-container {
                margin: 1rem;
                padding: 2rem 1.5rem;
            }
            
            .header {
                flex-direction: column;
                align-items: flex-start;
                gap: 1rem;
            }
            
            .header h1 {
                font-size: 2rem;
            }
            
            .form-actions {
                flex-direction: column-reverse;
                gap: 1rem;
            }
            
            .btn {
                width: 100%;
            }
        }
        
        @media (max-width: 480px) {
            .admin-container {
                margin: 0.5rem;
                padding: 1.5rem 1rem;
            }
            
            .header h1 {
                font-size: 1.75rem;
            }
        }
        
        /* Dark mode support for future enhancement */
        @media (prefers-color-scheme: dark) {
            :root {
                --glass-bg: rgba(15, 23, 42, 0.95);
                --white: #1e293b;
                --gray-100: #334155;
                --gray-200: #475569;
            }
        }
    </style>
</head>
<body>
  
    
    <div class="admin-container">
        <div class="header">
            <h1><i class="fas fa-ticket-alt"></i> Update Ticket</h1>
            <span class="ticket-id">#<?php echo htmlspecialchars($ticket['id']); ?></span>
        </div>
        
        <?php if (!empty($message)): ?>
            <div class="alert alert-danger">
                <i class="fas fa-exclamation-circle"></i> <?php echo htmlspecialchars($message); ?>
            </div>
        <?php endif; ?>
        
        <form method="POST">
            <div class="form-grid">
                <div class="form-group">
                    <label for="user_id"><i class="fas fa-user"></i> User ID</label>
                    <input type="number" class="form-control" name="user_id" value="<?php echo htmlspecialchars($ticket['user_id']); ?>" required>
                </div>
                
                <div class="form-group">
                    <label for="fullname"><i class="fas fa-signature"></i> Full Name</label>
                    <input type="text" class="form-control" name="fullname" value="<?php echo htmlspecialchars($ticket['fullname']); ?>" required>
                </div>
                
                <div class="form-group">
                    <label for="phone"><i class="fas fa-phone"></i> Phone</label>
                    <input type="text" class="form-control" name="phone" value="<?php echo htmlspecialchars($ticket['phone']); ?>" required>
                </div>
                
                <div class="form-group">
                    <label for="plate_number"><i class="fas fa-car"></i> Vehicle</label>
                    <select class="form-control" name="plate_number" required>
                        <option value="">-- Select Vehicle --</option>
                        <?php foreach ($cars as $car): ?>
                            <option value="<?php echo htmlspecialchars($car['plate_number']); ?>"
                                <?php if ($ticket['plate_number'] == $car['plate_number']) echo 'selected'; ?>>
                                <?php echo htmlspecialchars($car['plate_number']) . " - " . htmlspecialchars($car['name']); ?>
                            </option>
                        <?php endforeach; ?>
                    </select>
                </div>
                
                <div class="form-group">
                    <label for="departure_time"><i class="fas fa-calendar-alt"></i> Departure Time</label>
                    <input type="datetime-local" class="form-control" name="departure_time" 
                            value="<?php echo htmlspecialchars(date('Y-m-d\TH:i', strtotime($ticket['departure_time']))); ?>" required>
                </div>
                
                <div class="form-group">
                    <label for="route_id"><i class="fas fa-route"></i> Route</label>
                    <select class="form-control" name="route_id" id="route_id" required>
                        <option value="">-- Select Route --</option>
                        <?php foreach ($all_routes as $route): ?>
                            <option value="<?php echo htmlspecialchars($route['id']); ?>"
                                <?php if ($current_route_id == $route['id']) echo 'selected'; ?>>
                                <?php echo htmlspecialchars($route['name']); ?>
                            </option>
                        <?php endforeach; ?>
                    </select>
                </div>
                
                <input type="hidden" name="trip_id" id="trip_id" value="<?php echo htmlspecialchars($ticket['trip_id']); ?>">
                
                <div class="form-group">
                    <label for="seat_number"><i class="fas fa-chair"></i> Seat Number</label>
                    <input type="text" class="form-control" name="seat_number" value="<?php echo htmlspecialchars($ticket['seat_number']); ?>" required>
                </div>
                
                <div class="form-group">
                    <label for="boarding_stop_id"><i class="fas fa-map-marker-alt"></i> Boarding Stop</label>
                    <select class="form-control" name="boarding_stop_id" id="boarding_stop_id" required>
                        <option value="">-- Select Boarding Stop --</option>
                    </select>
                </div>
                
                <div class="form-group">
                    <label for="dropoff_stop_id"><i class="fas fa-map-marker"></i> Dropoff Stop</label>
                    <select class="form-control" name="dropoff_stop_id" id="dropoff_stop_id" required>
                        <option value="">-- Select Dropoff Stop --</option>
                    </select>
                </div>
                
                <div class="form-group">
                    <label for="ticket_price"><i class="fas fa-tag"></i> Ticket Price</label>
                    <input type="number" step="0.01" class="form-control" name="ticket_price" value="<?php echo htmlspecialchars($ticket['ticket_price']); ?>" required>
                </div>
                
                <div class="form-group">
                    <label for="status"><i class="fas fa-info-circle"></i> Status</label>
                    <select class="form-control" name="status">
                        <option value="booked" <?php if ($ticket['status'] == 'booked') echo 'selected'; ?>>Booked</option>
                        <option value="confirmed" <?php if ($ticket['status'] == 'confirmed') echo 'selected'; ?>>Confirmed</option>
                        <option value="cancelled" <?php if ($ticket['status'] == 'cancelled') echo 'selected'; ?>>Cancelled</option>
                    </select>
                </div>
                
                <div class="form-group">
                    <label for="boarding_arrival_time"><i class="fas fa-clock"></i> Boarding Arrival Time</label>
                    <input type="datetime-local" class="form-control" name="boarding_arrival_time"
                            value="<?php echo $ticket['boarding_arrival_time'] ? htmlspecialchars(date('Y-m-d\TH:i', strtotime($ticket['boarding_arrival_time']))) : ''; ?>">
                </div>
                
                <div class="form-group">
                    <label for="boarding_departure_time"><i class="fas fa-clock"></i> Boarding Departure Time</label>
                    <input type="datetime-local" class="form-control" name="boarding_departure_time"
                            value="<?php echo $ticket['boarding_departure_time'] ? htmlspecialchars(date('Y-m-d\TH:i', strtotime($ticket['boarding_departure_time']))) : ''; ?>">
                </div>
            </div>
            
            <div class="form-actions">
                <button type="submit" class="btn btn-primary">
                    <i class="fas fa-save"></i> Save Changes
                </button>
                <a href="view_tickets.php" class="btn btn-secondary">
                    <i class="fas fa-arrow-left"></i> Back to Tickets
                </a>
            </div>
        </form>
    </div>
    
   
    
    <script>
    document.addEventListener('DOMContentLoaded', function() {
        const routeSelect = document.getElementById('route_id');
        const boardingStopSelect = document.getElementById('boarding_stop_id');
        const dropoffStopSelect = document.getElementById('dropoff_stop_id');

        // All stops data is now available in the JavaScript
        const routeStops = <?php echo json_encode($routeStops); ?>;
        
        // Get the current route_id for the selected ticket
        const initialRouteId = routeSelect.value;
        const initialBoardingStopId = "<?php echo $ticket['boarding_stop_id']; ?>";
        const initialDropoffStopId = "<?php echo $ticket['dropoff_stop_id']; ?>";
        
        // Function to populate a dropdown
        function populateStops(dropdown, stops, selectedValue) {
            dropdown.innerHTML = '<option value="">-- Select Stop --</option>';
            if (stops) {
                stops.forEach(stop => {
                    const option = document.createElement('option');
                    option.value = stop.id;
                    option.textContent = stop.name;
                    if (stop.id == selectedValue) {
                        option.selected = true;
                    }
                    dropdown.appendChild(option);
                });
            }
        }

        // Function to handle the route change
        function handleRouteChange() {
            const selectedRouteId = routeSelect.value;
            const stopsForRoute = routeStops[selectedRouteId] || [];

            // Clear and populate both dropdowns
            populateStops(boardingStopSelect, stopsForRoute);
            populateStops(dropoffStopSelect, stopsForRoute);
        }

        // Add event listener for when the route selection changes
        routeSelect.addEventListener('change', handleRouteChange);

        // Initial page load: populate the stops based on the pre-selected route
        if (initialRouteId) {
            const stopsForRoute = routeStops[initialRouteId] || [];
            populateStops(boardingStopSelect, stopsForRoute, initialBoardingStopId);
            populateStops(dropoffStopSelect, stopsForRoute, initialDropoffStopId);
        }
    });
    </script>
</body>
</html>