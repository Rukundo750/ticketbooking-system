<?php
class Database {
    private static $pdo;

    public static function connect() {
        if (!isset(self::$pdo)) {
            try {
                self::$pdo = new PDO('mysql:host=localhost;dbname=your_database;charset=utf8', 'username', 'password');
                self::$pdo->setAttribute(PDO::ATTR_ERRMODE, PDO::ERRMODE_EXCEPTION);
            } catch (PDOException $e) {
                // Handle connection errors
                echo 'Connection failed: ' . $e->getMessage();
                die();
            }
        }
        return self::$pdo;
    }
}
?>
