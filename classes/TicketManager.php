<?php
require_once 'Database.php';
require_once 'Ticket.php';

class TicketManager {
    private $pdo;

    public function __construct() {
        $this->pdo = Database::connect();
    }

    public function getAllTickets() {
        $tickets = [];

        try {
            $stmt = $this->pdo->query("SELECT * FROM tickets");
            while ($row = $stmt->fetch(PDO::FETCH_ASSOC)) {
                $tickets[] = new Ticket(
                    $row['id'],
                    $row['user_id'],
                    $row['seat_id'],
                    $row['destination'],
                    $row['ticket_price'],
                    $row['status'],
                    $row['car_id'],
                    $row['booking_date'],
                    $row['hours']
                );
            }
        } catch (PDOException $e) {
            // Handle database errors
            echo 'Error fetching tickets: ' . $e->getMessage();
        }

        return $tickets;
    }

    // Add more methods as per ticket management needs (e.g., addTicket, updateTicket, deleteTicket, etc.)
}
?>
