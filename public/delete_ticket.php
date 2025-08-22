<?php
session_start();

// Check if admin is logged in
if (!isset($_SESSION['admin_id'])) {
    header('Location: admin_login.php');
    exit;
}

// Include database connection
require '../config/database.php';

// Check if ticket_id is provided via POST
if (!isset($_POST['ticket_id'])) {
    header('Location: view_requests.php');
    exit;
}

$ticket_id = $_POST['ticket_id'];

try {
    // Start transaction to ensure atomicity
    $pdo->beginTransaction();

    // 1. Fetch ticket data
    $stmt = $pdo->prepare("SELECT * FROM tickets WHERE id = ?");
    $stmt->execute([$ticket_id]);
    $ticket = $stmt->fetch(PDO::FETCH_ASSOC);

    if (!$ticket) {
        throw new Exception("Ticket not found.");
    }

    // 2. Prepare insert into tickets2
    $columns = array_keys($ticket);
    $columns_list = implode(",", $columns);
    $placeholders = implode(",", array_fill(0, count($columns), "?"));
    $values = array_values($ticket);

    $insertSql = "INSERT INTO tickets2 ($columns_list) VALUES ($placeholders)";
    $stmtInsert = $pdo->prepare($insertSql);
    $stmtInsert->execute($values);

    // 3. Delete ticket from tickets
    $stmtDelete = $pdo->prepare("DELETE FROM tickets WHERE id = ?");
    $stmtDelete->execute([$ticket_id]);

    // Commit transaction
    $pdo->commit();

    // Redirect back
    header('Location: view_requests.php');
    exit;

} catch (Exception $e) {
    $pdo->rollBack();
    $error_code = $e->getCode();
    $error_message = $e->getMessage();
    $message = "Error deleting ticket: $error_message (Error code: $error_code)";
    // You may want to handle the error display or logging here
    echo $message;
}
?>
