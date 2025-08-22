<?php
session_start();
require '../config/database.php';
require '../src/User.php';
require '../src/Admin.php';

if (!isset($_SESSION['user']) || !(new User($pdo))->isAdmin($_SESSION['user']['id'])) {
    header('Location: login.php');
    exit;
}

$admin = new Admin($pdo);

if ($_SERVER['REQUEST_METHOD'] == 'POST') {
    $ticketId = $_POST['ticket_id'];
    $action = $_POST['action'];
    if ($action == 'confirm') {
        $admin->confirmTicket($ticketId);
    } elseif ($action == 'reject') {
        $admin->rejectTicket($ticketId);
    }
}

$tickets = $admin->getPendingTickets();
?>

<!DOCTYPE html>
<html>
<head>
    <title>Admin Panel</title>
    <link rel="stylesheet" type="text/css" href="common.css">
</head>
<body>
    <div class="container">
        <h1>Admin Panel</h1>
        <table>
            <tr>
                <th>Ticket ID</th>
                <th>User ID</th>
                <th>Seat ID</th>
                <th>Booking Date</th>
                <th>Action</th>
            </tr>
            <?php foreach ($tickets as $ticket): ?>
                <tr>
                    <td><?= $ticket['id'] ?></td>
                    <td><?= $ticket['user_id'] ?></td>
                    <td><?= $ticket['seat_id'] ?></td>
                    <td><?= $ticket['booking_date'] ?></td>
                    <td>
                        <form method="post">
                            <input type="hidden" name="ticket_id" value="<?= $ticket['id'] ?>">
                            <button type="submit" name="action" value="confirm">Confirm</button>
                            <button type="submit" name="action" value="reject">Reject</button>
                        </form>
                    </td>
                </tr>
            <?php endforeach; ?>
        </table>
    </div>
</body>
</html>

