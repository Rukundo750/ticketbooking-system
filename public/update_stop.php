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
$stop = [];

// Check if 'id' parameter exists
if (!isset($_GET['id']) || empty($_GET['id'])) {
    header('Location: view_stops.php');
    exit;
}

$stop_id = $_GET['id'];

// Fetch stop details for pre-filling the form
try {
    $query = "SELECT id, name, location, latitude, longitude, created_at, updated_at FROM stops WHERE id = ?";
    $stmt = $pdo->prepare($query);
    $stmt->execute([$stop_id]);
    $stop = $stmt->fetch(PDO::FETCH_ASSOC);

    // If stop not found, redirect to view_stops.php
    if (!$stop) {
        header('Location: view_stops.php');
        exit;
    }
} catch (PDOException $e) {
    die("Error fetching stop details: " . $e->getMessage());
}

// Handle form submission for update
if ($_SERVER['REQUEST_METHOD'] === 'POST') {
    $name = $_POST['name'];
    $location = $_POST['location'];
    $latitude = $_POST['latitude'];
    $longitude = $_POST['longitude'];

    // Validation: Check for duplicate stop name, excluding the current stop being updated
    $check_query = "SELECT COUNT(*) FROM stops WHERE name = ? AND id != ?";
    $check_stmt = $pdo->prepare($check_query);
    $check_stmt->execute([$name, $stop_id]);
    $count = $check_stmt->fetchColumn();

    if ($count > 0) {
        $message = "Error: A stop with this name already exists.";
    } else {
        try {
            // Update stop details in the database
            $query = "UPDATE stops SET name = ?, location = ?, latitude = ?, longitude = ? WHERE id = ?";
            $stmt = $pdo->prepare($query);
            if ($stmt->execute([$name, $location, $latitude, $longitude, $stop_id])) {
                // Redirect to view_stops.php after successful update
                header('Location: view_stops.php');
                exit;
            } else {
                $message = "Error updating stop details.";
            }
        } catch (PDOException $e) {
            $message = "Database error updating stop details: " . $e->getMessage();
        }
    }
}
?>



<!DOCTYPE html>
<html lang="en">
<head>
    <meta charset="UTF-8">
    <meta name="viewport" content="width=device-width, initial-scale=1.0">
    <title>Update Stop</title>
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
            background: linear-gradient(135deg, #667eea 0%, #764ba2 100%);
            min-height: 100vh;
            padding: 20px;
        }

        .container {
            max-width: 580px;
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
            background: linear-gradient(135deg, #667eea, #764ba2);
            border-radius: 20px;
            display: flex;
            align-items: center;
            justify-content: center;
            margin: 0 auto 20px;
            box-shadow: 0 10px 30px rgba(102, 126, 234, 0.3);
        }

        .header-icon i {
            font-size: 28px;
            color: white;
        }

        h1 {
            font-size: 32px;
            font-weight: 700;
            background: linear-gradient(135deg, #667eea, #764ba2);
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

        input[type="text"],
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

        input[type="text"]:focus,
        input[type="number"]:focus {
            outline: none;
            border-color: #667eea;
            box-shadow: 0 0 0 4px rgba(102, 126, 234, 0.1);
            transform: translateY(-2px);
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
            background: linear-gradient(135deg, #667eea, #764ba2);
            color: white;
            box-shadow: 0 8px 25px rgba(102, 126, 234, 0.3);
        }

        .btn-primary:hover {
            transform: translateY(-3px);
            box-shadow: 0 15px 35px rgba(102, 126, 234, 0.4);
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

        .no-stop-message {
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
        }

        /* Smooth animations */
        .container,
        .form-group,
        .btn {
            animation: fadeInUp 0.6s ease-out;
        }

        .form-group:nth-child(2) { animation-delay: 0.1s; }
        .form-group:nth-child(3) { animation-delay: 0.2s; }
        .form-group:nth-child(4) { animation-delay: 0.3s; }
        .form-group:nth-child(5) { animation-delay: 0.4s; }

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
                <i class="fas fa-map-marker-alt"></i>
            </div>
            <h1>Update Stop</h1>
            <p class="subtitle">Modify stop details and location information</p>
        </div>

        <?php if (!empty($message)): ?>
            <div class="message"><?php echo $message; ?></div>
        <?php endif; ?>

        <?php if (!empty($stop)): ?>
            <div class="form-wrapper">
                <form method="post" action="update_stop.php?id=<?php echo htmlspecialchars($stop['id']); ?>">
                    <div class="form-group">
                        <label for="name">Stop Name</label>
                        <div class="input-wrapper">
                            <i class="fas fa-bus input-icon"></i>
                            <input type="text" id="name" name="name" value="<?php echo htmlspecialchars($stop['name']); ?>" required>
                        </div>
                    </div>

                    <div class="form-group">
                        <label for="location">Location</label>
                        <div class="input-wrapper">
                            <i class="fas fa-location-dot input-icon"></i>
                            <input type="text" id="location" name="location" value="<?php echo htmlspecialchars($stop['location']); ?>" required>
                        </div>
                    </div>

                    <div class="form-group">
                        <label for="latitude">Latitude</label>
                        <div class="input-wrapper">
                            <i class="fas fa-globe input-icon"></i>
                            <input type="number" id="latitude" name="latitude" step="any" value="<?php echo htmlspecialchars($stop['latitude']); ?>" required>
                        </div>
                    </div>

                    <div class="form-group">
                        <label for="longitude">Longitude</label>
                        <div class="input-wrapper">
                            <i class="fas fa-globe input-icon"></i>
                            <input type="number" id="longitude" name="longitude" step="any" value="<?php echo htmlspecialchars($stop['longitude']); ?>" required>
                        </div>
                    </div>

                    <div class="button-group">
                        <button type="submit" class="btn btn-primary">
                            <i class="fas fa-save"></i>
                            Update Stop
                        </button>
                        <a href="view_stops.php" class="btn btn-secondary">
                            <i class="fas fa-arrow-left"></i>
                            Back to Stops
                        </a>
                    </div>
                </form>
            </div>
        <?php else: ?>
            <div class="no-stop-message">
                <i class="fas fa-exclamation-circle" style="font-size: 48px; margin-bottom: 16px; color: #f59e0b;"></i>
                <p>No stop found for the given ID.</p>
            </div>
        <?php endif; ?>
    </div>
    
</body>
</html>