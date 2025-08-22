<?php
require_once 'Database.php';

class AdminInterface {
    private $pdo;

    public function __construct() {
        $this->pdo = Database::connect();
    }

    // Implement methods for admin interface operations (e.g., loginAdmin, viewRequests, etc.)
}
?>
