<?php
session_start();
require '../config/database.php';

// Check admin login
if (!isset($_SESSION['admin_id'])) {
    header('Location: admin_login.php');
    exit;
}

if (!isset($_GET['id'])) {
    header('Location: view_trip_stop_times.php');
    exit;
}

$id = intval($_GET['id']);

// Delete directly
$stmt = $pdo->prepare("DELETE FROM trip_stop_times WHERE id = ?");
if ($stmt->execute([$id])) {
    header('Location: view_trip_stop_times.php');
    exit;
} else {
    echo "<p style='color:red; text-align:center;'>Error deleting record.</p>";
    echo "<div style='text-align:center;'><a href='view_trip_stop_times.php'>Back</a></div>";
}
