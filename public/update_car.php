<?php
session_start();

if (!isset($_SESSION['admin_id'])) {
    header('Location: admin_login.php');
    exit;
}

require '../config/database.php';

$message = "";
$car = [];
$companies = [];

try {
    // Fetch all companies for dropdown
    $stmt_companies = $pdo->prepare("SELECT id, name FROM companies ORDER BY name");
    $stmt_companies->execute();
    $companies = $stmt_companies->fetchAll(PDO::FETCH_ASSOC);
} catch (PDOException $e) {
    error_log("Error fetching companies: " . $e->getMessage());
}

if (isset($_GET['id'])) {
    $car_id = $_GET['id'];
    try {
        $stmt = $pdo->prepare("SELECT id, company_id, plate_number, name, capacity FROM cars WHERE id = ?");
        $stmt->execute([$car_id]);
        $car = $stmt->fetch(PDO::FETCH_ASSOC);

        if (!$car) {
            $message = "Car not found.";
        }
    } catch (PDOException $e) {
        $message = "Error fetching car details: " . $e->getMessage();
    }
}

if ($_SERVER['REQUEST_METHOD'] === 'POST' && isset($_POST['update'])) {
    $car_id_from_post = $_POST['car_id'];
    $company_id = $_POST['company_id'];
    $plate_number = $_POST['plate_number'];
    $car_name = $_POST['car_name'];
    $capacity = $_POST['capacity'];

    try {
        $stmt = $pdo->prepare("UPDATE cars SET company_id = ?, plate_number = ?, name = ?, capacity = ? WHERE id = ?");
        $stmt->execute([$company_id, $plate_number, $car_name, $capacity, $car_id_from_post]);

        header('Location: view_cars.php');
        exit;
    } catch (PDOException $e) {
        $message = "Error updating car details: " . $e->getMessage();
    }
}

// AJAX handler to return plate numbers for a company
if (isset($_GET['action']) && $_GET['action'] === 'get_plate_numbers' && isset($_GET['company_id'])) {
    $company_id_ajax = $_GET['company_id'];
    try {
        $stmt = $pdo->prepare("SELECT plate_number, name FROM cars WHERE company_id = ?");
        $stmt->execute([$company_id_ajax]);
        $plates = $stmt->fetchAll(PDO::FETCH_ASSOC);

        header('Content-Type: application/json');
        echo json_encode($plates);
        exit;
    } catch (PDOException $e) {
        header('Content-Type: application/json');
        echo json_encode([]);
        exit;
    }
}

?>



<!DOCTYPE html>
<html lang="en">
<head>
    <meta charset="UTF-8">
    <meta name="viewport" content="width=device-width, initial-scale=1.0">
    <title>Update Car</title>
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
            max-width: 550px;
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

        .form-group {
            margin-bottom: 32px;
            position: relative;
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
        input[type="number"],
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
        @media (max-width: 640px) {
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
        .form-group:nth-child(2) { animation-delay: 0.2s; }
        .form-group:nth-child(3) { animation-delay: 0.3s; }
        .form-group:nth-child(4) { animation-delay: 0.4s; }
        .form-group:nth-child(5) { animation-delay: 0.5s; }
        .form-group:nth-child(6) { animation-delay: 0.6s; }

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

        /* No car found state */
        .no-car-message {
            text-align: center;
            padding: 40px 20px;
            color: #6b7280;
            font-size: 18px;
        }

        .no-car-message i {
            font-size: 64px;
            color: #d1d5db;
            margin-bottom: 20px;
        }
    </style>
</head>
<body>
    <div class="form-container">
        <div class="form-header">
            <h1>
                <i class="fas fa-car header-icon"></i>
                Update Car Details
            </h1>
            <p>Modify vehicle information and settings</p>
        </div>

        <?php if (!empty($message)): ?>
        <div class="message <?php echo strpos($message, 'Error') === 0 ? 'error' : 'success'; ?>">
            <i class="fas <?php echo strpos($message, 'Error') === 0 ? 'fa-exclamation-circle' : 'fa-check-circle'; ?>"></i>
            <span><?php echo htmlspecialchars($message); ?></span>
        </div>
        <?php endif; ?>

        <?php if (!empty($car)): ?>
        <form method="post" action="update_car.php?id=<?php echo htmlspecialchars($car['id']); ?>" id="updateCarForm">
            <div class="form-group">
                <label for="car_id">
                    <i class="fas fa-hashtag"></i> Car ID
                </label>
                <div class="input-group">
                    <input type="text" 
                           id="car_id" 
                           name="car_id" 
                           value="<?php echo htmlspecialchars($car['id']); ?>" 
                           readonly>
                    <i class="fas fa-hashtag input-icon"></i>
                </div>
            </div>

            <div class="form-group">
                <label for="company_id">
                    <i class="fas fa-building"></i> Company
                </label>
                <div class="input-group">
                    <select id="company_id" name="company_id" required>
                        <option value="">-- Select Company --</option>
                        <?php foreach ($companies as $company_option): ?>
                            <option value="<?php echo htmlspecialchars($company_option['id']); ?>"
                                <?php echo ($company_option['id'] == $car['company_id']) ? 'selected' : ''; ?>>
                                <?php echo htmlspecialchars($company_option['name']); ?>
                            </option>
                        <?php endforeach; ?>
                    </select>
                    <i class="fas fa-building input-icon"></i>
                </div>
            </div>

            <div class="form-group">
                <label for="plate_number">
                    <i class="fas fa-id-card"></i> Plate Number
                </label>
                <div class="input-group">
                    <select id="plate_number" name="plate_number" required>
                        <option value="">-- Select Plate Number --</option>
                        <!-- Options loaded dynamically via JS -->
                    </select>
                    <i class="fas fa-id-card input-icon"></i>
                </div>
            </div>

            <div class="form-group">
                <label for="car_name">
                    <i class="fas fa-car-side"></i> Car Name (Model)
                </label>
                <div class="input-group">
                    <input type="text" 
                           id="car_name" 
                           name="car_name" 
                           readonly>
                    <i class="fas fa-car-side input-icon"></i>
                </div>
            </div>

            <div class="form-group">
                <label for="capacity">
                    <i class="fas fa-users"></i> Capacity
                </label>
                <div class="input-group">
                    <input type="number" 
                           id="capacity" 
                           name="capacity" 
                           min="1" 
                           value="<?php echo htmlspecialchars($car['capacity']); ?>" 
                           required>
                    <i class="fas fa-users input-icon"></i>
                </div>
            </div>

            <div class="button-group">
                <button type="submit" name="update" class="btn btn-primary" id="updateBtn">
                    <i class="fas fa-save"></i>
                    Update Car
                </button>
                <a href="view_cars.php" class="btn btn-secondary">
                    <i class="fas fa-arrow-left"></i>
                    Go Back
                </a>
            </div>
        </form>
        <?php else: ?>
        <div class="no-car-message">
            <i class="fas fa-car"></i>
            <p>No car found for the given ID.</p>
            <a href="view_cars.php" class="btn btn-secondary" style="margin-top: 20px;">
                <i class="fas fa-arrow-left"></i>
                Back to Cars List
            </a>
        </div>
        <?php endif; ?>
    </div>

    <script>
        const companies = <?php echo json_encode($companies); ?>;
        const car = <?php echo json_encode($car); ?>;

        const companySelect = document.getElementById('company_id');
        const plateSelect = document.getElementById('plate_number');
        const carNameInput = document.getElementById('car_name');

        // Function to fetch plate numbers based on selected company
        async function fetchPlateNumbers(companyId) {
            if (!companyId) {
                plateSelect.innerHTML = '<option value="">-- Select Plate Number --</option>';
                carNameInput.value = '';
                return;
            }

            // Show loading state
            plateSelect.innerHTML = '<option value="">Loading...</option>';
            plateSelect.disabled = true;

            try {
                const response = await fetch(`update_car.php?action=get_plate_numbers&company_id=${companyId}`);
                const plates = await response.json();

                let options = '<option value="">-- Select Plate Number --</option>';
                plates.forEach(p => {
                    // Mark the plate selected if matches current car plate number
                    const selected = (p.plate_number === car.plate_number) ? 'selected' : '';
                    options += `<option value="${p.plate_number}" data-name="${p.name}" ${selected}>${p.plate_number}</option>`;
                });
                plateSelect.innerHTML = options;
                plateSelect.disabled = false;

                // Trigger change to update car name
                updateCarName();

            } catch (error) {
                console.error('Error fetching plate numbers:', error);
                plateSelect.innerHTML = '<option value="">Error loading plates</option>';
                plateSelect.disabled = false;
            }
        }

        // Update car name input based on selected plate number
        function updateCarName() {
            const selectedOption = plateSelect.options[plateSelect.selectedIndex];
            if (selectedOption && selectedOption.dataset.name) {
                carNameInput.value = selectedOption.dataset.name;
            } else {
                carNameInput.value = '';
            }
        }

        // On company change, fetch plates
        companySelect.addEventListener('change', () => {
            fetchPlateNumbers(companySelect.value);
        });

        // On plate number change, update car name
        plateSelect.addEventListener('change', updateCarName);

        // Form submission handling
        document.getElementById('updateCarForm').addEventListener('submit', function(e) {
            const submitBtn = document.getElementById('updateBtn');
            submitBtn.classList.add('btn-loading');
            submitBtn.innerHTML = '<i class="fas fa-spinner fa-spin"></i> Updating...';
        });

        // Enhanced input interactions
        const inputs = document.querySelectorAll('input[type="text"], input[type="number"], select');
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

        // Initialize form values on page load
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

            // Initialize car data
            if (car.company_id) {
                fetchPlateNumbers(car.company_id);
            }
        });
    </script>

   
</body>
</html>