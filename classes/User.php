<?php
require_once 'Database.php'; // Adjust path as necessary

class User {
    private $pdo;

    public function __construct() {
        $this->pdo = Database::connect(); // Replace with your database connection logic
    }

    /**
     * Insert new user into users table
     * 
     * @param string $username
     * @param string $password
     * @param string $fullname
     * @param string $email
     * @param string $phone
     * @return bool True if insertion was successful, false otherwise
     */
    public function insertUser($username, $password, $fullname, $email, $phone) {
        try {
            $stmt = $this->pdo->prepare("INSERT INTO users (username, password, fullname, email, phone) 
                                         VALUES (?, ?, ?, ?, ?)");
            $stmt->execute([$username, $password, $fullname, $email, $phone]);
            return true;
        } catch (PDOException $e) {
            // Handle database errors
            echo 'Error inserting user into users: ' . $e->getMessage();
            return false;
        }
    }
}
?>
