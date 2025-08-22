<?php
// compare_data.php - Quick comparison of your data
require '../config/database.php';

echo "<style>
table { border-collapse: collapse; width: 100%; margin: 10px 0; }
th, td { border: 1px solid #ddd; padding: 8px; text-align: left; }
th { background-color: #f2f2f2; }
.match { background-color: #d4edda; }
.partial { background-color: #fff3cd; }
.no-match { background-color: #f8d7da; }
</style>";

echo "<h1>Your Current Data Analysis</h1>";

// Show daily schedules with full details
echo "<h2>Your Daily Schedules (Active):</h2>";
$schedules = $pdo->query("
    SELECT ds.id, ds.route_id, ds.car_id, ds.departure_time, 
           r.name as route_name, c.name as car_name, c.plate_number,
           CONCAT(r.name, ' - ', c.name, ' (', c.plate_number, ')') as full_description
    FROM daily_schedules ds
    JOIN routes r ON ds.route_id = r.id
    JOIN cars c ON ds.car_id = c.id
    WHERE ds.is_active = 1
    ORDER BY ds.id
")->fetchAll(PDO::FETCH_ASSOC);

echo "<table>";
echo "<tr><th>Schedule ID</th><th>Route</th><th>Car</th><th>Plate</th><th>Departure</th><th>What Users See</th></tr>";
foreach ($schedules as $schedule) {
    echo "<tr>";
    echo "<td>{$schedule['id']}</td>";
    echo "<td>ID {$schedule['route_id']}: {$schedule['route_name']}</td>";
    echo "<td>ID {$schedule['car_id']}: {$schedule['car_name']}</td>";
    echo "<td>{$schedule['plate_number']}</td>";
    echo "<td>{$schedule['departure_time']}</td>";
    echo "<td>{$schedule['full_description']}</td>";
    echo "</tr>";
}
echo "</table>";

// Show trips with full details
echo "<h2>Your Trip Instances:</h2>";
$trips = $pdo->query("
    SELECT t.id, t.route_id, t.car_id, t.departure_time, t.status,
           r.name as route_name, c.name as car_name, c.plate_number
    FROM trips t
    JOIN routes r ON t.route_id = r.id
    JOIN cars c ON t.car_id = c.id
    ORDER BY t.id
")->fetchAll(PDO::FETCH_ASSOC);

echo "<table>";
echo "<tr><th>Trip ID</th><th>Route</th><th>Car</th><th>Plate</th><th>Departure</th><th>Status</th></tr>";
foreach ($trips as $trip) {
    echo "<tr>";
    echo "<td>{$trip['id']}</td>";
    echo "<td>ID {$trip['route_id']}: {$trip['route_name']}</td>";
    echo "<td>ID {$trip['car_id']}: {$trip['car_name']}</td>";
    echo "<td>{$trip['plate_number']}</td>";
    echo "<td>{$trip['departure_time']}</td>";
    echo "<td>{$trip['status']}</td>";
    echo "</tr>";
}
echo "</table>";

// Show matching analysis
echo "<h2>Matching Analysis:</h2>";
echo "<table>";
echo "<tr><th>Schedule</th><th>Looking For</th><th>Available Trips</th><th>Best Match</th><th>Status</th></tr>";

foreach ($schedules as $schedule) {
    echo "<tr>";
    echo "<td>Schedule {$schedule['id']}</td>";
    echo "<td>Route {$schedule['route_id']}, Car {$schedule['car_id']}<br>Plate: {$schedule['plate_number']}<br>Time: {$schedule['departure_time']}</td>";
    
    // Find potential matches
    $matches = [];
    foreach ($trips as $trip) {
        $score = 0;
        $reasons = [];
        
        if ($trip['route_id'] == $schedule['route_id']) {
            $score += 3;
            $reasons[] = "Route ID matches";
        }
        if ($trip['car_id'] == $schedule['car_id']) {
            $score += 3;
            $reasons[] = "Car ID matches";
        }
        if ($trip['plate_number'] == $schedule['plate_number']) {
            $score += 2;
            $reasons[] = "Plate matches";
        }
        
        // Compare dates (ignoring time for now)
        $scheduleDate = date('Y-m-d', strtotime($schedule['departure_time']));
        $tripDate = date('Y-m-d', strtotime($trip['departure_time']));
        if ($scheduleDate == $tripDate) {
            $score += 2;
            $reasons[] = "Date matches";
        }
        
        // Compare times
        $scheduleTime = date('H:i', strtotime($schedule['departure_time']));
        $tripTime = date('H:i', strtotime($trip['departure_time']));
        if ($scheduleTime == $tripTime) {
            $score += 2;
            $reasons[] = "Time matches";
        }
        
        if ($score > 0) {
            $matches[] = [
                'trip' => $trip,
                'score' => $score,
                'reasons' => $reasons
            ];
        }
    }
    
    // Sort by score
    usort($matches, function($a, $b) {
        return $b['score'] - $a['score'];
    });
    
    echo "<td>";
    if (empty($matches)) {
        echo "No potential matches found";
    } else {
        foreach (array_slice($matches, 0, 3) as $match) {
            $trip = $match['trip'];
            echo "Trip {$trip['id']}: Route {$trip['route_id']}, Car {$trip['car_id']}, {$trip['plate_number']}<br>";
            echo "Score: {$match['score']} - " . implode(", ", $match['reasons']) . "<br><br>";
        }
    }
    echo "</td>";
    
    $bestMatch = !empty($matches) ? $matches[0] : null;
    if ($bestMatch) {
        $trip = $bestMatch['trip'];
        echo "<td>Trip {$trip['id']}<br>{$trip['route_name']}<br>{$trip['car_name']} ({$trip['plate_number']})<br>{$trip['departure_time']}</td>";
        
        if ($bestMatch['score'] >= 6) {
            echo "<td class='match'>✅ GOOD MATCH</td>";
        } elseif ($bestMatch['score'] >= 4) {
            echo "<td class='partial'>⚠️ PARTIAL MATCH</td>";
        } else {
            echo "<td class='no-match'>❌ POOR MATCH</td>";
        }
    } else {
        echo "<td>None</td>";
        echo "<td class='no-match'>❌ NO MATCH</td>";
    }
    
    echo "</tr>";
}
echo "</table>";

echo "<h2>Today's Date Context:</h2>";
echo "<p><strong>Current Date:</strong> " . date('Y-m-d') . " (Server time)</p>";
echo "<p><strong>Tomorrow:</strong> " . date('Y-m-d', strtotime('+1 day')) . "</p>";

// Check what's being searched for today
$today = date('Y-m-d');
echo "<p><strong>If a user selects a trip today, the system looks for trips on:</strong> $today</p>";

echo "<h2>Quick Fix Suggestions:</h2>";
echo "<div style='background: #f8f9fa; padding: 15px; border-left: 4px solid #007bff;'>";

$hasExactMatches = false;
foreach ($schedules as $schedule) {
    foreach ($trips as $trip) {
        if ($trip['route_id'] == $schedule['route_id'] && 
            $trip['car_id'] == $schedule['car_id'] && 
            date('Y-m-d', strtotime($trip['departure_time'])) == date('Y-m-d')) {
            $hasExactMatches = true;
            break 2;
        }
    }
}

if (!$hasExactMatches) {
    echo "<h3>Option 1: Update existing trip dates to today</h3>";
    foreach ($trips as $trip) {
        $newDeparture = date('Y-m-d') . ' ' . date('H:i:s', strtotime($trip['departure_time']));
        echo "<code>UPDATE trips SET departure_time = '$newDeparture', actual_departure_time = '$newDeparture', actual_arrival_time = '$newDeparture' WHERE id = {$trip['id']};</code><br>";
    }
    
    echo "<h3>Option 2: Create new trips that match your schedules for today</h3>";
    foreach ($schedules as $schedule) {
        $newDeparture = date('Y-m-d') . ' ' . date('H:i:s', strtotime($schedule['departure_time']));
        echo "<code>INSERT INTO trips (route_id, car_id, driver_id, car_name, departure_time, actual_departure_time, actual_arrival_time, status) VALUES ({$schedule['route_id']}, {$schedule['car_id']}, 1, '{$schedule['car_name']}', '$newDeparture', '$newDeparture', '$newDeparture', 'Scheduled');</code><br>";
    }
}

echo "</div>";
?>