<?php
// get_trip_details.php
header('Content-Type: application/json');

if (session_status() == PHP_SESSION_NONE) {
    session_start();
}

if (!isset($_SESSION['user_id'])) {
    echo json_encode(['success' => false, 'message' => 'Not authenticated']);
    exit;
}

require '../config/database.php';

$scheduleId = filter_var($_GET['schedule_id'] ?? '', FILTER_VALIDATE_INT);
$tripDate = $_GET['trip_date'] ?? '';

if (!$scheduleId) {
    echo json_encode(['success' => false, 'message' => 'Invalid schedule ID']);
    exit;
}

if (!$tripDate) {
    echo json_encode(['success' => false, 'message' => 'Trip date is required']);
    exit;
}

try {
    // Get schedule data
    $stmtSchedule = $pdo->prepare("
        SELECT ds.car_id, ds.route_id, ds.departure_time
        FROM daily_schedules ds
        WHERE ds.id = :schedule_id AND ds.is_active = TRUE
    ");
    $stmtSchedule->execute([':schedule_id' => $scheduleId]);
    $scheduleData = $stmtSchedule->fetch(PDO::FETCH_ASSOC);

    if (!$scheduleData) {
        echo json_encode(['success' => false, 'message' => 'Schedule not found']);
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
        echo json_encode([
            'success' => false, 
            'message' => 'No corresponding trip found for this schedule'
        ]);
        exit;
    }

    // Get all stop times for the trip
    $stmtStopTimes = $pdo->prepare("
        SELECT 
            tst.stop_id,
            s.name as stop_name,
            rs.stop_order,
            TIME_FORMAT(tst.arrival_time, '%H:%i') as arrival_time,
            TIME_FORMAT(tst.departure_time, '%H:%i') as departure_time
        FROM trip_stop_times tst
        JOIN stops s ON tst.stop_id = s.id
        JOIN route_stops rs ON s.id = rs.stop_id AND rs.route_id = :route_id
        WHERE tst.trip_id = :trip_id
        ORDER BY rs.stop_order ASC
    ");
    $stmtStopTimes->execute([
        ':trip_id' => $tripId,
        ':route_id' => $scheduleData['route_id']
    ]);
    $stopTimes = $stmtStopTimes->fetchAll(PDO::FETCH_ASSOC);

    if (empty($stopTimes)) {
        echo json_encode([
            'success' => false, 
            'message' => 'No stop times found for this trip'
        ]);
        exit;
    }

    echo json_encode([
        'success' => true,
        'details' => $stopTimes,
        'trip_id' => $tripId
    ]);

} catch (PDOException $e) {
    error_log("Database error in get_trip_details.php: " . $e->getMessage());
    echo json_encode([
        'success' => false, 
        'message' => 'Database error occurred'
    ]);
}
?>