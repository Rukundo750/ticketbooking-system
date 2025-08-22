<?php
require_once 'Database.php';

class Dashboard {
    private $pdo;

    public function __construct() {
        $this->pdo = Database::connect
