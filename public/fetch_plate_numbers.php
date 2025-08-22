<?php
session_start();
require '../config/database.php';

if (!isset($_SESSION['admin_id'])) {
    http_response_code(403);
    echo json_encode([]);
    exit;
}

if (!isset($_GET['company_id'])) {
    echo json_encode([]);
    exit;
}

$company_id = (int)$_GET['company_id'];

try {
    // Fetch plate numbers of cars for this company
    $stmt = $pdo->prepare("SELECT plate_number FROM cars WHERE company_id = ?");
    $stmt->execute([$company_id]);
    $plate_numbers = $stmt->fetchAll(PDO::FETCH_COLUMN);

    echo json_encode($plate_numbers);
} catch (PDOException $e) {
    http_response_code(500);
    echo json_encode([]);
}
