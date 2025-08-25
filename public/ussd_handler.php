<?php
require_once __DIR__ . '/../config/database.php';

$sessionId   = $_POST['sessionId'] ?? '';
$serviceCode = $_POST['serviceCode'] ?? '';
$phoneNumber = $_POST['phoneNumber'] ?? '';
$text        = $_POST['text'] ?? '';

$input = explode('*', $text);
$level = count($input);

// Debug logging (remove in production)
error_log("USSD Debug - Text: '$text', Level: $level, Input: " . print_r($input, true));

header('Content-type: text/plain');

function ussd_response(string $message, bool $end = false) {
    echo ($end ? "END " : "CON ") . $message;
    exit;
}

// Set timezone to match dashboard
date_default_timezone_set('Africa/Kigali');

try {
    // Handle empty text case
    if (empty($text)) {
        $level = 0;
    }
    
    switch ($level) {
        case 0:
            // No input yet, show welcome and ask name
            ussd_response("Welcome to Elite Bus Booking.\nEnter your full name:");
            break;

        case 1:
            // User entered name
            $name = trim($input[0]);
            if (empty($name)) {
                ussd_response("Name cannot be empty. Please enter your full name:");
                break;
            }

            // Fetch available trips exactly like dashboard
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

            $availableTrips = [];
            foreach ($scheduledTripsRaw as $trip) {
                $timeOnly = substr($trip['departure_time'], 11);
                $fullDepartureTime = new DateTime("{$currentDate} {$timeOnly}");

                if ($fullDepartureTime > $currentTime) {
                    $trip['trip_id'] = $trip['schedule_id'];
                    $trip['departure_time'] = $fullDepartureTime->format('Y-m-d H:i:s');
                    $trip['scheduled_departure_time'] = $fullDepartureTime->format('Y-m-d H:i:s');
                    $availableTrips[] = $trip;
                }
            }

            if (empty($availableTrips)) {
                ussd_response("No trips available at the moment. Please try again later.", true);
            }

            // Show only first 5 trips to avoid USSD length limits
            $availableTrips = array_slice($availableTrips, 0, 5);

            $response = "Hi $name, choose your trip:\n";
            foreach ($availableTrips as $i => $trip) {
                $num = $i + 1;
                $time = (new DateTime($trip['scheduled_departure_time']))->format('H:i');
                $response .= "$num. {$trip['route_name']} - $time\n";
            }
            ussd_response($response);
            break;

        case 2:
            $name = trim($input[0]);
            $trip_choice = (int)$input[1];

            // Re-fetch available trips (same logic as case 1)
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

            $availableTrips = [];
            foreach ($scheduledTripsRaw as $trip) {
                $timeOnly = substr($trip['departure_time'], 11);
                $fullDepartureTime = new DateTime("{$currentDate} {$timeOnly}");

                if ($fullDepartureTime > $currentTime) {
                    $trip['trip_id'] = $trip['schedule_id'];
                    $trip['departure_time'] = $fullDepartureTime->format('Y-m-d H:i:s');
                    $trip['scheduled_departure_time'] = $fullDepartureTime->format('Y-m-d H:i:s');
                    $availableTrips[] = $trip;
                }
            }

            $availableTrips = array_slice($availableTrips, 0, 5);

            if ($trip_choice < 1 || $trip_choice > count($availableTrips)) {
                ussd_response("Invalid choice. Please select a valid trip number.", true);
            }

            $selectedTrip = $availableTrips[$trip_choice - 1];
            $route_id = $selectedTrip['route_id'];

            // Fetch all stops for this route (same as dashboard)
            $stmtStops = $pdo->prepare("
                SELECT rs.stop_id, s.name AS stop_name, rs.stop_order
                FROM route_stops rs
                JOIN stops s ON rs.stop_id = s.id
                WHERE rs.route_id = :route_id
                ORDER BY rs.stop_order ASC
            ");
            $stmtStops->execute(['route_id' => $route_id]);
            $stops = $stmtStops->fetchAll(PDO::FETCH_ASSOC);

            if (empty($stops)) {
                ussd_response("No stops found for this route.", true);
            }

            $response = "Select boarding stop:\n";
            foreach ($stops as $i => $stop) {
                $num = $i + 1;
                $response .= "$num. {$stop['stop_name']}\n";
            }
            ussd_response($response);
            break;

        case 3:
            $name = trim($input[0]);
            $trip_choice = (int)$input[1];
            $boarding_choice = (int)$input[2];

            // Re-fetch trip data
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

            $availableTrips = [];
            foreach ($scheduledTripsRaw as $trip) {
                $timeOnly = substr($trip['departure_time'], 11);
                $fullDepartureTime = new DateTime("{$currentDate} {$timeOnly}");

                if ($fullDepartureTime > $currentTime) {
                    $trip['trip_id'] = $trip['schedule_id'];
                    $trip['departure_time'] = $fullDepartureTime->format('Y-m-d H:i:s');
                    $trip['scheduled_departure_time'] = $fullDepartureTime->format('Y-m-d H:i:s');
                    $availableTrips[] = $trip;
                }
            }

            $availableTrips = array_slice($availableTrips, 0, 5);
            if ($trip_choice < 1 || $trip_choice > count($availableTrips)) {
                ussd_response("Invalid trip selection.", true);
            }

            $selectedTrip = $availableTrips[$trip_choice - 1];
            $route_id = $selectedTrip['route_id'];

            // Fetch stops
            $stmtStops = $pdo->prepare("
                SELECT rs.stop_id, s.name AS stop_name, rs.stop_order
                FROM route_stops rs
                JOIN stops s ON rs.stop_id = s.id
                WHERE rs.route_id = :route_id
                ORDER BY rs.stop_order ASC
            ");
            $stmtStops->execute(['route_id' => $route_id]);
            $stops = $stmtStops->fetchAll(PDO::FETCH_ASSOC);

            if ($boarding_choice < 1 || $boarding_choice > count($stops)) {
                ussd_response("Invalid boarding stop selection.", true);
            }

            $response = "Select drop-off stop:\n";
            // Only show stops after boarding stop
            for ($i = $boarding_choice; $i < count($stops); $i++) {
                $num = $i + 1;
                $response .= "$num. {$stops[$i]['stop_name']}\n";
            }
            ussd_response($response);
            break;

        case 4:
            $name = trim($input[0]);
            $trip_choice = (int)$input[1];
            $boarding_choice = (int)$input[2];
            $dropoff_choice = (int)$input[3];

            // Re-fetch all data for validation and booking preparation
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

            $availableTrips = [];
            foreach ($scheduledTripsRaw as $trip) {
                $timeOnly = substr($trip['departure_time'], 11);
                $fullDepartureTime = new DateTime("{$currentDate} {$timeOnly}");

                if ($fullDepartureTime > $currentTime) {
                    $trip['trip_id'] = $trip['schedule_id'];
                    $trip['departure_time'] = $fullDepartureTime->format('Y-m-d H:i:s');
                    $trip['scheduled_departure_time'] = $fullDepartureTime->format('Y-m-d H:i:s');
                    $availableTrips[] = $trip;
                }
            }

            $availableTrips = array_slice($availableTrips, 0, 5);
            if ($trip_choice < 1 || $trip_choice > count($availableTrips)) {
                ussd_response("Invalid trip.", true);
            }

            $selectedTrip = $availableTrips[$trip_choice - 1];
            $scheduleId = $selectedTrip['schedule_id'];
            $routeId = $selectedTrip['route_id'];
            $carCapacity = $selectedTrip['car_capacity'];

            // Fetch stops
            $stmtStops = $pdo->prepare("
                SELECT rs.stop_id, s.name AS stop_name, rs.stop_order
                FROM route_stops rs
                JOIN stops s ON rs.stop_id = s.id
                WHERE rs.route_id = :route_id
                ORDER BY rs.stop_order ASC
            ");
            $stmtStops->execute(['route_id' => $routeId]);
            $stops = $stmtStops->fetchAll(PDO::FETCH_ASSOC);

            if ($boarding_choice < 1 || $boarding_choice > count($stops) ||
                $dropoff_choice <= $boarding_choice || $dropoff_choice > count($stops)) {
                ussd_response("Invalid stop selection. Boarding must be before drop-off.", true);
            }

            $boardingStop = $stops[$boarding_choice - 1];
            $dropoffStop = $stops[$dropoff_choice - 1];

            // Calculate price (same as dashboard)
            $stmtCalculatePrice = $pdo->prepare("
                SELECT price FROM destination_prices
                WHERE route_id = :route_id AND start_stop_id = :start_stop_id AND end_stop_id = :end_stop_id
            ");
            $stmtCalculatePrice->execute([
                ':route_id' => $routeId,
                ':start_stop_id' => $boardingStop['stop_id'],
                ':end_stop_id' => $dropoffStop['stop_id']
            ]);
            $actualTicketPrice = $stmtCalculatePrice->fetchColumn();

            if ($actualTicketPrice === false) {
                ussd_response("Price not available for selected route segment.", true);
            }

            // Check if trip instance exists or needs to be created (same as dashboard)
            $bookingScheduledTime = new DateTime(date('Y-m-d') . ' ' . substr($selectedTrip['departure_time'], 11));

            $stmtExistingTripInstance = $pdo->prepare("
                SELECT id FROM trips
                WHERE route_id = :route_id AND car_id = :car_id AND departure_time = :scheduled_time
            ");
            $stmtExistingTripInstance->execute([
                ':route_id' => $routeId,
                ':car_id' => $selectedTrip['car_id'],
                ':scheduled_time' => $bookingScheduledTime->format('Y-m-d H:i:s')
            ]);
            $actualTripInstanceId = $stmtExistingTripInstance->fetchColumn();

            // If trip instance doesn't exist, create it (same logic as dashboard)
            if (!$actualTripInstanceId) {
                $defaultDriverId = 1;

                try {
                    $pdo->beginTransaction();

                    $stmtCreateTripInstance = $pdo->prepare("
                        INSERT INTO trips (route_id, car_id, driver_id, departure_time, status)
                        VALUES (:route_id, :car_id, :driver_id, :scheduled_time, 'scheduled')
                    ");
                    $stmtCreateTripInstance->execute([
                        ':route_id' => $routeId,
                        ':car_id' => $selectedTrip['car_id'],
                        ':driver_id' => $defaultDriverId,
                        ':scheduled_time' => $bookingScheduledTime->format('Y-m-d H:i:s')
                    ]);
                    $actualTripInstanceId = $pdo->lastInsertId();

                    // Create trip stop times (same logic as dashboard)
                    if ($actualTripInstanceId) {
                        $stmtRouteStops = $pdo->prepare("
                            SELECT rs.stop_id, rs.stop_order
                            FROM route_stops rs
                            WHERE rs.route_id = :route_id
                            ORDER BY rs.stop_order ASC
                        ");
                        $stmtRouteStops->execute([':route_id' => $routeId]);
                        $routeStopsData = $stmtRouteStops->fetchAll(PDO::FETCH_ASSOC);

                        $totalStops = count($routeStopsData);
                        $currentCalcTime = clone $bookingScheduledTime;
                        $defaultTravelTimePerSegment = new DateInterval('PT10M');
                        $defaultDwellTimeAtStop = new DateInterval('PT0S');

                        $stmtInsertStopTime = $pdo->prepare("
                            INSERT INTO trip_stop_times (trip_id, stop_id, arrival_time, departure_time)
                            VALUES (:trip_id, :stop_id, :arrival_time, :departure_time)
                        ");

                        foreach ($routeStopsData as $index => $stopData) {
                            $stopId = $stopData['stop_id'];

                            if ($index === 0) {
                                $arrivalTime = null;
                                $departureTime = clone $bookingScheduledTime;
                                $currentCalcTime = clone $departureTime;
                            } else {
                                $arrivalTime = clone $currentCalcTime;
                                $arrivalTime->add($defaultTravelTimePerSegment);

                                if ($index < $totalStops - 1) {
                                    $departureTime = clone $arrivalTime;
                                    $departureTime->add($defaultDwellTimeAtStop);
                                    $currentCalcTime = clone $departureTime;
                                } else {
                                    $departureTime = null;
                                }
                            }

                            $stmtInsertStopTime->execute([
                                ':trip_id' => $actualTripInstanceId,
                                ':stop_id' => $stopId,
                                ':arrival_time' => $arrivalTime ? $arrivalTime->format('Y-m-d H:i:s') : null,
                                ':departure_time' => $departureTime ? $departureTime->format('Y-m-d H:i:s') : null
                            ]);
                        }
                    }
                    $pdo->commit();
                } catch (PDOException $e) {
                    $pdo->rollBack();
                    ussd_response("Failed to create trip instance. Please try again.", true);
                }
            }

            // Check seat availability (same logic as dashboard)
            $stmtCheckOverlap = $pdo->prepare("
                SELECT COUNT(T.id)
                FROM tickets T
                JOIN trips TR ON T.trip_id = TR.id
                JOIN route_stops RS_BOARDING ON TR.route_id = RS_BOARDING.route_id AND T.boarding_stop_id = RS_BOARDING.stop_id
                JOIN route_stops RS_DROPOFF ON TR.route_id = RS_DROPOFF.route_id AND T.dropoff_stop_id = RS_DROPOFF.stop_id
                WHERE T.trip_id = :trip_id_actual
                AND T.status IN ('Accepted', 'On Board', 'Pending')
                AND (
                    :new_boarding_order < RS_DROPOFF.stop_order AND :new_dropoff_order > RS_BOARDING.stop_order
                )
            ");

            $stmtCheckOverlap->execute([
                ':trip_id_actual' => $actualTripInstanceId,
                ':new_boarding_order' => $boardingStop['stop_order'],
                ':new_dropoff_order' => $dropoffStop['stop_order']
            ]);

            // Find first available seat
            $availableSeat = null;
            for ($seatNum = 1; $seatNum <= $carCapacity; $seatNum++) {
                $stmtCheckSeat = $pdo->prepare("
                    SELECT COUNT(T.id)
                    FROM tickets T
                    JOIN trips TR ON T.trip_id = TR.id
                    JOIN route_stops RS_BOARDING ON TR.route_id = RS_BOARDING.route_id AND T.boarding_stop_id = RS_BOARDING.stop_id
                    JOIN route_stops RS_DROPOFF ON TR.route_id = RS_DROPOFF.route_id AND T.dropoff_stop_id = RS_DROPOFF.stop_id
                    WHERE T.trip_id = :trip_id_actual
                    AND T.seat_number = :seat_number
                    AND T.status IN ('Accepted', 'On Board', 'Pending')
                    AND (
                        :new_boarding_order < RS_DROPOFF.stop_order AND :new_dropoff_order > RS_BOARDING.stop_order
                    )
                ");

                $stmtCheckSeat->execute([
                    ':trip_id_actual' => $actualTripInstanceId,
                    ':seat_number' => $seatNum,
                    ':new_boarding_order' => $boardingStop['stop_order'],
                    ':new_dropoff_order' => $dropoffStop['stop_order']
                ]);

                if ($stmtCheckSeat->fetchColumn() == 0) {
                    $availableSeat = $seatNum;
                    break;
                }
            }

            if ($availableSeat === null) {
                ussd_response("No seats available for this segment. Please try another trip.", true);
            }

            $priceFormatted = number_format($actualTicketPrice, 2);
            $response = "Booking Summary:\n";
            $response .= "Route: {$selectedTrip['route_name']}\n";
            $response .= "From: {$boardingStop['stop_name']}\n";
            $response .= "To: {$dropoffStop['stop_name']}\n";
            $response .= "Seat: $availableSeat\n";
            $response .= "Price: RWF $priceFormatted\n\n";
            $response .= "1. Confirm Booking\n";
            $response .= "2. Cancel";
            ussd_response($response);
            break;

        case 5:
            $name = trim($input[0]);
            $trip_choice = (int)$input[1];
            $boarding_choice = (int)$input[2];
            $dropoff_choice = (int)$input[3];
            $confirm = (int)$input[4];

            if ($confirm !== 1) {
                ussd_response("Booking cancelled. Thank you for using Elite Bus Booking.", true);
            }

            // Perform the complete booking process (same as dashboard)
            $currentTime = new DateTime();
            $currentDate = $currentTime->format('Y-m-d');

            // Re-fetch trip data one final time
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

            $availableTrips = [];
            foreach ($scheduledTripsRaw as $trip) {
                $timeOnly = substr($trip['departure_time'], 11);
                $fullDepartureTime = new DateTime("{$currentDate} {$timeOnly}");

                if ($fullDepartureTime > $currentTime) {
                    $trip['trip_id'] = $trip['schedule_id'];
                    $trip['departure_time'] = $fullDepartureTime->format('Y-m-d H:i:s');
                    $trip['scheduled_departure_time'] = $fullDepartureTime->format('Y-m-d H:i:s');
                    $availableTrips[] = $trip;
                }
            }

            $availableTrips = array_slice($availableTrips, 0, 5);
            $selectedTrip = $availableTrips[$trip_choice - 1];

            // Get stops
            $stmtStops = $pdo->prepare("
                SELECT rs.stop_id, s.name AS stop_name, rs.stop_order
                FROM route_stops rs
                JOIN stops s ON rs.stop_id = s.id
                WHERE rs.route_id = :route_id
                ORDER BY rs.stop_order ASC
            ");
            $stmtStops->execute(['route_id' => $selectedTrip['route_id']]);
            $stops = $stmtStops->fetchAll(PDO::FETCH_ASSOC);

            $boardingStop = $stops[$boarding_choice - 1];
            $dropoffStop = $stops[$dropoff_choice - 1];

            // Get or create trip instance
            $bookingScheduledTime = new DateTime(date('Y-m-d') . ' ' . substr($selectedTrip['departure_time'], 11));

            $stmtExistingTripInstance = $pdo->prepare("
                SELECT id FROM trips
                WHERE route_id = :route_id AND car_id = :car_id AND departure_time = :scheduled_time
            ");
            $stmtExistingTripInstance->execute([
                ':route_id' => $selectedTrip['route_id'],
                ':car_id' => $selectedTrip['car_id'],
                ':scheduled_time' => $bookingScheduledTime->format('Y-m-d H:i:s')
            ]);
            $actualTripInstanceId = $stmtExistingTripInstance->fetchColumn();

            // Find available seat again
            $availableSeat = null;
            for ($seatNum = 1; $seatNum <= $selectedTrip['car_capacity']; $seatNum++) {
                $stmtCheckSeat = $pdo->prepare("
                    SELECT COUNT(T.id)
                    FROM tickets T
                    JOIN trips TR ON T.trip_id = TR.id
                    JOIN route_stops RS_BOARDING ON TR.route_id = RS_BOARDING.route_id AND T.boarding_stop_id = RS_BOARDING.stop_id
                    JOIN route_stops RS_DROPOFF ON TR.route_id = RS_DROPOFF.route_id AND T.dropoff_stop_id = RS_DROPOFF.stop_id
                    WHERE T.trip_id = :trip_id_actual
                    AND T.seat_number = :seat_number
                    AND T.status IN ('Accepted', 'On Board', 'Pending')
                    AND (
                        :new_boarding_order < RS_DROPOFF.stop_order AND :new_dropoff_order > RS_BOARDING.stop_order
                    )
                ");

                $stmtCheckSeat->execute([
                    ':trip_id_actual' => $actualTripInstanceId,
                    ':seat_number' => $seatNum,
                    ':new_boarding_order' => $boardingStop['stop_order'],
                    ':new_dropoff_order' => $dropoffStop['stop_order']
                ]);

                if ($stmtCheckSeat->fetchColumn() == 0) {
                    $availableSeat = $seatNum;
                    break;
                }
            }

            if ($availableSeat === null) {
                ussd_response("Seat no longer available. Please try again.", true);
            }

            // Get boarding times
            $stmtGetBoardingTimes = $pdo->prepare("
                SELECT arrival_time, departure_time
                FROM trip_stop_times
                WHERE trip_id = :trip_id AND stop_id = :boarding_stop_id
            ");
            $stmtGetBoardingTimes->execute([
                ':trip_id' => $actualTripInstanceId,
                ':boarding_stop_id' => $boardingStop['stop_id']
            ]);
            $boardingTimesData = $stmtGetBoardingTimes->fetch(PDO::FETCH_ASSOC);

            // Get price
            $stmtCalculatePrice = $pdo->prepare("
                SELECT price FROM destination_prices
                WHERE route_id = :route_id AND start_stop_id = :start_stop_id AND end_stop_id = :end_stop_id
            ");
            $stmtCalculatePrice->execute([
                ':route_id' => $selectedTrip['route_id'],
                ':start_stop_id' => $boardingStop['stop_id'],
                ':end_stop_id' => $dropoffStop['stop_id']
            ]);
            $actualTicketPrice = $stmtCalculatePrice->fetchColumn();

            try {
                $pdo->beginTransaction();

                // Insert ticket (same as dashboard)
                $stmtInsert = $pdo->prepare("
                    INSERT INTO tickets
                    (user_id, fullname, trip_id, seat_number, boarding_stop_id, dropoff_stop_id, boarding_arrival_time, boarding_departure_time, ticket_price, phone, plate_number, departure_time)
                    VALUES (NULL, :fullname, :trip_id, :seat_number, :boarding_stop_id, :dropoff_stop_id, :boarding_arrival_time, :boarding_departure_time, :ticket_price, :phone, :plate_number, :departure_time)
                ");

                $insertResult = $stmtInsert->execute([
                    ':fullname' => $name,
                    ':trip_id' => $actualTripInstanceId,
                    ':seat_number' => $availableSeat,
                    ':boarding_stop_id' => $boardingStop['stop_id'],
                    ':dropoff_stop_id' => $dropoffStop['stop_id'],
                    ':boarding_arrival_time' => $boardingTimesData['arrival_time'],
                    ':boarding_departure_time' => $boardingTimesData['departure_time'],
                    ':ticket_price' => $actualTicketPrice,
                    ':phone' => $phoneNumber,
                    ':plate_number' => $selectedTrip['plate_number'],
                    ':departure_time' => $bookingScheduledTime->format('H:i:s')
                ]);

                $pdo->commit();

                if ($insertResult && $stmtInsert->rowCount() > 0) {
                    $arrivalTimeDisplay = $boardingTimesData['arrival_time'] ? date('H:i', strtotime($boardingTimesData['arrival_time'])) : 'N/A (Origin)';
                    $departureTimeDisplay = $boardingTimesData['departure_time'] ? date('H:i', strtotime($boardingTimesData['departure_time'])) : 'N/A (Destination)';
                    
                    $successMsg = "✅ BOOKING CONFIRMED!\n\n";
                    $successMsg .= "🚌 Trip: {$selectedTrip['route_name']}\n";
                    $successMsg .= "🪑 Seat: $availableSeat\n";
                    $successMsg .= "📍 From: {$boardingStop['stop_name']}\n";
                    $successMsg .= "📍 To: {$dropoffStop['stop_name']}\n";
                    $successMsg .= "💰 Price: RWF " . number_format($actualTicketPrice, 2) . "\n";
                    $successMsg .= "🚐 Vehicle: {$selectedTrip['plate_number']}\n";
                    $successMsg .= "⏰ Boarding: Arr $arrivalTimeDisplay, Dep $departureTimeDisplay\n\n";
                    $successMsg .= "Thank you for choosing Elite Bus!";
                    
                    ussd_response($successMsg, true);
                } else {
                    $pdo->rollBack();
                    ussd_response("Booking failed. Please try again later.", true);
                }
            } catch (PDOException $e) {
                $pdo->rollBack();
                error_log("USSD Booking error: " . $e->getMessage());
                ussd_response("Database error occurred. Please try again.", true);
            }
            break;

        default:
            ussd_response("Session expired or invalid input. Please start again.", true);
            break;
    }
} catch (Exception $e) {
    error_log("USSD Error: " . $e->getMessage());
    ussd_response("An error occurred. Please try again later.", true);
}
?>