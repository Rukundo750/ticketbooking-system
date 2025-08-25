<?php
// header.php

// Ensure session_start() is only called if a session is not already active.
// This prevents the "Ignoring session_start() because a session is already active" notice.
if (session_status() == PHP_SESSION_NONE) {
    session_start();
}

// Make sure database.php is included BEFORE any database operations
require '../config/database.php';

// Initialize a variable for the user's name to display
$loggedInUserName = 'Guest'; // Default value

// Check if the user is logged in by verifying $_SESSION['user_id']
if (!isset($_SESSION['user_id'])) {
    // If not logged in, redirect to login page
    header('Location: login.php');
    exit; // Stop script execution after redirect
}

try {
    // Prepare a statement to fetch the user's 'user_name' based on their 'id' from the session
    $stmt = $pdo->prepare("SELECT user_name FROM users WHERE id = :user_id");
    $stmt->bindParam(':user_id', $_SESSION['user_id'], PDO::PARAM_INT);
    $stmt->execute();

    // Fetch a single row, as 'id' is a primary key and unique
    $user = $stmt->fetch(PDO::FETCH_ASSOC);

    if ($user) {
        // If user found, set the display name
        $loggedInUserName = htmlspecialchars($user['user_name']);
        // Optional: Update $_SESSION['user_name'] for consistency if you use it elsewhere
        $_SESSION['user_name'] = $loggedInUserName;
    } else {
        // This case indicates a user_id in session but no matching user in DB.
        // This might happen if a user was deleted from DB but their session persists.
        // It's a good practice to log them out for security and consistency.
        error_log("Session user_id {$_SESSION['user_id']} not found in database. Forcing logout.");
        session_destroy(); // Destroy the session
        header('Location: login.php'); // Redirect to login
        exit;
    }
} catch (PDOException $e) {
    // Log the error for debugging purposes (check your PHP error logs)
    error_log("Database error in header.php: " . $e->getMessage());
    // Display a generic error message or set a fallback name
    $loggedInUserName = 'Error fetching user name';
    // You might also consider redirecting to an error page or logging out the user
    // header('Location: error.php'); exit;
}

// Set the default timezone for date functions - good practice
date_default_timezone_set('Africa/Kigali'); // Ensure this matches your server/DB timezone if possible

?>
<!DOCTYPE html>
<html lang="en">
<head>
    <meta charset="UTF-8">
    <meta name="viewport" content="width=device-width, initial-scale=1.0">
    <title>Online Tickets Management System</title>
    <link rel="stylesheet" type="text/css" href="common.css">
</head>
<body>

    <header class="header">
        <div class="inner container">
            <div class="brand">
                <a href="index.php">Online Tickets Management System</a>
            </div>
            <div class="user-info">Welcome, <?php echo $loggedInUserName; ?></div>
        </div>
    </header>
    <div class="content">