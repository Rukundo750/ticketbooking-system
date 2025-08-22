<?php
// force_admin_login.php

// Ensure session parameters are consistent for proper session handling
session_set_cookie_params([
    'lifetime' => 0,            // Session cookie expires on browser close
    'path' => '/',
    'domain' => $_SERVER['HTTP_HOST'],
    'secure' => isset($_SERVER['HTTPS']) && $_SERVER['HTTPS'] === 'on',
    'httponly' => true,
    'samesite' => 'Lax'
]);
session_start(); // Start session to access and destroy any existing admin session

// Unset the specific admin session variable (important if multiple session types exist)
unset($_SESSION['admin_id']);

// If you want to completely destroy the entire session (for both user and admin, if they share sessions),
// uncomment the following lines. BE CAREFUL if users and admins share the same session,
// as this will log out the *user* too.
// If admin and user sessions are distinct (e.g., different session names or separate login flows),
// then 'unset($_SESSION['admin_id'])' is usually sufficient.
// $_SESSION = array(); // Clear all session variables
// session_destroy(); // Destroy session data on the server
// // Also explicitly clear the session cookie on the client
// $params = session_get_cookie_params();
// setcookie(
//     session_name(), '', time() - 42000,
//     $params['path'], $params['domain'], $params['secure'], $params['httponly']
// );

// Redirect to the admin login page
header('Location: admin_login.php');
exit; // Stop script execution
?>