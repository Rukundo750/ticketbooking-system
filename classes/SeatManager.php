<?php
require_once 'Database.php';
require_once 'Seat.php';

class SeatManager {
    private $pdo;

    public function __construct() {
        $this->pdo = Database::connect();
    }

    public function getAllSeats() {
        $seats = [];

        try {
            $stmt = $this->pdo->query("SELECT * FROM seats");
            while ($row = $stmt->fetch(PDO::FETCH_ASSOC)) {
                $seats[] = new Seat($row['id'], $row['seat_number']);
            }
        } catch (PDOException $e) {
            // Handle database errors
            echo 'Error fetching seats: ' . $e->getMessage();
        }

        return $seats;
    }

    // Add more methods as per seat management needs (e.g., addSeat, updateSeat, deleteSeat, etc.)
}
?>
