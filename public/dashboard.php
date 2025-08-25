<?php
// public/dashboard.php

if (session_status() == PHP_SESSION_NONE) {
    session_start();
}

if (!isset($_SESSION['user_id'])) {
    header('Location: login.php');
    exit;
}

require '../config/database.php';

date_default_timezone_set('Africa/Kigali');

$availableTrips = [];
try {
    $currentTime = new DateTime();
    $currentDate = $currentTime->format('Y-m-d');

    $stmtTrips = $pdo->prepare("
        SELECT
            ds.id AS schedule_id,
            c.id AS car_id,
            c.plate_number,
            c.name AS car_name,
            c.capacity AS car_capacity,
            r.name AS route_name,
            r.id AS route_id,
            r.origin_stop_id,
            s_origin.name AS origin_stop_name,
            r.destination_stop_id,
            s_dest.name AS destination_stop_name,
            ds.departure_time
        FROM daily_schedules ds
        JOIN cars c ON ds.car_id = c.id
        JOIN routes r ON ds.route_id = r.id
        JOIN stops s_origin ON r.origin_stop_id = s_origin.id
        JOIN stops s_dest ON r.destination_stop_id = s_dest.id
        WHERE ds.is_active = TRUE
        ORDER BY ds.departure_time ASC
    ");
    $stmtTrips->execute();
    $scheduledTripsRaw = $stmtTrips->fetchAll(PDO::FETCH_ASSOC);

    // Replace the trip availability logic in dashboard.php (around lines 45-150) with this:

foreach ($scheduledTripsRaw as $trip) {
    $timeOnly = substr($trip['departure_time'], 11);
    $fullDepartureTime = new DateTime("{$currentDate} {$timeOnly}");

    $tripShouldBeAvailable = false;
    
    // If departure time hasn't passed, trip is definitely available
    if ($fullDepartureTime > $currentTime) {
        $tripShouldBeAvailable = true;
        error_log("Trip {$trip['route_name']} - Future departure - AVAILABLE");
    } else {
        // Departure time has passed - check if car reached FINAL DESTINATION
        try {
            // Find the trip instance and check if car is at final destination
            $stmtTripInstance = $pdo->prepare("
                SELECT t.id, t.last_stop_id, t.last_stop_time, t.trip_status, t.is_active,
                       rs.is_final_stop, s.name as current_stop_name
                FROM trips t
                LEFT JOIN route_stops rs ON t.last_stop_id = rs.stop_id AND rs.route_id = :route_id
                LEFT JOIN stops s ON t.last_stop_id = s.id
                WHERE t.route_id = :route_id 
                AND t.car_id = :car_id 
                AND (t.departure_time = :time_only OR TIME(t.departure_time) = :time_only)
                AND t.is_active = 1
                LIMIT 1
            ");
            $stmtTripInstance->execute([
                ':route_id' => $trip['route_id'],
                ':car_id' => $trip['car_id'],
                ':time_only' => $timeOnly
            ]);
            $tripInstance = $stmtTripInstance->fetch(PDO::FETCH_ASSOC);
            
            if ($tripInstance) {
                $tripInstanceId = $tripInstance['id'];
                $lastStopId = $tripInstance['last_stop_id'];
                $lastStopTime = $tripInstance['last_stop_time'];
                $currentStopName = $tripInstance['current_stop_name'] ?: 'Unknown';
                $isAtFinalStop = $tripInstance['is_final_stop'];
                
                // Check if last_stop_time is from TODAY
                $lastStopTimeIsToday = false;
                if ($lastStopTime) {
                    $lastStopDate = date('Y-m-d', strtotime($lastStopTime));
                    $lastStopTimeIsToday = ($lastStopDate === $currentDate);
                }
                
                // **KEY LOGIC**: Check if car reached FINAL DESTINATION TODAY
                if ($isAtFinalStop && $lastStopTimeIsToday) {
                    // Car reached final destination TODAY - HIDE TRIP and mark inactive
                    $tripShouldBeAvailable = false;
                    
                    // Update trips table to mark as inactive (so it won't show tomorrow)
                    $stmtMarkInactive = $pdo->prepare("
                        UPDATE trips 
                        SET is_active = 0 
                        WHERE id = :trip_id
                    ");
                    $stmtMarkInactive->execute([':trip_id' => $tripInstanceId]);
                    
                    error_log("Trip {$trip['route_name']} (ID: {$tripInstanceId}) - CAR REACHED FINAL DESTINATION TODAY: {$currentStopName} - TRIP HIDDEN & MARKED INACTIVE");
                    
                } elseif ($isAtFinalStop && !$lastStopTimeIsToday) {
                    // Car reached final destination on a PREVIOUS DAY - reset for today
                    $tripShouldBeAvailable = true;
                    
                    // Reset the trip for today (clear tracking data)
                    $stmtResetTrip = $pdo->prepare("
                        UPDATE trips 
                        SET last_stop_id = NULL, 
                            last_stop_time = NULL, 
                            is_active = 1 
                        WHERE id = :trip_id
                    ");
                    $stmtResetTrip->execute([':trip_id' => $tripInstanceId]);
                    
                    error_log("Trip {$trip['route_name']} (ID: {$tripInstanceId}) - RESET FOR NEW DAY - old final stop data cleared, trip available");
                    
                } elseif ($lastStopId && $lastStopTimeIsToday && !$isAtFinalStop) {
                    // Car is at an intermediate stop TODAY - still available
                    $tripShouldBeAvailable = true;
                    error_log("Trip {$trip['route_name']} (ID: {$tripInstanceId}) - AT INTERMEDIATE STOP TODAY: {$currentStopName} - STILL AVAILABLE");
                    
                } else {
                    // No tracking data from today or trip just started
                    $tripShouldBeAvailable = true;
                    error_log("Trip {$trip['route_name']} (ID: {$tripInstanceId}) - NO TODAY'S TRACKING DATA OR JUST STARTED - AVAILABLE");
                }
                
            } else {
                // No trip instance found - use conservative time-based approach
                $timePassedSinceDeparture = $currentTime->getTimestamp() - $fullDepartureTime->getTimestamp();
                $hoursPassedSinceDeparture = $timePassedSinceDeparture / 3600;
                
                if ($hoursPassedSinceDeparture <= 12) { // Extended buffer for no tracking
                    $tripShouldBeAvailable = true;
                    error_log("Trip {$trip['route_name']} - No trip instance, {$hoursPassedSinceDeparture}h since departure - AVAILABLE (extended buffer)");
                } else {
                    $tripShouldBeAvailable = false;
                    error_log("Trip {$trip['route_name']} - No trip instance, {$hoursPassedSinceDeparture}h since departure - UNAVAILABLE (extended buffer expired)");
                }
            }
        } catch (PDOException $e) {
            error_log("Error checking trip final destination for {$trip['route_name']}: " . $e->getMessage());
            
            // On database error, use minimal buffer
            $timePassedSinceDeparture = $currentTime->getTimestamp() - $fullDepartureTime->getTimestamp();
            $hoursPassedSinceDeparture = $timePassedSinceDeparture / 3600;
            
            if ($hoursPassedSinceDeparture <= 6) {
                $tripShouldBeAvailable = true;
                error_log("Trip {$trip['route_name']} - Database error, {$hoursPassedSinceDeparture}h since departure - AVAILABLE (error buffer)");
            } else {
                $tripShouldBeAvailable = false;
                error_log("Trip {$trip['route_name']} - Database error, {$hoursPassedSinceDeparture}h since departure - UNAVAILABLE (error buffer expired)");
            }
        }
    }
    
    // Only add trip to available trips if it should be available
    if ($tripShouldBeAvailable) {
        $trip['trip_id'] = $trip['schedule_id'];
        $trip['departure_time'] = $fullDepartureTime->format('Y-m-d H:i:s');
        $trip['scheduled_departure_time'] = $fullDepartureTime->format('Y-m-d H:i:s');
        
        // Set status based on timing
        if ($fullDepartureTime <= $currentTime) {
            // Trip has departed
            if (isset($tripInstance) && $tripInstance && $lastStopId && $lastStopTimeIsToday) {
                $trip['status'] = 'in_progress_tracked';
                $trip['status_text'] = "En Route - Last at: {$currentStopName}";
            } else {
                $trip['status'] = 'in_progress_untracked';
                $trip['status_text'] = 'En Route';
            }
        } else {
            $trip['status'] = 'scheduled';
            $trip['status_text'] = 'Scheduled';
        }
        
        $availableTrips[] = $trip;
        error_log("Trip ADDED: {$trip['route_name']} - {$trip['status_text']}");
        
    } else {
        error_log("Trip EXCLUDED: {$trip['route_name']} - Car reached final destination today");
    }
}

// **AUTOMATIC MIDNIGHT RESET** - Run this logic once per day at midnight
// You can set this as a cron job or check it here
$lastResetDate = date('Y-m-d', strtotime('-1 day'));

try {
    // Reset all inactive trips from yesterday to be active again for today
    $stmtMidnightReset = $pdo->prepare("
        UPDATE trips 
        SET is_active = 1, 
            last_stop_id = NULL, 
            last_stop_time = NULL 
        WHERE is_active = 0 
        AND DATE(updated_at) = :yesterday_date
    ");
    $stmtMidnightReset->execute([':yesterday_date' => $lastResetDate]);
    
    $resetCount = $stmtMidnightReset->rowCount();
    if ($resetCount > 0) {
        error_log("MIDNIGHT RESET: {$resetCount} trips reset for new day");
    }
} catch (PDOException $e) {
    error_log("Error during midnight reset: " . $e->getMessage());
}

} catch (PDOException $e) {
    error_log("Database error in dashboard.php: " . $e->getMessage());
}

if ($_SERVER['REQUEST_METHOD'] == 'POST') {
    $fullName = htmlspecialchars(trim($_POST['full_name'] ?? ''));
    $phone = htmlspecialchars(trim($_POST['phone'] ?? ''));
    $scheduleId = filter_var($_POST['trip_id'] ?? '', FILTER_VALIDATE_INT);
    $routeId = filter_var($_POST['route_id'] ?? '', FILTER_VALIDATE_INT);
    $seatNumber = filter_var($_POST['seat_number'] ?? '', FILTER_VALIDATE_INT);
    $boardingStopId = filter_var($_POST['boarding_stop_id'] ?? '', FILTER_VALIDATE_INT);
    $dropoffStopId = filter_var($_POST['dropoff_stop_id'] ?? '', FILTER_VALIDATE_INT);

    // We will now re-query the database for these values for accuracy.
    $plateNumberForTicket = htmlspecialchars(trim($_POST['plate_number_hidden'] ?? ''));
    $departureTimeForTicket = htmlspecialchars(trim($_POST['departure_time_hidden'] ?? ''));

    if (!$fullName || !$phone || $scheduleId === false || $routeId === false || $seatNumber === false || $boardingStopId === false || $dropoffStopId === false || !$plateNumberForTicket || !$departureTimeForTicket) {
        $error = "Please fill in all required fields correctly.";
        echo "<script>alert('" . htmlspecialchars($error) . "');</script>";
    } else {
        // Calculate ticket price
        $stmtCalculatePrice = $pdo->prepare("
            SELECT price FROM destination_prices
            WHERE route_id = :route_id AND start_stop_id = :start_stop_id AND end_stop_id = :end_stop_id
        ");
        $stmtCalculatePrice->execute([
            ':route_id' => $routeId,
            ':start_stop_id' => $boardingStopId,
            ':end_stop_id' => $dropoffStopId
        ]);
        $actualTicketPrice = $stmtCalculatePrice->fetchColumn();

        if ($actualTicketPrice === false) {
            $error = "The price for the selected route segment is not defined. Please choose valid stops.";
            echo "<script>alert('" . htmlspecialchars($error) . "');</script>";
        } else {
            // Get schedule data
            $stmtSchedule = $pdo->prepare("
                SELECT ds.car_id, ds.route_id, ds.departure_time, r.origin_stop_id, r.destination_stop_id
                FROM daily_schedules ds
                JOIN routes r ON ds.route_id = r.id
                WHERE ds.id = :schedule_id AND ds.is_active = TRUE
            ");
            $stmtSchedule->execute([':schedule_id' => $scheduleId]);
            $scheduleData = $stmtSchedule->fetch(PDO::FETCH_ASSOC);

            if (!$scheduleData) {
                echo "<script>alert('Selected trip schedule is invalid or no longer active.');</script>";
            } else {
                // Handle different time formats from daily_schedules
                $scheduleTime = $scheduleData['departure_time']; // This might be just time like "14:30:00" or full datetime
                
                // Extract only the time part (HH:MM:SS) regardless of input format
                if (strlen($scheduleTime) <= 8) {
                    // If it's just time format like "14:30:00"
                    $timeOnlyForLookup = $scheduleTime;
                } else {
                    // If it's datetime format, extract time part
                    $timeOnlyForLookup = substr($scheduleTime, 11, 8); // Get time part "HH:MM:SS"
                }

                // For validation, construct the full departure datetime
                $tripDate = date('Y-m-d'); // Today's date
                $fullDepartureDateTime = $tripDate . ' ' . $timeOnlyForLookup;
                $bookingScheduledTime = new DateTime($fullDepartureDateTime);
                $currentDateTime = new DateTime();

                if ($bookingScheduledTime < $currentDateTime) {
                    echo "<script>alert('This trip has already departed. Please select a future trip.');</script>";
                } else {
                    // Check if stops exist on the route
                    $stmtCheckStopsOnRoute = $pdo->prepare("
                        SELECT COUNT(*)
                        FROM route_stops
                        WHERE route_id = :route_id AND stop_id IN (:boarding_stop_id, :dropoff_stop_id)
                    ");
                    $stmtCheckStopsOnRoute->execute([
                        ':route_id' => $scheduleData['route_id'],
                        ':boarding_stop_id' => $boardingStopId,
                        ':dropoff_stop_id' => $dropoffStopId
                    ]);
                    $stopsExist = $stmtCheckStopsOnRoute->fetchColumn();

                    if ($stopsExist < 2) {
                        echo "<script>alert('Selected boarding or drop-off stop is not on the chosen route. Please select valid stops.');</script>";
                        exit;
                    }

                    // Get stop orders
                    $stmtStopOrders = $pdo->prepare("
                        SELECT rs.stop_order
                        FROM route_stops rs
                        WHERE rs.route_id = :route_id AND rs.stop_id = :stop_id
                    ");
                    $stmtStopOrders->execute([':route_id' => $scheduleData['route_id'], ':stop_id' => $boardingStopId]);
                    $boardingStopOrder = $stmtStopOrders->fetchColumn();

                    $stmtStopOrders->execute([':route_id' => $scheduleData['route_id'], ':stop_id' => $dropoffStopId]);
                    $dropoffStopOrder = $stmtStopOrders->fetchColumn();

                    if ($boardingStopOrder === false || $dropoffStopOrder === false || (int)$boardingStopOrder >= (int)$dropoffStopOrder) {
                        echo "<script>alert('Invalid boarding or drop-off stops selected for this trip. Boarding stop must come before drop-off stop.');</script>";
                    } else {
                        // Get stop names for display
                        $stmtGetStopNames = $pdo->prepare("SELECT name FROM stops WHERE id = ?");

                        $boardingStopName = 'Unknown Stop';
                        $dropoffStopName = 'Unknown Stop';

                        $stmtGetStopNames->execute([$boardingStopId]);
                        $result = $stmtGetStopNames->fetch(PDO::FETCH_ASSOC);
                        if ($result) {
                            $boardingStopName = $result['name'];
                        }

                        $stmtGetStopNames->execute([$dropoffStopId]);
                        $result = $stmtGetStopNames->fetch(PDO::FETCH_ASSOC);
                        if ($result) {
                            $dropoffStopName = $result['name'];
                        }

                        // Find the correct trip instance in trips table using TIME ONLY
                        $actualTripInstanceId = null;
                        $boardingArrivalTimeForTicket = null;
                        $boardingDepartureTimeForTicket = null;

                        error_log("Looking for trip with route_id: {$scheduleData['route_id']}, car_id: {$scheduleData['car_id']}, departure_time: {$timeOnlyForLookup}");

                        // Try TIME only match first (this should work for most cases)
                        $stmtExistingTripInstance = $pdo->prepare("
                            SELECT id FROM trips
                            WHERE route_id = :route_id 
                            AND car_id = :car_id 
                            AND departure_time = :time_only
                        ");
                        $stmtExistingTripInstance->execute([
                            ':route_id' => $scheduleData['route_id'],
                            ':car_id' => $scheduleData['car_id'],
                            ':time_only' => $timeOnlyForLookup
                        ]);
                        $actualTripInstanceId = $stmtExistingTripInstance->fetchColumn();

                        // If time-only match fails, try TIME() function to extract time from stored datetime
                        if (!$actualTripInstanceId) {
                            error_log("Time-only match failed, trying TIME() function match");
                            
                            $stmtTripByTimeFunction = $pdo->prepare("
                                SELECT id FROM trips
                                WHERE route_id = :route_id 
                                AND car_id = :car_id 
                                AND TIME(departure_time) = :time_only
                            ");
                            $stmtTripByTimeFunction->execute([
                                ':route_id' => $scheduleData['route_id'],
                                ':car_id' => $scheduleData['car_id'],
                                ':time_only' => $timeOnlyForLookup
                            ]);
                            $actualTripInstanceId = $stmtTripByTimeFunction->fetchColumn();
                        }

                        // If still no match, try finding any trip for that route/car (fallback)
                        if (!$actualTripInstanceId) {
                            error_log("TIME() function match failed, looking for any trip for route/car");
                            
                            $stmtTripFallback = $pdo->prepare("
                                SELECT id, departure_time FROM trips
                                WHERE route_id = :route_id 
                                AND car_id = :car_id 
                            ");
                            $stmtTripFallback->execute([
                                ':route_id' => $scheduleData['route_id'],
                                ':car_id' => $scheduleData['car_id']
                            ]);
                            $possibleTrips = $stmtTripFallback->fetchAll(PDO::FETCH_ASSOC);
                            
                            if (count($possibleTrips) == 1) {
                                $actualTripInstanceId = $possibleTrips[0]['id'];
                                error_log("Found single fallback trip: " . $actualTripInstanceId);
                            } else {
                                error_log("Found " . count($possibleTrips) . " possible trips: " . print_r($possibleTrips, true));
                            }
                        }

                        if (!$actualTripInstanceId) {
                            error_log("CRITICAL ERROR: No trip found in trips table for schedule_id: {$scheduleId}");
                            echo "<script>alert('ERROR: No trip found for this schedule.\\n\\nAdmin needs to create trip with:\\nRoute ID: {$scheduleData['route_id']}\\nCar ID: {$scheduleData['car_id']}\\nDeparture Time: {$timeOnlyForLookup} (time only)');</script>";
                            exit;
                        }

                        error_log("Successfully found trip_id: " . $actualTripInstanceId);

                        // Get boarding times if they exist
                        if ($actualTripInstanceId) {
                            $stmtGetBoardingTimes = $pdo->prepare("
                                SELECT
                                    arrival_time,
                                    departure_time
                                FROM trip_stop_times
                                WHERE trip_id = :trip_id AND stop_id = :boarding_stop_id
                            ");
                            $stmtGetBoardingTimes->execute([
                                ':trip_id' => $actualTripInstanceId,
                                ':boarding_stop_id' => $boardingStopId
                            ]);
                            $boardingTimesData = $stmtGetBoardingTimes->fetch(PDO::FETCH_ASSOC);

                            if ($boardingTimesData) {
                                $boardingArrivalTimeForTicket = $boardingTimesData['arrival_time'];
                                $boardingDepartureTimeForTicket = $boardingTimesData['departure_time'];
                                error_log("Found boarding times - Arrival: " . $boardingArrivalTimeForTicket . ", Departure: " . $boardingDepartureTimeForTicket);
                            } else {
                                error_log("No boarding times found for trip ID: " . $actualTripInstanceId . " and stop ID: " . $boardingStopId);
                            }
                        }

                        // Check seat availability with DATE filtering
$isSeatOccupiedForSegment = 0;

// Get today's date for filtering
$todayDate = date('Y-m-d');

// Check tickets table with DATE filter
$stmtCheckOverlap = $pdo->prepare("
    SELECT COUNT(T.id)
    FROM tickets T
    JOIN trips TR ON T.trip_id = TR.id
    JOIN route_stops RS_BOARDING ON TR.route_id = RS_BOARDING.route_id AND T.boarding_stop_id = RS_BOARDING.stop_id
    JOIN route_stops RS_DROPOFF ON TR.route_id = RS_DROPOFF.route_id AND T.dropoff_stop_id = RS_DROPOFF.stop_id
    WHERE T.trip_id = :trip_id_actual
    AND T.seat_number = :seat_number
    AND T.status IN ('Accepted', 'On Board', 'Pending')
    AND DATE(T.departure_time) = :today_date
    AND (
        :new_boarding_order < RS_DROPOFF.stop_order AND :new_dropoff_order > RS_BOARDING.stop_order
    )
");

$stmtCheckOverlap->execute([
    ':trip_id_actual' => $actualTripInstanceId,
    ':seat_number' => $seatNumber,
    ':new_boarding_order' => $boardingStopOrder,
    ':new_dropoff_order' => $dropoffStopOrder,
    ':today_date' => $todayDate  // ADD THIS DATE FILTER
]);
$isSeatOccupiedForSegment += $stmtCheckOverlap->fetchColumn();

// Check tickets2 table with DATE filter
$stmtCheckOverlap2 = $pdo->prepare("
    SELECT COUNT(T.id)
    FROM tickets2 T
    JOIN trips TR ON T.trip_id = TR.id
    JOIN route_stops RS_BOARDING ON TR.route_id = RS_BOARDING.route_id AND T.boarding_stop_id = RS_BOARDING.stop_id
    JOIN route_stops RS_DROPOFF ON TR.route_id = RS_DROPOFF.route_id AND T.dropoff_stop_id = RS_DROPOFF.stop_id
    WHERE T.trip_id = :trip_id_actual
    AND T.seat_number = :seat_number
    AND T.status IN ('Accepted', 'On Board', 'Pending')
    AND DATE(T.departure_time) = :today_date
    AND (
        :new_boarding_order < RS_DROPOFF.stop_order AND :new_dropoff_order > RS_BOARDING.stop_order
    )
");

$stmtCheckOverlap2->execute([
    ':trip_id_actual' => $actualTripInstanceId,
    ':seat_number' => $seatNumber,
    ':new_boarding_order' => $boardingStopOrder,
    ':new_dropoff_order' => $dropoffStopOrder,
    ':today_date' => $todayDate  // ADD THIS DATE FILTER
]);
$isSeatOccupiedForSegment += $stmtCheckOverlap2->fetchColumn();

// Check for duplicate ticket with DATE filter
$stmtCheckDuplicateTicket = $pdo->prepare("
    SELECT COUNT(id)
    FROM tickets
    WHERE user_id = :user_id
    AND trip_id = :trip_id
    AND boarding_stop_id = :boarding_stop_id
    AND dropoff_stop_id = :dropoff_stop_id
    AND status IN ('Accepted', 'Pending', 'On Board')
    AND DATE(departure_time) = :today_date
");
$stmtCheckDuplicateTicket->execute([
    ':user_id' => $_SESSION['user_id'],
    ':trip_id' => $actualTripInstanceId,
    ':boarding_stop_id' => $boardingStopId,
    ':dropoff_stop_id' => $dropoffStopId,
    ':today_date' => $todayDate  // ADD THIS DATE FILTER
]);
$ticketAlreadyExists = $stmtCheckDuplicateTicket->fetchColumn();

                        if ($ticketAlreadyExists > 0) {
                            echo "<script>alert('You already have a ticket booked for this exact trip, from " . htmlspecialchars($boardingStopName) . " to " . htmlspecialchars($dropoffStopName) . ". You can view your existing tickets.');</script>";
                        } else if ($isSeatOccupiedForSegment > 0) {
                            echo "<script>alert('Seat " . htmlspecialchars($seatNumber) . " is already booked for an overlapping segment on this trip. Please choose another seat or segment.');</script>";
                        } else {
                            try {
                                $pdo->beginTransaction();

                                // Insert ticket with valid trip_id
                                $stmtInsert = $pdo->prepare("
                                    INSERT INTO tickets
                                    (user_id, fullname, trip_id, seat_number, boarding_stop_id, dropoff_stop_id, boarding_arrival_time, boarding_departure_time, ticket_price, phone, plate_number, departure_time, status)
                                    VALUES (:user_id, :fullname, :trip_id, :seat_number, :boarding_stop_id, :dropoff_stop_id, :boarding_arrival_time, :boarding_departure_time, :ticket_price, :phone, :plate_number, :departure_time, :status)
                                ");

                                $insertResult = $stmtInsert->execute([
                                    ':user_id' => $_SESSION['user_id'],
                                    ':fullname' => $fullName,
                                    ':trip_id' => $actualTripInstanceId, // Now guaranteed to be valid
                                    ':seat_number' => $seatNumber,
                                    ':boarding_stop_id' => $boardingStopId,
                                    ':dropoff_stop_id' => $dropoffStopId,
                                    ':boarding_arrival_time' => $boardingArrivalTimeForTicket,
                                    ':boarding_departure_time' => $boardingDepartureTimeForTicket,
                                    ':ticket_price' => $actualTicketPrice,
                                    ':phone' => $phone,
                                    ':plate_number' => $plateNumberForTicket,
                                    ':departure_time' => $bookingScheduledTime->format('Y-m-d H:i:s'),
                                    ':status' => 'Pending'
                                ]);

                                $pdo->commit();

                                if ($stmtInsert->rowCount() > 0) {
                                    $arrivalTimeDisplay = $boardingArrivalTimeForTicket ? date('H:i', strtotime($boardingArrivalTimeForTicket)) : 'N/A (Will be updated)';
                                    $departureTimeDisplay = $boardingDepartureTimeForTicket ? date('H:i', strtotime($boardingDepartureTimeForTicket)) : 'N/A (Will be updated)';

                                    $message = "Booking request submitted successfully! Your boarding times: Arrival at " . $arrivalTimeDisplay . ", Departure at " . $departureTimeDisplay;
                                    echo "<script>alert('" . htmlspecialchars($message) . "');</script>";
                                    $error = '';
                                } else {
                                    echo "<script>alert('Failed to submit booking request.');</script>";
                                }
                            } catch (PDOException $e) {
                                $pdo->rollBack();
                                error_log("Error booking ticket: " . $e->getMessage());
                                // Temporary detailed error for debugging (remove in production)
                                echo "<script>console.error('Database error: " . addslashes($e->getMessage()) . "');</script>";
                                echo "<script>alert('A database error occurred during booking. Please try again.');</script>";
                            }
                        }
                    }
                }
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
    <title>Elite Bus Booking Dashboard</title>
    <link href="https://cdnjs.cloudflare.com/ajax/libs/font-awesome/6.4.0/css/all.min.css" rel="stylesheet">
    <style>
        /* All your existing CSS remains the same */
        /* ... (keeping all existing styles) ... */
        
        /* Modern CSS Reset */
        * {
            margin: 0;
            padding: 0;
            box-sizing: border-box;
        }

        /* Custom Properties for Consistent Design */
        :root {
            --primary-gradient: linear-gradient(135deg, #667eea 0%, #764ba2 100%);
            --secondary-gradient: linear-gradient(135deg, #f093fb 0%, #f5576c 100%);
            --accent-gradient: linear-gradient(135deg, #4facfe 0%, #00f2fe 100%);
            --success-gradient: linear-gradient(135deg, #81c784 0%, #4caf50 100%);
            --warning-gradient: linear-gradient(135deg, #ffb74d 0%, #ff9800 100%);
            --danger-gradient: linear-gradient(135deg, #e57373 0%, #f44336 100%);
            
            --glass-bg: rgba(255, 255, 255, 0.15);
            --glass-border: rgba(255, 255, 255, 0.2);
            --glass-shadow: 0 8px 32px rgba(0, 0, 0, 0.1);
            
            --text-primary: #2d3748;
            --text-secondary: #4a5568;
            --text-light: #718096;
            
            --border-radius: 16px;
            --border-radius-sm: 8px;
            --transition: all 0.3s cubic-bezier(0.4, 0, 0.2, 1);
            
            --shadow-sm: 0 2px 4px rgba(0,0,0,0.1);
            --shadow-md: 0 4px 6px rgba(0,0,0,0.1);
            --shadow-lg: 0 10px 25px rgba(0,0,0,0.15);
            --shadow-xl: 0 20px 40px rgba(0,0,0,0.2);
        }

        /* Body and Main Layout */
        body {
            font-family: 'Segoe UI', system-ui, -apple-system, sans-serif;
            margin: 0;
            padding: 0;
            min-height: 100vh;
            background: linear-gradient(135deg, #667eea 0%, #764ba2 50%, #f093fb 100%);
            background-attachment: fixed;
            display: flex;
            justify-content: center;
            align-items: center;
            position: relative;
            overflow-x: hidden;
        }

        /* Animated Background Elements */
        body::before {
            content: '';
            position: fixed;
            top: -50%;
            left: -50%;
            width: 200%;
            height: 200%;
            background: 
                radial-gradient(circle at 25% 25%, rgba(255, 255, 255, 0.1) 0%, transparent 50%),
                radial-gradient(circle at 75% 75%, rgba(255, 255, 255, 0.05) 0%, transparent 50%);
            animation: float 20s ease-in-out infinite;
            pointer-events: none;
            z-index: 0;
        }

        @keyframes float {
            0%, 100% { transform: rotate(0deg) scale(1); }
            33% { transform: rotate(120deg) scale(1.1); }
            66% { transform: rotate(240deg) scale(0.9); }
        }

        /* Main Container */
        .container {
            position: relative;
            z-index: 1;
            max-width: 1400px;
            width: 95%;
            margin: 20px auto;
            background: var(--glass-bg);
            backdrop-filter: blur(20px);
            -webkit-backdrop-filter: blur(20px);
            border: 1px solid var(--glass-border);
            border-radius: var(--border-radius);
            box-shadow: var(--shadow-xl);
            padding: 30px;
            display: grid;
            grid-template-columns: repeat(2, 1fr);
            gap: 25px;
            align-items: stretch;
        }

        /* Section Base Styling */
        .section {
            background: rgba(255, 255, 255, 0.95);
            backdrop-filter: blur(10px);
            -webkit-backdrop-filter: blur(10px);
            border: 1px solid rgba(255, 255, 255, 0.3);
            border-radius: var(--border-radius);
            padding: 25px;
            box-shadow: var(--shadow-lg);
            transition: var(--transition);
            position: relative;
            overflow: hidden;
            min-height: 550px;
            display: flex;
            flex-direction: column;
        }

        .section::before {
            content: '';
            position: absolute;
            top: 0;
            left: 0;
            right: 0;
            height: 4px;
            background: var(--primary-gradient);
            border-radius: var(--border-radius) var(--border-radius) 0 0;
        }

        .section:hover {
            transform: translateY(-5px);
            box-shadow: var(--shadow-xl);
        }

        /* Make the booking form span both columns */
        .booking-form {
            grid-column: 1 / -1;
            background: linear-gradient(135deg, rgba(255,255,255,0.95) 0%, rgba(252,248,255,0.95) 100%);
        }

        .booking-form::before {
            background: var(--warning-gradient);
        }

        /* Section Headers */
        h2 {
            color: var(--text-primary);
            font-size: 1.5rem;
            font-weight: 700;
            margin-bottom: 20px;
            text-align: center;
            position: relative;
            padding-bottom: 15px;
        }

        h2::after {
            content: '';
            position: absolute;
            bottom: 0;
            left: 50%;
            transform: translateX(-50%);
            width: 50px;
            height: 3px;
            background: var(--accent-gradient);
            border-radius: 2px;
        }

        h3 {
            color: var(--text-secondary);
            font-size: 1.25rem;
            font-weight: 600;
            margin-bottom: 15px;
            text-align: center;
        }

        /* Trip Selection Section */
        .trip-selection {
            background: linear-gradient(135deg, rgba(255,255,255,0.95) 0%, rgba(240,248,255,0.95) 100%);
        }

        .trip-selection::before {
            background: var(--accent-gradient);
        }

        /* Search Input */
        #trip-search {
            width: 100%;
            padding: 15px 20px;
            border: 2px solid rgba(79, 172, 254, 0.2);
            border-radius: var(--border-radius-sm);
            font-size: 16px;
            background: rgba(255, 255, 255, 0.9);
            backdrop-filter: blur(5px);
            transition: var(--transition);
            margin-bottom: 20px;
            box-shadow: var(--shadow-sm);
        }

        #trip-search:focus {
            outline: none;
            border-color: #4facfe;
            box-shadow: 0 0 0 4px rgba(79, 172, 254, 0.1);
            background: white;
        }

        /* Trip Options Container */
        .trip-options-container {
            flex-grow: 1;
            border: 2px solid rgba(79, 172, 254, 0.1);
            border-radius: var(--border-radius-sm);
            overflow-y: auto;
            background: rgba(255, 255, 255, 0.5);
            backdrop-filter: blur(5px);
            margin-bottom: 20px;
            box-shadow: inset 0 2px 4px rgba(0,0,0,0.05);
            
            /* Limit height to show exactly 4 trips */
            max-height: 400px;
            
            /* Enhanced scrollbar */
            scrollbar-width: thin;
            scrollbar-color: rgba(79, 172, 254, 0.6) rgba(0,0,0,0.05);
        }

        /* Custom Scrollbar */
        .trip-options-container::-webkit-scrollbar {
            width: 10px;
        }

        .trip-options-container::-webkit-scrollbar-track {
            background: rgba(0,0,0,0.05);
            border-radius: 5px;
            margin: 5px 0;
        }

        .trip-options-container::-webkit-scrollbar-thumb {
            background: linear-gradient(135deg, #4facfe 0%, #00f2fe 100%);
            border-radius: 5px;
            transition: var(--transition);
            border: 2px solid rgba(255,255,255,0.3);
        }

        .trip-options-container::-webkit-scrollbar-thumb:hover {
            background: linear-gradient(135deg, #667eea 0%, #764ba2 100%);
            box-shadow: 0 2px 8px rgba(0,0,0,0.15);
        }

        /* Scroll indicator when there are more than 4 trips */
        .trip-options-container.has-more-trips {
    padding-top: 60px; /* Adjust this value as needed */
}

.trip-options-container.has-more-trips::after {
    content: '↓ Scroll down for more trips ↓';
    position: absolute;
    top: 5px; /* Small offset from the very top */
    left: 0;
    right: 10px;
    background: linear-gradient(135deg, rgba(79, 172, 254, 0.95) 0%, rgba(0, 242, 254, 0.95) 100%);
    color: white;
    text-align: center;
    padding: 8px 12px;
    font-size: 11px;
    font-weight: 600;
    z-index: 10;
    border-radius: var(--border-radius-sm);
    margin: 5px;
    box-shadow: var(--shadow-md);
    animation: pulse 2s infinite;
    pointer-events: none;
}
        /* Trip Options */
        .trip-option {
            padding: 20px;
            border-bottom: 1px solid rgba(79, 172, 254, 0.1);
            cursor: pointer;
            transition: var(--transition);
            position: relative;
            background: rgba(255, 255, 255, 0.3);
            margin: 8px;
            border-radius: var(--border-radius-sm);
            text-align: left;
            min-height: 85px; /* Consistent height for better scrolling */
        }

        .trip-option:hover {
            background: linear-gradient(135deg, rgba(79, 172, 254, 0.1) 0%, rgba(0, 242, 254, 0.1) 100%);
            transform: translateX(5px);
            box-shadow: var(--shadow-md);
        }

        .trip-option.selected {
            background: var(--accent-gradient);
            color: white;
            font-weight: 600;
            transform: translateX(5px);
            box-shadow: var(--shadow-lg);
        }

        .trip-option.selected::after {
            content: '✓';
            position: absolute;
            bottom: 10px;
            right: 15px;
            font-weight: bold;
            font-size: 18px;
            background: rgba(255,255,255,0.2);
            width: 24px;
            height: 24px;
            border-radius: 50%;
            display: flex;
            align-items: center;
            justify-content: center;
        }

        /* Selected Trip Display */
        .selected-trip-display {
            background: var(--success-gradient);
            color: white;
            padding: 15px 20px;
            border-radius: var(--border-radius-sm);
            font-weight: 600;
            text-align: center;
            box-shadow: var(--shadow-md);
            position: relative;
            overflow: hidden;
        }

        .selected-trip-display::before {
            content: '';
            position: absolute;
            top: 0;
            left: -100%;
            width: 100%;
            height: 100%;
            background: linear-gradient(90deg, transparent, rgba(255,255,255,0.2), transparent);
            transition: left 0.5s;
        }

        .selected-trip-display:hover::before {
            left: 100%;
        }

        #select-trip-message {
            text-align: center;
            color: var(--text-light);
            font-weight: 600;
            margin-bottom: 15px;
            font-style: italic;
        }

        /* Trip Details Section */
        .trip-details {
            background: linear-gradient(135deg, rgba(255,255,255,0.95) 0%, rgba(248,250,252,0.95) 100%);
        }

        .trip-details::before {
            background: var(--secondary-gradient);
        }

        #route-stops-display::-webkit-scrollbar-thumb {
            background: var(--secondary-gradient);
            border-radius: 4px;
        }

        #route-stops-display p.placeholder-text {
            text-align: center;
            color: var(--text-light);
            padding: 40px 20px;
            font-style: italic;
            background: linear-gradient(135deg, rgba(240, 147, 251, 0.1) 0%, rgba(245, 87, 108, 0.1) 100%);
            border-radius: var(--border-radius-sm);
            border: 2px dashed rgba(240, 147, 251, 0.3);
            margin: 0;
        }

        #route-stops-display ul {
            list-style: none;
            padding: 0;
            margin: 0;
            background: rgba(255, 255, 255, 0.8);
            border-radius: var(--border-radius-sm);
            box-shadow: var(--shadow-sm);
            overflow: hidden;
        }

        #route-stops-display ul li {
            padding: 15px 20px;
            border-bottom: 1px solid rgba(240, 147, 251, 0.1);
            display: flex;
            justify-content: space-between;
            align-items: center;
            transition: var(--transition);
            position: relative;
        }

        #route-stops-display ul li:hover {
            background: linear-gradient(135deg, rgba(240, 147, 251, 0.1) 0%, rgba(245, 87, 108, 0.1) 100%);
            transform: translateX(3px);
        }

        #route-stops-display ul li:last-child {
            border-bottom: none;
        }

        #route-stops-display ul li::before {
            content: '';
            position: absolute;
            left: 0;
            top: 0;
            bottom: 0;
            width: 4px;
            background: var(--secondary-gradient);
            transform: scaleY(0);
            transition: var(--transition);
        }

        #route-stops-display ul li:hover::before {
            transform: scaleY(1);
        }

        /* Navigation Buttons */
        .nav-buttons {
            text-align: center;
            margin-top: auto;
            padding-top: 20px;
            border-top: 2px solid rgba(240, 147, 251, 0.1);
        }

        .nav-buttons a {
            display: inline-block;
            padding: 12px 24px;
            margin: 5px 8px;
            border-radius: var(--border-radius-sm);
            text-decoration: none;
            font-weight: 600;
            transition: var(--transition);
            position: relative;
            overflow: hidden;
            box-shadow: var(--shadow-md);
        }

        .nav-buttons a:first-child {
            background: var(--primary-gradient);
            color: white;
        }

        .nav-buttons a:last-child {
            background: var(--danger-gradient);
            color: white;
        }

        .nav-buttons a:hover {
            transform: translateY(-2px);
            box-shadow: var(--shadow-lg);
        }

        .nav-buttons a::before {
            content: '';
            position: absolute;
            top: 0;
            left: -100%;
            width: 100%;
            height: 100%;
            background: linear-gradient(90deg, transparent, rgba(255,255,255,0.2), transparent);
            transition: left 0.5s;
        }

        .nav-buttons a:hover::before {
            left: 100%;
        }

        .booking-form form {
            flex-grow: 1;
            display: flex;
            flex-direction: column;
            overflow-y: auto;
            padding-right: 5px;
        }

        .booking-form form::-webkit-scrollbar {
            width: 8px;
        }

        .booking-form form::-webkit-scrollbar-track {
            background: rgba(0,0,0,0.05);
            border-radius: 4px;
        }

        .booking-form form::-webkit-scrollbar-thumb {
            background: var(--warning-gradient);
            border-radius: 4px;
        }

        /* Form Groups */
        .form-group {
            margin-bottom: 20px;
            position: relative;
        }

        .form-group label {
            display: block;
            margin-bottom: 8px;
            font-weight: 600;
            color: var(--text-secondary);
            font-size: 14px;
            text-transform: uppercase;
            letter-spacing: 0.5px;
        }

        /* Form Inputs */
        input[type="text"], 
        input[type="tel"], 
        input[type="email"], 
        input[type="number"], 
        select {
            width: 100%;
            padding: 15px 20px;
            border: 2px solid rgba(255, 183, 77, 0.2);
            border-radius: var(--border-radius-sm);
            font-size: 16px;
            background: rgba(255, 255, 255, 0.9);
            backdrop-filter: blur(5px);
            transition: var(--transition);
            box-shadow: var(--shadow-sm);
        }

        input[type="text"]:focus, 
        input[type="tel"]:focus, 
        input[type="email"]:focus, 
        input[type="number"]:focus, 
        select:focus {
            outline: none;
            border-color: #ffb74d;
            box-shadow: 0 0 0 4px rgba(255, 183, 77, 0.1);
            background: white;
            transform: translateY(-1px);
        }

        input:disabled, select:disabled {
            background: rgba(0,0,0,0.05);
            cursor: not-allowed;
            opacity: 0.6;
        }

        input[readonly] {
            background: linear-gradient(135deg, rgba(129, 199, 132, 0.1) 0%, rgba(76, 175, 80, 0.1) 100%);
            border-color: rgba(76, 175, 80, 0.3);
        }

        /* Seat Selection Grid */
        .seats-grid {
            display: grid;
            grid-template-columns: repeat(auto-fill, minmax(45px, 1fr));
            gap: 8px;
            padding: 20px;
            border: 2px solid rgba(255, 183, 77, 0.2);
            border-radius: var(--border-radius-sm);
            background: rgba(255, 255, 255, 0.5);
            backdrop-filter: blur(5px);
            margin: 15px 0;
            box-shadow: inset 0 2px 4px rgba(0,0,0,0.05);
        }

        .seat {
            width: 45px;
            height: 45px;
            display: flex;
            justify-content: center;
            align-items: center;
            border: 2px solid transparent;
            border-radius: var(--border-radius-sm);
            cursor: pointer;
            font-weight: 700;
            font-size: 14px;
            transition: var(--transition);
            position: relative;
            overflow: hidden;
        }

        .seat.available {
            background: linear-gradient(135deg, #e8f5e8 0%, #c8e6c9 100%);
            color: #2e7d32;
            border-color: rgba(46, 125, 50, 0.2);
        }

        .seat.available:hover {
            background: linear-gradient(135deg, #a5d6a7 0%, #81c784 100%);
            transform: translateY(-2px);
            box-shadow: var(--shadow-md);
            border-color: #4caf50;
        }

        .seat.occupied {
            background: linear-gradient(135deg, #ffebee 0%, #ffcdd2 100%);
            color: #c62828;
            cursor: not-allowed;
            opacity: 0.7;
            border-color: rgba(198, 40, 40, 0.2);
        }

        .seat.selected {
            background: var(--primary-gradient);
            color: white;
            transform: scale(1.1);
            box-shadow: var(--shadow-lg);
            border-color: #667eea;
        }

        .seat.selected::after {
            content: '✓';
            position: absolute;
            top: -8px;
            right: -8px;
            width: 20px;
            height: 20px;
            background: #4caf50;
            border-radius: 50%;
            display: flex;
            align-items: center;
            justify-content: center;
            font-size: 12px;
            color: white;
            font-weight: bold;
        }

        .seat.disabled {
            background: #f5f5f5;
            color: #bdbdbd;
            cursor: not-allowed;
            opacity: 0.5;
        }

        /* Submit Button */
        button[type="submit"] {
            background: var(--primary-gradient);
            color: white;
            padding: 18px 35px;
            border: none;
            border-radius: var(--border-radius-sm);
            font-size: 18px;
            font-weight: 700;
            cursor: pointer;
            transition: var(--transition);
            margin-top: 25px;
            align-self: center;
            min-width: 200px;
            text-transform: uppercase;
            letter-spacing: 1px;
            position: relative;
            overflow: hidden;
            box-shadow: var(--shadow-lg);
        }

        button[type="submit"]:hover {
            transform: translateY(-3px);
            box-shadow: var(--shadow-xl);
        }

        button[type="submit"]:active {
            transform: translateY(-1px);
        }

        button[type="submit"]::before {
            content: '';
            position: absolute;
            top: 0;
            left: -100%;
            width: 100%;
            height: 100%;
            background: linear-gradient(90deg, transparent, rgba(255,255,255,0.2), transparent);
            transition: left 0.5s;
        }

        button[type="submit"]:hover::before {
            left: 100%;
        }

        /* Error and Success Messages */
        .error-message, .success-message {
            margin-top: 15px;
            padding: 12px 20px;
            border-radius: var(--border-radius-sm);
            font-weight: 600;
            text-align: center;
            box-shadow: var(--shadow-sm);
        }

        .error-message {
            background: linear-gradient(135deg, rgba(244, 67, 54, 0.1) 0%, rgba(229, 115, 115, 0.1) 100%);
            color: #c62828;
            border: 2px solid rgba(198, 40, 40, 0.2);
        }

        .success-message {
            background: linear-gradient(135deg, rgba(76, 175, 80, 0.1) 0%, rgba(129, 199, 132, 0.1) 100%);
            color: #2e7d32;
            border: 2px solid rgba(46, 125, 50, 0.2);
        }

        /* Responsive Design */
        @media (max-width: 1200px) {
            .container {
                grid-template-columns: 1fr;
                max-width: 800px;
            }
        }

        @media (max-width: 768px) {
            .container {
                width: 98%;
                padding: 15px;
                gap: 15px;
            }
            
            .section {
                padding: 20px;
                min-height: auto;
            }
            
            h2 {
                font-size: 1.25rem;
            }
            
            .nav-buttons a {
                display: block;
                margin: 8px 0;
            }
            
            .seats-grid {
                grid-template-columns: repeat(auto-fill, minmax(40px, 1fr));
                gap: 6px;
                padding: 15px;
            }
            
            .seat {
                width: 40px;
                height: 40px;
                font-size: 12px;
            }
        }

        /* Loading Animation */
        @keyframes pulse {
            0%, 100% { opacity: 1; }
            50% { opacity: 0.5; }
        }

        .loading {
            animation: pulse 2s infinite;
        }

        /* Floating Elements Animation */
        @keyframes bounce {
            0%, 20%, 53%, 80%, 100% { transform: translate3d(0,0,0); }
            40%, 43% { transform: translate3d(0, -8px, 0); }
            70% { transform: translate3d(0, -4px, 0); }
            90% { transform: translate3d(0, -2px, 0); }
        }

        .trip-option:hover {
            animation: bounce 0.6s ease-in-out;
        }

        /* Gradient Text Effect */
        .gradient-text {
            background: var(--primary-gradient);
            -webkit-background-clip: text;
            -webkit-text-fill-color: transparent;
            background-clip: text;
        }

        /* Glass Effect Enhancement */
        .section::after {
            content: '';
            position: absolute;
            top: 0;
            left: 0;
            right: 0;
            bottom: 0;
            background: linear-gradient(45deg, rgba(255,255,255,0.1) 0%, transparent 100%);
            pointer-events: none;
            border-radius: var(--border-radius);
        }
    </style>
</head>
<body>
    <div class="container">
        <div class="section trip-selection">
            <h2><i class="fas fa-route"></i> Select Your Journey</h2>
            <div class="form-group">
                <input type="text" id="trip-search" placeholder="🔍 Search trips by route, car, or time..." onkeyup="filterTrips()">
            </div>
            <div id="select-trip-message">✨ Select a trip to see boarding and drop-off options</div>
            <div id="trip-options-container" class="trip-options-container">
                <?php if (!empty($availableTrips)): ?>
                    <?php foreach ($availableTrips as $trip): ?>
                        <div class="trip-option" data-trip='<?php echo json_encode($trip); ?>'>
                            <div style="display: flex; align-items: center; margin-bottom: 8px;">
                                <i class="fas fa-map-marker-alt" style="color: #4facfe; margin-right: 8px;"></i>
                                <strong><?php echo htmlspecialchars($trip['route_name']); ?></strong>
                            </div>
                            <div style="margin-bottom: 8px;">
                                <i class="fas fa-arrow-right" style="color: #667eea; margin-right: 8px;"></i>
                                From: <strong><?php echo htmlspecialchars($trip['origin_stop_name']); ?></strong>
                                To: <strong><?php echo htmlspecialchars($trip['destination_stop_name']); ?></strong>
                            </div>
                            <div style="display: flex; justify-content: space-between; align-items: center;">
                                <div>
                                    <i class="fas fa-bus" style="color: #f093fb; margin-right: 5px;"></i>
                                    <?php echo htmlspecialchars($trip['car_name']); ?> (<?php echo htmlspecialchars($trip['plate_number']); ?>)
                                </div>
                                <div>
                                    <i class="fas fa-users" style="color: #81c784; margin-right: 5px;"></i>
                                    <?php echo htmlspecialchars($trip['car_capacity']); ?> seats
                                </div>
                            </div>
                            <div style="margin-top: 8px; text-align: right;">
                                <i class="fas fa-clock" style="color: #ffb74d; margin-right: 5px;"></i>
                                <strong><?php echo (new DateTime($trip['scheduled_departure_time']))->format('H:i'); ?></strong>
                            </div>
                        </div>
                    <?php endforeach; ?>
                <?php else: ?>
                    <div style="text-align: center; padding: 40px; color: #718096;">
                        <i class="fas fa-exclamation-circle" style="font-size: 48px; margin-bottom: 15px; color: #ffb74d;"></i>
                        <p>No available trips at the moment.</p>
                    </div>
                <?php endif; ?>
            </div>
            <div id="selected-trip-display" class="selected-trip-display">
                <i class="fas fa-hand-pointer"></i> No trip selected
            </div>
        </div>

        <div class="section trip-details" id="route-details-container">
            <h2><i class="fas fa-map-signs"></i> Journey Details</h2>
            <div id="route-stops-display">
                <p class="placeholder-text">
                    <i class="fas fa-info-circle" style="font-size: 32px; margin-bottom: 15px; display: block;"></i>
                    Select a trip to unveil its full route! You'll see all scheduled stops
                    with their estimated <strong>arrival and departure times</strong>.
                </p>
            </div>
            <div class="nav-buttons">
                <a href="view_response.php">
                    <i class="fas fa-ticket-alt"></i> My Tickets
                </a>
                <a href="#" onclick="confirmLogout()">
                    <i class="fas fa-sign-out-alt"></i> Logout
                </a>
            </div>

            <script>
                function confirmLogout() {
                    if (confirm("Are you sure you want to log out?")) {
                        window.location.href = "logout.php";
                    }
                }
            </script>
        </div>

        <div class="section booking-form">
            <h2><i class="fas fa-credit-card"></i> Complete Your Booking</h2>
            <form action="dashboard.php" method="POST">
                <input type="hidden" id="trip_id_hidden" name="trip_id" value="" />
                <input type="hidden" id="car_capacity_hidden" name="car_capacity" value="" />
                <input type="hidden" id="route_id_hidden" name="route_id" value="" />
                <input type="hidden" id="plate_number_hidden" name="plate_number_hidden" value="" />
                <input type="hidden" id="departure_time_hidden" name="departure_time_hidden" value="" />
                
                <div class="form-group">
                    <label for="full_name"><i class="fas fa-user"></i> Full Name</label>
                    <input type="text" id="full_name" name="full_name" required value="<?php echo htmlspecialchars($_POST['full_name'] ?? ''); ?>" placeholder="Enter your full name">
                </div>
                
                <div class="form-group">
                    <label for="phone"><i class="fas fa-phone"></i> Phone Number</label>
                    <input
    type="tel"
    id="phone"
    name="phone"
    required
    pattern="^((078|079|072|073)\d{7}|\+250(78|79|72|73)\d{7})$"
    title="Phone number must be: 0781234567 OR +250781234567"
    value="<?php echo htmlspecialchars($_POST['phone'] ?? ''); ?>"
    placeholder="e.g., 0781234567 or +250781234567"
>
                </div>
                
                <div class="form-group">
                    <label for="boarding_stop_id"><i class="fas fa-map-marker-alt"></i> Boarding Stop</label>
                    <select id="boarding_stop_id" name="boarding_stop_id" required disabled>
                        <option value="">Select Boarding Stop</option>
                    </select>
                </div>
                
                <div class="form-group">
                    <label for="dropoff_stop_id"><i class="fas fa-map-marker-alt"></i> Drop-off Stop</label>
                    <select id="dropoff_stop_id" name="dropoff_stop_id" required disabled>
                        <option value="">Select Drop-off Stop</option>
                    </select>
                </div>
                
                <div class="form-group">
                    <label for="seat_number"><i class="fas fa-chair"></i> Select Your Seat</label>
                    <div id="seats-grid" class="seats-grid">
                        <p style="grid-column: 1 / -1; text-align: center; color: #718096; margin: 20px 0;">
                            <i class="fas fa-arrow-up"></i> Select stops above to choose your seat
                        </p>
                    </div>
                    <input type="hidden" id="seat_number" name="seat_number" required>
                </div>
                
                <div class="form-group">
                    <label for="ticket_price"><i class="fas fa-money-bill-wave"></i> Ticket Price</label>
                    <input type="text" id="ticket_price" name="ticket_price" readonly value="<?php echo htmlspecialchars($_POST['ticket_price'] ?? ''); ?>" placeholder="Price will be calculated">
                </div>
                
                <button type="submit">
                    <i class="fas fa-paper-plane"></i> Book My Journey
                </button>
                
                <?php if (!empty($error)): ?>
                    <div class="error-message">
                        <i class="fas fa-exclamation-triangle"></i> <?php echo $error; ?>
                    </div>
                <?php endif; ?>
                <?php if (!empty($message)): ?>
                    <div class="success-message">
                        <i class="fas fa-check-circle"></i> <?php echo $message; ?>
                    </div>
                <?php endif; ?>
            </form>
        </div>
    </div>

    <script>
    // --- Global Variables ---
    let currentSelectedTrip = null;
    let tripRouteStops = [];
    let tripStopTimes = {}; // Object to store all stop times for the selected trip

    // --- DOM Element References ---
    const tripSearchInput = document.getElementById('trip-search');
    const tripOptionsContainer = document.getElementById('trip-options-container');
    const selectedTripDisplay = document.getElementById('selected-trip-display');
    const selectTripMessage = document.getElementById('select-trip-message');

    const routeDetailsContainer = document.getElementById('route-details-container');
    const routeStopsDisplay = document.getElementById('route-stops-display');

    const tripIdHidden = document.getElementById('trip_id_hidden');
    const carCapacityHidden = document.getElementById('car_capacity_hidden');
    const routeIdHidden = document.getElementById('route_id_hidden');
    const plateNumberHidden = document.getElementById('plate_number_hidden');
    const departureTimeHidden = document.getElementById('departure_time_hidden');

    const fullNameInput = document.getElementById('full_name');
    const phoneInput = document.getElementById('phone');
    const boardingStopSelect = document.getElementById('boarding_stop_id');
    const dropoffStopSelect = document.getElementById('dropoff_stop_id');
    const seatsGrid = document.getElementById('seats-grid');
    const seatNumberInput = document.getElementById('seat_number');
    const priceInput = document.getElementById('ticket_price');

    // --- Helper Functions ---

    /**
     * Resets a select element to its default state.
     * @param {HTMLSelectElement} selectElement
     * @param {string} defaultText
     */
    function resetSelect(selectElement, defaultText) {
        selectElement.innerHTML = `<option value="">${defaultText}</option>`;
        selectElement.value = '';
        selectElement.disabled = true;
    }

    /**
     * Populates the seat selection grid.
     * @param {number} capacity - Total car capacity.
     * @param {number[]} occupiedSeats - Array of occupied seat numbers.
     */
    function populateSeatSelect(capacity, occupiedSeats) {
        seatsGrid.innerHTML = '';
        seatNumberInput.value = '';

        if (capacity === 0) {
            seatsGrid.innerHTML = '<p style="grid-column: 1 / -1; text-align: center; color: #e57373;"><i class="fas fa-times-circle"></i> Car capacity is 0</p>';
            return;
        }

        for (let i = 1; i <= capacity; i++) {
            const seatDiv = document.createElement('div');
            seatDiv.classList.add('seat');
            seatDiv.textContent = i;
            seatDiv.dataset.seatNumber = i;

            if (occupiedSeats.includes(i)) {
                seatDiv.classList.add('occupied');
                seatDiv.title = 'Occupied for selected segment';
            } else {
                seatDiv.classList.add('available');
                seatDiv.addEventListener('click', () => {
                    const currentlySelected = seatsGrid.querySelector('.seat.selected');
                    if (currentlySelected) {
                        currentlySelected.classList.remove('selected');
                    }
                    seatDiv.classList.add('selected');
                    seatNumberInput.value = i;
                });
            }
            seatsGrid.appendChild(seatDiv);
        }
    }

    /**
     * Enhanced scroll detection and indicator management
     */
    function updateScrollIndicator() {
        const container = tripOptionsContainer;
        const visibleTrips = Array.from(container.querySelectorAll('.trip-option:not([style*="display: none"])'));
        
        // Calculate if scrolling is needed
        const needsScrolling = container.scrollHeight > container.clientHeight;
        const hasMultipleTrips = visibleTrips.length > 4;
        
        if (!needsScrolling || !hasMultipleTrips) {
            container.classList.remove('has-more-trips');
            return;
        }
        
        // More precise scroll detection
        const scrollTop = Math.round(container.scrollTop);
        const scrollHeight = container.scrollHeight;
        const clientHeight = container.clientHeight;
        
        // Calculate if we're at the bottom with better precision
        const maxScrollTop = scrollHeight - clientHeight;
        const isAtBottom = scrollTop >= maxScrollTop - 5; // 5px tolerance
        
        if (isAtBottom) {
            container.classList.remove('has-more-trips');
        } else {
            container.classList.add('has-more-trips');
        }
    }

    /**
     * Enhanced filtering function with scroll indicator management
     */
    function filterTrips() {
        const searchText = tripSearchInput.value.toLowerCase();
        const tripOptions = tripOptionsContainer.querySelectorAll('.trip-option');
        let visibleCount = 0;
        
        tripOptions.forEach(option => {
            const textContent = option.textContent.toLowerCase();
            if (textContent.includes(searchText)) {
                option.style.display = '';
                visibleCount++;
            } else {
                option.style.display = 'none';
            }
        });
        
        // Reset scroll position when filtering
        if (searchText) {
            tripOptionsContainer.scrollTop = 0;
        }
        
        // Remove existing no results message
        const noResultsMessage = tripOptionsContainer.querySelector('.no-results-message');
        if (noResultsMessage) {
            noResultsMessage.remove();
        }
        
        // Show no results message if needed
        if (visibleCount === 0 && searchText) {
            const noResults = document.createElement('div');
            noResults.className = 'no-results-message';
            noResults.style.cssText = `
                text-align: center; 
                padding: 40px; 
                color: #718096;
                background: rgba(255, 183, 77, 0.1);
                border-radius: var(--border-radius-sm);
                margin: 8px;
            `;
            noResults.innerHTML = `
                <i class="fas fa-search" style="font-size: 48px; margin-bottom: 15px; color: #ffb74d;"></i>
                <p><strong>No trips found</strong></p>
                <p style="font-size: 14px;">Try searching with different keywords</p>
            `;
            tripOptionsContainer.appendChild(noResults);
        }
        
        // Update scroll indicator after DOM changes
        setTimeout(updateScrollIndicator, 50);
    }

    /**
     * Fetches and displays all detailed stops for the selected trip.
     * @param {number} scheduleId - The ID of the daily schedule.
     * @param {string} tripDate - The date of the trip (YYYY-MM-DD).
     */
    async function fetchTripDetails(scheduleId, tripDate) {
        routeStopsDisplay.innerHTML = '<p class="placeholder-text loading"><i class="fas fa-spinner fa-spin" style="font-size: 32px; margin-bottom: 15px; display: block;"></i>Loading journey details...</p>';

        try {
            const response = await fetch(`get_trip_details.php?schedule_id=${scheduleId}&trip_date=${encodeURIComponent(tripDate)}`);

            if (!response.ok) {
                throw new Error(`HTTP error! status: ${response.status}`);
            }

            const data = await response.json();

            if (data.success) {
                const routeStopsTimes = data.details;
                routeStopsDisplay.innerHTML = '';

                if (!routeStopsTimes || routeStopsTimes.length === 0) {
                    routeStopsDisplay.innerHTML = `<p class="placeholder-text"><i class="fas fa-exclamation-triangle" style="font-size: 32px; margin-bottom: 15px; display: block; color: #ffb74d;"></i>No stop times available for this trip. You can still book your ticket!</p>`;
                    tripStopTimes = {};
                    return;
                }

                // Store the stop times in the global variable for later use
                tripStopTimes = routeStopsTimes.reduce((acc, stop) => {
                    acc[stop.stop_id] = {
                        arrival_time: stop.arrival_time,
                        departure_time: stop.departure_time,
                        stop_name: stop.stop_name
                    };
                    return acc;
                }, {});

                const ul = document.createElement('ul');
                routeStopsTimes.forEach(stop => {
                    const li = document.createElement('li');

                    let timeInfo = '';
                    let stopNameText = stop.stop_name;

                    if (stop.stop_id == currentSelectedTrip.origin_stop_id) {
                        stopNameText = `<strong><i class="fas fa-play-circle" style="color: #4caf50;"></i> ${stop.stop_name} (Origin)</strong>`;
                        timeInfo = `<span style="color: #4caf50;"><i class="fas fa-clock"></i> Departure: ${stop.departure_time}</span>`;
                    } else if (stop.stop_id == currentSelectedTrip.destination_stop_id) {
                        stopNameText = `<strong><i class="fas fa-stop-circle" style="color: #f44336;"></i> ${stop.stop_name} (Destination)</strong>`;
                        timeInfo = `<span style="color: #f44336;"><i class="fas fa-clock"></i> Arrival: ${stop.arrival_time}</span>`;
                    } else {
                        stopNameText = `<i class="fas fa-map-pin" style="color: #2196f3;"></i> ${stop.stop_name}`;
                        timeInfo = `<div style="font-size: 12px; color: #666;"><i class="fas fa-arrow-down"></i> ${stop.arrival_time} | <i class="fas fa-arrow-up"></i> ${stop.departure_time}</div>`;
                    }

                    li.innerHTML = `<div>${stopNameText}</div><div>${timeInfo}</div>`;
                    ul.appendChild(li);
                });
                routeStopsDisplay.appendChild(ul);

            } else {
                console.error('Server error:', data.message);
                routeStopsDisplay.innerHTML = `<p class="placeholder-text" style="color: orange;"><i class="fas fa-info-circle" style="font-size: 32px; margin-bottom: 15px; display: block;"></i>Journey details not available, but you can still book your ticket!</p>`;
                tripStopTimes = {};
            }
        } catch (error) {
            console.error('Failed to fetch trip details:', error);
            routeStopsDisplay.innerHTML = `<p class="placeholder-text" style="color: orange;"><i class="fas fa-info-circle" style="font-size: 32px; margin-bottom: 15px; display: block;"></i>Journey details not available, but you can still book your ticket!</p>`;
            tripStopTimes = {};
        }
    }

    /**
     * Updated fetchBoardingDropoffStops function to handle final destination properly
     * @param {number} routeId
     * @param {number} originStopId - To pre-select or highlight
     * @param {number} destinationStopId - To pre-select or highlight
     */
    async function fetchBoardingDropoffStops(routeId, originStopId, destinationStopId) {
        resetSelect(boardingStopSelect, '⏳ Loading Stops...');
        resetSelect(dropoffStopSelect, '⏳ Loading Stops...');
        seatsGrid.innerHTML = '<p style="grid-column: 1 / -1; text-align: center; color: #718096; margin: 20px 0;"><i class="fas fa-arrow-up"></i> Select stops above to choose your seat</p>';
        seatNumberInput.value = '';
        priceInput.value = '';

        // Clear any existing warning messages
        const existingWarnings = document.querySelectorAll('.passed-stops-warning');
        existingWarnings.forEach(warning => warning.remove());

        try {
            const tripId = tripIdHidden.value;
            const plateNumber = plateNumberHidden.value;
            const departureTime = departureTimeHidden.value;
            
            const response = await fetch(`get_route_stops_for_trip.php?route_id=${routeId}&trip_id=${tripId}&departure_time=${encodeURIComponent(departureTime)}&plate_number=${encodeURIComponent(plateNumber)}`);
            const data = await response.json();
            
            console.log('Data received from get_route_stops_for_trip.php:', data);

            if (data.success) {
                tripRouteStops = data.route_stops;

                // Handle case when car has reached final destination
                if (data.car_at_final_destination) {
                    const warningDiv = document.createElement('div');
                    warningDiv.className = 'passed-stops-warning';
                    warningDiv.style.cssText = `
                        background: linear-gradient(135deg, rgba(244, 67, 54, 0.1) 0%, rgba(229, 115, 115, 0.1) 100%);
                        border: 2px solid rgba(244, 67, 54, 0.3);
                        border-radius: 8px;
                        padding: 15px 20px;
                        margin-bottom: 20px;
                        text-align: center;
                        color: #d32f2f;
                        font-weight: 600;
                    `;
                    warningDiv.innerHTML = `
                        <i class="fas fa-flag-checkered" style="margin-right: 8px; font-size: 18px;"></i>
                        <div style="margin-bottom: 8px;">
                            <strong>Trip Completed!</strong>
                        </div>
                        <div style="font-size: 14px;">
                            This bus has reached its final destination <strong>${data.last_passed_stop_name}</strong>.<br>
                            Booking will be available again after midnight (00:00).
                        </div>
                    `;
                    
                    boardingStopSelect.parentElement.insertBefore(warningDiv, boardingStopSelect.parentElement.firstChild);

                    boardingStopSelect.innerHTML = '<option value="">Trip Completed - No stops available</option>';
                    boardingStopSelect.disabled = true;
                    dropoffStopSelect.innerHTML = '<option value="">Trip Completed - No stops available</option>';
                    dropoffStopSelect.disabled = true;
                    
                    seatsGrid.innerHTML = `
                        <div style="grid-column: 1 / -1; text-align: center; color: #d32f2f; padding: 30px; background: rgba(244, 67, 54, 0.1); border-radius: 8px; border: 2px solid rgba(244, 67, 54, 0.2);">
                            <i class="fas fa-flag-checkered" style="font-size: 48px; margin-bottom: 15px; display: block;"></i>
                            <strong>Trip Completed</strong><br>
                            <span style="font-size: 14px;">This bus has finished its route for today.</span>
                        </div>
                    `;
                    
                    return;
                }

                // Check if car has passed some stops and show warning
                if (data.last_passed_stop_name && !data.car_at_final_destination) {
                    const warningDiv = document.createElement('div');
                    warningDiv.className = 'passed-stops-warning';
                    warningDiv.style.cssText = `
                        background: linear-gradient(135deg, rgba(255, 152, 0, 0.1) 0%, rgba(255, 193, 7, 0.1) 100%);
                        border: 2px solid rgba(255, 152, 0, 0.3);
                        border-radius: 8px;
                        padding: 12px 16px;
                        margin-bottom: 15px;
                        text-align: center;
                        color: #ef6c00;
                        font-weight: 600;
                    `;
                    warningDiv.innerHTML = `
                        <i class="fas fa-exclamation-triangle" style="margin-right: 8px;"></i>
                        Car has dropped passengers at <strong>${data.last_passed_stop_name}</strong> and earlier stops. 
                        Only upcoming stops are available for booking.
                    `;
                    
                    boardingStopSelect.parentElement.insertBefore(warningDiv, boardingStopSelect.parentElement.firstChild);
                }

                // Populate Boarding Stop (only available stops)
                if (tripRouteStops.length === 0) {
                    boardingStopSelect.innerHTML = '<option value="">No upcoming stops available</option>';
                    boardingStopSelect.disabled = true;
                } else {
                    boardingStopSelect.innerHTML = '<option value="">Select Boarding Stop</option>';
                    
                    tripRouteStops.forEach(stop => {
                        const option = document.createElement('option');
                        option.value = stop.stop_id;
                        option.textContent = stop.stop_name;
                        boardingStopSelect.appendChild(option);
                    });
                    boardingStopSelect.disabled = false;
                    
                    if (data.last_passed_stop_name && tripRouteStops.length > 0) {
                        boardingStopSelect.value = tripRouteStops[0].stop_id;
                    }
                }

                // Populate Drop-off Stop (only available stops)
                dropoffStopSelect.innerHTML = '<option value="">Select Drop-off Stop</option>';
                if (tripRouteStops.length === 0) {
                    dropoffStopSelect.innerHTML = '<option value="">No upcoming stops available</option>';
                    dropoffStopSelect.disabled = true;
                } else {
                    tripRouteStops.forEach(stop => {
                        const option = document.createElement('option');
                        option.value = stop.stop_id;
                        option.textContent = stop.stop_name;
                        dropoffStopSelect.appendChild(option);
                    });
                    dropoffStopSelect.disabled = false;
                }

                // Only attempt to pre-select if the stops are still available
                const availableStopIds = tripRouteStops.map(s => s.stop_id);
                if (availableStopIds.includes(originStopId)) {
                    boardingStopSelect.value = originStopId;
                }
                if (availableStopIds.includes(destinationStopId)) {
                    dropoffStopSelect.value = destinationStopId;
                }

                if (data.last_passed_stop_name && tripRouteStops.length > 1 && boardingStopSelect.value) {
                    dropoffStopSelect.value = tripRouteStops[tripRouteStops.length - 1].stop_id;
                }

                updateSeatsAndPrice();

            } else {
                resetSelect(boardingStopSelect, 'Error loading stops');
                resetSelect(dropoffStopSelect, 'Error loading stops');
                console.error('Error fetching route stops:', data.error);
                
                const errorDiv = document.createElement('div');
                errorDiv.className = 'passed-stops-warning';
                errorDiv.style.cssText = `
                    background: rgba(244, 67, 54, 0.1);
                    border: 2px solid rgba(244, 67, 54, 0.3);
                    border-radius: 8px;
                    padding: 12px 16px;
                    margin-bottom: 15px;
                    text-align: center;
                    color: #d32f2f;
                    font-weight: 600;
                `;
                errorDiv.innerHTML = `
                    <i class="fas fa-exclamation-circle" style="margin-right: 8px;"></i>
                    Error loading stops: ${data.error}
                `;
                
                boardingStopSelect.parentElement.insertBefore(errorDiv, boardingStopSelect.parentElement.firstChild);
            }
        } catch (error) {
            resetSelect(boardingStopSelect, 'Network Error');
            resetSelect(dropoffStopSelect, 'Network Error');
            console.error('Network error fetching route stops:', error);
            
            const errorDiv = document.createElement('div');
            errorDiv.className = 'passed-stops-warning';
            errorDiv.style.cssText = `
                background: rgba(244, 67, 54, 0.1);
                border: 2px solid rgba(244, 67, 54, 0.3);
                border-radius: 8px;
                padding: 12px 16px;
                margin-bottom: 15px;
                text-align: center;
                color: #d32f2f;
                font-weight: 600;
            `;
            errorDiv.innerHTML = `
                <i class="fas fa-wifi" style="margin-right: 8px;"></i>
                Network error loading stops. Please check your connection and try again.
            `;
            
            boardingStopSelect.parentElement.insertBefore(errorDiv, boardingStopSelect.parentElement.firstChild);
        }
    }

    /**
     * Updates available seats and ticket price based on selected boarding/drop-off stops.
     */
    async function updateSeatsAndPrice() {
        const boardingStopId = parseInt(boardingStopSelect.value);
        const dropoffStopId = parseInt(dropoffStopSelect.value);

        if (!currentSelectedTrip || isNaN(boardingStopId) || isNaN(dropoffStopId)) {
            const carCapacity = parseInt(carCapacityHidden.value) || 0;
            populateSeatSelect(carCapacity, []);
            priceInput.value = '';
            return;
        }

        const scheduleId = tripIdHidden.value;
        const routeId = routeIdHidden.value;
        const carCapacity = parseInt(carCapacityHidden.value) || 0;
        const fullDepartureTime = currentSelectedTrip.scheduled_departure_time;
        const tripDate = fullDepartureTime.split(' ')[0];

        const boardingStopOrder = tripRouteStops.find(s => s.stop_id === boardingStopId)?.stop_order;
        const dropoffStopOrder = tripRouteStops.find(s => s.stop_id === dropoffStopId)?.stop_order;

        if (boardingStopOrder === undefined || dropoffStopOrder === undefined || boardingStopOrder >= dropoffStopOrder) {
            populateSeatSelect(carCapacity, []);
            priceInput.value = '';
            seatsGrid.innerHTML = '<p style="grid-column: 1 / -1; text-align: center; color: #e57343; margin: 20px 0;"><i class="fas fa-exclamation-triangle"></i> Invalid stop selection. Boarding stop must be before drop-off stop.</p>';
            return;
        }

        let occupiedSeats = [];
        let useSimpleSeatDisplay = false;

        try {
            const responseSeats = await fetch(`get_available_seats_for_segment.php?schedule_id=${scheduleId}&boarding_stop_order=${boardingStopOrder}&dropoff_stop_order=${dropoffStopOrder}&trip_date=${encodeURIComponent(tripDate)}`);
            const dataSeats = await responseSeats.json();

            if (dataSeats.success) {
                occupiedSeats = dataSeats.occupied_seats;
            } else {
                console.warn('Seat availability check failed, showing all seats as available:', dataSeats.error);
                useSimpleSeatDisplay = true;
                occupiedSeats = [];
            }
        } catch (error) {
            console.warn('Network error checking seat availability, showing all seats as available:', error);
            useSimpleSeatDisplay = true;
            occupiedSeats = [];
        }

        populateSeatSelect(carCapacity, occupiedSeats);
        
        if (useSimpleSeatDisplay) {
            const notice = document.createElement('p');
            notice.style.cssText = 'grid-column: 1 / -1; text-align: center; color: #ff9800; margin: 10px 0; font-size: 12px;';
            notice.innerHTML = '<i class="fas fa-info-circle"></i> Live seat availability not available. All seats shown as available.';
            seatsGrid.insertBefore(notice, seatsGrid.firstChild);
        }

        // Get ticket price
        try {
            const responsePrice = await fetch(`get_price_for_segment.php?route_id=${routeId}&start_stop_id=${boardingStopId}&end_stop_id=${dropoffStopId}`);
            const dataPrice = await responsePrice.json();

            if (dataPrice.success) {
                priceInput.value = parseFloat(dataPrice.price).toFixed(2);
            } else {
                console.error('Error fetching ticket price:', dataPrice.error);
                priceInput.value = '0.00';
            }
        } catch (error) {
            console.error('Network error fetching ticket price:', error);
            priceInput.value = '0.00';
        }
    }

    // --- Event Listeners and Initial Load ---
    document.addEventListener('DOMContentLoaded', () => {
        // Improved scroll event handler with debouncing
        let scrollTimeout;
        tripOptionsContainer.addEventListener('scroll', function() {
            // Clear previous timeout
            clearTimeout(scrollTimeout);
            
            // Set new timeout for better performance
            scrollTimeout = setTimeout(updateScrollIndicator, 50);
        });

        // Enhanced search with debouncing
        let searchTimeout;
        tripSearchInput.addEventListener('input', function() {
            clearTimeout(searchTimeout);
            searchTimeout = setTimeout(filterTrips, 300);
        });

        // Add keyboard navigation
        let selectedTripIndex = -1;
        const allTripOptions = () => Array.from(tripOptionsContainer.querySelectorAll('.trip-option:not([style*="display: none"])'));
        
        tripSearchInput.addEventListener('keydown', function(e) {
            const visibleTrips = allTripOptions();
            
            if (e.key === 'ArrowDown') {
                e.preventDefault();
                selectedTripIndex = Math.min(selectedTripIndex + 1, visibleTrips.length - 1);
                highlightTrip(visibleTrips[selectedTripIndex]);
            } else if (e.key === 'ArrowUp') {
                e.preventDefault();
                selectedTripIndex = Math.max(selectedTripIndex - 1, -1);
                if (selectedTripIndex >= 0) {
                    highlightTrip(visibleTrips[selectedTripIndex]);
                } else {
                    clearHighlight();
                }
            } else if (e.key === 'Enter' && selectedTripIndex >= 0) {
                e.preventDefault();
                visibleTrips[selectedTripIndex].click();
            }
        });
        
        function highlightTrip(tripElement) {
            clearHighlight();
            if (tripElement) {
                tripElement.style.outline = '2px solid #4facfe';
                tripElement.style.outlineOffset = '2px';
                
                tripElement.scrollIntoView({
                    behavior: 'smooth',
                    block: 'nearest'
                });
            }
        }
        
        function clearHighlight() {
            allTripOptions().forEach(trip => {
                trip.style.outline = '';
                trip.style.outlineOffset = '';
            });
        }
        
        tripSearchInput.addEventListener('input', function() {
            selectedTripIndex = -1;
            clearHighlight();
        });

        // Add smooth scrolling
        tripOptionsContainer.style.scrollBehavior = 'smooth';

        // Form validation
        const form = document.querySelector('form');
        if (form) {
            form.addEventListener('submit', function(event) {
                const phoneInput = document.getElementById('phone');
                const phoneRegex = new RegExp("/^((078|079|072|073)\d{7}|\+250(78|79|72|73)\d{7})$/");

                if (!phoneRegex.test(phoneInput.value)) {
                    event.preventDefault();
                    alert("Please enter a valid 10-digit phone number that starts with 078, 079, 072, 073 or +250.");
                    phoneInput.focus();
                    return;
                }

                if (!currentSelectedTrip) {
                    event.preventDefault();
                    alert("Please select a trip first.");
                    return;
                }

                if (!boardingStopSelect.value || !dropoffStopSelect.value) {
                    event.preventDefault();
                    alert("Please select both boarding and drop-off stops.");
                    return;
                }

                if (!seatNumberInput.value) {
                    event.preventDefault();
                    alert("Please select a seat.");
                    return;
                }

                console.log("Form validation passed. Booking will proceed.");
            });
        }

        // Trip selection event listener
        tripOptionsContainer.addEventListener('click', (event) => {
            const tripOptionDiv = event.target.closest('.trip-option');
            if (tripOptionDiv) {
                document.querySelectorAll('.trip-option.selected').forEach(el => el.classList.remove('selected'));
                tripOptionDiv.classList.add('selected');

                currentSelectedTrip = JSON.parse(tripOptionDiv.dataset.trip);
                selectedTripDisplay.innerHTML = `<i class="fas fa-check-circle"></i> Selected: ${currentSelectedTrip.route_name} | Car: ${currentSelectedTrip.plate_number} | Departs: ${new Date(currentSelectedTrip.scheduled_departure_time).toLocaleTimeString([], { hour: '2-digit', minute: '2-digit' })}`;
                selectTripMessage.style.display = 'none';

                // Set hidden form values
                tripIdHidden.value = currentSelectedTrip.schedule_id;
                carCapacityHidden.value = currentSelectedTrip.car_capacity;
                routeIdHidden.value = currentSelectedTrip.route_id;
                plateNumberHidden.value = currentSelectedTrip.plate_number;
                
                // Set departure time
                const departureDateTime = new Date(currentSelectedTrip.scheduled_departure_time);
                departureTimeHidden.value = departureDateTime.toISOString().slice(0, 19).replace('T', ' ');

                console.log('Trip selected with values:', {
                    trip_id: currentSelectedTrip.schedule_id,
                    route_id: currentSelectedTrip.route_id,
                    plate_number: currentSelectedTrip.plate_number,
                    departure_time: departureTimeHidden.value,
                    car_capacity: currentSelectedTrip.car_capacity
                });

                // Clear search and reset scroll
                tripSearchInput.value = '';
                filterTrips();
                
                // Scroll selected trip into view
                tripOptionDiv.scrollIntoView({
                    behavior: 'smooth',
                    block: 'center'
                });

                const fullDepartureTime = currentSelectedTrip.scheduled_departure_time;
                const tripDate = fullDepartureTime.split(' ')[0];
                
                // Fetch trip details
                fetchTripDetails(currentSelectedTrip.schedule_id, tripDate);

                // Fetch boarding/dropoff stops
                fetchBoardingDropoffStops(
                    currentSelectedTrip.route_id, 
                    currentSelectedTrip.origin_stop_id, 
                    currentSelectedTrip.destination_stop_id
                );

                // Clear form inputs
                fullNameInput.value = '';
                phoneInput.value = '';
            }
        });

        // Event listeners for boarding/drop-off stop selection
        boardingStopSelect.addEventListener('change', updateSeatsAndPrice);
        dropoffStopSelect.addEventListener('change', updateSeatsAndPrice);

        // Initial state
        resetSelect(boardingStopSelect, 'Select a trip first');
        resetSelect(dropoffStopSelect, 'Select a trip first');
        seatsGrid.innerHTML = '<p style="grid-column: 1 / -1; text-align: center; color: #718096; margin: 20px 0;"><i class="fas fa-info-circle"></i> Select a trip and stops to choose a seat.</p>';
        priceInput.value = '';

        // Initial scroll indicator setup
        setTimeout(updateScrollIndicator, 100);

        // Handle window resize events
        let resizeTimeout;
        window.addEventListener('resize', function() {
            clearTimeout(resizeTimeout);
            resizeTimeout = setTimeout(updateScrollIndicator, 100);
        });

        // Handle dynamic content changes (if trips are loaded via AJAX)
        const observer = new MutationObserver(function(mutations) {
            mutations.forEach(function(mutation) {
                if (mutation.type === 'childList' && mutation.target === tripOptionsContainer) {
                    setTimeout(updateScrollIndicator, 50);
                }
            });
        });
        observer.observe(tripOptionsContainer, { childList: true });

        console.log('Enhanced trip scrolling and filtering initialized');
        console.log('Initial visible trips:', Array.from(tripOptionsContainer.querySelectorAll('.trip-option:not([style*="display: none"])')).length);
    });

    function setupScrollIndicator() {
        const container = tripOptionsContainer;
        
        if (!container) return;
        
        // Enhanced scroll handler with proper threshold detection
        container.addEventListener('scroll', function() {
            const scrollTop = Math.ceil(container.scrollTop);
            const scrollHeight = container.scrollHeight;
            const clientHeight = container.clientHeight;
            
            // More accurate bottom detection
            const scrollBottom = scrollTop + clientHeight;
            const isAtBottom = scrollBottom >= scrollHeight - 1; // 1px tolerance
            
            // Debug logging (remove in production)
            console.log(`Scroll: ${scrollTop}, Height: ${scrollHeight}, Client: ${clientHeight}, Bottom: ${scrollBottom}, At bottom: ${isAtBottom}`);
            
            if (isAtBottom) {
                container.classList.remove('has-more-trips');
                console.log('Removed scroll indicator - at bottom');
            } else if (scrollHeight > clientHeight) {
                container.classList.add('has-more-trips');
                console.log('Added scroll indicator - not at bottom');
            }
        });
        
        // Initial check
        setTimeout(() => {
            const scrollHeight = container.scrollHeight;
            const clientHeight = container.clientHeight;
            
            if (scrollHeight > clientHeight) {
                container.classList.add('has-more-trips');
                console.log('Initial scroll indicator added');
            }
        }, 100);
    }

    // Initialize the enhanced scroll indicator
    document.addEventListener('DOMContentLoaded', setupScrollIndicator);
</script>

<script>
    // Add this to your existing script, after the form submission handler

// Fix for post-booking UI state
function resetUIAfterBooking() {
    // Reset all form elements to initial state
    currentSelectedTrip = null;
    tripRouteStops = [];
    tripStopTimes = {};
    
    // Clear all form inputs
    document.getElementById('full_name').value = '';
    document.getElementById('phone').value = '';
    
    // Reset trip selection display
    selectedTripDisplay.innerHTML = '<i class="fas fa-hand-pointer"></i> No trip selected';
    selectTripMessage.style.display = 'block';
    
    // Clear selected trip highlight
    document.querySelectorAll('.trip-option.selected').forEach(el => {
        el.classList.remove('selected');
    });
    
    // Reset route details
    routeStopsDisplay.innerHTML = `
        <p class="placeholder-text">
            <i class="fas fa-info-circle" style="font-size: 32px; margin-bottom: 15px; display: block;"></i>
            Select a trip to unveil its full route! You'll see all scheduled stops
            with their estimated <strong>arrival and departure times</strong>.
        </p>
    `;
    
    // Reset form selects and inputs
    resetSelect(boardingStopSelect, 'Select a trip first');
    resetSelect(dropoffStopSelect, 'Select a trip first');
    
    // Reset seats display
    seatsGrid.innerHTML = '<p style="grid-column: 1 / -1; text-align: center; color: #718096; margin: 20px 0;"><i class="fas fa-info-circle"></i> Select a trip and stops to choose a seat.</p>';
    
    // Clear hidden form values
    tripIdHidden.value = '';
    carCapacityHidden.value = '';
    routeIdHidden.value = '';
    plateNumberHidden.value = '';
    departureTimeHidden.value = '';
    seatNumberInput.value = '';
    priceInput.value = '';
    
    // Clear any warning messages
    const existingWarnings = document.querySelectorAll('.passed-stops-warning');
    existingWarnings.forEach(warning => warning.remove());
    
    // Reset search
    tripSearchInput.value = '';
    filterTrips();
    
    // Force layout recalculation
    requestAnimationFrame(() => {
        updateScrollIndicator();
        
        // Trigger a reflow to fix any layout issues
        const container = document.querySelector('.container');
        if (container) {
            const display = container.style.display;
            container.style.display = 'none';
            container.offsetHeight; // Trigger reflow
            container.style.display = display || 'grid';
        }
        
        // Ensure all sections are properly sized
        document.querySelectorAll('.section').forEach(section => {
            section.style.minHeight = '550px';
        });
    });
}

// Enhanced form submission handler with UI reset
document.addEventListener('DOMContentLoaded', () => {
    const form = document.querySelector('form');
    if (form) {
        form.addEventListener('submit', function(event) {
            const phoneInput = document.getElementById('phone');
            const phoneValue = phoneInput.value.trim();

            // Updated regex to match Rwanda phone formats correctly
            const validPhoneRegex = /^((078|079|072|073)\d{7}|\+250(78|79|72|73)\d{7})$/;

            if (!validPhoneRegex.test(phoneValue)) {
                event.preventDefault();
                alert("Please enter a valid Rwanda phone number:\n• Local: 078/079/072/073 + 7 digits (e.g., 0781234567)\n• International: +250 + 78/79/72/73 + 7 digits (e.g., +250781234567)");
                phoneInput.focus();
                return;
            }

            // Rest of validation...
            if (!currentSelectedTrip) {
                event.preventDefault();
                alert("Please select a trip first.");
                return;
            }

            if (!boardingStopSelect.value || !dropoffStopSelect.value) {
                event.preventDefault();
                alert("Please select both boarding and drop-off stops.");
                return;
            }

            if (!seatNumberInput.value) {
                event.preventDefault();
                alert("Please select a seat.");
                return;
            }

            console.log("Form validation passed. Booking will proceed.");
        });
    }
});
        
        // Also handle successful booking response
        // Check if there's a success message from PHP
        window.addEventListener('load', () => {
            // Small delay to ensure all DOM is ready
            setTimeout(() => {
                // Check for success/error alerts that might have been shown
                const hasAlert = window.performance.getEntriesByType('navigation')[0].type === 'reload' ||
                                document.referrer.includes('dashboard.php');
                
                if (hasAlert || document.querySelector('.success-message, .error-message')) {
                    resetUIAfterBooking();
                }
                
                // Force a complete layout recalculation
                updateScrollIndicator();
                
                // Ensure container maintains proper grid layout
                const container = document.querySelector('.container');
                if (container) {
                    container.style.display = 'grid';
                    container.style.gridTemplateColumns = 'repeat(2, 1fr)';
                    
                    // On mobile, switch to single column
                    if (window.innerWidth <= 1200) {
                        container.style.gridTemplateColumns = '1fr';
                    }
                }
            }, 100);
        });
   

// Additional CSS fixes to prevent layout issues
const style = document.createElement('style');
style.textContent = `
    /* Ensure container maintains layout after form submission */
    .container {
        display: grid !important;
        grid-template-columns: repeat(2, 1fr) !important;
        gap: 25px !important;
        align-items: stretch !important;
    }
    
    /* Booking form spans full width */
    .booking-form {
        grid-column: 1 / -1 !important;
    }
    
    /* Ensure sections maintain minimum height */
    .section {
        min-height: 550px !important;
        display: flex !important;
        flex-direction: column !important;
    }
    
    /* Prevent form from collapsing */
    .booking-form form {
        flex-grow: 1 !important;
        display: flex !important;
        flex-direction: column !important;
    }
    
    /* Responsive fixes */
    @media (max-width: 1200px) {
        .container {
            grid-template-columns: 1fr !important;
        }
    }
    
    /* Fix for potential backdrop-filter issues after form submission */
    .section {
        background: rgba(255, 255, 255, 0.95) !important;
        backdrop-filter: blur(10px) !important;
        -webkit-backdrop-filter: blur(10px) !important;
    }
    
    /* Ensure proper scrolling behavior is maintained */
    .trip-options-container {
        max-height: 400px !important;
        overflow-y: auto !important;
    }
`;
document.head.appendChild(style);
</script>

<script>
// Critical fix for post-form-submission UI collapse
document.addEventListener('DOMContentLoaded', function() {
    console.log('Starting complete UI restoration...');
    
    // Function to restore the complete page structure
    function restoreCompleteLayout() {
        console.log('Restoring complete layout...');
        
        // 1. Fix body styling (most critical)
        document.body.style.cssText = `
            font-family: 'Segoe UI', system-ui, -apple-system, sans-serif !important;
            margin: 0 !important;
            padding: 0 !important;
            min-height: 100vh !important;
            background: linear-gradient(135deg, #667eea 0%, #764ba2 50%, #f093fb 100%) !important;
            background-attachment: fixed !important;
            display: flex !important;
            justify-content: center !important;
            align-items: center !important;
            position: relative !important;
            overflow-x: hidden !important;
        `;
        
        // 2. Restore container styling
        const container = document.querySelector('.container');
        if (container) {
            container.style.cssText = `
                position: relative !important;
                z-index: 1 !important;
                max-width: 1400px !important;
                width: 95% !important;
                margin: 20px auto !important;
                background: rgba(255, 255, 255, 0.15) !important;
                backdrop-filter: blur(20px) !important;
                -webkit-backdrop-filter: blur(20px) !important;
                border: 1px solid rgba(255, 255, 255, 0.2) !important;
                border-radius: 16px !important;
                box-shadow: 0 20px 40px rgba(0,0,0,0.2) !important;
                padding: 30px !important;
                display: grid !important;
                grid-template-columns: ${window.innerWidth <= 1200 ? '1fr' : 'repeat(2, 1fr)'} !important;
                gap: 25px !important;
                align-items: stretch !important;
            `;
        }
        
        // 3. Restore all sections
        document.querySelectorAll('.section').forEach(section => {
            section.style.cssText = `
                background: rgba(255, 255, 255, 0.95) !important;
                backdrop-filter: blur(10px) !important;
                -webkit-backdrop-filter: blur(10px) !important;
                border: 1px solid rgba(255, 255, 255, 0.3) !important;
                border-radius: 16px !important;
                padding: 25px !important;
                box-shadow: 0 10px 25px rgba(0,0,0,0.15) !important;
                transition: all 0.3s cubic-bezier(0.4, 0, 0.2, 1) !important;
                position: relative !important;
                overflow: hidden !important;
                min-height: 550px !important;
                display: flex !important;
                flex-direction: column !important;
            `;
        });
        
        // 4. Ensure booking form spans full width
        const bookingForm = document.querySelector('.booking-form');
        if (bookingForm) {
            bookingForm.style.gridColumn = '1 / -1 !important';
            bookingForm.style.background = 'linear-gradient(135deg, rgba(255,255,255,0.95) 0%, rgba(252,248,255,0.95) 100%) !important';
        }
        
        // 5. Restore trip selection styling
        const tripSelection = document.querySelector('.trip-selection');
        if (tripSelection) {
            tripSelection.style.background = 'linear-gradient(135deg, rgba(255,255,255,0.95) 0%, rgba(240,248,255,0.95) 100%) !important';
        }
        
        // 6. Restore trip details styling
        const tripDetails = document.querySelector('.trip-details');
        if (tripDetails) {
            tripDetails.style.background = 'linear-gradient(135deg, rgba(255,255,255,0.95) 0%, rgba(248,250,252,0.95) 100%) !important';
        }
        
        console.log('Complete layout restoration finished');
    }
    
    // Function to check if UI needs restoration
    function needsUIRestoration() {
        const body = document.body;
        const computedStyle = window.getComputedStyle(body);
        const backgroundImage = computedStyle.backgroundImage;
        const display = computedStyle.display;
        
        // Check if background gradient is missing or display is wrong
        const hasBackground = backgroundImage && backgroundImage.includes('linear-gradient');
        const hasCorrectDisplay = display === 'flex';
        
        return !hasBackground || !hasCorrectDisplay;
    }
    
    // Function to detect form submission
    function detectFormSubmission() {
        // Check for success/error messages
        const hasMessage = document.querySelector('.success-message, .error-message');
        
        // Check if page was reloaded (form submission indicator)
        const navigation = performance.getEntriesByType('navigation')[0];
        const wasReloaded = navigation && navigation.type === 'reload';
        
        // Check for POST data in URL or referrer
        const hasPostData = window.location.href.includes('dashboard.php') && document.referrer.includes('dashboard.php');
        
        return hasMessage || wasReloaded || hasPostData;
    }
    
    // Main restoration execution
    function executeRestoration() {
        console.log('Executing UI restoration...');
        
        // Always restore if form was submitted OR if UI is broken
        if (detectFormSubmission() || needsUIRestoration()) {
            console.log('UI restoration needed - executing...');
            
            // Force immediate restoration
            restoreCompleteLayout();
            
            // Secondary restoration after a short delay (safety net)
            setTimeout(() => {
                if (needsUIRestoration()) {
                    restoreCompleteLayout();
                }
            }, 500);
            
            // Tertiary restoration (final safety net)
            setTimeout(() => {
                if (needsUIRestoration()) {
                    restoreCompleteLayout();
                    
                    // Force complete repaint
                    document.body.style.display = 'none';
                    document.body.offsetHeight; // Trigger reflow
                    document.body.style.display = 'flex';
                }
            }, 1000);
        }
    }
    
    // Execute restoration immediately
    executeRestoration();
    
    // Also execute on window load (backup)
    window.addEventListener('load', () => {
        setTimeout(executeRestoration, 100);
    });
    
    // Monitor for layout changes and fix if needed
    let layoutCheckCount = 0;
    const maxLayoutChecks = 10;
    
    const layoutMonitor = setInterval(() => {
        layoutCheckCount++;
        
        if (needsUIRestoration() && layoutCheckCount <= maxLayoutChecks) {
            console.log(`Layout issue detected (check ${layoutCheckCount}), fixing...`);
            restoreCompleteLayout();
        }
        
        if (layoutCheckCount >= maxLayoutChecks) {
            clearInterval(layoutMonitor);
        }
    }, 1000);
    
    // Handle form submissions
    const form = document.querySelector('form[method="POST"]');
    if (form) {
        form.addEventListener('submit', function() {
            sessionStorage.setItem('uiNeedsRestoration', 'true');
        });
    }
    
    // Check restoration flag
    if (sessionStorage.getItem('uiNeedsRestoration') === 'true') {
        sessionStorage.removeItem('uiNeedsRestoration');
        setTimeout(executeRestoration, 200);
    }
    
    // Window resize handler
    window.addEventListener('resize', () => {
        setTimeout(restoreCompleteLayout, 100);
    });
});

// Force restoration on any alert (for duplicate ticket messages, etc.)
const originalAlert = window.alert;
window.alert = function(message) {
    originalAlert.call(this, message);
    
    // Restore UI after alert is closed
    setTimeout(() => {
        const body = document.body;
        const computedStyle = window.getComputedStyle(body);
        
        if (!computedStyle.backgroundImage.includes('linear-gradient')) {
            location.reload();
        }
    }, 100);
};

function validateRwandaPhone(phoneNumber) {
    const cleanPhone = phoneNumber.replace(/[\s\-\(\)]/g, '');
    
    // Pattern 1: Local format (078, 079, 072, 073 + 7 digits)
    const localPattern = /^(078|079|072|073)\d{7}$/;
    
    // Pattern 2: International format (+250 + valid prefix + 7 digits)
    const internationalPattern = /^\+250(78|79|72|73)\d{7}$/;
    
    return localPattern.test(cleanPhone) || internationalPattern.test(cleanPhone);
}
</script>

</body>
</html>