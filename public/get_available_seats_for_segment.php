<?php
// get_available_seats_for_segment.php - FIXED VERSION
header('Content-Type: application/json');

if (session_status() == PHP_SESSION_NONE) {
    session_start();
}

if (!isset($_SESSION['user_id'])) {
    echo json_encode(['success' => false, 'error' => 'Not authenticated']);
    exit;
}

require '../config/database.php';

$scheduleId = filter_var($_GET['schedule_id'] ?? '', FILTER_VALIDATE_INT);
$boardingStopOrder = filter_var($_GET['boarding_stop_order'] ?? '', FILTER_VALIDATE_INT);
$dropoffStopOrder = filter_var($_GET['dropoff_stop_order'] ?? '', FILTER_VALIDATE_INT);
$tripDate = $_GET['trip_date'] ?? '';

if (!$scheduleId || $boardingStopOrder === false || $dropoffStopOrder === false || !$tripDate) {
    echo json_encode(['success' => false, 'error' => 'Missing required parameters']);
    exit;
}

try {
    // Get schedule data to find the actual trip
    $stmtSchedule = $pdo->prepare("
        SELECT ds.car_id, ds.route_id, ds.departure_time
        FROM daily_schedules ds
        WHERE ds.id = :schedule_id AND ds.is_active = TRUE
    ");
    $stmtSchedule->execute([':schedule_id' => $scheduleId]);
    $scheduleData = $stmtSchedule->fetch(PDO::FETCH_ASSOC);

    if (!$scheduleData) {
        echo json_encode(['success' => false, 'error' => 'Schedule not found']);
        exit;
    }

    // Extract time from schedule
    $scheduleTime = $scheduleData['departure_time'];
    if (strlen($scheduleTime) <= 8) {
        $timeOnly = $scheduleTime;
    } else {
        $timeOnly = substr($scheduleTime, 11, 8);
    }

    // Find the actual trip instance
    $stmtTrip = $pdo->prepare("
        SELECT id FROM trips
        WHERE route_id = :route_id 
        AND car_id = :car_id 
        AND TIME(departure_time) = :time_only
    ");
    $stmtTrip->execute([
        ':route_id' => $scheduleData['route_id'],
        ':car_id' => $scheduleData['car_id'],
        ':time_only' => $timeOnly
    ]);
    $tripId = $stmtTrip->fetchColumn();

    if (!$tripId) {
        echo json_encode(['success' => false, 'error' => 'Trip instance not found']);
        exit;
    }

    // Check for occupied seats in the segment (from both tickets and tickets2 tables)
    $occupiedSeats = [];

    // Check tickets table (existing bookings) - WITH DATE FILTERING
    $stmtOccupiedTickets = $pdo->prepare("
        SELECT DISTINCT T.seat_number
        FROM tickets T
        JOIN trips TR ON T.trip_id = TR.id
        JOIN route_stops RS_BOARDING ON TR.route_id = RS_BOARDING.route_id AND T.boarding_stop_id = RS_BOARDING.stop_id
        JOIN route_stops RS_DROPOFF ON TR.route_id = RS_DROPOFF.route_id AND T.dropoff_stop_id = RS_DROPOFF.stop_id
        WHERE T.trip_id = :trip_id
        AND T.status IN ('Accepted', 'On Board', 'Pending')
        AND DATE(T.departure_time) = :trip_date
        AND (
            :new_boarding_order < RS_DROPOFF.stop_order AND :new_dropoff_order > RS_BOARDING.stop_order
        )
    ");
    $stmtOccupiedTickets->execute([
        ':trip_id' => $tripId,
        ':new_boarding_order' => $boardingStopOrder,
        ':new_dropoff_order' => $dropoffStopOrder,
        ':trip_date' => $tripDate  // CRITICAL FIX: Add date filtering
    ]);
    $occupiedFromTickets = $stmtOccupiedTickets->fetchAll(PDO::FETCH_COLUMN);

    // Check tickets2 table (current/completed trips) - WITH DATE FILTERING
    $stmtOccupiedTickets2 = $pdo->prepare("
        SELECT DISTINCT T.seat_number
        FROM tickets2 T
        JOIN trips TR ON T.trip_id = TR.id
        JOIN route_stops RS_BOARDING ON TR.route_id = RS_BOARDING.route_id AND T.boarding_stop_id = RS_BOARDING.stop_id
        JOIN route_stops RS_DROPOFF ON TR.route_id = RS_DROPOFF.route_id AND T.dropoff_stop_id = RS_DROPOFF.stop_id
        WHERE T.trip_id = :trip_id
        AND T.status IN ('Accepted', 'On Board', 'Pending')
        AND DATE(T.departure_time) = :trip_date
        AND (
            :new_boarding_order < RS_DROPOFF.stop_order AND :new_dropoff_order > RS_BOARDING.stop_order
        )
    ");
    $stmtOccupiedTickets2->execute([
        ':trip_id' => $tripId,
        ':new_boarding_order' => $boardingStopOrder,
        ':new_dropoff_order' => $dropoffStopOrder,
        ':trip_date' => $tripDate  // CRITICAL FIX: Add date filtering
    ]);
    $occupiedFromTickets2 = $stmtOccupiedTickets2->fetchAll(PDO::FETCH_COLUMN);

    // Merge occupied seats from both tables
    $occupiedSeats = array_unique(array_merge($occupiedFromTickets, $occupiedFromTickets2));
    
    // Convert to integers and sort
    $occupiedSeats = array_map('intval', $occupiedSeats);
    sort($occupiedSeats);

    echo json_encode([
        'success' => true,
        'occupied_seats' => $occupiedSeats,
        'trip_id_used' => $tripId,
        'trip_date_filtered' => $tripDate,  // Debug info
        'debug' => [
            'tickets_found' => count($occupiedFromTickets),
            'tickets2_found' => count($occupiedFromTickets2),
            'total_occupied' => count($occupiedSeats)
        ]
    ]);

} catch (PDOException $e) {
    error_log("Database error in get_available_seats_for_segment.php: " . $e->getMessage());
    echo json_encode([
        'success' => false, 
        'error' => 'Database error occurred'
    ]);
}
?>