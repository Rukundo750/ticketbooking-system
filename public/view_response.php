<?php
session_start();

// Debug: Enable error reporting
error_reporting(E_ALL);
ini_set('display_errors', 1);

// Redirect if the user isn't logged in
if (!isset($_SESSION['user_id'])) {
    header('Location: login.php');
    exit;
}

require '../config/database.php';

$username = $_SESSION['username'] ?? 'Unknown User';
$user_id = $_SESSION['user_id'];

try {
    // Fetch all accepted and pending tickets for the user
    $stmtTickets = $pdo->prepare("
        SELECT
            t.id,
            t.seat_number,
            t.ticket_price,
            t.fullname,
            t.phone,
            t.plate_number,
            t.departure_time AS ticket_departure_time,
            t.boarding_arrival_time,
            t.boarding_departure_time,
            t.status,
            t.created_at AS booking_time,
            tr.car_id,
            s_boarding.name AS boarding_stop_name,
            s_dropoff.name AS dropoff_stop_name,
            c.name AS car_name,
            d.name AS driver_name,
            d.phone AS driver_contact,
            comp.name AS company_name,
            comp.phone AS company_contact
        FROM tickets t
        JOIN trips tr ON t.trip_id = tr.id
        LEFT JOIN cars c ON tr.car_id = c.id
        LEFT JOIN drivers d ON d.plate_number = c.plate_number
        LEFT JOIN companies comp ON comp.id = c.company_id
        LEFT JOIN stops s_boarding ON t.boarding_stop_id = s_boarding.id
        LEFT JOIN stops s_dropoff ON t.dropoff_stop_id = s_dropoff.id
        WHERE t.user_id = ? AND t.status IN ('Accepted', 'Pending')
        GROUP BY
            t.id, t.seat_number, t.ticket_price, t.fullname,
            t.phone, t.plate_number, t.departure_time, t.boarding_arrival_time,
            t.boarding_departure_time, t.status, t.created_at, tr.car_id, c.name, c.plate_number,
            s_boarding.name, s_dropoff.name, d.name, d.phone, comp.name, comp.phone
        ORDER BY t.created_at DESC
    ");

    $stmtTickets->execute([$user_id]);
    $tickets = $stmtTickets->fetchAll(PDO::FETCH_ASSOC);

    $hasTickets = !empty($tickets);
    $fullName = isset($_SESSION['username']) ? htmlspecialchars($_SESSION['username']) : 'User';

    // Set base URL for QR code
    $base_url = 'http://' . $_SERVER['HTTP_HOST'] . dirname($_SERVER['REQUEST_URI']);

} catch (PDOException $e) {
    error_log("Error fetching tickets: " . $e->getMessage());
    echo "Error loading your tickets. Please try again later.";
    exit;
}
?>
<!DOCTYPE html>
<html lang="en">
<head>
    <meta charset="UTF-8" />
    <meta name="viewport" content="width=device-width, initial-scale=1" />
    <title>My Premium Tickets</title>
    <link href="https://cdnjs.cloudflare.com/ajax/libs/font-awesome/6.0.0/css/all.min.css" rel="stylesheet">
    <script src="https://cdnjs.cloudflare.com/ajax/libs/qrious/4.0.2/qrious.min.js"></script>
    <style>
        * {
            margin: 0;
            padding: 0;
            box-sizing: border-box;
        }

        body {
            font-family: 'Inter', -apple-system, BlinkMacSystemFont, 'Segoe UI', sans-serif;
            background: linear-gradient(135deg, #667eea 0%, #764ba2 100%);
            min-height: 100vh;
            overflow-x: hidden;
            color: #ffffff;
        }

        .background-animation {
            position: fixed;
            top: 0;
            left: 0;
            width: 100%;
            height: 100%;
            z-index: -1;
            background: linear-gradient(135deg, #667eea 0%, #764ba2 100%);
        }

        .background-animation::before {
            content: '';
            position: absolute;
            top: 0;
            left: 0;
            width: 100%;
            height: 100%;
            background: url("data:image/svg+xml,%3Csvg width='60' height='60' viewBox='0 0 60 60' xmlns='http://www.w3.org/2000/svg'%3E%3Cg fill='none' fill-rule='evenodd'%3E%3Cg fill='%23ffffff' fill-opacity='0.03'%3E%3Ccircle cx='30' cy='30' r='1'/%3E%3C/g%3E%3C/g%3E%3C/svg%3E") repeat;
            animation: float 20s ease-in-out infinite;
        }

        @keyframes float {
            0%, 100% { transform: translateY(0px) rotate(0deg); }
            50% { transform: translateY(-20px) rotate(180deg); }
        }

        .container {
            max-width: 900px;
            margin: 0 auto;
            padding: 40px 20px;
            position: relative;
        }

        .page-header {
            text-align: center;
            margin-bottom: 50px;
            animation: slideInDown 1s ease-out forwards;
        }

        .page-header h1 {
            font-size: 3.5rem;
            font-weight: 800;
            background: linear-gradient(135deg, #ffffff 0%, #f0f0f0 100%);
            -webkit-background-clip: text;
            -webkit-text-fill-color: transparent;
            background-clip: text;
            margin-bottom: 10px;
            text-shadow: 0 4px 20px rgba(255, 255, 255, 0.3);
        }

        .page-header p {
            color: rgba(255, 255, 255, 0.8);
            font-size: 1.2rem;
            font-weight: 300;
        }

        .ticket-card {
            background: rgba(255, 255, 255, 0.1);
            backdrop-filter: blur(20px);
            -webkit-backdrop-filter: blur(20px);
            border: 1px solid rgba(255, 255, 255, 0.2);
            border-radius: 24px;
            padding: 40px;
            margin-bottom: 40px;
            position: relative;
            overflow: hidden;
            transition: all 0.4s cubic-bezier(0.175, 0.885, 0.32, 1.275);
            animation: slideInUp 0.8s ease-out forwards;
        }

        .ticket-card::before {
            content: '';
            position: absolute;
            top: 0;
            left: 0;
            right: 0;
            height: 4px;
            background: linear-gradient(90deg, #ff6b6b, #4ecdc4, #45b7d1, #96ceb4, #ffeaa7);
            background-size: 200% 100%;
            animation: shimmer 3s ease-in-out infinite;
        }

        .ticket-card:hover {
            transform: translateY(-10px) scale(1.02);
            box-shadow: 0 30px 60px rgba(0, 0, 0, 0.3);
            background: rgba(255, 255, 255, 0.15);
        }

        @keyframes shimmer {
            0%, 100% { background-position: 0% 50%; }
            50% { background-position: 100% 50%; }
        }

        .floating-icon {
            position: absolute;
            top: 20px;
            right: 20px;
            width: 60px;
            height: 60px;
            background: linear-gradient(135deg, #667eea, #764ba2);
            border-radius: 50%;
            display: flex;
            align-items: center;
            justify-content: center;
            color: white;
            font-size: 24px;
            animation: pulse 2s infinite;
        }

        @keyframes pulse {
            0%, 100% { transform: scale(1); }
            50% { transform: scale(1.1); }
        }

        .status-badge {
            display: inline-block;
            padding: 8px 20px;
            background: linear-gradient(135deg, #667eea, #764ba2);
            color: white;
            border-radius: 25px;
            font-size: 0.9rem;
            font-weight: 600;
            text-transform: uppercase;
            letter-spacing: 1px;
            margin-bottom: 20px;
            box-shadow: 0 4px 15px rgba(102, 126, 234, 0.4);
        }

        .status-accepted {
            background: linear-gradient(135deg, #11998e, #38ef7d);
            box-shadow: 0 4px 15px rgba(56, 239, 125, 0.4);
        }

        .status-pending {
            background: linear-gradient(135deg, #f39c12, #e67e22);
            box-shadow: 0 4px 15px rgba(243, 156, 18, 0.4);
        }

        .status-cancelled {
            background: linear-gradient(135deg, #e74c3c, #c0392b);
            box-shadow: 0 4px 15px rgba(231, 76, 60, 0.4);
        }

        .route-section {
            display: flex;
            align-items: center;
            justify-content: space-between;
            margin: 30px 0;
            padding: 25px 0;
            border-top: 1px solid rgba(255, 255, 255, 0.1);
            border-bottom: 1px solid rgba(255, 255, 255, 0.1);
        }

        .location {
            flex: 1;
            text-align: center;
            position: relative;
        }

        .location-name {
            font-size: 1.5rem;
            font-weight: 700;
            color: #ffffff;
            margin-bottom: 5px;
            text-shadow: 0 2px 10px rgba(0, 0, 0, 0.3);
        }

        .location-label {
            font-size: 0.9rem;
            color: rgba(255, 255, 255, 0.7);
            text-transform: uppercase;
            letter-spacing: 1px;
        }

        .route-arrow {
            font-size: 2rem;
            color: #ffffff;
            margin: 0 20px;
            animation: slideRight 2s ease-in-out infinite;
        }

        @keyframes slideRight {
            0%, 100% { transform: translateX(0px); }
            50% { transform: translateX(10px); }
        }

        .time-details {
            display: grid;
            grid-template-columns: 1fr 1fr;
            gap: 30px;
            margin: 30px 0;
        }

        .departure-time-block {
            background: rgba(255, 255, 255, 0.05);
            padding: 20px;
            border-radius: 16px;
            text-align: center;
            border: 1px solid rgba(255, 255, 255, 0.1);
            transition: all 0.3s ease;
            margin-top: 15px; /* Added to separate from the status badge */
        }
        .departure-time-block:hover {
            background: rgba(255, 255, 255, 0.1);
            transform: scale(1.05);
        }

        .time-block {
            background: rgba(255, 255, 255, 0.05);
            padding: 20px;
            border-radius: 16px;
            text-align: center;
            border: 1px solid rgba(255, 255, 255, 0.1);
            transition: all 0.3s ease;
        }

        .time-block:hover {
            background: rgba(255, 255, 255, 0.1);
            transform: scale(1.05);
        }

        .time-value {
            font-size: 1.8rem;
            font-weight: 700;
            color: #ffffff;
            margin-bottom: 8px;
            text-shadow: 0 2px 10px rgba(0, 0, 0, 0.3);
        }

        .time-label {
            font-size: 0.9rem;
            color: rgba(255, 255, 255, 0.7);
            text-transform: uppercase;
            letter-spacing: 1px;
        }

        .info-grid {
            display: grid;
            grid-template-columns: repeat(auto-fit, minmax(250px, 1fr));
            gap: 20px;
            margin: 30px auto;
            max-width: 800px;
        }

        .info-item {
            background: rgba(255, 255, 255, 0.05);
            padding: 20px;
            border-radius: 16px;
            border: 1px solid rgba(255, 255, 255, 0.1);
            transition: all 0.3s ease;
            position: relative;
            overflow: hidden;
            text-align: center; /* This is the key change to center the content */
        }

        .info-item::before {
            content: '';
            position: absolute;
            top: 0;
            left: -100%;
            width: 100%;
            height: 100%;
            background: linear-gradient(90deg, transparent, rgba(255, 255, 255, 0.1), transparent);
            transition: left 0.5s;
        }

        .info-item:hover::before {
            left: 100%;
        }

        .info-item:hover {
            background: rgba(255, 255, 255, 0.1);
            transform: translateY(-5px);
        }

        .info-label {
            font-size: 0.9rem;
            color: rgba(255, 255, 255, 0.7);
            text-transform: uppercase;
            letter-spacing: 1px;
            margin-bottom: 8px;
        }

        .info-value {
            font-size: 1.1rem;
            font-weight: 600;
            color: #ffffff;
            text-shadow: 0 2px 10px rgba(0, 0, 0, 0.3);
        }

        .qr-section {
            text-align: center;
            margin: 40px auto;
            padding: 30px;
            background: rgba(255, 255, 255, 0.05);
            border-radius: 20px;
            border: 1px solid rgba(255, 255, 255, 0.1);
            max-width: 400px;
        }

        .qr-code canvas {
            border-radius: 16px;
            box-shadow: 0 10px 30px rgba(0, 0, 0, 0.3);
            transition: transform 0.3s ease;
        }

        .qr-code canvas:hover {
            transform: scale(1.1);
        }

        .footer-note {
            text-align: center;
            padding: 25px;
            background: rgba(255, 255, 255, 0.05);
            border-radius: 16px;
            border: 1px solid rgba(255, 255, 255, 0.1);
            color: rgba(255, 255, 255, 0.8);
            line-height: 1.6;
            margin-top: 30px;
        }

        .footer-note i {
            margin-right: 10px;
            color: #ffeaa7;
        }

        .action-buttons {
            display: flex;
            justify-content: space-between;
            align-items: center;
            margin: 50px 0;
            gap: 20px;
        }

        .no-tickets-message {
            text-align: center;
            font-size: 1.5rem;
            color: rgba(255, 255, 255, 0.8);
            margin-top: 100px;
        }

        .btn {
            padding: 15px 30px;
            border-radius: 50px;
            color: #ffffff;
            text-decoration: none;
            font-weight: 600;
            text-transform: uppercase;
            letter-spacing: 1px;
            transition: all 0.3s cubic-bezier(0.175, 0.885, 0.32, 1.275);
            position: relative;
            overflow: hidden;
            border: none;
            cursor: pointer;
            display: inline-flex;
            align-items: center;
            gap: 10px;
        }

        .btn-back {
            background: linear-gradient(135deg, #667eea, #764ba2);
            box-shadow: 0 4px 15px rgba(102, 126, 234, 0.4);
        }

        .btn-print {
            background: linear-gradient(135deg, #11998e, #38ef7d);
            box-shadow: 0 4px 15px rgba(56, 239, 125, 0.4);
        }

        .btn:hover {
            transform: translateY(-3px);
            box-shadow: 0 8px 25px rgba(0, 0, 0, 0.3);
        }

        .btn::before {
            content: '';
            position: absolute;
            top: 0;
            left: -100%;
            width: 100%;
            height: 100%;
            background: linear-gradient(90deg, transparent, rgba(255, 255, 255, 0.2), transparent);
            transition: left 0.5s;
        }

        .btn:hover::before {
            left: 100%;
        }

        @keyframes slideInDown {
            from { opacity: 0; transform: translateY(-50px); }
            to { opacity: 1; transform: translateY(0); }
        }

        @keyframes slideInUp {
            from { opacity: 0; transform: translateY(50px); }
            to { opacity: 1; transform: translateY(0); }
        }

        @media (max-width: 768px) {
            .page-header h1 { font-size: 2.5rem; }
            .container { padding: 20px 15px; }
            .ticket-card { padding: 25px; }
            .route-section { flex-direction: column; gap: 20px; }
            .route-arrow { transform: rotate(90deg); margin: 10px 0; }
            .time-details { grid-template-columns: 1fr; }
            .info-grid {
                grid-template-columns: 1fr;
                max-width: 100%;
                margin-left: 0;
                margin-right: 0;
            }
            .action-buttons { flex-direction: column; width: 100%; }
            .btn { width: 100%; justify-content: center; }
        }

        @media print {
            .background-animation, .action-buttons, .page-header { display: none !important; }
            body { background: white !important; }
            .ticket-card {
                background: white !important;
                box-shadow: none !important;
                border: 2px solid #000 !important;
                page-break-inside: avoid;
                margin-bottom: 20px;
            }
            .page-header h1, .location-name, .time-value, .info-value, .footer-note, .page-header p { color: #000 !important; }
            .info-label, .location-label, .time-label { color: #666 !important; }
            .floating-icon, .ticket-card::before, .status-badge { display: none; }
            .route-arrow { color: #000 !important; }
            .qr-code canvas { box-shadow: none !important; }
            .info-item { text-align: center; }
            .info-grid { margin: 30px 0; max-width: none; }
        }
    </style>
</head>
<body>
    <div class="background-animation"></div>

    <div class="container">
        <div class="page-header">
            <h1><i class="fas fa-ticket-alt"></i> My Tickets</h1>
            <p>Your reserved journeys are ready</p>
        </div>

        <?php if ($hasTickets): ?>
            <?php foreach ($tickets as $ticket): ?>
                <div class="ticket-card">
                    <div class="status-badge status-<?php echo strtolower($ticket['status']); ?>">
                        <i class="fas fa-check-circle"></i> <?php echo ucfirst($ticket['status']); ?>
                    </div>

                    <div class="departure-time-block">
                        <div class="time-label">Departure Time</div>
                        <div class="time-value">
                            <?php echo !empty($ticket['ticket_departure_time']) ? date('H:i', strtotime($ticket['ticket_departure_time'])) : 'Not Set'; ?>
                        </div>
                    </div>
                    <div class="floating-icon">
                        <i class="fas fa-bus"></i>
                    </div>

                    <div class="route-section">
                        <div class="location">
                            <div class="location-label">Boarding at</div>
                            <div class="location-name"><?php echo htmlspecialchars($ticket['boarding_stop_name']); ?></div>
                        </div>
                        <div class="route-arrow">
                            <i class="fas fa-arrow-right"></i>
                        </div>
                        <div class="location">
                            <div class="location-label">Arriving at</div>
                            <div class="location-name"><?php echo htmlspecialchars($ticket['dropoff_stop_name']); ?></div>
                        </div>
                    </div>

                    <div class="time-details">
                        <div class="time-block">
                            <div class="time-label">Boarding Arrival</div>
                            <div class="time-value">
                                <?php echo !empty($ticket['boarding_arrival_time']) ? date('H:i', strtotime($ticket['boarding_arrival_time'])) : 'Not Set'; ?>
                            </div>
                        </div>
                        <div class="time-block">
                            <div class="time-label">Boarding Departure</div>
                            <div class="time-value">
                                <?php echo !empty($ticket['boarding_departure_time']) ? date('H:i', strtotime($ticket['boarding_departure_time'])) : 'Not Set'; ?>
                            </div>
                        </div>
                    </div>

                    <div class="info-grid">
                        <div class="info-item">
                            <div class="info-label"><i class="fas fa-user"></i> Passenger</div>
                            <div class="info-value"><?php echo htmlspecialchars($ticket['fullname']); ?></div>
                        </div>

                        <div class="info-item">
                            <div class="info-label"><i class="fas fa-phone"></i> Contact</div>
                            <div class="info-value"><?php echo htmlspecialchars($ticket['phone']); ?></div>
                        </div>

                        <div class="info-item">
                            <div class="info-label"><i class="fas fa-chair"></i> Seat</div>
                            <div class="info-value"><?php echo htmlspecialchars($ticket['seat_number']); ?></div>
                        </div>

                        <div class="info-item">
                            <div class="info-label"><i class="fas fa-hashtag"></i> Ticket ID</div>
                            <div class="info-value">TK <?php echo str_pad($ticket['id'], 3, '0', STR_PAD_LEFT); ?></div>
                        </div>

                        <div class="info-item">
                            <div class="info-label"><i class="fas fa-bus-alt"></i> Car</div>
                            <div class="info-value"><?php echo htmlspecialchars($ticket['car_name']) . " (" . htmlspecialchars($ticket['plate_number']) . ")"; ?></div>
                        </div>

                        <div class="info-item">
                            <div class="info-label"><i class="fas fa-dollar-sign"></i> Price</div>
                            <div class="info-value">RWF <?php echo number_format($ticket['ticket_price'], 2); ?></div>
                        </div>

                        <div class="info-item">
                            <div class="info-label"><i class="fas fa-id-card"></i> Driver Name</div>
                            <div class="info-value"><?= !empty($ticket['driver_name']) ? htmlspecialchars($ticket['driver_name']) : 'Not Assigned'; ?></div>
                        </div>

                        <div class="info-item">
                            <div class="info-label"><i class="fas fa-phone-square-alt"></i> Driver Contact</div>
                            <div class="info-value"><?= !empty($ticket['driver_contact']) ? htmlspecialchars($ticket['driver_contact']) : 'Not Available'; ?></div>
                        </div>

                        <div class="info-item">
                            <div class="info-label"><i class="fas fa-building"></i> Company Name</div>
                            <div class="info-value"><?= !empty($ticket['company_name']) ? htmlspecialchars($ticket['company_name']) : 'Not Provided'; ?></div>
                        </div>

                        <div class="info-item">
                            <div class="info-label"><i class="fas fa-phone"></i> Company Contact</div>
                            <div class="info-value"><?= !empty($ticket['company_contact']) ? htmlspecialchars($ticket['company_contact']) : 'Not Provided'; ?></div>
                        </div>
                    </div>

                    <div class="qr-section">
                        <div class="qr-code">
                            <canvas id="qr-<?php echo $ticket['id']; ?>" style="max-width:100%; width:150px; height:auto;"></canvas>
                        </div>
                        <script>
                            // Generate QR code for each ticket
                            if (typeof QRious !== 'undefined') {
                                new QRious({
                                    element: document.getElementById("qr-<?php echo $ticket['id']; ?>"),
                                    value: "<?php echo 'http://localhost/ticketbooking/view_response.php?ticket_id=' . $ticket['id']; ?>",
                                    size: 150
                                });
                            }
                        </script>
                    </div>

                    <div class="footer-note">
                        <i class="fas fa-exclamation-triangle"></i> If you have any issues while traveling, please call the police on 113 or contact the nearest authority.
                        Thank you and have a safe journey.
                    </div>
                </div>
            <?php endforeach; ?>
        <?php else: ?>
            <div class="no-tickets-message">
                <i class="fas fa-info-circle"></i> No accepted or pending tickets found.
            </div>
        <?php endif; ?>

        <div class="action-buttons">
            <a href="javascript:history.back()" class="btn btn-back">
                <i class="fas fa-arrow-left"></i> Go Back
            </a>
            <?php if ($hasTickets): ?>
                <button onclick="window.print()" class="btn btn-print">
                    <i class="fas fa-print"></i> Print All Tickets
                </button>
            <?php endif; ?>
        </div>
    </div>
</body>
</html>