<?php
require_once 'Database.php';
require_once 'Car.php';

class CarManager {
    private $pdo;

    public function __construct() {
        $this->pdo = Database::connect();
    }

    public function getAllCars() {
        $cars = [];

        try {
            $stmt = $this->pdo->query("SELECT * FROM cars");
            while ($row = $stmt->fetch(PDO::FETCH_ASSOC)) {
                $cars[] = new Car($row['id'], $row['car_name']);
            }
        } catch (PDOException $e) {
            // Handle database errors
            echo 'Error fetching cars: ' . $e->getMessage();
        }

        return $cars;
    }

    // Add more methods as per car management needs (e.g., addCar, updateCar, deleteCar, etc.)
}
?>
