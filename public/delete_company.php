<?php
session_start();

// Check if admin is logged in
if (!isset($_SESSION['admin_id'])) {
    header('Location: admin_login.php');
    exit;
}

// Database connection
require '../config/database.php'; // Ensure this path is correct

// Check if 'id' parameter exists in the GET request
if (!isset($_GET['id']) || empty($_GET['id'])) {
    // If no ID is provided, redirect back to the view page
    header('Location: view_companies.php');
    exit;
}

$company_id = $_GET['id'];

// Perform deletion directly
try {
    $query = "DELETE FROM companies WHERE id = ?";
    $stmt = $pdo->prepare($query);

    if ($stmt->execute([$company_id])) {
        // Redirect to the view page after successful deletion
        header('Location: view_companies.php');
        exit;
    } else {
        // If deletion fails, redirect with an error message
        header('Location: view_companies.php?error=1&message=' . urlencode('Error deleting company.'));
        exit;
    }
} catch (PDOException $e) {
    // Catch any database errors during deletion and redirect with error
    header('Location: view_companies.php?error=1&message=' . urlencode('Database error: ' . $e->getMessage()));
    exit;
}
?>