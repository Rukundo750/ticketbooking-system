<?php
// reset_trips_midnight.php
// This script should be run daily at midnight via cron job to reset completed trips
// Cron job example: 0 0 * * * /usr/bin/php /path/to/your/project/scripts/reset_trips_midnight.php

require '../config/database.php';

date_default_timezone_set('Africa/Kigali');

try {
    $pdo->beginTransaction();
    
    $currentDate = date('Y-m-d');
    $yesterdayDate = date('Y-m-d', strtotime('-1 day'));
    
    // Log the reset process
    error_log("Starting midnight trip reset process for date: " . $currentDate);
    
    // Step 1: Find all trips that reached their final destination yesterday
    $stmtCompletedTrips = $pdo->prepare("
        SELECT DISTINCT t.id as trip_id, t.route_id, t.car_id, r.destination_stop_id
        FROM trips t
        JOIN routes r ON t.route_id = r.id
        WHERE t.current_stop_id = r.destination_stop_id
        AND DATE(t.departure_time) = :yesterday_date
    ");
    $stmtCompletedTrips->execute([':yesterday_date' => $yesterdayDate]);
    $completedTrips = $stmtCompletedTrips->fetchAll(PDO::FETCH_ASSOC);
    
    if (empty($completedTrips)) {
        error_log("No completed trips found for yesterday: " . $yesterdayDate);
        $pdo->commit();
        echo "No trips to reset.\n";
        exit;
    }
    
    error_log("Found " . count($completedTrips) . " completed trips to reset");
    
    // Step 2: Create new trip instances for today based on daily_schedules
    $resetCount = 0;
    foreach ($completedTrips as $completedTrip) {
        // Check if there's a daily schedule for this route and car
        $stmtSchedule = $pdo->prepare("
            SELECT * FROM daily_schedules 
            WHERE route_id = :route_id 
            AND car_id = :car_id 
            AND is_active = TRUE
        ");
        $stmtSchedule->execute([
            ':route_id' => $completedTrip['route_id'],
            ':car_id' => $completedTrip['car_id']
        ]);
        $schedule = $stmtSchedule->fetch(PDO::FETCH_ASSOC);
        
        if ($schedule) {
            // Create new trip for today
            $newDepartureTime = $currentDate . ' ' . substr($schedule['departure_time'], 11);
            
            // Check if trip already exists for today
            $stmtExistingTrip = $pdo->prepare("
                SELECT id FROM trips 
                WHERE route_id = :route_id 
                AND car_id = :car_id 
                AND DATE(departure_time) = :current_date
            ");
            $stmtExistingTrip->execute([
                ':route_id' => $completedTrip['route_id'],
                ':car_id' => $completedTrip['car_id'],
                ':current_date' => $currentDate
            ]);
            
            if (!$stmtExistingTrip->fetch()) {
                // Create new trip
                $stmtInsertTrip = $pdo->prepare("
                    INSERT INTO trips (route_id, car_id, departure_time, current_stop_id, status)
                    VALUES (:route_id, :car_id, :departure_time, NULL, 'scheduled')
                ");
                
                $stmtInsertTrip->execute([
                    ':route_id' => $completedTrip['route_id'],
                    ':car_id' => $completedTrip['car_id'],
                    ':departure_time' => $newDepartureTime
                ]);
                
                $resetCount++;
                error_log("Created new trip for route {$completedTrip['route_id']}, car {$completedTrip['car_id']}");
            } else {
                error_log("Trip already exists for today for route {$completedTrip['route_id']}, car {$completedTrip['car_id']}");
            }
        } else {
            error_log("No active schedule found for route {$completedTrip['route_id']}, car {$completedTrip['car_id']}");
        }
    }
    
    // Step 3: Optionally clean up old completed trips (older than a certain period)
    $cleanupDate = date('Y-m-d', strtotime('-7 days')); // Keep trips for 7 days
    $stmtCleanup = $pdo->prepare("
        UPDATE trips 
        SET status = 'archived'
        WHERE DATE(departure_time) < :cleanup_date 
        AND current_stop_id IS NOT NULL
    ");
    $stmtCleanup->execute([':cleanup_date' => $cleanupDate]);
    $archivedCount = $stmtCleanup->rowCount();
    
    $pdo->commit();
    
    $message = "Midnight reset completed successfully:\n";
    $message .= "- Reset $resetCount trips for new day\n";
    $message .= "- Archived $archivedCount old trips\n";
    
    error_log($message);
    echo $message;
    
} catch (PDOException $e) {
    $pdo->rollBack();
    $errorMessage = "Error during midnight reset: " . $e->getMessage();
    error_log($errorMessage);
    echo $errorMessage . "\n";
    exit(1);
} catch (Exception $e) {
    $pdo->rollBack();
    $errorMessage = "Unexpected error during midnight reset: " . $e->getMessage();
    error_log($errorMessage);
    echo $errorMessage . "\n";
    exit(1);
}
?>