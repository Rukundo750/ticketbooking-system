<?php
session_start();

// Check if admin is logged in
if (!isset($_SESSION['admin_id'])) {
    header('Location: admin_login.php');
    exit;
}

// Include database connection
require '../config/database.php';

// Check if 'id' parameter is provided in the GET request
if (!isset($_GET['id']) || empty($_GET['id'])) {
    // If no ID is provided, redirect back to the view page with an error
    header('Location: view_daily_schedules.php?error=1&message=' . urlencode('Invalid request: Daily schedule ID not provided for deletion.'));
    exit;
}

$schedule_id = $_GET['id'];

// Perform deletion directly
try {
    // Attempt to delete the daily schedule from the daily_schedules table using its ID
    $stmt = $pdo->prepare("DELETE FROM daily_schedules WHERE id = ?");
    
    if ($stmt->execute([$schedule_id])) {
        // Redirect to view daily schedules page after successful deletion
        header('Location: view_daily_schedules.php');
        exit;
    } else {
        // If deletion fails
        header('Location: view_daily_schedules.php?error=1&message=' . urlencode('Error deleting daily schedule.'));
        exit;
    }
} catch (PDOException $e) {
    // Catch any database errors during deletion and redirect with error
    header('Location: view_daily_schedules.php?error=1&message=' . urlencode('Database error during deletion: ' . $e->getMessage()));
    exit;
}
?>