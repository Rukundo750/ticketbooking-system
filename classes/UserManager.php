<?php
require_once 'Database.php';
require_once 'User.php';

class UserManager {
    private $pdo;

    public function __construct() {
        $this->pdo = Database::connect();
    }

    public function getUserById($userId) {
        $stmt = $this->pdo->prepare("SELECT * FROM users WHERE id = ?");
        $stmt->execute([$userId]);
        $user = $stmt->fetch(PDO::FETCH_ASSOC);

        if ($user) {
            return new User($user['id'], $user['fullname'], $user['email']);
        }
        return null;
    }

    // Add more methods as per user management needs (e.g., createUser, updateUser, deleteUser, etc.)
}
?>
