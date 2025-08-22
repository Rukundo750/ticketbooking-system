<?php
session_start();
require '../config/database.php';

if (!isset($_SESSION['admin_id'])) {
    http_response_code(403);
    echo json_encode([]);
    exit;
}

if (!isset($_GET['plate_number'])) {
    echo json_encode([]);
    exit;
}

$plate_number = $_GET['plate_number'];

try {
    $stmt = $pdo->prepare("SELECT name FROM cars WHERE plate_number = ? LIMIT 1");
    $stmt->execute([$plate_number]);
    $car = $stmt->fetch(PDO::FETCH_ASSOC);

    if ($car) {
        echo json_encode(['name' => $car['name']]);
    } else {
        echo json_encode([]);
    }
} catch (PDOException $e) {
    http_response_code(500);
    echo json_encode([]);
}
