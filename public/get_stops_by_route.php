<?php
// get_stops_by_route.php
require '../config/database.php'; // Adjust path as necessary to your database connection

header('Content-Type: application/json'); // Tell the browser to expect JSON

$route_id = $_GET['route_id'] ?? null;

if (!$route_id) {
    echo json_encode(['error' => 'Route ID is required.']);
    exit;
}

try {
    // Select stops that are part of the given route, ordered by stop_order
    $stmt = $pdo->prepare("
        SELECT s.id, s.name
        FROM stops s
        INNER JOIN route_stops rs ON s.id = rs.stop_id
        WHERE rs.route_id = ?
        ORDER BY rs.stop_order ASC
    ");
    $stmt->execute([$route_id]);
    $stops = $stmt->fetchAll(PDO::FETCH_ASSOC);

    echo json_encode($stops);

} catch (PDOException $e) {
    // Log the error for debugging
    error_log("Database error in get_stops_by_route.php: " . $e->getMessage());
    echo json_encode(['error' => 'Database error retrieving stops.']);
}
?>