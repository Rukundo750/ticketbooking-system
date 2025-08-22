<?php
// includes/functions.php

// IMPORTANT: This file requires config/database.php to be included.
// It relies on config/database.php to define global variables:
// $host, $db, $user, $pass, $charset, $options, and potentially $pdo.
require_once __DIR__ . '/../config/database.php';

/**
 * Establishes and returns a PDO database connection.
 * It reuses an existing connection if already established by database.php,
 * or creates a new one using the global configuration variables.
 *
 * @return PDO The PDO database connection object.
 * @throws Exception If the database connection fails.
 */
function getDbConnection() {
    // Access the global PDO object and configuration variables defined in database.php
    global $pdo, $host, $db, $user, $pass, $charset, $options;

    // Use a static variable to ensure only one connection is used within this function
    // across multiple calls in the same request.
    static $localPdoInstance = null;

    // If a PDO instance has already been created by this function, return it.
    if ($localPdoInstance !== null) {
        return $localPdoInstance;
    }

    // Attempt to use the $pdo object potentially created globally by database.php.
    // Check if it's set and is actually a PDO object.
    if (isset($pdo) && $pdo instanceof PDO) {
        $localPdoInstance = $pdo; // Use the existing PDO connection
        return $localPdoInstance;
    }

    // If no PDO object exists globally (or it's not a valid PDO instance),
    // then attempt to create a new connection using the global variables.
    try {
        // Basic check to ensure configuration variables are present
        if (!isset($host) || !isset($db) || !isset($user) || !isset($pass)) {
            // This indicates a misconfiguration in database.php
            throw new Exception("Database configuration variables (host, db, user, pass) are not properly defined or accessible.");
        }

        // Use the DSN and options from database.php. Ensure $charset and $options are also global.
        $dsn = "mysql:host=$host;dbname=$db;charset=$charset";
        $localPdoInstance = new PDO($dsn, $user, $pass, $options);
        
        // If this connection is successful, also set the global $pdo (if not already set)
        // This makes it available for other parts of your application that might expect it globally.
        if (!isset($GLOBALS['pdo'])) {
            $GLOBALS['pdo'] = $localPdoInstance;
        }

        return $localPdoInstance;

    } catch (PDOException $e) {
        // Log the specific database connection error for debugging
        error_log("Database connection failed in getDbConnection(): " . $e->getMessage());
        // Throw a generic, user-friendly error message
        throw new Exception("A database connection error occurred. Please try again later.");
    } catch (Exception $e) {
        // Catch any other unexpected errors during connection establishment
        error_log("General error in getDbConnection(): " . $e->getMessage());
        throw $e; // Re-throw the original exception
    }
}

/**
 * A utility function to safely escape HTML special characters for output.
 * Helps prevent XSS vulnerabilities.
 *
 * @param string $string The string to escape.
 * @return string The escaped string.
 */
function htmlspecialchars_($string) {
    return htmlspecialchars($string, ENT_QUOTES, 'UTF-8');
}