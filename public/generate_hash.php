  <?php
// Change this to the password you want for the admin
$password = 'Eric@!99';

// Generate a hashed version
$hashed = password_hash($password, PASSWORD_DEFAULT);

// Output the hash
echo "Hashed Password: <br><textarea rows='3' cols='80'>" . $hashed . "</textarea>";
?>
