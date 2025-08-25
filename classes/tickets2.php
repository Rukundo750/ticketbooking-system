<?php
require_once 'Database.php'; // Adjust path as necessary

class Ticket2 {
    private $pdo;

    public function __construct() {
        $this->pdo = Database::connect(); // Replace with your database connection logic
    }

    /**
     * Insert new ticket into tickets2 table
     * 
     * @param int $user_id
     * @param int $seat_id
     * @param string $name
     * @param string $hours
     * @param string $fullname
     * @param string $destination
     * @param float $ticket_price
     * @param int $car_id
     * @param string $booking_date
     * @param string $status
     * @param int $company_id
     * @return bool True if insertion was successful, false otherwise
     */
    public function insertTicket($user_id, $seat_id, $name, $hours, $fullname, $destination, $ticket_price, $car_id, $booking_date, $status, $company_id) {
        try {
            $stmt = $this->pdo->prepare("INSERT INTO tickets2 (user_id, seat_id, name, hours, fullname, destination, ticket_price, car_id, booking_date, status, company_id) 
                                         VALUES (?, ?, ?, ?, ?, ?, ?, ?, ?, ?, ?)");
            $stmt->execute([$user_id, $seat_id, $name, $hours, $fullname, $destination, $ticket_price, $car_id, $booking_date, $status, $company_id]);
            return true;
        } catch (PDOException $e) {
            // Handle database errors
            echo 'Error inserting ticket into tickets2: ' . $e->getMessage();
            return false;
        }
    }
}
?>
