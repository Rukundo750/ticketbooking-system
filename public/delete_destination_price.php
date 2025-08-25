<?php
session_start();

// Check if admin is logged in
if (!isset($_SESSION['admin_id'])) {
    header('Location: admin_login.php');
    exit;
}

// Database connection
require '../config/database.php';

// Check if 'id' parameter is provided in the GET request
if (!isset($_GET['id']) || empty($_GET['id'])) {
    // If no ID is provided, redirect back to the view page with an error
    header('Location: view_destination_prices.php?error=1&message=' . urlencode('Invalid request: Destination Price ID not provided for deletion.'));
    exit;
}

$price_id = $_GET['id']; // Use a more specific variable name for the ID

// Perform deletion directly
try {
    // Attempt to delete the destination price from the destination_prices table using its ID
    $stmt = $pdo->prepare("DELETE FROM destination_prices WHERE id = ?");
    
    if ($stmt->execute([$price_id])) {
        // Redirect to view destination prices page after successful deletion
        header('Location: view_destination_prices.php');
        exit;
    } else {
        // If deletion fails (e.g., due to foreign key constraints if not set to CASCADE)
        header('Location: view_destination_prices.php?error=1&message=' . urlencode('Error deleting destination price. It might be linked to other records.'));
        exit;
    }
} catch (PDOException $e) {
    // Catch any database errors during deletion and redirect with error
    // This will catch foreign key constraint violations
    header('Location: view_destination_prices.php?error=1&message=' . urlencode('Database error during deletion: ' . $e->getMessage()));
    exit;
}
?>