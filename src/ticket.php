<?php
class Ticket {
    private $pdo;

    public function __construct($pdo) {
        $this->pdo = $pdo;
    }

    public function bookTicket($userId, $seatId) {
        $stmt = $this->pdo->prepare("INSERT INTO Tickets (user_id, seat_id, booking_date) VALUES (?, ?, CURDATE())");
        if ($stmt->execute([$userId, $seatId])) {
            $this->pdo->prepare("UPDATE Seats SET is_booked = 1, booked_by = ?, booking_date = CURDATE() WHERE id = ?")
                      ->execute([$userId, $seatId]);
            return true;
        }
        return false;
    }

    public function confirmTicket($ticketId) {
        return $this->pdo->prepare("UPDATE Tickets SET status = 'confirmed' WHERE id = ?")->execute([$ticketId]);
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
