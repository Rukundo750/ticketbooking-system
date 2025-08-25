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
    header('Location: view_trips.php?error=1&message=' . urlencode('Invalid request: Trip ID not provided for deletion.'));
    exit;
}

$trip_id = $_GET['id'];

// Perform deletion directly
try {
    // Attempt to delete the trip from the trips table using its ID
    $stmt = $pdo->prepare("DELETE FROM trips WHERE id = ?");
    
    if ($stmt->execute([$trip_id])) {
        // Redirect to view trips page after successful deletion
        header('Location: view_trips.php');
        exit;
    } else {
        // If deletion fails (e.g., due to foreign key constraints if not set to CASCADE)
        header('Location: view_trips.php?error=1&message=' . urlencode('Error deleting trip. It might be linked to other records (e.g., tickets).'));
        exit;
    }
} catch (PDOException $e) {
    // Catch any database errors during deletion and redirect with error
    // This will catch foreign key constraint violations
    header('Location: view_trips.php?error=1&message=' . urlencode('Database error during deletion: ' . $e->getMessage()));
    exit;
}
?>