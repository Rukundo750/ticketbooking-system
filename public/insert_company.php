<?php
session_start();

// Check if admin is logged in
if (!isset($_SESSION['admin_id'])) {
    header('Location: admin_login.php');
    exit;
}

// Include database connection
require '../config/database.php';

// Handle company insertion
if ($_SERVER['REQUEST_METHOD'] === 'POST') {
    $company_name = $_POST['company_name'];
    $phone = $_POST['phone'];
    $email = $_POST['email'];

    // Validation and Duplicate Check
    $stmt = $pdo->prepare("SELECT COUNT(*) FROM companies WHERE name = ? OR email = ?");
    $stmt->execute([$company_name, $email]);
    $count = $stmt->fetchColumn();

    if ($count > 0) {
        $error_message = "A company with this name or email already exists!";
    } else {
        $stmt = $pdo->prepare("INSERT INTO companies (name, phone, email) VALUES (?, ?, ?)");
        try {
            if ($stmt->execute([$company_name, $phone, $email])) {
                $success_message = "Company added successfully!";
                // Redirect after success
                header('Location: view_companies.php');
                exit;
            } else {
                $error_message = "Error inserting company.";
            }
        } catch (PDOException $e) {
            $error_message = "Error adding company: " . $e->getMessage();
        }
    }
}
?>



<!DOCTYPE html>
<html lang="en">
<head>
    <meta charset="UTF-8">
    <meta name="viewport" content="width=device-width, initial-scale=1.0">
    <title>Insert Company</title>
    <link href="https://cdnjs.cloudflare.com/ajax/libs/font-awesome/6.0.0/css/all.min.css" rel="stylesheet">
    <link rel="stylesheet" href="../public/common.css">
    <style>
        * {
            margin: 0;
            padding: 0;
            box-sizing: border-box;
        }

        body {
            font-family: 'Inter', -apple-system, BlinkMacSystemFont, 'Segoe UI', sans-serif;
            background: linear-gradient(135deg, #667eea 0%, #764ba2 100%);
            min-height: 100vh;
            padding: 20px;
            color: #2d3748;
        }

        .form-container {
            max-width: 520px;
            margin: 50px auto;
            background: rgba(255, 255, 255, 0.95);
            backdrop-filter: blur(20px);
            border-radius: 20px;
            padding: 40px;
            box-shadow: 0 25px 50px rgba(0, 0, 0, 0.15);
            border: 1px solid rgba(255, 255, 255, 0.2);
            animation: slideUp 0.6s ease-out;
        }

        @keyframes slideUp {
            from {
                opacity: 0;
                transform: translateY(30px);
            }
            to {
                opacity: 1;
                transform: translateY(0);
            }
        }

        .form-header {
            text-align: center;
            margin-bottom: 40px;
        }

        .form-header h1 {
            font-size: 2.5rem;
            font-weight: 700;
            background: linear-gradient(135deg, #667eea, #764ba2);
            -webkit-background-clip: text;
            -webkit-text-fill-color: transparent;
            background-clip: text;
            margin-bottom: 10px;
            display: flex;
            align-items: center;
            justify-content: center;
            gap: 15px;
        }

        .form-header p {
            color: #64748b;
            font-size: 1.1rem;
        }

        .alert {
            padding: 16px 20px;
            border-radius: 12px;
            margin-bottom: 25px;
            font-weight: 500;
            display: flex;
            align-items: center;
            gap: 12px;
        }

        .alert-success {
            background: linear-gradient(135deg, #dcfce7, #bbf7d0);
            color: #166534;
            border: 1px solid #86efac;
        }

        .alert-error {
            background: linear-gradient(135deg, #fef2f2, #fecaca);
            color: #991b1b;
            border: 1px solid #f87171;
        }

        .form-group {
            position: relative;
            margin-bottom: 25px;
        }

        .input-wrapper {
            position: relative;
        }

        .input-wrapper i {
            position: absolute;
            left: 16px;
            top: 50%;
            transform: translateY(-50%);
            color: #9ca3af;
            font-size: 1.1rem;
            transition: color 0.3s ease;
            z-index: 2;
        }

        input[type="text"],
        input[type="email"],
        input[type="tel"] {
            width: 100%;
            padding: 16px 16px 16px 50px;
            border: 2px solid #e5e7eb;
            border-radius: 12px;
            font-size: 1rem;
            background: #fff;
            transition: all 0.3s ease;
            outline: none;
        }

        input:focus {
            border-color: #667eea;
            box-shadow: 0 0 0 3px rgba(102, 126, 234, 0.1);
        }

        input:focus + i {
            color: #667eea;
        }

        label {
            position: absolute;
            left: 50px;
            top: 17px;
            color: #9ca3af;
            font-weight: 400;
            transition: all 0.3s ease;
            pointer-events: none;
            background: white;
            padding: 0 8px;
            z-index: 1;
        }

        input:focus + i + label,
        input:not(:placeholder-shown) + i + label {
            top: -8px;
            left: 42px;
            font-size: 0.85rem;
            color: #667eea;
            font-weight: 500;
        }

        .button-group {
            display: flex;
            gap: 15px;
            margin-top: 35px;
            justify-content: center;
        }

        .btn {
            padding: 16px 32px;
            border: none;
            border-radius: 12px;
            font-weight: 600;
            font-size: 1rem;
            cursor: pointer;
            transition: all 0.3s ease;
            text-decoration: none;
            display: inline-flex;
            align-items: center;
            gap: 10px;
            position: relative;
            overflow: hidden;
        }

        .btn-primary {
            background: linear-gradient(135deg, #667eea, #764ba2);
            color: white;
            box-shadow: 0 4px 15px rgba(102, 126, 234, 0.3);
        }

        .btn-primary:hover {
            transform: translateY(-2px);
            box-shadow: 0 8px 25px rgba(102, 126, 234, 0.4);
        }

        .btn-secondary {
            background: #f8fafc;
            color: #64748b;
            border: 2px solid #e2e8f0;
        }

        .btn-secondary:hover {
            background: #e2e8f0;
            transform: translateY(-2px);
            text-decoration: none;
            color: #64748b;
        }

        .btn:active {
            transform: translateY(0);
        }

        .loading-spinner {
            display: none;
            width: 20px;
            height: 20px;
            border: 2px solid #ffffff;
            border-top: 2px solid transparent;
            border-radius: 50%;
            animation: spin 1s linear infinite;
        }

        @keyframes spin {
            0% { transform: rotate(0deg); }
            100% { transform: rotate(360deg); }
        }

        @media (max-width: 640px) {
            .form-container {
                margin: 20px;
                padding: 30px 20px;
            }

            .form-header h1 {
                font-size: 2rem;
            }

            .button-group {
                flex-direction: column;
            }

            .btn {
                width: 100%;
                justify-content: center;
            }
        }

        .form-floating-bg {
            position: absolute;
            top: 0;
            left: 0;
            right: 0;
            bottom: 0;
            background: linear-gradient(45deg, rgba(102, 126, 234, 0.1), rgba(118, 75, 162, 0.1));
            border-radius: 20px;
            opacity: 0;
            transition: opacity 0.3s ease;
        }

        .form-container:hover .form-floating-bg {
            opacity: 1;
        }
    </style>
</head>
<body>
    <div class="form-container">
        <div class="form-floating-bg"></div>
        
        <div class="form-header">
            <h1>
                <i class="fas fa-building"></i>
                Insert Company
            </h1>
            <p>Add a new company to your fleet management system</p>
        </div>

        <?php if (isset($success_message)): ?>
            <div class="alert alert-success">
                <i class="fas fa-check-circle"></i>
                <?php echo $success_message; ?>
            </div>
        <?php endif; ?>

        <?php if (isset($error_message)): ?>
            <div class="alert alert-error">
                <i class="fas fa-exclamation-circle"></i>
                <?php echo $error_message; ?>
            </div>
        <?php endif; ?>

        <form id="insert-company-form" action="" method="post">
            <div class="form-group">
                <div class="input-wrapper">
                    <input type="text" id="company_name" name="company_name" placeholder=" " required>
                    <i class="fas fa-building"></i>
                    <label for="company_name">Company Name</label>
                </div>
            </div>

            <div class="form-group">
                <div class="input-wrapper">
                    <input type="tel" id="phone" name="phone" placeholder=" " required>
                    <i class="fas fa-phone"></i>
                    <label for="phone">Phone Number</label>
                </div>
            </div>

            <div class="form-group">
                <div class="input-wrapper">
                    <input type="email" id="email" name="email" placeholder=" " required>
                    <i class="fas fa-envelope"></i>
                    <label for="email">Email Address</label>
                </div>
            </div>

            <div class="button-group">
                <button type="submit" class="btn btn-primary">
                    <span class="loading-spinner"></span>
                    <i class="fas fa-plus"></i>
                    Insert Company
                </button>
                <a href="view_companies.php" class="btn btn-secondary">
                    <i class="fas fa-arrow-left"></i>
                    Back
                </a>
            </div>
        </form>
    </div>

    <script>
        // Form submission with loading state
        document.getElementById('insert-company-form').addEventListener('submit', function(e) {
            const submitBtn = this.querySelector('.btn-primary');
            const spinner = submitBtn.querySelector('.loading-spinner');
            
            submitBtn.disabled = true;
            spinner.style.display = 'inline-block';
            
            // Re-enable after form processes (adjust timing as needed)
            setTimeout(() => {
                submitBtn.disabled = false;
                spinner.style.display = 'none';
            }, 2000);
        });

        // Input validation and styling
        document.querySelectorAll('input').forEach(input => {
            input.addEventListener('blur', function() {
                if (this.value.trim() === '') {
                    this.style.borderColor = '#ef4444';
                } else {
                    this.style.borderColor = '#10b981';
                }
            });

            input.addEventListener('focus', function() {
                this.style.borderColor = '#667eea';
            });
        });
    </script>

    
</body>
</html>