 <?php
// admin_login.php

// Start secure session that expires when browser closes
// IMPORTANT: session_set_cookie_params MUST be called BEFORE session_start()
session_set_cookie_params([
    'lifetime' => 0,              // Session dies on browser close
    'path' => '/',
    'domain' => $_SERVER['HTTP_HOST'],
    'secure' => isset($_SERVER['HTTPS']) && $_SERVER['HTTPS'] === 'on',
    'httponly' => true,
    'samesite' => 'Lax'
]);
session_start();

require_once('../config/database.php'); // Database connection

// Redirect if already logged in
if (isset($_SESSION['admin_id'])) {
    header('Location: admin_dashboard.php');
    exit;
}

// Initialize a variable for messages
$message = '';

// Handle form submission
if ($_SERVER['REQUEST_METHOD'] === 'POST') {
    $user_name = trim($_POST['user_name']);
    $password = trim($_POST['password']);

    // Server-side validation for empty fields
    if (empty($user_name) || empty($password)) {
        $message = 'Please fill in both username and password.';
    }
    // Password format validation (server-side, good)
    else if (!preg_match('/^(?=.*[a-z])(?=.*[A-Z])(?=.*\W).{8,}$/', $password)) {
        $message = 'Mr Admin, password must contain at least 8 characters and a combination of upper, lower, and special characters.';
    } else {
        try {
            // Prepared statement to prevent SQL injection
            $sql = "SELECT id, user_name, password FROM admins WHERE user_name = ?";
            $stmt = $pdo->prepare($sql);
            $stmt->execute([$user_name]);
            $admin = $stmt->fetch();

            // Verify password
            if ($admin && password_verify($password, $admin['password'])) {
                // Login successful
                $_SESSION['admin_id'] = $admin['id']; // Set session variable

                // Crucial for security: Regenerate session ID to prevent session fixation
                session_regenerate_id(true);

                // Redirect to dashboard
                header('Location: admin_dashboard.php');
                exit;
            } else {
                // Invalid credentials - provide a generic message for security
                $message = 'Invalid username or password. Please try again.';
            }
        } catch (PDOException $e) {
            // Log the error for debugging, but don't expose sensitive info to the user
            error_log("Admin login error: " . $e->getMessage()); // Log to server error log
            $message = 'An unexpected error occurred. Please try again later.';
        }
    }
}
?>

<!DOCTYPE html>
<html lang="en">
<head>
    <meta charset="UTF-8">
    <meta name="viewport" content="width=device-width, initial-scale=1.0">
    <title>Administrator Login</title>
    <link rel="preconnect" href="https://fonts.googleapis.com">
    <link rel="preconnect" href="https://fonts.gstatic.com" crossorigin>
    <link href="https://fonts.googleapis.com/css2?family=Inter:wght@300;400;500;600;700&family=Space+Grotesk:wght@500;600;700&display=swap" rel="stylesheet">
    <style>
        :root {
            --primary-gradient: linear-gradient(135deg, #667eea 0%, #764ba2 100%);
            --secondary-gradient: linear-gradient(135deg, #f093fb 0%, #f5576c 100%);
            --dark-bg: #0a0a0f;
            --card-bg: rgba(255, 255, 255, 0.95);
            --glass-bg: rgba(255, 255, 255, 0.1);
            --text-primary: #1a1a1a;
            --text-secondary: #6b7280;
            --text-light: rgba(255, 255, 255, 0.9);
            --border-color: rgba(255, 255, 255, 0.2);
            --accent-blue: #3b82f6;
            --accent-purple: #8b5cf6;
            --success-green: #10b981;
            --error-red: #ef4444;
            --shadow-light: rgba(0, 0, 0, 0.1);
            --shadow-medium: rgba(0, 0, 0, 0.15);
            --shadow-heavy: rgba(0, 0, 0, 0.25);
            --font-body: 'Inter', sans-serif;
            --font-display: 'Space Grotesk', sans-serif;
            --radius-sm: 8px;
            --radius-md: 12px;
            --radius-lg: 16px;
            --radius-xl: 24px;
        }

        *, *::before, *::after {
            box-sizing: border-box;
            margin: 0;
            padding: 0;
        }

              body {
    font-family: var(--font-body);
    background: var(--dark-bg);
    min-height: 100vh;
    display: flex;
    justify-content: center;
    /* Remove this line to fix the bottom spacing */
    /* align-items: center; */ 
    padding-top: 20px; 
    padding-bottom: 20px; /* Add space back to the bottom */
    position: relative;
    overflow: hidden;
}

        /* Animated background elements */
        body::before {
            content: '';
            position: fixed;
            top: -50%;
            left: -50%;
            width: 200%;
            height: 200%;
            background: 
                radial-gradient(circle at 20% 50%, rgba(120, 119, 198, 0.3) 0%, transparent 50%),
                radial-gradient(circle at 80% 20%, rgba(255, 119, 198, 0.3) 0%, transparent 50%),
                radial-gradient(circle at 40% 80%, rgba(120, 219, 226, 0.2) 0%, transparent 50%);
            animation: moveBackground 20s ease-in-out infinite;
            z-index: -1;
        }

        @keyframes moveBackground {
            0%, 100% { transform: rotate(0deg) scale(1); }
            33% { transform: rotate(5deg) scale(1.1); }
            66% { transform: rotate(-5deg) scale(0.9); }
        }

        .container {
            width: 100%;
            max-width: 420px;
            background: var(--card-bg);
            backdrop-filter: blur(20px);
            -webkit-backdrop-filter: blur(20px);
            border: 1px solid var(--border-color);
            padding: 48px;
            border-radius: var(--radius-xl);
            box-shadow: 
                0 32px 64px var(--shadow-heavy),
                0 0 0 1px rgba(255, 255, 255, 0.1);
            position: relative;
            transition: all 0.4s cubic-bezier(0.4, 0, 0.2, 1);
        }

        .container:hover {
            transform: translateY(-8px);
            box-shadow: 
                0 48px 80px var(--shadow-heavy),
                0 0 0 1px rgba(255, 255, 255, 0.15);
        }

        .container::before {
            content: '';
            position: absolute;
            top: 0;
            left: 0;
            right: 0;
            height: 2px;
            background: var(--primary-gradient);
            border-radius: var(--radius-xl) var(--radius-xl) 0 0;
        }

        .logo-section {
            text-align: center;
            margin-bottom: 40px;
        }

        .logo-icon {
            width: 64px;
            height: 64px;
            background: var(--primary-gradient);
            border-radius: var(--radius-md);
            display: flex;
            align-items: center;
            justify-content: center;
            margin: 0 auto 20px;
            position: relative;
            box-shadow: 0 8px 32px rgba(102, 126, 234, 0.3);
        }

        .logo-icon::after {
            content: '⚡';
            font-size: 28px;
            color: white;
            filter: drop-shadow(0 2px 4px rgba(0, 0, 0, 0.2));
        }

        h1 {
            font-family: var(--font-display);
            font-size: 2rem;
            font-weight: 700;
            color: var(--text-primary);
            margin-bottom: 8px;
            background: var(--primary-gradient);
            -webkit-background-clip: text;
            -webkit-text-fill-color: transparent;
            background-clip: text;
        }

        .subtitle {
            color: var(--text-secondary);
            font-size: 0.95rem;
            font-weight: 400;
            letter-spacing: -0.025em;
        }

        .login-form {
            display: flex;
            flex-direction: column;
            gap: 24px;
        }

        .input-group {
            position: relative;
        }

        label {
            display: block;
            font-weight: 500;
            color: var(--text-primary);
            margin-bottom: 8px;
            font-size: 0.875rem;
            letter-spacing: -0.025em;
        }

        .input-wrapper {
            position: relative;
        }

        input[type="text"],
        input[type="password"] {
            width: 100%;
            padding: 16px 20px;
            font-size: 1rem;
            font-weight: 400;
            border-radius: var(--radius-md);
            border: 2px solid #e5e7eb;
            background-color: #f9fafb;
            color: var(--text-primary);
            transition: all 0.3s cubic-bezier(0.4, 0, 0.2, 1);
            font-family: var(--font-body);
        }

        input[type="text"]:focus,
        input[type="password"]:focus {
            border-color: var(--accent-blue);
            background-color: white;
            outline: none;
            box-shadow: 
                0 0 0 4px rgba(59, 130, 246, 0.1),
                0 4px 12px rgba(0, 0, 0, 0.05);
            transform: translateY(-1px);
        }

        .submit-btn {
            width: 100%;
            padding: 16px;
            font-size: 1rem;
            font-weight: 600;
            font-family: var(--font-body);
            border-radius: var(--radius-md);
            background: var(--primary-gradient);
            color: white;
            border: none;
            cursor: pointer;
            transition: all 0.3s cubic-bezier(0.4, 0, 0.2, 1);
            margin-top: 8px;
            position: relative;
            overflow: hidden;
            box-shadow: 
                0 4px 16px rgba(102, 126, 234, 0.3),
                0 2px 4px rgba(0, 0, 0, 0.1);
        }

        .submit-btn:hover {
            transform: translateY(-2px);
            box-shadow: 
                0 8px 32px rgba(102, 126, 234, 0.4),
                0 4px 8px rgba(0, 0, 0, 0.15);
        }

        .submit-btn:active {
            transform: translateY(0);
        }

        .submit-btn::before {
            content: '';
            position: absolute;
            top: 0;
            left: -100%;
            width: 100%;
            height: 100%;
            background: linear-gradient(90deg, transparent, rgba(255, 255, 255, 0.2), transparent);
            transition: left 0.5s;
        }

        .submit-btn:hover::before {
            left: 100%;
        }

        .back-link {
            text-align: center;
            margin-top: 32px;
            padding-top: 24px;
            border-top: 1px solid #e5e7eb;
        }

        .back-link a {
            color: var(--text-secondary);
            text-decoration: none;
            font-size: 0.875rem;
            font-weight: 500;
            transition: all 0.3s ease;
            position: relative;
        }

        .back-link a:hover {
            color: var(--accent-blue);
        }

        .back-link a::after {
            content: '';
            position: absolute;
            bottom: -2px;
            left: 50%;
            width: 0;
            height: 2px;
            background: var(--accent-blue);
            transition: all 0.3s ease;
            transform: translateX(-50%);
        }

        .back-link a:hover::after {
            width: 100%;
        }

        .message-box {
            display: none;
            position: absolute;
            top: -80px;
            left: 50%;
            transform: translateX(-50%);
            width: calc(100% - 32px);
            padding: 16px;
            border-radius: var(--radius-md);
            background: linear-gradient(135deg, #fef2f2 0%, #fde8e8 100%);
            color: var(--error-red);
            border: 1px solid #fecaca;
            font-size: 0.875rem;
            font-weight: 500;
            text-align: center;
            box-shadow: 0 8px 32px rgba(239, 68, 68, 0.15);
            animation: slideInMessage 0.4s cubic-bezier(0.4, 0, 0.2, 1);
            z-index: 10;
        }

        @keyframes slideInMessage {
            from {
                opacity: 0;
                transform: translateX(-50%) translateY(-20px);
            }
            to {
                opacity: 1;
                transform: translateX(-50%) translateY(0);
            }
        }

        /* Loading state for button */
        .submit-btn.loading {
            pointer-events: none;
            opacity: 0.8;
        }

        .submit-btn.loading::after {
            content: '';
            position: absolute;
            top: 50%;
            left: 50%;
            width: 20px;
            height: 20px;
            border: 2px solid rgba(255, 255, 255, 0.3);
            border-top: 2px solid white;
            border-radius: 50%;
            animation: spin 1s linear infinite;
            transform: translate(-50%, -50%);
        }

        @keyframes spin {
            to { transform: translate(-50%, -50%) rotate(360deg); }
        }

        /* Mobile responsiveness */
        @media (max-width: 480px) {
            .container {
                padding: 32px 24px;
                margin: 0 16px;
            }
            
            h1 {
                font-size: 1.75rem;
            }

            .logo-icon {
                width: 56px;
                height: 56px;
            }

            .logo-icon::after {
                font-size: 24px;
            }
        }

        /* Dark mode support */
        @media (prefers-color-scheme: dark) {
            :root {
                --card-bg: rgba(17, 24, 39, 0.95);
                --text-primary: #f9fafb;
                --text-secondary: #9ca3af;
            }

            input[type="text"],
            input[type="password"] {
                background-color: rgba(31, 41, 55, 0.5);
                border-color: rgba(75, 85, 99, 0.5);
                color: var(--text-primary);
            }

            input[type="text"]:focus,
            input[type="password"]:focus {
                background-color: rgba(31, 41, 55, 0.8);
            }

            .back-link {
                border-top-color: rgba(75, 85, 99, 0.3);
            }
        }
    </style>
    <script>
        // Function to show the custom message box
        function showMessage(msg) {
            const msgBox = document.getElementById('message-box');
            msgBox.textContent = msg;
            msgBox.style.display = 'block';
            
            // Auto-hide after 5 seconds
            setTimeout(() => {
                msgBox.style.display = 'none';
            }, 5000);
        }

        // Enhanced form validation with loading state
        function validateForm() {
            const submitBtn = document.querySelector('.submit-btn');
            const password = document.getElementById('password').value;
            const passwordPattern = /^(?=.*[a-z])(?=.*[A-Z])(?=.*\W).{8,}$/;

            if (!passwordPattern.test(password)) {
                showMessage('Mr Admin, password must contain at least 8 characters and a combination of upper, lower, and special characters.');
                return false;
            }
            
            // Add loading state
            submitBtn.classList.add('loading');
            submitBtn.textContent = '';
            
            return true;
        }

        // Initialize event listeners when DOM is loaded
        document.addEventListener('DOMContentLoaded', function() {
            const messageBox = document.getElementById('message-box');
            const usernameInput = document.getElementById('user_name');
            const passwordInput = document.getElementById('password');

            // Hide message box on input
            [usernameInput, passwordInput].forEach(input => {
                input.addEventListener('input', () => {
                    messageBox.style.display = 'none';
                });
            });

            // Show PHP message if exists
            const phpMessage = messageBox.textContent.trim();
            if (phpMessage) {
                showMessage(phpMessage);
            }
        });
    </script>
</head>
<body>

<div class="container">
    <div class="logo-section">
        <div class="logo-icon"></div>
        <h1>Admin Portal</h1>
        <p class="subtitle">Secure administrator access</p>
    </div>

    <!-- Custom message box element -->
    <div id="message-box" class="message-box">
        <?php echo htmlspecialchars($message); ?>
    </div>

    <form action="<?php echo htmlspecialchars($_SERVER["PHP_SELF"]); ?>" method="post" class="login-form" onsubmit="return validateForm()">
        <div class="input-group">
            <label for="user_name">Username</label>
            <div class="input-wrapper">
                <input type="text" id="user_name" name="user_name" required autocomplete="username">
            </div>
        </div>
        
        <div class="input-group">
            <label for="password">Password</label>
            <div class="input-wrapper">
                <input type="password" id="password" name="password" required autocomplete="current-password">
            </div>
        </div>

        <button type="submit" class="submit-btn">Sign In</button>
    </form>

    <div class="back-link">
        <a href="login.php">← Back to User Login</a>
    </div>
</div>

</body>
</html>