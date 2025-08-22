<?php
require_once 'Database.php'; // Adjust path as necessary

class Seat {
    private $pdo;

    public function __construct() {
        $this->pdo = Database::connect(); // Replace with your database connection logic
    }

    /**
     * Insert new seat into database
     * 
     * @param int $seat_id
     * @param int $car_id
     * @param string $name
     * @param string $destination
     * @param float $ticket_price
     * @param int $total_seats
     * @param int $remains_seats
     * @param string $hours
     * @return bool True if insertion was successful, false otherwise
     */
    public function insertSeat($seat_id, $car_id, $name, $destination, $ticket_price, $total_seats, $remains_seats, $hours) {
        try {
            $stmt = $this->pdo->prepare("INSERT INTO seats (seat_id, car_id, name, destination, ticket_price, total_seats, remains_seats, hours) 
                                         VALUES (?, ?, ?, ?, ?, ?, ?, ?)");
            $stmt->execute([$seat_id, $car_id, $name, $destination, $ticket_price, $total_seats, $remains_seats, $hours]);
            return true;
        } catch (PDOException $e) {
            // Handle database errors
            echo 'Error inserting seat: ' . $e->getMessage();
            return false;
        }
    }
}
?>
