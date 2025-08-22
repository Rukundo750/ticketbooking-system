<?php
session_start();
header('Content-Type: application/json');  // Always return JSON

if (!isset($_SESSION['admin_id'])) {
    http_response_code(403);
    echo json_encode(['success' => false, 'error' => 'Unauthorized']);
    exit;
}

require '../config/database.php';

try {
    // ✅ Delete all rows from tickets2 table
    $stmt = $pdo->prepare("DELETE FROM tickets2");
    $stmt->execute();

    echo json_encode([
        'success' => true,
        'message' => 'All archived tickets deleted successfully'
    ]);
} catch (PDOException $e) {
    http_response_code(500);
    echo json_encode([
        'success' => false,
        'error' => $e->getMessage()
    ]);
}
