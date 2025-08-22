<?php
class Ticket {
    private $id;
    private $userId;
    private $seatId;
    private $destination;
    private $ticketPrice;
    private $status;
    private $carId;
    private $bookingDate;
    private $hours;

    public function __construct($id, $userId, $seatId, $destination, $ticketPrice, $status, $carId, $bookingDate, $hours) {
        $this->id = $id;
        $this->userId = $userId;
        $this->seatId = $seatId;
        $this->destination = $destination;
        $this->ticketPrice = $ticketPrice;
        $this->status = $status;
        $this->carId = $carId;<?php
require_once 'Database.php'; // Adjust path as necessary

class Ticket {
    private $pdo;

    public function __construct() {
        $this->pdo = Database::connect(); // Replace with your database connection logic
    }

    /**
     * Insert new ticket into database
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
            $stmt = $this->pdo->prepare("INSERT INTO tickets (user_id, seat_id, name, hours, fullname, destination, ticket_price, car_id, booking_date, status, company_id) 
                                         VALUES (?, ?, ?, ?, ?, ?, ?, ?, ?, ?, ?)");
            $stmt->execute([$user_id, $seat_id, $name, $hours, $fullname, $destination, $ticket_price, $car_id, $booking_date, $status, $company_id]);
            return true;
        } catch (PDOException $e) {
            // Handle database errors
            echo 'Error inserting ticket: ' . $e->getMessage();
            return false;
        }
    }
}
?>

        $this->bookingDate = $bookingDate;
        $this->hours = $hours;
    }

    public function getId() {
        return $this->id;
    }

    public function getUserId() {
        return $this->userId;
    }

    public function getSeatId() {
        return $this->seatId;
    }

    public function getDestination() {
        return $this->destination;
    }

    public function getTicketPrice() {
        return $this->ticketPrice;
    }

    public function getStatus() {
        return $this->status;
    }

    public function getCarId() {
        return $this->carId;
    }

    public function getBookingDate() {
        return $this->bookingDate;
    }

    public function getHours() {
        return $this->hours;
    }
}
?>
