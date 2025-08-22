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
    header('Location: view_routes.php?error=1&message=' . urlencode('Invalid request: Route ID not provided for deletion.'));
    exit;
}

$route_id = $_GET['id'];

// Perform deletion directly
try {
    // Attempt to delete the route from the routes table using its ID
    $stmt = $pdo->prepare("DELETE FROM routes WHERE id = ?");
    
    if ($stmt->execute([$route_id])) {
        // Redirect to view routes page after successful deletion
        header('Location: view_routes.php');
        exit;
    } else {
        // If deletion fails (e.g., due to foreign key constraints if not set to CASCADE)
        header('Location: view_routes.php?error=1&message=' . urlencode('Error deleting route. It might be linked to other records (e.g., route stops, daily schedules, trips).'));
        exit;
    }
} catch (PDOException $e) {
    // Catch any database errors during deletion and redirect with error
    // This will catch foreign key constraint violations
    header('Location: view_routes.php?error=1&message=' . urlencode('Database error during deletion: ' . $e->getMessage()));
    exit;
}
?>