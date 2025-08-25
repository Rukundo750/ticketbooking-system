<?php
session_start();
if (!isset($_SESSION['admin_id'])) {
    http_response_code(403);
    echo json_encode(['error' => 'Unauthorized']);
    exit;
}

require '../config/database.php';

$search = isset($_GET['search']) ? trim($_GET['search']) : '';
$rows_to_display = isset($_GET['rows']) ? (int)$_GET['rows'] : 16;
if ($rows_to_display <= 0) $rows_to_display = 16;

$where_clauses = [];
$params = [];

if ($search !== '') {
    $search_fields = ['t.fullname', 't.phone', 't.plate_number', 't.status', 'bs.name', 'ds.name'];
    $likeSearch = "%$search%";
    foreach ($search_fields as $idx => $field) {
        $where_clauses[] = "$field LIKE :search$idx";
        $params[":search$idx"] = $likeSearch;
    }
}

$query = "
    SELECT
        t.id,
        t.user_id,
        t.fullname,
        t.phone,
        t.plate_number,
        t.departure_time,
        t.trip_id,
        t.seat_number,
        bs.name AS boarding_stop_name,
        ds.name AS dropoff_stop_name,
        t.ticket_price,
        t.status,
        t.dropped_off,
        t.drop_time,
        t.created_at,
        t.updated_at
    FROM tickets2 t
    LEFT JOIN stops bs ON t.boarding_stop_id = bs.id
    LEFT JOIN stops ds ON t.dropoff_stop_id = ds.id
";

if (count($where_clauses) > 0) {
    $query .= " WHERE " . implode(' OR ', $where_clauses);
}

$query .= " ORDER BY t.created_at DESC LIMIT :rows_to_display";

$stmt = $pdo->prepare($query);
foreach ($params as $key => $val) {
    $stmt->bindValue($key, $val, PDO::PARAM_STR);
}
$stmt->bindValue(':rows_to_display', $rows_to_display, PDO::PARAM_INT);

try {
    $stmt->execute();
    $tickets = $stmt->fetchAll(PDO::FETCH_ASSOC);
    header('Content-Type: application/json');
    echo json_encode(['tickets' => $tickets]);
} catch (PDOException $e) {
    header('Content-Type: application/json');
    echo json_encode(['error' => $e->getMessage()]);
}
