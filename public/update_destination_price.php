<?php
session_start();

// Check if admin is logged in
if (!isset($_SESSION['admin_id'])) {
    header('Location: admin_login.php');
    exit;
}

// Database connection
require '../config/database.php';

// Initialize variables
$message = "";
$destination_price = [];

// Check if id parameter exists
if (!isset($_GET['id']) || empty($_GET['id'])) {
    header('Location: view_destination_prices.php');
    exit;
}

$price_id = $_GET['id'];

// Fetch destination price details for pre-filling the form
try {
    $query = "SELECT id, route_id, start_stop_id, end_stop_id, price FROM destination_prices WHERE id = ?";
    $stmt = $pdo->prepare($query);
    $stmt->execute([$price_id]);
    $destination_price = $stmt->fetch(PDO::FETCH_ASSOC);

    if (!$destination_price) {
        header('Location: view_destination_prices.php');
        exit;
    }

    // ✅ Fetch routes for dropdown
    $routes = [];
    $stmt_routes = $pdo->prepare("SELECT id, name FROM routes ORDER BY name");
    $stmt_routes->execute();
    $routes = $stmt_routes->fetchAll(PDO::FETCH_ASSOC);

    // ✅ Fetch all route stops to be used for dynamic dropdown population
    $routeStops = [];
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
    $message = "Error fetching details: " . $e->getMessage();
}

// Handle form submission for update
if ($_SERVER['REQUEST_METHOD'] === 'POST') {
    $route_id = $_POST['route_id'];
    $start_stop_id = $_POST['start_stop_id'];
    $end_stop_id = $_POST['end_stop_id'];
    $price = $_POST['price'];

    if ($start_stop_id === $end_stop_id) {
        $message = "Error: Start Stop and End Stop cannot be the same.";
    } else {
        $query = "UPDATE destination_prices SET route_id = ?, start_stop_id = ?, end_stop_id = ?, price = ? WHERE id = ?";
        $stmt = $pdo->prepare($query);
        try {
            if ($stmt->execute([$route_id, $start_stop_id, $end_stop_id, $price, $price_id])) {
                header('Location: view_destination_prices.php');
                exit;
            } else {
                $message = "Error updating destination price.";
            }
        } catch (PDOException $e) {
            $message = "Database error updating destination price: " . $e->getMessage();
        }
    }
}
?>

<!DOCTYPE html>
<html lang="en">
<head>
    <meta charset="UTF-8">
    <meta name="viewport" content="width=device-width, initial-scale=1.0">
    <title>Update Destination Price</title>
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
            max-width: 700px;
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
            width: 80px;
            height: 2px;
            background: var(--primary);
        }
        
        .header h1 {
            background: var(--primary);
            background-clip: text;
            -webkit-background-clip: text;
            -webkit-text-fill-color: transparent;
            font-size: 2.2rem;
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
        
        .price-id {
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
        
        .price-id::before {
            content: '';
            position: absolute;
            top: 0;
            left: -100%;
            width: 100%;
            height: 100%;
            background: linear-gradient(90deg, transparent, rgba(255,255,255,0.2), transparent);
            transition: var(--transition);
        }
        
        .price-id:hover::before {
            left: 100%;
        }
        
        .form-grid {
            display: grid;
            grid-template-columns: 1fr;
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
        
        .form-control:disabled {
            background-color: var(--gray-50);
            border-color: var(--gray-200);
            color: var(--gray-400);
            cursor: not-allowed;
        }
        
        select.form-control {
            appearance: none;
            background-image: url("data:image/svg+xml,%3Csvg xmlns='http://www.w3.org/2000/svg' width='16' height='16' fill='%23667eea' viewBox='0 0 16 16'%3E%3Cpath d='M7.247 11.14 2.451 5.658C1.885 5.013 2.345 4 3.204 4h9.592a1 1 0 0 1 .753 1.659l-4.796 5.48a1 1 0 0 1-1.506 0z'/%3E%3C/svg%3E");
            background-repeat: no-repeat;
            background-position: right 1.25rem center;
            background-size: 16px 12px;
            cursor: pointer;
        }
        
        select.form-control:disabled {
            background-image: url("data:image/svg+xml,%3Csvg xmlns='http://www.w3.org/2000/svg' width='16' height='16' fill='%2394a3b8' viewBox='0 0 16 16'%3E%3Cpath d='M7.247 11.14 2.451 5.658C1.885 5.013 2.345 4 3.204 4h9.592a1 1 0 0 1 .753 1.659l-4.796 5.48a1 1 0 0 1-1.506 0z'/%3E%3C/svg%3E");
            cursor: not-allowed;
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
            gap: 1rem;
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
            display: flex;
            align-items: center;
            gap: 0.75rem;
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
        
        .alert-success {
            background: linear-gradient(135deg, rgba(74, 222, 128, 0.1) 0%, rgba(34, 197, 94, 0.05) 100%);
            color: var(--success);
            backdrop-filter: blur(10px);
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
        
        .form-group:nth-child(2) {
            animation-delay: 0.1s;
        }
        
        .form-group:nth-child(3) {
            animation-delay: 0.2s;
        }
        
        .form-group:nth-child(4) {
            animation-delay: 0.3s;
        }
        
        .form-group:nth-child(5) {
            animation-delay: 0.4s;
        }
        
        /* Loading states for dropdowns */
        .form-control.loading {
            background-image: url("data:image/svg+xml,%3Csvg xmlns='http://www.w3.org/2000/svg' width='16' height='16' fill='%23667eea' viewBox='0 0 16 16'%3E%3Cpath d='M8 3.5a.5.5 0 0 0-1 0V9a.5.5 0 0 0 .252.434l3.5 2a.5.5 0 0 0 .496-.868L8 8.71V3.5z'/%3E%3C/svg%3E");
            background-repeat: no-repeat;
            background-position: right 1.25rem center;
            background-size: 16px 12px;
        }
        
        @media (max-width: 768px) {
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
                font-size: 1.8rem;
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
                font-size: 1.6rem;
            }
        }
        
        /* Enhanced visual feedback */
        .form-control:valid {
            border-color: var(--success);
        }
        
        .form-control:invalid:not(:focus) {
            border-color: var(--danger);
        }
    </style>
</head>
<body>
    <div class="admin-container">
        <div class="header">
            <h1><i class="fas fa-dollar-sign"></i> Update Destination Price</h1>
            <span class="price-id">#<?php echo htmlspecialchars($destination_price['id']); ?></span>
        </div>
        
        <?php if (!empty($message)): ?>
            <div class="alert alert-danger">
                <i class="fas fa-exclamation-circle"></i> <?php echo htmlspecialchars($message); ?>
            </div>
        <?php endif; ?>
        
        <?php if (!empty($destination_price)): ?>
            <form method="post" action="update_destination_price.php?id=<?php echo htmlspecialchars($destination_price['id']); ?>">
                <div class="form-grid">
                    <div class="form-group">
                        <label for="route_id"><i class="fas fa-route"></i> Route</label>
                        <select id="route_id" name="route_id" class="form-control" required>
                            <option value="">-- Select Route --</option>
                            <?php foreach ($routes as $route_option): ?>
                                <option value="<?php echo htmlspecialchars($route_option['id']); ?>"
                                    <?php echo ($route_option['id'] == $destination_price['route_id']) ? 'selected' : ''; ?>>
                                    <?php echo htmlspecialchars($route_option['name']); ?>
                                </option>
                            <?php endforeach; ?>
                        </select>
                    </div>

                    <div class="form-group">
                        <label for="start_stop_id"><i class="fas fa-map-marker-alt"></i> Start Stop</label>
                        <select id="start_stop_id" name="start_stop_id" class="form-control" required disabled>
                            <option value="">-- Select Start Stop --</option>
                        </select>
                    </div>

                    <div class="form-group">
                        <label for="end_stop_id"><i class="fas fa-map-marker"></i> End Stop</label>
                        <select id="end_stop_id" name="end_stop_id" class="form-control" required disabled>
                            <option value="">-- Select End Stop --</option>
                        </select>
                    </div>

                    <div class="form-group">
                        <label for="price"><i class="fas fa-tag"></i> Price</label>
                        <input type="number" id="price" name="price" class="form-control" step="0.01" 
                               value="<?php echo htmlspecialchars($destination_price['price']); ?>" required>
                    </div>
                </div>
                
                <div class="form-actions">
                    <button type="submit" class="btn btn-primary">
                        <i class="fas fa-save"></i> Update Price
                    </button>
                    <a href="view_destination_prices.php" class="btn btn-secondary">
                        <i class="fas fa-arrow-left"></i> Back to Prices
                    </a>
                </div>
            </form>
        <?php else: ?>
            <div class="alert alert-danger">
                <i class="fas fa-exclamation-triangle"></i> No destination price found for the given ID.
            </div>
        <?php endif; ?>
    </div>
    
    <script>
        const routeStops = <?php echo json_encode($routeStops); ?>;
        const currentStartStopId = <?php echo json_encode($destination_price['start_stop_id']); ?>;
        const currentEndStopId = <?php echo json_encode($destination_price['end_stop_id']); ?>;

        const routeSelect = document.getElementById('route_id');
        const startStopSelect = document.getElementById('start_stop_id');
        const endStopSelect = document.getElementById('end_stop_id');

        function populateDropdown(dropdown, options, placeholder, selectedValue) {
            dropdown.classList.add('loading');
            dropdown.innerHTML = `<option value="">${placeholder}</option>`;
            
            setTimeout(() => {
                dropdown.classList.remove('loading');
                options.forEach(option => {
                    const newOption = document.createElement('option');
                    newOption.value = option.id;
                    newOption.textContent = option.name;
                    if (option.id == selectedValue) {
                        newOption.selected = true;
                    }
                    dropdown.appendChild(newOption);
                });
                dropdown.disabled = false;
            }, 200);
        }

        routeSelect.addEventListener('change', function() {
            const selectedRouteId = this.value;
            const stopsForRoute = selectedRouteId ? routeStops[selectedRouteId] : [];
            
            // Populate Start Stop dropdown with all stops for the selected route
            populateDropdown(startStopSelect, stopsForRoute, '-- Select Start Stop --', currentStartStopId);
            
            // Populate End Stop dropdown with all stops for the selected route initially
            populateDropdown(endStopSelect, stopsForRoute, '-- Select End Stop --', currentEndStopId);
            
            // Trigger the startStopSelect change event to filter the End Stop dropdown
            setTimeout(() => {
                startStopSelect.dispatchEvent(new Event('change'));
            }, 300);
        });

        startStopSelect.addEventListener('change', function() {
            const selectedRouteId = routeSelect.value;
            const selectedStartStopId = this.value;

            const stopsForRoute = selectedRouteId ? routeStops[selectedRouteId] : [];
            const startStopOrder = stopsForRoute.find(stop => stop.id == selectedStartStopId)?.order;
            
            const endStopsOptions = startStopOrder ? stopsForRoute.filter(stop => stop.order > startStopOrder) : [];
            
            // Populate the End Stop dropdown with the filtered options
            populateDropdown(endStopSelect, endStopsOptions, '-- Select End Stop --', currentEndStopId);
        });

        // Enhanced form validation
        const form = document.querySelector('form');
        const inputs = form.querySelectorAll('input[required], select[required]');
        
        inputs.forEach(input => {
            input.addEventListener('blur', function() {
                if (this.checkValidity()) {
                    this.style.borderColor = 'var(--success)';
                } else {
                    this.style.borderColor = 'var(--danger)';
                }
            });
        });

        // Trigger the initial population on page load
        document.addEventListener('DOMContentLoaded', function() {
            // Check if a route is already selected from the PHP
            if (routeSelect.value) {
                routeSelect.dispatchEvent(new Event('change'));
            }
        });
    </script>
</body>
</html>