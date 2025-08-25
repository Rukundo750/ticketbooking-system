<?php
// get_price_for_segment.php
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
$startStopId = filter_var($_GET['start_stop_id'] ?? '', FILTER_VALIDATE_INT);
$endStopId = filter_var($_GET['end_stop_id'] ?? '', FILTER_VALIDATE_INT);

if (!$routeId || !$startStopId || !$endStopId) {
    echo json_encode(['success' => false, 'error' => 'Missing required parameters']);
    exit;
}

try {
    // Get price from destination_prices table
    $stmtPrice = $pdo->prepare("
        SELECT price FROM destination_prices
        WHERE route_id = :route_id 
        AND start_stop_id = :start_stop_id 
        AND end_stop_id = :end_stop_id
    ");
    $stmtPrice->execute([
        ':route_id' => $routeId,
        ':start_stop_id' => $startStopId,
        ':end_stop_id' => $endStopId
    ]);
    $price = $stmtPrice->fetchColumn();

    if ($price === false) {
        echo json_encode([
            'success' => false, 
            'error' => 'Price not defined for this route segment'
        ]);
        exit;
    }

    echo json_encode([
        'success' => true,
        'price' => number_format($price, 2, '.', '')
    ]);

} catch (PDOException $e) {
    error_log("Database error in get_price_for_segment.php: " . $e->getMessage());
    echo json_encode([
        'success' => false, 
        'error' => 'Database error occurred'
    ]);
}
?>