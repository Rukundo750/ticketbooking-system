<?php
class Admin {
    private $pdo;

    public function __construct($pdo) {
        $this->pdo = $pdo;
    }

    public function getPendingTickets() {
        $stmt = $this->pdo->query("SELECT * FROM Tickets WHERE status = 'pending'");
        return $stmt->fetchAll();
    }

    public function confirmTicket($ticketId) {
        $stmt = $this->pdo->prepare("UPDATE Tickets SET status = 'confirmed' WHERE id = ?");
        return $stmt->execute([$ticketId]);
    }

    public function rejectTicket($ticketId) {
        $stmt = $this->pdo->prepare("SELECT seat_id FROM Tickets WHERE id = ?");
        $stmt->execute([$ticketId]);
        $seatId = $stmt->fetchColumn();

        if ($seatId) {
            $this->pdo->prepare("UPDATE Seats SET is_booked = 0, booked_by = NULL, booking_date = NULL WHERE id = ?")
                      ->execute([$seatId]);
            return $this->pdo->prepare("UPDATE Tickets SET status = 'rejected' WHERE id = ?")->execute([$ticketId]);
        }
        return false;
    }
}
?>
