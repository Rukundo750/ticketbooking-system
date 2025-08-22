<?php
require_once 'Database.php'; // Adjust path as necessary

class Destination {
    private $pdo;

    public function __construct() {
        $this->pdo = Database::connect(); // Replace with your database connection logic
    }

    /**
     * Insert new destination into database
     * 
     * @param string $destination
     * @param float $ticket_price
     * @return bool True if insertion was successful, false otherwise
     */
    public function insertDestination($destination, $ticket_price) {
        try {
            $stmt = $this->pdo->prepare("INSERT INTO destinations (destination, ticket_price) VALUES (?, ?)");
            $stmt->execute([$destination, $ticket_price]);
            return true;
        } catch (PDOException $e) {
            // Handle database errors
            echo 'Error inserting destination: ' . $e->getMessage();
            return false;
        }
    }
}
?>
