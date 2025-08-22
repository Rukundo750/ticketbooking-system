<?php
// login.php

// --- IMPORTANT: Set session cookie parameters BEFORE session_start() ---
// These settings enhance session security.
session_set_cookie_params([
    'lifetime' => 0,            // Session cookie expires when the browser is closed
    'path' => '/',              // Cookie is available across the entire domain
    'domain' => $_SERVER['HTTP_HOST'], // Current host for the domain
    'secure' => isset($_SERVER['HTTPS']) && $_SERVER['HTTPS'] === 'on', // Only send cookie over HTTPS
    'httponly' => true,         // Prevent JavaScript access to the cookie
    'samesite' => 'Lax'         // Mitigates CSRF attacks
]);
session_start();

require '../config/database.php'; // Adjust path as per your file structure

$status_message = null; // Initialize message variable to null

// --- Check for registration success message (from register.php redirect) ---
// This block now *only* sets the message and does NOT redirect again,
// allowing the message to be displayed on the current page load.
if (isset($_GET['registration']) && $_GET['registration'] == 'success') {
    $status_message = ['message' => 'Account created successfully! Please log in now.', 'type' => 'success'];
    // No 'header("Location: login.php"); exit;' here!
    // This allows the message to persist for the current page view before refresh clears the GET param.
}
// --- Handle general status messages stored in session (e.g., from other pages) ---
elseif (isset($_SESSION['status_message'])) {
    $status_message = $_SESSION['status_message'];
    unset($_SESSION['status_message']); // Clear the message after retrieving it to prevent re-display
}

// Check if a user is already logged in; if so, redirect them away from the login page.
if (isset($_SESSION['user_id']) && !empty($_SESSION['user_id'])) {
    // Prevent caching of this page if logged in, for security
    header("Cache-Control: no-store, no-cache, must-revalidate, max-age=0");
    header("Cache-Control: post-check=0, pre-check=0", false);
    header("Pragma: no-cache");
    header("Expires: 0");
    header('Location: dashboard.php'); // Redirect to dashboard or home page
    exit; // Stop script execution after redirection
}

// Handle POST request for login attempt
if ($_SERVER['REQUEST_METHOD'] == 'POST') {
    $username = trim($_POST['username'] ?? ''); // Use null coalescing for safety
    $password = $_POST['password'] ?? ''; // Passwords are not trimmed to preserve leading/trailing spaces if intentional

    if (empty($username) || empty($password)) {
        $status_message = ['message' => 'Please fill in both username and password.', 'type' => 'error'];
    } else {
        // Basic client-side validation is supplemented by server-side.
        // Password length check here, though full complexity is handled at registration.
        if (strlen($password) < 8) {
            $status_message = ['message' => 'Password must be at least 8 characters long.', 'type' => 'error'];
        } else {
            try {
                // Prepare a statement to fetch user data based on the provided username.
                // IMPORTANT: Ensure 'user_name' matches your database column name for username.
                $stmt = $pdo->prepare("SELECT id, user_name, password FROM users WHERE user_name = ?");
                $stmt->execute([$username]);
                $user = $stmt->fetch(PDO::FETCH_ASSOC);

                // Verify if a user was found and if the provided password matches the hashed password.
                if ($user && password_verify($password, $user['password'])) {
                    // Set session variables upon successful login
                    $_SESSION['user_id'] = $user['id'];
                    $_SESSION['username'] = $user['user_name']; // Use 'user_name' from the fetched array

                    // Regenerate session ID to prevent session fixation attacks.
                    session_regenerate_id(true);

                    // Redirect to the dashboard or a secure area after successful login.
                    header('Location: dashboard.php');
                    exit; // Stop script execution
                } else {
                    // Invalid credentials
                    $status_message = ['message' => 'Invalid username or password. Please try again.', 'type' => 'error'];
                }
            } catch (PDOException $e) {
                // Log database errors for debugging, but provide a generic message to the user.
                error_log("User login database error: " . $e->getMessage());
                $status_message = ['message' => 'An unexpected error occurred during login. Please try again later.', 'type' => 'error'];
            }
        }
    }
}
?>

<!DOCTYPE html>
<html lang="en">
<head>
    <meta charset="UTF-8">
    <meta name="viewport" content="width=device-width, initial-scale=1.0">
    <title>Login - Next Gen Interface</title>
    <link href="https://fonts.googleapis.com/css2?family=Inter:wght@300;400;500;600;700;800&display=swap" rel="stylesheet">
    <style>
        :root {
            --primary: #6366f1;
            --primary-dark: #4f46e5;
            --secondary: #8b5cf6;
            --accent: #06b6d4;
            --success: #10b981;
            --error: #ef4444;
            --warning: #f59e0b;
            --dark: #0f172a;
            --glass: rgba(255, 255, 255, 0.1);
            --glass-border: rgba(255, 255, 255, 0.2);
            --shadow: 0 25px 50px -12px rgba(0, 0, 0, 0.25);
            --glow: 0 0 30px rgba(99, 102, 241, 0.3);
        }

        * {
            margin: 0;
            padding: 0;
            box-sizing: border-box;
        }

        body {
            font-family: 'Inter', sans-serif;
            min-height: 100vh;
            overflow-x: hidden;
            background: linear-gradient(135deg, #667eea 0%, #764ba2 100%);
            position: relative;
        }

        /* Animated Background */
        .bg-animation {
            position: fixed;
            top: 0;
            left: 0;
            width: 100%;
            height: 100%;
            z-index: -1;
            background: 
                radial-gradient(circle at 20% 20%, rgba(99, 102, 241, 0.3) 0%, transparent 50%),
                radial-gradient(circle at 80% 80%, rgba(139, 92, 246, 0.3) 0%, transparent 50%),
                radial-gradient(circle at 40% 60%, rgba(6, 182, 212, 0.2) 0%, transparent 50%);
            animation: bgShift 20s ease-in-out infinite;
        }

        @keyframes bgShift {
            0%, 100% { transform: rotate(0deg) scale(1); }
            33% { transform: rotate(1deg) scale(1.02); }
            66% { transform: rotate(-1deg) scale(0.98); }
        }

        /* Floating particles */
        .particles {
            position: fixed;
            top: 0;
            left: 0;
            width: 100%;
            height: 100%;
            z-index: -1;
        }

        .particle {
            position: absolute;
            background: rgba(255, 255, 255, 0.1);
            border-radius: 50%;
            animation: float 15s infinite linear;
        }

        @keyframes float {
            0% { transform: translateY(100vh) rotate(0deg); opacity: 0; }
            10% { opacity: 1; }
            90% { opacity: 1; }
            100% { transform: translateY(-100vh) rotate(360deg); opacity: 0; }
        }

        /* Header */
        .header {
            position: fixed;
            top: 0;
            left: 0;
            width: 100%;
            height: 80px;
            background: rgba(15, 23, 42, 0.8);
            backdrop-filter: blur(20px);
            border-bottom: 1px solid rgba(255, 255, 255, 0.1);
            z-index: 1000;
            display: flex;
            align-items: center;
            justify-content: center;
            animation: slideDown 0.8s ease-out;
        }

        @keyframes slideDown {
            from { transform: translateY(-100%); }
            to { transform: translateY(0); }
        }

        .header h1 {
            color: white;
            font-size: 1.8rem;
            font-weight: 700;
            text-shadow: 0 0 20px rgba(99, 102, 241, 0.5);
            animation: glow 2s ease-in-out infinite alternate;
        }

        @keyframes glow {
            from { text-shadow: 0 0 20px rgba(99, 102, 241, 0.5); }
            to { text-shadow: 0 0 30px rgba(99, 102, 241, 0.8), 0 0 40px rgba(99, 102, 241, 0.3); }
        }

        /* Corner Buttons */
        .corner-button {
            position: fixed;
            top: 100px;
            padding: 12px 24px;
            background: var(--glass);
            backdrop-filter: blur(20px);
            border: 1px solid var(--glass-border);
            border-radius: 50px;
            color: white;
            text-decoration: none;
            font-weight: 600;
            font-size: 0.9rem;
            transition: all 0.3s cubic-bezier(0.4, 0, 0.2, 1);
            z-index: 1001;
            box-shadow: var(--shadow);
            animation: fadeInScale 1s ease-out 0.5s both;
        }

        @keyframes fadeInScale {
            from { opacity: 0; transform: scale(0.8); }
            to { opacity: 1; transform: scale(1); }
        }

        .corner-button:hover {
            transform: translateY(-5px) scale(1.05);
            background: rgba(255, 255, 255, 0.2);
            box-shadow: 0 20px 40px rgba(0, 0, 0, 0.3), var(--glow);
        }

        .admin-corner-button { left: 20px; }
        .driver-corner-button { right: 20px; }

        /* Main Container */
        .main-container {
            min-height: 100vh;
            display: flex;
            align-items: center;
            justify-content: center;
            padding: 100px 20px 80px;
        }

        .login-container {
            width: 100%;
            max-width: 500px;
            background: var(--glass);
            backdrop-filter: blur(25px);
            border: 1px solid var(--glass-border);
            border-radius: 24px;
            padding: 50px 40px;
            box-shadow: var(--shadow);
            animation: slideUp 1s cubic-bezier(0.4, 0, 0.2, 1);
            position: relative;
            overflow: hidden;
        }

        @keyframes slideUp {
            from { opacity: 0; transform: translateY(50px); }
            to { opacity: 1; transform: translateY(0); }
        }

        .login-container::before {
            content: '';
            position: absolute;
            top: -50%;
            left: -50%;
            width: 200%;
            height: 200%;
            background: conic-gradient(from 0deg, transparent, rgba(99, 102, 241, 0.1), transparent);
            animation: rotate 10s linear infinite;
            z-index: -1;
        }

        @keyframes rotate {
            to { transform: rotate(360deg); }
        }

        .login-title {
            text-align: center;
            color: white;
            font-size: 2.5rem;
            font-weight: 800;
            margin-bottom: 40px;
            background: linear-gradient(135deg, #fff 0%, #a855f7 50%, #06b6d4 100%);
            -webkit-background-clip: text;
            -webkit-text-fill-color: transparent;
            background-clip: text;
            animation: titlePulse 3s ease-in-out infinite;
        }

        @keyframes titlePulse {
            0%, 100% { transform: scale(1); }
            50% { transform: scale(1.02); }
        }

        /* Form Styles */
        .form-group {
            margin-bottom: 30px;
            position: relative;
        }

        .form-group label {
            display: block;
            color: rgba(255, 255, 255, 0.9);
            font-weight: 500;
            font-size: 0.95rem;
            margin-bottom: 8px;
            transition: all 0.3s ease;
        }

        .input-wrapper {
            position: relative;
        }

        .form-group input {
            width: 100%;
            padding: 16px 20px;
            background: rgba(255, 255, 255, 0.05);
            border: 1px solid rgba(255, 255, 255, 0.1);
            border-radius: 16px;
            color: white;
            font-size: 1rem;
            font-weight: 400;
            backdrop-filter: blur(10px);
            transition: all 0.3s cubic-bezier(0.4, 0, 0.2, 1);
            outline: none;
        }

        .form-group input::placeholder {
            color: rgba(255, 255, 255, 0.4);
        }

        .form-group input:focus {
            background: rgba(255, 255, 255, 0.1);
            border-color: var(--primary);
            box-shadow: 0 0 0 3px rgba(99, 102, 241, 0.2), 0 0 20px rgba(99, 102, 241, 0.3);
            transform: translateY(-2px);
        }

        .form-group input:focus + .input-glow {
            opacity: 1;
            transform: scale(1.02);
        }

        .input-glow {
            position: absolute;
            top: 0;
            left: 0;
            right: 0;
            bottom: 0;
            border-radius: 16px;
            background: linear-gradient(135deg, rgba(99, 102, 241, 0.1), rgba(139, 92, 246, 0.1));
            opacity: 0;
            transition: all 0.3s ease;
            pointer-events: none;
            z-index: -1;
        }

        /* Button Styles */
        .login-button {
            width: 100%;
            padding: 18px;
            background: linear-gradient(135deg, var(--primary) 0%, var(--secondary) 100%);
            border: none;
            border-radius: 16px;
            color: white;
            font-size: 1.1rem;
            font-weight: 600;
            cursor: pointer;
            transition: all 0.3s cubic-bezier(0.4, 0, 0.2, 1);
            position: relative;
            overflow: hidden;
            margin-bottom: 30px;
            box-shadow: 0 10px 30px rgba(99, 102, 241, 0.3);
        }

        .login-button::before {
            content: '';
            position: absolute;
            top: 0;
            left: -100%;
            width: 100%;
            height: 100%;
            background: linear-gradient(90deg, transparent, rgba(255, 255, 255, 0.2), transparent);
            transition: left 0.5s ease;
        }

        .login-button:hover {
            transform: translateY(-3px);
            box-shadow: 0 20px 40px rgba(99, 102, 241, 0.4);
        }

        .login-button:hover::before {
            left: 100%;
        }

        .login-button:active {
            transform: translateY(-1px);
        }

        /* Bottom Links */
        .bottom-links {
            display: flex;
            justify-content: space-between;
            align-items: center;
            font-size: 0.9rem;
        }

        .link-button {
            background: none;
            border: none;
            color: rgba(255, 255, 255, 0.8);
            cursor: pointer;
            font-weight: 500;
            text-decoration: none;
            transition: all 0.3s ease;
            position: relative;
        }

        .link-button::after {
            content: '';
            position: absolute;
            bottom: -2px;
            left: 0;
            width: 0;
            height: 2px;
            background: linear-gradient(90deg, var(--primary), var(--accent));
            transition: width 0.3s ease;
        }

        .link-button:hover {
            color: white;
            transform: translateY(-1px);
        }

        .link-button:hover::after {
            width: 100%;
        }

        /* Message Box */
        .message-box {
            position: fixed;
            top: 100px;
            left: 50%;
            transform: translateX(-50%);
            padding: 16px 24px;
            border-radius: 16px;
            backdrop-filter: blur(20px);
            border: 1px solid rgba(255, 255, 255, 0.1);
            z-index: 1000;
            display: none;
            opacity: 0;
            transition: all 0.3s cubic-bezier(0.4, 0, 0.2, 1);
            box-shadow: var(--shadow);
            max-width: 90%;
        }

        .message-box.show {
            opacity: 1;
            transform: translateX(-50%) translateY(0);
        }

        .message-box.error {
            background: rgba(239, 68, 68, 0.1);
            border-color: rgba(239, 68, 68, 0.3);
            color: #fca5a5;
        }

        .message-box.success {
            background: rgba(16, 185, 129, 0.1);
            border-color: rgba(16, 185, 129, 0.3);
            color: #6ee7b7;
        }

        .message-box.info {
            background: rgba(59, 130, 246, 0.1);
            border-color: rgba(59, 130, 246, 0.3);
            color: #93c5fd;
        }

        .message-close {
            background: none;
            border: none;
            color: inherit;
            cursor: pointer;
            font-size: 1.2rem;
            margin-left: 12px;
            opacity: 0.7;
            transition: opacity 0.2s ease;
        }

        .message-close:hover {
            opacity: 1;
        }

        /* Footer */
        .footer {
            position: fixed;
            bottom: 0;
            left: 0;
            width: 100%;
            height: 60px;
            background: rgba(15, 23, 42, 0.8);
            backdrop-filter: blur(20px);
            border-top: 1px solid rgba(255, 255, 255, 0.1);
            z-index: 1000;
            display: flex;
            align-items: center;
            justify-content: center;
            color: rgba(255, 255, 255, 0.6);
            font-size: 0.9rem;
        }

        /* Responsive Design */
        @media (max-width: 768px) {
            .corner-button {
                position: static;
                display: block;
                width: calc(50% - 10px);
                margin: 10px 5px;
                text-align: center;
            }

            .mobile-buttons {
                position: fixed;
                top: 90px;
                left: 0;
                right: 0;
                display: flex;
                justify-content: center;
                padding: 0 20px;
                z-index: 1001;
            }

            .login-container {
                margin-top: 80px;
                padding: 40px 30px;
            }

            .login-title {
    font-size: 2rem; /* Default for mobile */
}

@media (min-width: 768px) {
    .login-title {
        font-size: 4rem; /* Larger for tablets and desktops */
    }
}

            .bottom-links {
                flex-direction: column;
                gap: 15px;
                text-align: center;
            }
        }

        /* Loading animation */
        .loading {
            pointer-events: none;
            opacity: 0.7;
        }

        .loading::after {
            content: '';
            position: absolute;
            top: 50%;
            left: 50%;
            width: 20px;
            height: 20px;
            margin: -10px 0 0 -10px;
            border: 2px solid transparent;
            border-top: 2px solid white;
            border-radius: 50%;
            animation: spin 1s linear infinite;
        }

        @keyframes spin {
            to { transform: rotate(360deg); }
        }
    </style>
</head>
<body>
    <!-- Animated Background -->
    <div class="bg-animation"></div>
    <div class="particles" id="particles"></div>

    <!-- Header -->
    <!-- <header class="header">
        <h1>Next Gen Portal</h1>
    </header> -->

    <!-- Corner Buttons -->
    <div class="mobile-buttons">
        <a href="force_admin_login.php" class="corner-button admin-corner-button">Admin Portal</a>
        <a href="driver_interface.php" class="corner-button driver-corner-button">Driver Access</a>
    </div>

    <!-- Message Box -->
    <div id="messageBox" class="message-box">
        <span id="messageText"></span>
        <button id="messageClose" class="message-close">&times;</button>
    </div>

    <!-- Main Container -->
    <div class="main-container">
        <div class="login-container">
            <h1 class="login-title">Welcome Back</h1>
            
            <form action="login.php" method="post" onsubmit="return validateForm()" id="loginForm">
                <div class="form-group">
                    <label for="username">Username</label>
                    <div class="input-wrapper">
                        <input type="text" id="username" name="username" placeholder="Enter your username" required autocomplete="username">
                        <div class="input-glow"></div>
                    </div>
                </div>

                <div class="form-group">
                    <label for="password">Password</label>
                    <div class="input-wrapper">
                        <input type="password" id="password" name="password" placeholder="Enter your password" required autocomplete="current-password">
                        <div class="input-glow"></div>
                    </div>
                </div>

                <button type="submit" class="login-button" id="loginBtn">
                    Sign In
                </button>
            </form>

            <div class="bottom-links">
                <a href="forgot_password.php" class="link-button">Forgot Password?</a>
                <div style="color: rgba(255, 255, 255, 0.6);">
                    Don't have an account? 
                    <a href="register.php" class="link-button">Create Account</a>
                </div>
            </div>
        </div>
    </div>

    <!-- Footer -->
    <!-- <footer class="footer">
        <p>&copy; 2024 Next Gen Solutions. All rights reserved.</p>
    </footer> -->

    <script>
        // Create floating particles
        function createParticles() {
            const particles = document.getElementById('particles');
            const particleCount = 50;

            for (let i = 0; i < particleCount; i++) {
                const particle = document.createElement('div');
                particle.className = 'particle';
                particle.style.left = Math.random() * 100 + '%';
                particle.style.width = Math.random() * 4 + 2 + 'px';
                particle.style.height = particle.style.width;
                particle.style.animationDelay = Math.random() * 15 + 's';
                particle.style.animationDuration = (Math.random() * 10 + 10) + 's';
                particles.appendChild(particle);
            }
        }

        // Message system
        function showMessage(message, type = 'info') {
            const messageBox = document.getElementById('messageBox');
            const messageText = document.getElementById('messageText');

            messageText.textContent = message;
            messageBox.className = `message-box ${type}`;
            messageBox.style.display = 'flex';
            
            requestAnimationFrame(() => {
                messageBox.classList.add('show');
            });

            setTimeout(() => {
                messageBox.classList.remove('show');
                setTimeout(() => messageBox.style.display = 'none', 300);
            }, 5000);
        }

        // Close message
        document.getElementById('messageClose').onclick = () => {
            const messageBox = document.getElementById('messageBox');
            messageBox.classList.remove('show');
            setTimeout(() => messageBox.style.display = 'none', 300);
        };

        // Form validation
        function validateForm() {
            const username = document.getElementById("username").value;
            const password = document.getElementById("password").value;
            const loginBtn = document.getElementById("loginBtn");

            if (username.trim() === '' || password.trim() === '') {
                showMessage('Please fill in both username and password.', 'error');
                return false;
            }

            if (password.length < 8) {
                showMessage('Password must be at least 8 characters long.', 'error');
                return false;
            }

            // Add loading state
            loginBtn.classList.add('loading');
            loginBtn.textContent = 'Signing In...';

            return true;
        }

        // Initialize particles and animations
        document.addEventListener('DOMContentLoaded', function() {
            createParticles();

            // Add focus animations to inputs
            const inputs = document.querySelectorAll('input');
            inputs.forEach(input => {
                input.addEventListener('focus', function() {
                    this.parentElement.querySelector('.input-glow').style.opacity = '1';
                });
                
                input.addEventListener('blur', function() {
                    this.parentElement.querySelector('.input-glow').style.opacity = '0';
                });
            });

            // Simulate PHP message display
            // showMessage('Welcome to the next generation login experience!', 'success');
        });

        // Add some interactive effects
        document.addEventListener('mousemove', (e) => {
            const container = document.querySelector('.login-container');
            const rect = container.getBoundingClientRect();
            const x = e.clientX - rect.left;
            const y = e.clientY - rect.top;
            
            if (x >= 0 && x <= rect.width && y >= 0 && y <= rect.height) {
                const xPercent = (x / rect.width - 0.5) * 2;
                const yPercent = (y / rect.height - 0.5) * 2;
                
                container.style.transform = `perspective(1000px) rotateY(${xPercent * 2}deg) rotateX(${-yPercent * 2}deg)`;
            }
        });

        document.querySelector('.login-container').addEventListener('mouseleave', function() {
            this.style.transform = 'perspective(1000px) rotateY(0deg) rotateX(0deg)';
        });
    </script>
</body>
</html>