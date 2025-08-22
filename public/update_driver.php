<?php
session_start();

// ✅ Check if admin is logged in
if (!isset($_SESSION['admin_id'])) {
    header('Location: admin_login.php');
    exit;
}

// ✅ Database connection
require '../config/database.php';

$message = "";
$driver = [];
$cars_for_dropdown = [];

// ✅ Redirect if no ID
if (!isset($_GET['id']) || empty($_GET['id'])) {
    header('Location: view_drivers.php');
    exit;
}

$driver_id = $_GET['id'];

// ✅ Fetch driver info
try {
    // Corrected Query: Removed 'car_name' which doesn't exist in the 'drivers' table
    $query = "SELECT id, name, license_number, category, plate_number, phone, email FROM drivers WHERE id = ?";
    $stmt = $pdo->prepare($query);
    $stmt->execute([$driver_id]);
    $driver = $stmt->fetch(PDO::FETCH_ASSOC);

    if (!$driver) {
        header('Location: view_drivers.php');
        exit;
    }

    // ✅ Fetch cars for dropdown (with car_name)
    $stmt_cars = $pdo->prepare("SELECT id, plate_number, name AS car_name FROM cars ORDER BY plate_number");
    $stmt_cars->execute();
    $cars_for_dropdown = $stmt_cars->fetchAll(PDO::FETCH_ASSOC);

} catch (PDOException $e) {
    $message = "Error fetching details: " . $e->getMessage();
}

// ✅ Handle update form submission
if ($_SERVER['REQUEST_METHOD'] === 'POST') {
    $name = $_POST['name'];
    $license_number = $_POST['license_number'];
    $category = $_POST['category'];
    $plate_number = $_POST['plate_number'];
    $car_name = $_POST['car_name'];
    $phone = $_POST['phone'];
    $email = $_POST['email'];
    $password = !empty($_POST['password']) ? password_hash($_POST['password'], PASSWORD_DEFAULT) : null;

    try {
        if ($password) {
            // Corrected query: Removed 'car_name' from the update statement
            $update_query = "UPDATE drivers SET name=?, license_number=?, category=?, plate_number=?, phone=?, email=?, password=? WHERE id=?";
            $stmt = $pdo->prepare($update_query);
            // Corrected parameters: Removed $car_name from the execute array
            $stmt->execute([$name, $license_number, $category, $plate_number, $phone, $email, $password, $driver_id]);
        } else {
            // Corrected query: Removed 'car_name' from the update statement
            $update_query = "UPDATE drivers SET name=?, license_number=?, category=?, plate_number=?, phone=?, email=? WHERE id=?";
            $stmt = $pdo->prepare($update_query);
            // Corrected parameters: Removed $car_name from the execute array
            $stmt->execute([$name, $license_number, $category, $plate_number, $phone, $email, $driver_id]);
        }

        header('Location: view_drivers.php');
        exit;
    } catch (PDOException $e) {
        $message = "Error updating driver: " . $e->getMessage();
    }
}
?>


<!DOCTYPE html>
<html lang="en">
<head>
    <meta charset="UTF-8">
    <meta name="viewport" content="width=device-width, initial-scale=1.0">
    <title>Update Driver</title>
    <link href="https://cdnjs.cloudflare.com/ajax/libs/font-awesome/6.4.0/css/all.min.css" rel="stylesheet">
    <style>
        * {
            margin: 0;
            padding: 0;
            box-sizing: border-box;
        }

        body {
            font-family: 'Inter', -apple-system, BlinkMacSystemFont, 'Segoe UI', Roboto, sans-serif;
            background: linear-gradient(135deg, #667eea 0%, #764ba2 100%);
            min-height: 100vh;
            display: flex;
            align-items: center;
            justify-content: center;
            padding: 20px;
        }

        .form-container {
            background: rgba(255, 255, 255, 0.95);
            backdrop-filter: blur(20px);
            border-radius: 24px;
            padding: 48px;
            width: 100%;
            max-width: 600px;
            box-shadow: 0 32px 64px rgba(0, 0, 0, 0.12);
            border: 1px solid rgba(255, 255, 255, 0.2);
            position: relative;
            overflow: hidden;
        }

        .form-container::before {
            content: '';
            position: absolute;
            top: 0;
            left: 0;
            right: 0;
            height: 4px;
            background: linear-gradient(90deg, #667eea, #764ba2, #f093fb, #f5576c);
            background-size: 400% 400%;
            animation: gradientShift 3s ease infinite;
        }

        @keyframes gradientShift {
            0%, 100% { background-position: 0% 50%; }
            50% { background-position: 100% 50%; }
        }

        .form-header {
            text-align: center;
            margin-bottom: 40px;
        }

        .form-header h1 {
            font-size: 32px;
            font-weight: 700;
            color: #1f2937;
            margin-bottom: 8px;
            letter-spacing: -0.5px;
            display: flex;
            align-items: center;
            justify-content: center;
            gap: 12px;
        }

        .form-header .header-icon {
            font-size: 28px;
            color: #667eea;
        }

        .form-header p {
            color: #6b7280;
            font-size: 16px;
            font-weight: 400;
        }

        .message {
            margin-bottom: 32px;
            padding: 16px 20px;
            border-radius: 12px;
            display: flex;
            align-items: center;
            gap: 12px;
            font-weight: 500;
            animation: slideIn 0.3s ease-out;
        }

        .message.success {
            background: linear-gradient(135deg, #10b981, #059669);
            color: white;
            box-shadow: 0 8px 32px rgba(16, 185, 129, 0.2);
        }

        .message.error {
            background: linear-gradient(135deg, #ef4444, #dc2626);
            color: white;
            box-shadow: 0 8px 32px rgba(239, 68, 68, 0.2);
        }

        @keyframes slideIn {
            from { opacity: 0; transform: translateY(-10px); }
            to { opacity: 1; transform: translateY(0); }
        }

        .form-grid {
            display: grid;
            grid-template-columns: 1fr 1fr;
            gap: 24px;
            margin-bottom: 32px;
        }

        .form-group {
            position: relative;
        }

        .form-group.full-width {
            grid-column: 1 / -1;
        }

        .input-group {
            position: relative;
        }

        .input-icon {
            position: absolute;
            left: 16px;
            top: 50%;
            transform: translateY(-50%);
            color: #9ca3af;
            font-size: 18px;
            z-index: 2;
        }

        label {
            display: block;
            font-weight: 600;
            color: #374151;
            margin-bottom: 12px;
            font-size: 15px;
            letter-spacing: 0.3px;
            display: flex;
            align-items: center;
            gap: 8px;
        }

        label i {
            color: #667eea;
            font-size: 14px;
        }

        input[type="text"],
        input[type="email"],
        input[type="tel"],
        input[type="password"],
        select {
            width: 100%;
            padding: 16px 16px 16px 52px;
            font-size: 16px;
            border: 2px solid #e5e7eb;
            border-radius: 16px;
            background: #ffffff;
            transition: all 0.3s cubic-bezier(0.4, 0, 0.2, 1);
            font-weight: 500;
            color: #1f2937;
            appearance: none;
        }

        input[type="text"]:read-only {
            background: #f8fafc;
            color: #64748b;
            cursor: not-allowed;
        }

        select {
            cursor: pointer;
            background-image: url("data:image/svg+xml,%3csvg xmlns='http://www.w3.org/2000/svg' fill='none' viewBox='0 0 20 20'%3e%3cpath stroke='%236b7280' stroke-linecap='round' stroke-linejoin='round' stroke-width='1.5' d='M6 8l4 4 4-4'/%3e%3c/svg%3e");
            background-position: right 12px center;
            background-repeat: no-repeat;
            background-size: 16px;
            padding-right: 48px;
        }

        input:focus,
        select:focus {
            outline: none;
            border-color: #667eea;
            box-shadow: 0 0 0 4px rgba(102, 126, 234, 0.1);
            transform: translateY(-2px);
        }

        input:focus + .input-icon,
        select:focus + .input-icon {
            color: #667eea;
        }

        .password-toggle {
            position: absolute;
            right: 16px;
            top: 50%;
            transform: translateY(-50%);
            cursor: pointer;
            color: #9ca3af;
            font-size: 18px;
            z-index: 3;
            transition: color 0.3s ease;
        }

        .password-toggle:hover {
            color: #667eea;
        }

        .button-group {
            display: flex;
            gap: 16px;
            margin-top: 40px;
        }

        .btn {
            flex: 1;
            padding: 16px 32px;
            font-size: 16px;
            font-weight: 600;
            border: none;
            border-radius: 16px;
            cursor: pointer;
            transition: all 0.3s cubic-bezier(0.4, 0, 0.2, 1);
            text-decoration: none;
            display: inline-flex;
            align-items: center;
            justify-content: center;
            gap: 8px;
            letter-spacing: 0.3px;
            position: relative;
            overflow: hidden;
        }

        .btn-primary {
            background: linear-gradient(135deg, #667eea 0%, #764ba2 100%);
            color: white;
            box-shadow: 0 8px 32px rgba(102, 126, 234, 0.3);
        }

        .btn-primary:hover {
            transform: translateY(-3px);
            box-shadow: 0 16px 48px rgba(102, 126, 234, 0.4);
        }

        .btn-secondary {
            background: #f8fafc;
            color: #64748b;
            border: 2px solid #e2e8f0;
            box-shadow: 0 4px 16px rgba(0, 0, 0, 0.04);
        }

        .btn-secondary:hover {
            background: #f1f5f9;
            border-color: #cbd5e1;
            transform: translateY(-2px);
            box-shadow: 0 8px 24px rgba(0, 0, 0, 0.08);
        }

        .btn i {
            font-size: 16px;
        }

        /* Loading state */
        .btn-loading {
            pointer-events: none;
            opacity: 0.7;
        }

        .btn-loading::before {
            content: '';
            position: absolute;
            top: 50%;
            left: 50%;
            width: 20px;
            height: 20px;
            margin-top: -10px;
            margin-left: -10px;
            border: 2px solid transparent;
            border-top: 2px solid currentColor;
            border-radius: 50%;
            animation: spin 1s linear infinite;
        }

        @keyframes spin {
            0% { transform: rotate(0deg); }
            100% { transform: rotate(360deg); }
        }

        /* Responsive design */
        @media (max-width: 768px) {
            .form-grid {
                grid-template-columns: 1fr;
                gap: 20px;
            }
            
            .form-container {
                padding: 32px 24px;
                margin: 16px;
                border-radius: 20px;
            }

            .form-header h1 {
                font-size: 28px;
            }

            .button-group {
                flex-direction: column;
            }

            .btn {
                width: 100%;
            }
        }

        /* Custom animations */
        .form-group {
            animation: fadeInUp 0.6s ease-out;
            animation-fill-mode: backwards;
        }

        .form-group:nth-child(1) { animation-delay: 0.1s; }
        .form-group:nth-child(2) { animation-delay: 0.15s; }
        .form-group:nth-child(3) { animation-delay: 0.2s; }
        .form-group:nth-child(4) { animation-delay: 0.25s; }
        .form-group:nth-child(5) { animation-delay: 0.3s; }
        .form-group:nth-child(6) { animation-delay: 0.35s; }
        .form-group:nth-child(7) { animation-delay: 0.4s; }
        .form-group:nth-child(8) { animation-delay: 0.45s; }
        .form-group:nth-child(9) { animation-delay: 0.5s; }

        @keyframes fadeInUp {
            from {
                opacity: 0;
                transform: translateY(20px);
            }
            to {
                opacity: 1;
                transform: translateY(0);
            }
        }

        /* No driver found state */
        .no-driver-message {
            text-align: center;
            padding: 40px 20px;
            color: #6b7280;
            font-size: 18px;
        }

        .no-driver-message i {
            font-size: 64px;
            color: #d1d5db;
            margin-bottom: 20px;
        }

        /* Password hint */
        .password-hint {
            font-size: 13px;
            color: #6b7280;
            margin-top: 4px;
            font-style: italic;
        }
    </style>
</head>
<body>
    <div class="form-container">
        <div class="form-header">
            <h1>
                <i class="fas fa-user-edit header-icon"></i>
                Update Driver
            </h1>
            <p>Modify driver information and credentials</p>
        </div>

        <?php if (!empty($message)): ?>
        <div class="message <?php echo strpos($message, 'Error') === 0 ? 'error' : 'success'; ?>">
            <i class="fas <?php echo strpos($message, 'Error') === 0 ? 'fa-exclamation-circle' : 'fa-check-circle'; ?>"></i>
            <span><?php echo htmlspecialchars($message); ?></span>
        </div>
        <?php endif; ?>

        <?php if ($driver): ?>
        <form method="post" action="update_driver.php?id=<?php echo $driver['id']; ?>" id="updateDriverForm">
            <div class="form-grid">
                <div class="form-group">
                    <label for="name">
                        <i class="fas fa-user"></i> Driver Name
                    </label>
                    <div class="input-group">
                        <input type="text" 
                               id="name" 
                               name="name" 
                               value="<?php echo htmlspecialchars($driver['name']); ?>" 
                               required
                               autocomplete="name">
                        <i class="fas fa-user input-icon"></i>
                    </div>
                </div>

                <div class="form-group">
                    <label for="license_number">
                        <i class="fas fa-id-card"></i> License Number
                    </label>
                    <div class="input-group">
                        <input type="text" 
                               id="license_number" 
                               name="license_number" 
                               value="<?php echo htmlspecialchars($driver['license_number']); ?>" 
                               required>
                        <i class="fas fa-id-card input-icon"></i>
                    </div>
                </div>

                <div class="form-group">
                    <label for="category">
                        <i class="fas fa-certificate"></i> Category
                    </label>
                    <div class="input-group">
                        <input type="text" 
                               id="category" 
                               name="category" 
                               value="<?php echo htmlspecialchars($driver['category']); ?>" 
                               required>
                        <i class="fas fa-certificate input-icon"></i>
                    </div>
                </div>

                <div class="form-group">
                    <label for="plate_number">
                        <i class="fas fa-car"></i> Assigned Car Plate
                    </label>
                    <div class="input-group">
                        <select id="plate_number" name="plate_number" onchange="fillCarName()" required>
                            <option value="">-- Select Plate Number --</option>
                            <?php foreach ($cars_for_dropdown as $car): ?>
                                <option value="<?php echo htmlspecialchars($car['plate_number']); ?>"
                                        data-car-name="<?php echo htmlspecialchars($car['car_name']); ?>"
                                        <?php echo ($car['plate_number'] == $driver['plate_number']) ? 'selected' : ''; ?>>
                                        <?php echo htmlspecialchars($car['plate_number']); ?>
                                </option>
                            <?php endforeach; ?>
                        </select>
                        <i class="fas fa-car input-icon"></i>
                    </div>
                </div>

                <div class="form-group full-width">
                    <label for="car_name">
                        <i class="fas fa-car-side"></i> Car Name
                    </label>
                    <div class="input-group">
                        <input type="text" 
                               id="car_name" 
                               name="car_name" 
                               value="<?php echo htmlspecialchars($driver['car_name'] ?? ''); ?>" 
                               readonly>
                        <i class="fas fa-car-side input-icon"></i>
                    </div>
                </div>

                <div class="form-group">
                    <label for="phone">
                        <i class="fas fa-phone"></i> Phone Number
                    </label>
                    <div class="input-group">
                        <input type="tel" 
                               id="phone" 
                               name="phone" 
                               value="<?php echo htmlspecialchars($driver['phone']); ?>" 
                               required
                               autocomplete="tel">
                        <i class="fas fa-phone input-icon"></i>
                    </div>
                </div>

                <div class="form-group">
                    <label for="email">
                        <i class="fas fa-envelope"></i> Email Address
                    </label>
                    <div class="input-group">
                        <input type="email" 
                               id="email" 
                               name="email" 
                               value="<?php echo htmlspecialchars($driver['email']); ?>" 
                               required
                               autocomplete="email">
                        <i class="fas fa-envelope input-icon"></i>
                    </div>
                </div>

                <div class="form-group full-width">
                    <label for="password">
                        <i class="fas fa-lock"></i> Password
                    </label>
                    <div class="input-group">
                        <input type="password" 
                               id="password" 
                               name="password"
                               autocomplete="new-password">
                        <i class="fas fa-lock input-icon"></i>
                        <i class="fas fa-eye password-toggle" onclick="togglePassword()"></i>
                    </div>
                    <div class="password-hint">Leave blank to keep current password</div>
                </div>
            </div>

            <div class="button-group">
                <button type="submit" class="btn btn-primary" id="updateBtn">
                    <i class="fas fa-save"></i>
                    Update Driver
                </button>
                <a href="view_drivers.php" class="btn btn-secondary">
                    <i class="fas fa-arrow-left"></i>
                    Go Back
                </a>
            </div>
        </form>
        <?php else: ?>
        <div class="no-driver-message">
            <i class="fas fa-user-slash"></i>
            <p>No driver found for this ID.</p>
            <a href="view_drivers.php" class="btn btn-secondary" style="margin-top: 20px;">
                <i class="fas fa-arrow-left"></i>
                Back to Drivers List
            </a>
        </div>
        <?php endif; ?>
    </div>

    <script>
        function fillCarName() {
            const select = document.getElementById('plate_number');
            const carNameInput = document.getElementById('car_name');
            const selectedOption = select.options[select.selectedIndex];
            const carName = selectedOption.getAttribute('data-car-name');
            carNameInput.value = carName ? carName : '';
        }

        function togglePassword() {
            const passwordInput = document.getElementById('password');
            const toggleIcon = document.querySelector('.password-toggle');
            
            if (passwordInput.type === 'password') {
                passwordInput.type = 'text';
                toggleIcon.classList.remove('fa-eye');
                toggleIcon.classList.add('fa-eye-slash');
            } else {
                passwordInput.type = 'password';
                toggleIcon.classList.remove('fa-eye-slash');
                toggleIcon.classList.add('fa-eye');
            }
        }

        // Form submission handling
        document.getElementById('updateDriverForm').addEventListener('submit', function(e) {
            const submitBtn = document.getElementById('updateBtn');
            submitBtn.classList.add('btn-loading');
            submitBtn.innerHTML = '<i class="fas fa-spinner fa-spin"></i> Updating...';
        });

        // Enhanced input interactions
        const inputs = document.querySelectorAll('input[type="text"], input[type="email"], input[type="tel"], input[type="password"], select');
        inputs.forEach(input => {
            input.addEventListener('focus', function() {
                if (!this.readOnly && !this.disabled) {
                    this.parentElement.style.transform = 'scale(1.02)';
                }
            });
            
            input.addEventListener('blur', function() {
                this.parentElement.style.transform = 'scale(1)';
            });
        });

        // Initialize form on page load
        window.addEventListener('DOMContentLoaded', () => {
            // Add entrance animation
            const container = document.querySelector('.form-container');
            container.style.opacity = '0';
            container.style.transform = 'translateY(30px)';
            
            setTimeout(() => {
                container.style.transition = 'all 0.6s cubic-bezier(0.4, 0, 0.2, 1)';
                container.style.opacity = '1';
                container.style.transform = 'translateY(0)';
            }, 100);

            // Initialize car name
            fillCarName();
        });
    </script>

    
</body>
</html>