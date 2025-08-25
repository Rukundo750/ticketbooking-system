<?php
// driver_interface_header.php
// This file will contain the HTML for your driver interface header.
// It should be a self-contained HTML snippet that can be included.
?>
<!DOCTYPE html>
<html>
<head>
    <title></title>
    <style>
.header {
        background-color: #3A6B6B;
        color: #ecf0f1;
        padding: 10px 20px;
        text-align: center;
        font-family: Arial, sans-serif;
        position: fixed;
  top: 0;
  left: 0;
  width: 100%;
  z-index: 1000;
  box-shadow: 0 2px 4px rgba(0,0,0,0.1); /* optional */
  height: 80px;
    }

  .text-right{
    text-align: right;
    margin-right: 40px;
  }  
    </style>

</head>
<body>

    <header class="header">
    <div class="flex items-center">
        <!-- "Back to Dashboard" link on the left side -->
        <a href="dashboard.php" class="text-white text-sm md:text-base px-3 py-1 rounded-md hover:bg-blue-700 transition duration-200 ease-in-out">
             <!-- &larr;  Back to Dashboard -->
        </a>
    </div>
    <h3 class="text-xl font-bold flex-grow text-center">Online Tickets Management System - Welcome To Our Driver Interface</h3>
    <div class="text-right">
        <?php if (isset($_SESSION['driver_name']) && isset($_SESSION['car_id'])): ?>
            <p class="text-sm mt-1">Logged in as: <span class="font-semibold"><?php echo htmlspecialchars($_SESSION['driver_name']); ?></span> (Car ID: <span class="font-semibold"><?php echo htmlspecialchars($_SESSION['car_id']); ?></span>)</p>
        <?php endif; ?>
    </div>
</header>
<div style="height: 80px;"></div> <!-- Spacer for fixed header -->

</body>
</html>

