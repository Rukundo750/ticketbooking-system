<?php
require_once 'Database.php';

class DriverInterface {
    private $pdo;

    public function __construct() {
        $this->pdo = Database::connect();
    }

    // Implement methods for driver interface operations (e.g., verifyDriver, sendLocation, etc.)
}
?>
