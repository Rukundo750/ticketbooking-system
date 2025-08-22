<?php
require_once 'Database.php'; // Adjust path as necessary

class Car {
    private $pdo;

    public function __construct() {
        $this->pdo = Database::connect(); // Replace with your database connection logic
    }

    /**
     * Insert new car into database
     * 
     * @param string $car_id
     * @param string $name
     * @param int $total_seats
     * @param int $remains_seats
     * @param string $hours
     * @return bool True if insertion was successful, false otherwise
     */
    public function insertCar($car_id, $name, $total_seats, $remains_seats, $hours) {
        try {
            $stmt = $this->pdo->prepare("INSERT INTO cars (car_id, name, total_seats, remains_seats, hours) VALUES (?, ?, ?, ?, ?)");
            $stmt->execute([$car_id, $name, $total_seats, $remains_seats, $hours]);
            return true;
        } catch (PDOException $e) {
            // Handle database errors
            echo 'Error inserting car: ' . $e->getMessage();
            return false;
        }
    }
}
?>
