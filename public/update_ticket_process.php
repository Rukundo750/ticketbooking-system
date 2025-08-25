<?php
session_start();

// Check if admin is logged in
if (!isset($_SESSION['admin_id'])) {
    header('Location: admin_login.php');
    exit;
}

// Include database connection
require '../config/database.php';

// Initialize message variable
$message = "";

// Ensure ticket_id is provided and validate it
if ($_SERVER['REQUEST_METHOD'] === 'POST' && isset($_POST['update_ticket'])) {
    $ticket_id = $_POST['ticket_id'];
    $destination = $_POST['destination'];
    $ticket_price = $_POST['ticket_price'];

    // Validate input (add more validation as per your requirements)
    if (empty($destination) || empty($ticket_price)) {
        $message = "Destination and Ticket Price are required.";
    } else {
        // Update ticket in database
        try {
            $stmt = $pdo->prepare("UPDATE tickets SET destination = ?, ticket_price = ? WHERE id = ?");
            $stmt->execute([$destination, $ticket_price, $ticket_id]);

            // Redirect to view requests page
            header('Location: view_requests.php');
            exit;
        } catch (PDOException $e) {
            $message = "Error updating ticket: " . $e->getMessage();
        }
    }
} else {
    // If not a POST request or update_ticket is not set
    header('Location: view_requests.php');
    exit;
}
?>
