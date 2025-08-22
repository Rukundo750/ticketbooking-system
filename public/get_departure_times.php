<?php
require '../config/database.php';

$route_id = $_GET['route_id'] ?? '';
$car_id   = $_GET['car_id'] ?? '';

if (!$route_id || !$car_id) {
    echo json_encode([]);
    exit;
}

$stmt = $pdo->prepare("SELECT departure_time FROM daily_schedules WHERE route_id = ? AND car_id = ?");
$stmt->execute([$route_id, $car_id]);
$times = $stmt->fetchAll(PDO::FETCH_COLUMN);

// Convert to HH:MM
$formatted = array_map(fn($t) => date('H:i', strtotime($t)), $times);

header('Content-Type: application/json');
echo json_encode($formatted);
