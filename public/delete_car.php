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
    header('Location: view_cars.php?error=1&message=' . urlencode('Invalid request: Car ID not provided for deletion.'));
    exit;
}

$car_id = $_GET['id'];

// Perform deletion directly
try {
    // Attempt to delete the car from the cars table using its ID
    $stmt_delete_car = $pdo->prepare("DELETE FROM cars WHERE id = ?");
    
    if ($stmt_delete_car->execute([$car_id])) {
        // Redirect to view cars page after successful deletion
        header('Location: view_cars.php');
        exit;
    } else {
        // If deletion fails (e.g., due to foreign key constraints if not set to CASCADE)
        header('Location: view_cars.php?error=1&message=' . urlencode('Error deleting car. It might be linked to other records (e.g., daily schedules, trips).'));
        exit;
    }
} catch (PDOException $e) {
    // Catch any database errors during deletion and redirect with error
    // This will catch foreign key constraint violations
    header('Location: view_cars.php?error=1&message=' . urlencode('Database error during deletion: ' . $e->getMessage()));
    exit;
}
?>