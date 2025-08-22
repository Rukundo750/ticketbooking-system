<?php
// admin_logout.php

// Ensure session cookie parameters are consistent if session_start() is called
// without prior session_set_cookie_params in a previous script.
session_set_cookie_params([
    'lifetime' => 0,            // Will make the cookie expire on browser close
    'path' => '/',
    'domain' => $_SERVER['HTTP_HOST'],
    'secure' => isset($_SERVER['HTTPS']) && $_SERVER['HTTPS'] === 'on',
    'httponly' => true,
    'samesite' => 'Lax'
]);
session_start(); // Start the session to access and destroy it

// Unset all session variables
$_SESSION = array();

// Destroy the session data on the server
session_destroy();

// Explicitly unset the session cookie on the client side
// This is critical for immediate logout on the browser.
// Get current session cookie parameters to ensure the cookie is deleted correctly.
$params = session_get_cookie_params();
setcookie(
    session_name(), // The name of the session cookie (e.g., 'PHPSESSID')
    '',             // Empty value
    time() - 42000, // A time in the past to expire the cookie immediately
    $params['path'],
    $params['domain'],
    $params['secure'],
    $params['httponly']
);

// Redirect to the admin login page
header('Location: admin_login.php');
exit; // Stop further script execution immediately
?>