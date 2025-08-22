<?php
// get_route_stops_for_trip.php
header('Content-Type: application/json');

if (session_status() == PHP_SESSION_NONE) {
    session_start();
}

if (!isset($_SESSION['user_id'])) {
    echo json_encode(['success' => false, 'error' => 'Not authenticated']);
    exit;
}

require '../config/database.php';

$routeId = filter_var($_GET['route_id'] ?? '', FILTER_VALIDATE_INT);
$tripId = filter_var($_GET['trip_id'] ?? '', FILTER_VALIDATE_INT);
$departureTime = $_GET['departure_time'] ?? '';
$plateNumber = $_GET['plate_number'] ?? '';

if (!$routeId) {
    echo json_encode(['success' => false, 'error' => 'Invalid route ID']);
    exit;
}

try {
    // Get all route stops ordered by stop_order
    $stmtAllStops = $pdo->prepare("
        SELECT 
            rs.stop_id, 
            s.name as stop_name, 
            rs.stop_order
        FROM route_stops rs
        JOIN stops s ON rs.stop_id = s.id
        WHERE rs.route_id = :route_id
        ORDER BY rs.stop_order ASC
    ");
    $stmtAllStops->execute([':route_id' => $routeId]);
    $allRouteStops = $stmtAllStops->fetchAll(PDO::FETCH_ASSOC);
    
    $totalRouteStops = count($allRouteStops);
    $finalStopOrder = $totalRouteStops; // The last stop's order number
    
    // Get the actual trip instance from trips table
    $actualTripId = null;
    
    if ($tripId && $plateNumber && $departureTime) {
        // Try to find the actual trip instance
        $timeOnly = date('H:i:s', strtotime($departureTime));
        
        $stmtTripInstance = $pdo->prepare("
            SELECT id FROM trips
            WHERE route_id = :route_id 
            AND TIME(departure_time) = :time_only
            AND id IN (
                SELECT DISTINCT t.id 
                FROM trips t 
                JOIN cars c ON t.car_id = c.id 
                WHERE c.plate_number = :plate_number
            )
            ORDER BY id DESC
            LIMIT 1
        ");
        $stmtTripInstance->execute([
            ':route_id' => $routeId,
            ':time_only' => $timeOnly,
            ':plate_number' => $plateNumber
        ]);
        $actualTripId = $stmtTripInstance->fetchColumn();
        
        if (!$actualTripId && $tripId) {
            $stmtScheduleTrip = $pdo->prepare("
                SELECT t.id 
                FROM trips t
                JOIN daily_schedules ds ON t.route_id = ds.route_id AND t.car_id = ds.car_id
                WHERE ds.id = :schedule_id 
                AND TIME(t.departure_time) = TIME(ds.departure_time)
                ORDER BY t.id DESC
                LIMIT 1
            ");
            $stmtScheduleTrip->execute([':schedule_id' => $tripId]);
            $actualTripId = $stmtScheduleTrip->fetchColumn();
        }
    }
    
    $lastPassedStopName = null;
    $lastPassedStopOrder = 0;
    $availableStops = $allRouteStops; // Default: all stops available
    $tripStatus = 'active'; // Default status
    $hasReachedFinalStop = false;
    $tripAvailable = true; // Track if trip is available for bookings
    
    // Get today's date for comparison
    $todayDate = date('Y-m-d');
    
    if ($actualTripId) {
        // First, check the trip status and last_stop information
        $stmtTripStatus = $pdo->prepare("
            SELECT 
                trip_status,
                last_stop_id,
                last_stop_time
            FROM trips
            WHERE id = :trip_id
        ");
        $stmtTripStatus->execute([':trip_id' => $actualTripId]);
        $tripInfo = $stmtTripStatus->fetch(PDO::FETCH_ASSOC);
        
        if ($tripInfo) {
            $tripStatus = $tripInfo['trip_status'] ?? 'active';
            
            // **CRITICAL FIX**: Check if last_stop_time is TODAY's date
            $isLastStopToday = false;
            if ($tripInfo['last_stop_time']) {
                $lastStopDate = date('Y-m-d', strtotime($tripInfo['last_stop_time']));
                $isLastStopToday = ($lastStopDate === $todayDate);
            }
            
            // **ENHANCED LOGIC**: Only process trip tracking if it's from TODAY or trip is completed TODAY
            if ($tripStatus === 'completed' && !$isLastStopToday) {
                // Trip was completed on a previous day - treat as fresh trip for today
                $tripStatus = 'active'; // Reset status for today
                $hasReachedFinalStop = false;
                $tripAvailable = true;
                $availableStops = $allRouteStops; // All stops available for today
                
                // Clear old tracking data for today's fresh trip
                $lastPassedStopName = null;
                $lastPassedStopOrder = 0;
                
            } elseif ($tripStatus === 'completed' && $isLastStopToday) {
                // Trip completed TODAY - not available
                $hasReachedFinalStop = true;
                $availableStops = [];
                $tripAvailable = false;
                
                if ($tripInfo['last_stop_id']) {
                    $stmtLastStop = $pdo->prepare("
                        SELECT s.name as stop_name, rs.stop_order
                        FROM stops s
                        JOIN route_stops rs ON s.id = rs.stop_id
                        WHERE s.id = :stop_id AND rs.route_id = :route_id
                    ");
                    $stmtLastStop->execute([
                        ':stop_id' => $tripInfo['last_stop_id'],
                        ':route_id' => $routeId
                    ]);
                    $lastStopInfo = $stmtLastStop->fetch(PDO::FETCH_ASSOC);
                    
                    if ($lastStopInfo) {
                        $lastPassedStopName = $lastStopInfo['stop_name'];
                        $lastPassedStopOrder = $lastStopInfo['stop_order'];
                    }
                }
                
            } elseif ($tripInfo['last_stop_id'] && $isLastStopToday) {
                // Car has tracking data from TODAY - process it
                $stmtLastStop = $pdo->prepare("
                    SELECT 
                        s.name as stop_name,
                        rs.stop_order
                    FROM stops s
                    JOIN route_stops rs ON s.id = rs.stop_id
                    WHERE s.id = :stop_id AND rs.route_id = :route_id
                ");
                $stmtLastStop->execute([
                    ':stop_id' => $tripInfo['last_stop_id'],
                    ':route_id' => $routeId
                ]);
                $lastStopInfo = $stmtLastStop->fetch(PDO::FETCH_ASSOC);
                
                if ($lastStopInfo) {
                    $lastPassedStopName = $lastStopInfo['stop_name'];
                    $lastPassedStopOrder = $lastStopInfo['stop_order'];
                    
                    // Check if this is the final stop
                    if ($lastPassedStopOrder >= $finalStopOrder) {
                        $hasReachedFinalStop = true;
                        $availableStops = []; // No stops available
                        $tripAvailable = false;
                        
                        // AUTOMATICALLY mark trip as completed if not already
                        if ($tripStatus !== 'completed') {
                            $updateTripStatus = $pdo->prepare("
                                UPDATE trips 
                                SET trip_status = 'completed' 
                                WHERE id = :trip_id
                            ");
                            $updateTripStatus->execute([':trip_id' => $actualTripId]);
                            $tripStatus = 'completed';
                        }
                    } else {
                        // Show only stops that car hasn't passed yet
                        $availableStops = array_filter($allRouteStops, function($stop) use ($lastPassedStopOrder) {
                            return $stop['stop_order'] > $lastPassedStopOrder;
                        });
                    }
                }
                
            } elseif ($tripInfo['last_stop_id'] && !$isLastStopToday) {
                // Old tracking data from previous days - ignore it for today
                $lastPassedStopName = null;
                $lastPassedStopOrder = 0;
                $availableStops = $allRouteStops; // All stops available for today
                $tripAvailable = true;
                $hasReachedFinalStop = false;
                
            } else {
                // No last_stop_id or no tracking data - check drop-off records for TODAY only
                $stmtPassedStops = $pdo->prepare("
                    SELECT 
                        t.dropoff_stop_id,
                        s.name as stop_name,
                        rs.stop_order,
                        MAX(t.drop_time) as last_drop_time
                    FROM tickets2 t
                    JOIN stops s ON t.dropoff_stop_id = s.id
                    JOIN route_stops rs ON s.id = rs.stop_id AND rs.route_id = :route_id
                    WHERE t.trip_id = :trip_id 
                    AND t.status = 'Completed'
                    AND t.dropped_off = 1
                    AND t.drop_time IS NOT NULL
                    AND DATE(t.drop_time) = :today_date
                    ORDER BY rs.stop_order DESC
                    LIMIT 1
                ");
                $stmtPassedStops->execute([
                    ':trip_id' => $actualTripId,
                    ':route_id' => $routeId,
                    ':today_date' => $todayDate
                ]);
                $lastPassedStopData = $stmtPassedStops->fetch(PDO::FETCH_ASSOC);
                
                if ($lastPassedStopData) {
                    $lastPassedStopOrder = $lastPassedStopData['stop_order'];
                    $lastPassedStopName = $lastPassedStopData['stop_name'];
                    
                    // Check if this is the final stop
                    if ($lastPassedStopOrder >= $finalStopOrder) {
                        $hasReachedFinalStop = true;
                        $availableStops = []; // No stops available
                        $tripAvailable = false;
                        
                        // AUTOMATICALLY update the trip's last_stop_id and mark as completed
                        $updateTrip = $pdo->prepare("
                            UPDATE trips 
                            SET last_stop_id = :stop_id, 
                                last_stop_time = NOW(), 
                                trip_status = 'completed'
                            WHERE id = :trip_id
                        ");
                        $updateTrip->execute([
                            ':stop_id' => $lastPassedStopData['dropoff_stop_id'],
                            ':trip_id' => $actualTripId
                        ]);
                        $tripStatus = 'completed';
                    } else {
                        // Show only stops that car hasn't passed yet
                        $availableStops = array_filter($allRouteStops, function($stop) use ($lastPassedStopOrder) {
                            return $stop['stop_order'] > $lastPassedStopOrder;
                        });
                    }
                } else {
                    // No drop-off records from TODAY - all stops available
                    $availableStops = $allRouteStops;
                    $tripAvailable = true;
                    $hasReachedFinalStop = false;
                }
            }
            
            // FINAL CHECK: If trip is marked as completed TODAY, make it unavailable
            if ($tripStatus === 'completed' && $isLastStopToday) {
                $tripAvailable = false;
                if (!$hasReachedFinalStop && $lastPassedStopOrder >= $finalStopOrder) {
                    $hasReachedFinalStop = true;
                    $availableStops = [];
                }
            }
        }
    }
    
    // Re-index the available stops array
    $availableStops = array_values($availableStops);
    
    // FINAL CHECK: If no available stops or reached final stop, trip is not available
    if (empty($availableStops) || $hasReachedFinalStop) {
        $tripAvailable = false;
    }
    
    echo json_encode([
        'success' => true,
        'trip_available' => $tripAvailable,
        'route_stops' => $availableStops,
        'total_route_stops' => $totalRouteStops,
        'available_stops_count' => count($availableStops),
        'last_passed_stop_name' => $lastPassedStopName,
        'last_passed_stop_order' => $lastPassedStopOrder,
        'trip_status' => $tripStatus,
        'has_reached_final_stop' => $hasReachedFinalStop,
        'actual_trip_id_used' => $actualTripId,
        'debug_info' => [
            'route_id' => $routeId,
            'trip_id_param' => $tripId,
            'actual_trip_id' => $actualTripId,
            'departure_time' => $departureTime,
            'plate_number' => $plateNumber,
            'trip_status' => $tripStatus,
            'last_stop_today' => $isLastStopToday ?? false,
            'final_stop_order' => $finalStopOrder,
            'trip_available' => $tripAvailable,
            'today_date' => $todayDate,
            'last_stop_time' => $tripInfo['last_stop_time'] ?? null
        ]
    ]);

} catch (PDOException $e) {
    error_log("Database error in get_route_stops_for_trip.php: " . $e->getMessage());
    echo json_encode([
        'success' => false, 
        'error' => 'Database error occurred',
        'debug' => $e->getMessage()
    ]);
}
?>