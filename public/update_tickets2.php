<?php
session_start();

// Check if admin is logged in
if (!isset($_SESSION['admin_id'])) {
    header('Location: admin_login.php');
    exit;
}

// Include database connection
require '../config/database.php'; // Adjust the path as necessary

// Initialize variables
$message = "";
$ticket = [];
$destinationPrices = []; // Initialize an empty array for destination prices

// Check if ticket_id is provided
if (!isset($_GET['ticket_id'])) {
    header('Location: view_requests.php');
    exit;
}

$ticket_id = $_GET['ticket_id'];

// Fetch ticket details including user and car information
try {
    // Fetch ticket details
    $stmt = $pdo->prepare("SELECT t.*, u.fullname AS full_name, c.name AS car_name
                           FROM tickets2 t
                           JOIN users u ON t.user_id = u.id
                           LEFT JOIN cars c ON t.car_id = c.id
                           WHERE t.id = ?");
    $stmt->execute([$ticket_id]);
    $ticket = $stmt->fetch(PDO::FETCH_ASSOC);

    if (!$ticket) {
        throw new Exception("Ticket not found.");
    }

    // Fetch destination prices from the database
    $stmt = $pdo->query("SELECT destination, ticket_price FROM destinationprices");
    while ($row = $stmt->fetch(PDO::FETCH_ASSOC)) {
        $destinationPrices[$row['destination']] = $row['ticket_price'];
    }
} catch (Exception $e) {
    $message = $e->getMessage();
}

// Handle form submission for updating ticket
if ($_SERVER['REQUEST_METHOD'] === 'POST' && isset($_POST['update_ticket'])) {
    $destination = $_POST['destination'];
    $ticket_price = $_POST['ticket_price'];

    // Validate input (add more validation as per your requirements)
    if (empty($destination) || empty($ticket_price)) {
        $message = "All fields are required.";
    } else {
        // Update ticket in database
        try {
            $stmt = $pdo->prepare("UPDATE tickets2 SET destination = ?, ticket_price = ? WHERE id = ?");
            $stmt->execute([$destination, $ticket_price, $ticket_id]);

            // Redirect to view requests page
            header('Location: view_all_customers.php');
            exit;
        } catch (PDOException $e) {
            $message = "Error updating ticket: " . $e->getMessage();
        }
    }
}
?>

<!DOCTYPE html>
<html lang="en">
<head>
    <meta charset="UTF-8">
    <meta name="viewport" content="width=device-width, initial-scale=1.0">
    <title>Update Ticket</title>
    <link rel="stylesheet" type="text/css" href="../public/common.css">
    <style>
        .container {
            width: 70%;
            margin: 0 auto;
            padding: 25px;
        }
        .message {
            margin-top: 20px;
            padding: 10px;
            background-color: #f8d7da;
            border: 1px solid #f5c6cb;
            border-radius: 4px;
            color: #721c24;
        }
        .form-group {
            margin-bottom: 15px;
        }
        .form-group label {
            display: block;
            font-weight: bold;
            margin-bottom: 5px;
        }
        .form-group input, .form-group select {
            width: 100%;
            padding: 8px;
            box-sizing: border-box;
            border: 1px solid #ccc;
            border-radius: 4px;
        }
        .form-group input[readonly] {
            background-color: #f0f0f0; /* Read-only background color */
        }
        .form-group button {
            background-color: #007bff;
            color: #fff;
            border: none;
            padding: 8px 16px;
            cursor: pointer;
            border-radius: 4px;
            margin-top: 10px; /* Adjusted margin */
        }
        .form-group button:hover {
            background-color: #0056b3;
        }
        .back-button {
            background-color: #6c757d;
            color: #fff;
            border: none;
            padding: 8px 16px;
            cursor: pointer;
            border-radius: 4px;
            float: right; /* Align to right */
        }
        .back-button:hover {
            background-color: #5a6268;
        }
    </style>
</head>
<body>
    <div class="container">
        <h1>Update Ticket</h1>
        <?php if (!empty($message)): ?>
            <div class="message"><?php echo $message; ?></div>
        <?php endif; ?>
        <form action="update_tickets2.php?ticket_id=<?php echo $ticket_id; ?>" method="post">
            <div class="form-group">
                <label for="full_name">Full Name:</label>
                <input type="text" id="full_name" name="full_name" value="<?php echo htmlspecialchars($ticket['full_name'] ?? ''); ?>" required readonly>
            </div>
            <div class="form-group">
                <label for="car_name">Car Name:</label>
                <input type="text" id="car_name" name="car_name" value="<?php echo htmlspecialchars($ticket['car_name'] ?? ''); ?>" readonly>
            </div>
            <div class="form-group">
                <label for="destination">Destination:</label>
                <select id="destination" name="destination" onchange="updateTicketPrice(this.value)" required>
                    <option value=""></option>
                    <?php foreach ($destinationPrices as $dest => $price): ?>
                        <option value="<?php echo htmlspecialchars($dest); ?>" <?php echo ($ticket['destination'] === $dest) ? 'selected' : ''; ?>><?php echo htmlspecialchars($dest); ?></option>
                    <?php endforeach; ?>
                </select>
            </div>
            <div class="form-group">
                <label for="ticket_price">Ticket Price:</label>
                <input type="number" id="ticket_price" name="ticket_price" value="<?php echo htmlspecialchars($ticket['ticket_price'] ?? ''); ?>" required readonly>
            </div>
            <div class="form-group">
                <button type="submit" name="update_ticket">Update</button>
                <a href="view_all_customers.php" class="back-button" style="text-decoration:none;">Back</a>
            </div>
        </form>
    </div>

    <script>
        function updateTicketPrice(destination) {
            // Get the ticket price for the selected destination via AJAX
            var xhr = new XMLHttpRequest();
            xhr.open('GET', 'fetch_ticket_price.php?destination=' + encodeURIComponent(destination), true);
            xhr.onload = function() {
                if (xhr.status === 200) {
                    var price = parseFloat(xhr.responseText);
                    if (!isNaN(price)) {
                        document.getElementById('ticket_price').value = price.toFixed(2); // Update ticket price input field
                    } else {
                        console.error('Invalid ticket price:', xhr.responseText);
                        document.getElementById('ticket_price').value = ''; // Reset to empty or default value
                    }
                } else {
                    console.error('Request failed. Status:', xhr.status);
                    document.getElementById('ticket_price').value = ''; // Reset to empty or default value
                }
            };
            xhr.send();
        }
    </script>
</body>
</html>
