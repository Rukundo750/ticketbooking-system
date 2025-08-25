<?php
// get_cars_by_route.php
require '../config/database.php'; // Adjust path if needed

header('Content-Type: application/json');

if (!isset($_GET['route_id']) || empty($_GET['route_id'])) {
    echo json_encode([]);
    exit;
}

$route_id = intval($_GET['route_id']);

try {
    // Fetch distinct cars assigned to the given route in daily_schedules (active only)
    $stmt = $pdo->prepare("
        SELECT DISTINCT cars.id, cars.name
        FROM daily_schedules
        INNER JOIN cars ON daily_schedules.car_id = cars.id
        WHERE daily_schedules.route_id = ? AND daily_schedules.is_active = 1
        ORDER BY cars.name
    ");
    $stmt->execute([$route_id]);
    $cars = $stmt->fetchAll(PDO::FETCH_ASSOC);

    echo json_encode($cars);
} catch (Exception $e) {
    echo json_encode([]);
}
