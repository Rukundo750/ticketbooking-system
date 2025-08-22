<?php
require_once 'Database.php'; // Adjust path as necessary

class Company {
    private $pdo;

    public function __construct() {
        $this->pdo = Database::connect(); // Replace with your database connection logic
    }

    /**
     * Insert new company into database
     * 
     * @param int $car_id
     * @param string $company_name
     * @param string $company_contact
     * @return bool True if insertion was successful, false otherwise
     */
    public function insertCompany($car_id, $company_name, $company_contact) {
        try {
            $stmt = $this->pdo->prepare("INSERT INTO companies (car_id, company_name, company_contact) VALUES (?, ?, ?)");
            $stmt->execute([$car_id, $company_name, $company_contact]);
            return true;
        } catch (PDOException $e) {
            // Handle database errors
            echo 'Error inserting company: ' . $e->getMessage();
            return false;
        }
    }
}
?>
