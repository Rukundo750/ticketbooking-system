<?php
require '../config/database.php';

// ✅ Validate input
$route_id = isset($_GET['route_id']) ? intval($_GET['route_id']) : 0;
$car_id   = isset($_GET['car_id']) ? intval($_GET['car_id']) : 0;

if ($route_id > 0 && $car_id > 0) {
    // ✅ Fetch schedule times sorted ASC
    $stmt = $pdo->prepare("
        SELECT departure_time 
        FROM daily_schedules 
        WHERE route_id = ? AND car_id = ? 
        ORDER BY STR_TO_DATE(departure_time, '%H:%i') ASC
    ");
    $stmt->execute([$route_id, $car_id]);
    $times = $stmt->fetchAll(PDO::FETCH_COLUMN);

    // ✅ Return JSON
    header('Content-Type: application/json');
    echo json_encode($times);
} else {
    header('Content-Type: application/json');
    echo json_encode([]);
}
?>
