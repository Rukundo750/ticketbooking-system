<?php
require '../config/database.php';

$route_id = $_GET['route_id'] ?? 0;

$stmt = $pdo->prepare("SELECT origin_stop_id FROM routes WHERE id = ? LIMIT 1");
$stmt->execute([$route_id]);

echo json_encode(['origin_stop_id' => $stmt->fetchColumn()]);
