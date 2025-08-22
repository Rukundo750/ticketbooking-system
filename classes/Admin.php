<?php
require_once 'Admin.php'; // Include the Admin class

// Example usage
$admin = new Admin();

$username = "admin_user"; // Replace with actual admin username
$password = "admin_password"; // Replace with actual admin password

// Insert new admin
if ($admin->insertAdmin($username, $password)) {
    echo "Admin inserted successfully.";
} else {
    echo "Failed to insert admin.";
}
?>
