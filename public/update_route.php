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
$route = [];
$stops = []; // To store stops for dropdowns

// Check if 'id' parameter exists
if (!isset($_GET['id']) || empty($_GET['id'])) {
    header('Location: view_routes.php');
    exit;
}

$route_id = $_GET['id'];

// Fetch route details for pre-filling the form
try {
    $query = "SELECT id, name, origin_stop_id, destination_stop_id FROM routes WHERE id = ?";
    $stmt = $pdo->prepare($query);
    $stmt->execute([$route_id]);
    $route = $stmt->fetch(PDO::FETCH_ASSOC);

    // If route not found, redirect to view_routes.php
    if (!$route) {
        header('Location: view_routes.php');
        exit;
    }

    // Fetch all stops for the dropdowns
    // The 'ORDER BY name' clause has been removed to display stops in their natural table order.
    $stmt_stops = $pdo->prepare("SELECT id, name FROM stops");
    $stmt_stops->execute();
    $stops = $stmt_stops->fetchAll(PDO::FETCH_ASSOC);

} catch (PDOException $e) {
    die("Error fetching route details: " . $e->getMessage());
}

// Handle form submission for update
if ($_SERVER['REQUEST_METHOD'] === 'POST') {
    $name = $_POST['name'];
    $origin_stop_id = $_POST['origin_stop_id'];
    $destination_stop_id = $_POST['destination_stop_id'];

    // --- Validation ---
    // 1. Ensure origin and destination stops are different
    if ($origin_stop_id === $destination_stop_id) {
        $message = "Error: Origin Stop and Destination Stop cannot be the same.";
    } else {
        // 2. Check for duplicate route name, excluding the current route being updated
        $check_query = "SELECT COUNT(*) FROM routes WHERE name = ? AND id != ?";
        $check_stmt = $pdo->prepare($check_query);
        $check_stmt->execute([$name, $route_id]);
        $count = $check_stmt->fetchColumn();

        if ($count > 0) {
            $message = "Error: A route with this name already exists.";
        } else {
            try {
                // Update route details in the database
                $query = "UPDATE routes SET name = ?, origin_stop_id = ?, destination_stop_id = ? WHERE id = ?";
                $stmt = $pdo->prepare($query);
                if ($stmt->execute([$name, $origin_stop_id, $destination_stop_id, $route_id])) {
                    // Redirect to view_routes.php after successful update
                    header('Location: view_routes.php');
                    exit;
                } else {
                    $message = "Error updating route details.";
                }
            } catch (PDOException $e) {
                $message = "Database error updating route details: " . $e->getMessage();
            }
        }
    }
}
?>



<!DOCTYPE html>
<html lang="en">
<head>
    <meta charset="UTF-8">
    <meta name="viewport" content="width=device-width, initial-scale=1.0">
    <title>Update Route</title>
    <link rel="stylesheet" type="text/css" href="../public/common.css">
    <link href="https://cdnjs.cloudflare.com/ajax/libs/font-awesome/6.0.0/css/all.min.css" rel="stylesheet">
    <style>
        * {
            margin: 0;
            padding: 0;
            box-sizing: border-box;
        }

        body {
            font-family: 'Inter', -apple-system, BlinkMacSystemFont, 'Segoe UI', system-ui, sans-serif;
            background: linear-gradient(135deg, #4f46e5 0%, #7c3aed 50%, #ec4899 100%);
            min-height: 100vh;
            padding: 20px;
        }

        .container {
            max-width: 600px;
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
            background: linear-gradient(135deg, #4f46e5, #7c3aed);
            border-radius: 20px;
            display: flex;
            align-items: center;
            justify-content: center;
            margin: 0 auto 20px;
            box-shadow: 0 10px 30px rgba(79, 70, 229, 0.3);
        }

        .header-icon i {
            font-size: 28px;
            color: white;
        }

        h1 {
            font-size: 32px;
            font-weight: 700;
            background: linear-gradient(135deg, #4f46e5, #7c3aed);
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

        .form-group {
            margin-bottom: 24px;
            position: relative;
        }

        .form-group:last-of-type {
            margin-bottom: 0;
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

        input[type="text"] {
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

        input[type="text"]:focus {
            outline: none;
            border-color: #4f46e5;
            box-shadow: 0 0 0 4px rgba(79, 70, 229, 0.1);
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
            border-color: #4f46e5;
            box-shadow: 0 0 0 4px rgba(79, 70, 229, 0.1);
            transform: translateY(-2px);
        }

        select option {
            padding: 12px;
            background: white;
            color: #334155;
        }

        .route-visualization {
            display: flex;
            align-items: center;
            justify-content: center;
            margin: 24px 0;
            padding: 20px;
            background: linear-gradient(135deg, rgba(79, 70, 229, 0.1), rgba(124, 58, 237, 0.1));
            border-radius: 16px;
            border: 1px solid rgba(79, 70, 229, 0.2);
        }

        .route-visual {
            display: flex;
            align-items: center;
            gap: 16px;
            color: #4f46e5;
            font-weight: 600;
            font-size: 14px;
        }

        .route-arrow {
            font-size: 20px;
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
            background: linear-gradient(135deg, #4f46e5, #7c3aed);
            color: white;
            box-shadow: 0 8px 25px rgba(79, 70, 229, 0.3);
        }

        .btn-primary:hover {
            transform: translateY(-3px);
            box-shadow: 0 15px 35px rgba(79, 70, 229, 0.4);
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

        .no-route-message {
            text-align: center;
            padding: 40px 20px;
            color: #64748b;
            font-size: 18px;
            background: rgba(248, 250, 252, 0.8);
            border-radius: 20px;
            border: 1px solid rgba(226, 232, 240, 0.6);
        }

        @media (max-width: 640px) {
            .container {
                margin: 20px auto;
                padding: 24px;
            }

            .form-wrapper {
                padding: 24px;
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

            .route-visual {
                font-size: 12px;
                flex-direction: column;
                gap: 8px;
            }

            .route-arrow {
                transform: rotate(90deg);
                font-size: 16px;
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
                <i class="fas fa-route"></i>
            </div>
            <h1>Update Route</h1>
            <p class="subtitle">Modify route connections and path details</p>
        </div>

        <?php if (!empty($message)): ?>
            <div class="message"><?php echo $message; ?></div>
        <?php endif; ?>

        <?php if (!empty($route)): ?>
            <div class="form-wrapper">
                <form method="post" action="update_route.php?id=<?php echo htmlspecialchars($route['id']); ?>">
                    <div class="form-group">
                        <label for="name">Route Name</label>
                        <div class="input-wrapper">
                            <i class="fas fa-tag input-icon"></i>
                            <input type="text" id="name" name="name" value="<?php echo htmlspecialchars($route['name']); ?>" required>
                        </div>
                    </div>

                    <div class="form-group">
                        <label for="origin_stop_id">Origin Stop</label>
                        <div class="input-wrapper">
                            <i class="fas fa-play input-icon"></i>
                            <select id="origin_stop_id" name="origin_stop_id" required>
                                <option value="">-- Select Origin Stop --</option>
                                <?php foreach ($stops as $stop_option): ?>
                                    <option value="<?php echo htmlspecialchars($stop_option['id']); ?>"
                                        <?php echo ($stop_option['id'] == $route['origin_stop_id']) ? 'selected' : ''; ?>>
                                        <?php echo htmlspecialchars($stop_option['name']); ?>
                                    </option>
                                <?php endforeach; ?>
                            </select>
                        </div>
                    </div>

                    <div class="route-visualization">
                        <div class="route-visual">
                            <i class="fas fa-circle" style="color: #22c55e;"></i>
                            <span>ORIGIN</span>
                            <i class="fas fa-arrow-right route-arrow"></i>
                            <span>DESTINATION</span>
                            <i class="fas fa-circle" style="color: #ef4444;"></i>
                        </div>
                    </div>

                    <div class="form-group">
                        <label for="destination_stop_id">Destination Stop</label>
                        <div class="input-wrapper">
                            <i class="fas fa-stop input-icon"></i>
                            <select id="destination_stop_id" name="destination_stop_id" required>
                                <option value="">-- Select Destination Stop --</option>
                                <?php foreach ($stops as $stop_option): ?>
                                    <option value="<?php echo htmlspecialchars($stop_option['id']); ?>"
                                        <?php echo ($stop_option['id'] == $route['destination_stop_id']) ? 'selected' : ''; ?>>
                                        <?php echo htmlspecialchars($stop_option['name']); ?>
                                    </option>
                                <?php endforeach; ?>
                            </select>
                        </div>
                    </div>

                    <div class="button-group">
                        <button type="submit" class="btn btn-primary">
                            <i class="fas fa-save"></i>
                            Update Route
                        </button>
                        <a href="view_routes.php" class="btn btn-secondary">
                            <i class="fas fa-arrow-left"></i>
                            Back to Routes
                        </a>
                    </div>
                </form>
            </div>
        <?php else: ?>
            <div class="no-route-message">
                <i class="fas fa-exclamation-circle" style="font-size: 48px; margin-bottom: 16px; color: #f59e0b;"></i>
                <p>No route found for the given ID.</p>
            </div>
        <?php endif; ?>
    </div>
   
</body>
</html>