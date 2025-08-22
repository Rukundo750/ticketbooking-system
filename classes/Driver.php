<?php
require_once 'Database.php'; // Adjust path as necessary

class Driver {
    private $pdo;

    public function __construct() {
        $this->pdo = Database::connect(); // Replace with your database connection logic
    }

    /**
     * Insert new driver into database
     * 
     * @param int $car_id
     * @param string $name
     * @param string $driver_name
     * @param string $contact
     * @return bool True if insertion was successful, false otherwise
     */
    public function insertDriver($car_id, $name, $driver_name) {
        try {
            $stmt = $this->pdo->prepare("INSERT INTO drivers (car_id, name, driver_name, contact) VALUES (?, ?, ?, ?)");
            $stmt->execute([$car_id, $name, $driver_name, $contact]);
            return true;
        } catch (PDOException $e) {
            // Handle database errors
            echo 'Error inserting driver: ' . $e->getMessage();
            return false;
        }
    }
}
?>
