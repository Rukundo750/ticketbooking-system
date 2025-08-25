<?php
class User {
    private $pdo;

    public function __construct($pdo) {
        $this->pdo = $pdo;
    }

    public function register($username, $password, $fullname, $email, $phone) {
        // Prepare SQL statement
        $stmt = $this->pdo->prepare("INSERT INTO users (username, password, fullname, email, phone) VALUES (?, ?, ?, ?, ?)");

        // Bind parameters and execute
        return $stmt->execute([$username, $password, $fullname, $email, $phone]);
    }

    // Other methods for login, user retrieval, etc.
}
?>
