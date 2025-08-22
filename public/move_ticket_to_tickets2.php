<?php
session_start();
require '../config/database.php';

// ✅ Ensure admin is logged in
if (!isset($_SESSION['admin_id'])) {
    header('Location: admin_login.php');
    exit;
}

// ✅ Check if ticket ID is provided
if (!isset($_GET['id']) || !is_numeric($_GET['id'])) {
    header('Location: view_tickets.php?error=Invalid ticket ID');
    exit;
}

$ticket_id = (int) $_GET['id'];

try {
    // ✅ Start transaction for safety
    $pdo->beginTransaction();

    // ✅ 1. Get ticket data from active tickets table
    $stmt = $pdo->prepare("SELECT * FROM tickets WHERE id = :id");
    $stmt->execute(['id' => $ticket_id]);
    $ticket = $stmt->fetch(PDO::FETCH_ASSOC);

    if (!$ticket) {
        $pdo->rollBack();
        header('Location: view_tickets.php?error=Ticket not found');
        exit;
    }

    // ✅ 2. Insert ticket data into tickets2 (archive)
    $insert = $pdo->prepare("
        INSERT INTO tickets2 
        (id, user_id, fullname, phone, plate_number, departure_time, trip_id, seat_number, boarding_stop_id, dropoff_stop_id, ticket_price, status, dropped_off, drop_time, created_at, updated_at)
        VALUES 
        (:id, :user_id, :fullname, :phone, :plate_number, :departure_time, :trip_id, :seat_number, :boarding_stop_id, :dropoff_stop_id, :ticket_price, :status, :dropped_off, :drop_time, :created_at, :updated_at)
    ");

    $insert->execute([
        ':id'               => $ticket['id'],
        ':user_id'          => $ticket['user_id'],
        ':fullname'         => $ticket['fullname'],
        ':phone'            => $ticket['phone'],
        ':plate_number'     => $ticket['plate_number'],
        ':departure_time'   => $ticket['departure_time'],
        ':trip_id'          => $ticket['trip_id'],
        ':seat_number'      => $ticket['seat_number'],
        ':boarding_stop_id' => $ticket['boarding_stop_id'],
        ':dropoff_stop_id'  => $ticket['dropoff_stop_id'],
        ':ticket_price'     => $ticket['ticket_price'],
        ':status'           => $ticket['status'],
        ':dropped_off'      => $ticket['dropped_off'],
        ':drop_time'        => $ticket['drop_time'],
        ':created_at'       => $ticket['created_at'],
        ':updated_at'       => $ticket['updated_at']
    ]);

    // ✅ 3. Delete from active tickets table
    $delete = $pdo->prepare("DELETE FROM tickets WHERE id = :id");
    $delete->execute(['id' => $ticket_id]);

    // ✅ 4. Commit transaction
    $pdo->commit();

    // ✅ Redirect back with success message
    header('Location: view_tickets.php?success=Ticket moved to archive');
    exit;

} catch (PDOException $e) {
    $pdo->rollBack();
    header('Location: view_tickets.php?error=Database error: ' . urlencode($e->getMessage()));
    exit;
}
?>
