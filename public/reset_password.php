<?php

session_start();
require '../config/database.php';

if ($_SERVER['REQUEST_METHOD'] === 'GET') {
    if (isset($_GET['token']) && isset($_GET['email'])) {
        $_SESSION['reset_token'] = $_GET['token'];
        $_SESSION['reset_email'] = $_GET['email'];
    } else {
        $_SESSION['status_message'] = [
            'message' => 'Invalid password reset link. Please request a new one.',
            'type' => 'error'
        ];
        header('Location: forgot_password.php');
        exit;
    }
}

// This should ideally be set in your database.php, but good to double-check here.
$pdo->setAttribute(PDO::ATTR_ERRMODE, PDO::ERRMODE_EXCEPTION);

if ($_SERVER['REQUEST_METHOD'] === 'POST') {
    // Check if reset token and email are in session (from forgot_password.php)
    if (!isset($_SESSION['reset_token']) || !isset($_SESSION['reset_email'])) {
        // No reset token found in session, likely direct access or expired link
        $_SESSION['status_message'] = [
            'message' => 'Access denied. Please use the password reset link from your email or request a new one.',
            'type' => 'error'
        ];
        header('Location: forgot_password.php'); // Redirect with error
        exit;
    }

    $token = $_SESSION['reset_token'];
    $email = $_SESSION['reset_email'];

    $newPassword = trim($_POST['new_password']);
    $confirmPassword = trim($_POST['confirm_password']);

    // PHP Server-side Validation: Check if fields are not empty
    if (empty($newPassword) || empty($confirmPassword)) {
        $_SESSION['status_message'] = [
            'message' => 'All fields are required.',
            'type' => 'error'
        ];
        header('Location: reset_password.php'); // Redirect back to form with error
        exit;
    }

    // PHP Server-side Validation: Check if passwords match
    if ($newPassword !== $confirmPassword) {
        $_SESSION['status_message'] = [
            'message' => 'Passwords do not match. Please try again.',
            'type' => 'error'
        ];
        header('Location: reset_password.php'); // Redirect back to form with error
        exit;
    }

    // PHP Server-side Validation: Validate password strength
    if (!validatePassword($newPassword)) {
        $_SESSION['status_message'] = [
            'message' => 'Password must be at least 8 characters long and contain at least one uppercase letter, one lowercase letter, and one special character.',
            'type' => 'error'
        ];
        header('Location: reset_password.php'); // Redirect back to form with error
        exit;
    }

    // If all validations pass, proceed with database operations
    try {
        // Fetch user by reset token and email from database
        $stmt = $pdo->prepare("SELECT id FROM users WHERE reset_token = ? AND email = ?");
        $stmt->execute([$token, $email]);
        $user = $stmt->fetch(PDO::FETCH_ASSOC);

        if ($user) {
            // Update user's password in the database
            $hashedPassword = password_hash($newPassword, PASSWORD_DEFAULT); // Hash the new password

            // Set reset_token to NULL to invalidate it after use
            $stmt = $pdo->prepare("UPDATE users SET password = ?, reset_token = NULL WHERE reset_token = ? AND email = ?");
            $stmt->execute([$hashedPassword, $token, $email]);

            if ($stmt->rowCount() > 0) {
                // Password updated successfully
                unset($_SESSION['reset_token']); // Clear reset token from session
                unset($_SESSION['reset_email']); // Clear reset email from session

                // Set a session message for login.php
                $_SESSION['status_message'] = [
                    'message' => 'Password reset successfully! You can now log in with your new password.',
                    'type' => 'success'
                ];
                
                // Redirect to login.php
                header('Location: login.php');
                exit; // Crucial to exit after header redirect
            } else {
                // This means the update query ran, but no rows were affected.
                // Could be that the token was already NULL or didn't match.
                error_log("Reset Password Failed (No rows affected): email=" . $email . ", token=" . $token);
                $_SESSION['status_message'] = [
                    'message' => 'Failed to update password. The reset link might be invalid or already used. Please request a new one.',
                    'type' => 'error'
                ];
                header('Location: forgot_password.php'); // Send them back to request a new link
                exit;
            }
        } else {
            // Token not found or expired in database for this email
            error_log("Reset Password Failed (Token/Email mismatch): email=" . $email . ", token=" . $token);
            $_SESSION['status_message'] = [
                'message' => 'Invalid or expired password reset link. Please request a new one.',
                'type' => 'error'
            ];
            header('Location: forgot_password.php'); // Send them back to request a new link
            exit;
        }
    } catch (PDOException $e) {
        error_log("Reset Password Database Error: " . $e->getMessage() . " for email=" . $email . ", token=" . $token);
        $_SESSION['status_message'] = [
            'message' => 'An unexpected error occurred during password reset. Please try again later.',
            'type' => 'error'
        ];
        header('Location: forgot_password.php'); // Redirect on severe error
        exit;
    }
}

// If it's a GET request or any initial error/redirect occurred, the script will
// fall through to here and display the form.
// For messages set by redirects to this page, they will be displayed by JavaScript.

// Function to validate password strength (used by PHP and JS)
function validatePassword($password) {
    // At least 8 characters, one uppercase, one lowercase, one special character
    $uppercase = preg_match('/[A-Z]/', $password);
    $lowercase = preg_match('/[a-z]/', $password);
    $specialChars = preg_match('/[\W_]/', $password); // \W matches non-word characters (special characters), _ is included
    return strlen($password) >= 8 && $uppercase && $lowercase && $specialChars;
}
?>
<!DOCTYPE html>
<html lang="en">
<head>
    <meta charset="UTF-8">
    <meta name="viewport" content="width=device-width, initial-scale=1.0">
    <title>Reset Password - Online Ticket Management System</title>
    <link href="https://fonts.googleapis.com/css2?family=Plus+Jakarta+Sans:wght@300;400;500;600;700;800&display=swap" rel="stylesheet">
    <style>
        /* Reset and base styles */
        * {
            margin: 0;
            padding: 0;
            box-sizing: border-box;
        }

        html {
            scroll-behavior: smooth;
        }

        body {
            font-family: "Plus Jakarta Sans", -apple-system, BlinkMacSystemFont, "Segoe UI", Roboto, sans-serif;
            margin: 0;
            padding: 0;
            overflow-x: hidden;
            background: #0a0a0a;
            color: #ffffff;
            position: relative;
            min-height: 100vh;
        }

        /* Utility classes to replace Tailwind */
        .hidden { display: none !important; }
        .block { display: block; }
        .flex { display: flex; }
        .items-center { align-items: center; }
        .justify-center { justify-content: center; }
        .justify-between { justify-content: space-between; }
        .text-center { text-align: center; }
        .w-full { width: 100%; }
        .h-full { height: 100%; }
        .min-h-screen { min-height: 100vh; }
        .fixed { position: fixed; }
        .relative { position: relative; }
        .absolute { position: absolute; }
        .top-8 { top: 2rem; }
        .left-1\/2 { left: 50%; }
        .max-w-md { max-width: 28rem; }
        .p-6 { padding: 1.5rem; }
        .p-8 { padding: 2rem; }
        .px-6 { padding-left: 1.5rem; padding-right: 1.5rem; }
        .mb-3 { margin-bottom: 0.75rem; }
        .mb-8 { margin-bottom: 2rem; }
        .mt-2 { margin-top: 0.5rem; }
        .mt-3 { margin-top: 0.75rem; }
        .mt-8 { margin-top: 2rem; }
        .ml-4 { margin-left: 1rem; }
        .space-y-2 > * + * { margin-top: 0.5rem; }
        .space-y-6 > * + * { margin-top: 1.5rem; }
        .rounded-2xl { border-radius: 1rem; }
        .rounded-full { border-radius: 9999px; }
        .shadow-2xl { box-shadow: 0 25px 50px -12px rgba(0, 0, 0, 0.25); }
        .font-bold { font-weight: 700; }
        .font-medium { font-weight: 500; }
        .font-semibold { font-weight: 600; }
        .text-sm { font-size: 0.875rem; line-height: 1.25rem; }
        .text-lg { font-size: 1.125rem; line-height: 1.75rem; }
        .text-xl { font-size: 1.25rem; line-height: 1.75rem; }
        .text-3xl { font-size: 1.875rem; line-height: 2.25rem; }
        .uppercase { text-transform: uppercase; }
        .underline { text-decoration: underline; }
        .tracking-wider { letter-spacing: 0.05em; }
        .z-1000 { z-index: 1000; }
        .opacity-100 { opacity: 1; }
        .scale-100 { transform: scale(1); }
        .scale-105 { transform: scale(1.05); }
        .scale-95 { transform: scale(0.95); }
        .transform { transform: translateZ(0); }
        .transition-all { transition: all 0.15s cubic-bezier(0.4, 0, 0.2, 1); }
        .transition-colors { transition-property: color, background-color, border-color; transition-timing-function: cubic-bezier(0.4, 0, 0.2, 1); transition-duration: 150ms; }
        .transition-transform { transition-property: transform; transition-timing-function: cubic-bezier(0.4, 0, 0.2, 1); transition-duration: 150ms; }
        .duration-300 { transition-duration: 300ms; }
        .duration-500 { transition-duration: 500ms; }
        .ease-out { transition-timing-function: cubic-bezier(0, 0, 0.2, 1); }
        .hover\:scale-110:hover { transform: scale(1.1); }
        .hover\:underline:hover { text-decoration: underline; }

        /* Color utilities */
        .text-white { color: #ffffff; }
        .text-gray-300 { color: #d1d5db; }
        .text-gray-400 { color: #9ca3af; }
        .text-red-500 { color: #ef4444; }
        .text-yellow-500 { color: #f59e0b; }
        .text-green-500 { color: #10b981; }
        .bg-red-500 { background-color: #ef4444; }
        .bg-yellow-500 { background-color: #f59e0b; }
        .bg-green-500 { background-color: #10b981; }
        .bg-gray-700 { background-color: #374151; }

        /* Custom transform utilities */
        .-translate-x-1\/2 { transform: translateX(-50%); }
        .translate-y-0 { transform: translateY(0px); }
        .translate-y-10 { transform: translateY(10px); }
        .-translate-y-20 { transform: translateY(-20px); }

        /* Animated background */
        .bg-animated {
            position: fixed;
            top: 0;
            left: 0;
            width: 100%;
            height: 100%;
            z-index: -2;
            background: linear-gradient(
                45deg,
                #0a0a0a 0%,
                #1a1a2e 25%,
                #16213e 50%,
                #0f3460 75%,
                #0a0a0a 100%
            );
            background-size: 400% 400%;
            animation: gradientShift 15s ease infinite;
        }

        @keyframes gradientShift {
            0% { background-position: 0% 50%; }
            50% { background-position: 100% 50%; }
            100% { background-position: 0% 50%; }
        }

        /* Floating particles */
        .particle {
            position: absolute;
            width: 4px;
            height: 4px;
            background: rgba(94, 234, 212, 0.6);
            border-radius: 50%;
            animation: float 6s ease-in-out infinite;
            pointer-events: none;
            z-index: -1;
        }

        .particle:nth-child(1) { top: 20%; left: 20%; animation-delay: 0s; }
        .particle:nth-child(2) { top: 60%; left: 70%; animation-delay: 1s; }
        .particle:nth-child(3) { top: 40%; left: 40%; animation-delay: 2s; }
        .particle:nth-child(4) { top: 80%; left: 20%; animation-delay: 3s; }
        .particle:nth-child(5) { top: 10%; left: 80%; animation-delay: 4s; }

        @keyframes float {
            0%, 100% { transform: translateY(0px) rotate(0deg); opacity: 0.7; }
            50% { transform: translateY(-20px) rotate(180deg); opacity: 1; }
        }

        /* Glass morphism card */
        .glass-card {
            background: rgba(255, 255, 255, 0.05);
            backdrop-filter: blur(20px);
            border: 1px solid rgba(255, 255, 255, 0.1);
            box-shadow: 
                0 25px 45px rgba(0, 0, 0, 0.3),
                0 0 0 1px rgba(255, 255, 255, 0.05) inset;
            border-radius: 24px;
            transition: all 0.4s cubic-bezier(0.25, 0.46, 0.45, 0.94);
        }

        .glass-card:hover {
            transform: translateY(-8px);
            box-shadow: 
                0 35px 65px rgba(0, 0, 0, 0.4),
                0 0 0 1px rgba(94, 234, 212, 0.2) inset;
        }

        /* Modern input styling */
        .modern-input {
            background: rgba(255, 255, 255, 0.08);
            border: 1px solid rgba(255, 255, 255, 0.2);
            backdrop-filter: blur(10px);
            color: #ffffff;
            transition: all 0.3s ease;
            border-radius: 16px;
            padding: 16px 20px;
            font-size: 16px;
            font-weight: 500;
            width: 100%;
        }

        .modern-input:focus {
            outline: none;
            border-color: #5eead4;
            background: rgba(94, 234, 212, 0.1);
            box-shadow: 0 0 0 4px rgba(94, 234, 212, 0.1);
            transform: scale(1.02);
        }

        .modern-input::placeholder {
            color: rgba(255, 255, 255, 0.5);
            font-weight: 400;
        }

        /* Modern button */
        .modern-button {
            background: linear-gradient(135deg, #5eead4 0%, #14b8a6 100%);
            border: none;
            border-radius: 16px;
            color: #0a0a0a;
            font-weight: 700;
            font-size: 16px;
            padding: 18px 32px;
            transition: all 0.3s cubic-bezier(0.25, 0.46, 0.45, 0.94);
            position: relative;
            overflow: hidden;
            cursor: pointer;
            text-transform: uppercase;
            letter-spacing: 1px;
            width: 100%;
        }

        .modern-button::before {
            content: '';
            position: absolute;
            top: 0;
            left: -100%;
            width: 100%;
            height: 100%;
            background: linear-gradient(90deg, transparent, rgba(255, 255, 255, 0.3), transparent);
            transition: left 0.5s;
        }

        .modern-button:hover::before {
            left: 100%;
        }

        .modern-button:hover {
            transform: translateY(-2px) scale(1.05);
            box-shadow: 0 20px 40px rgba(94, 234, 212, 0.4);
        }

        .modern-button:active {
            transform: translateY(0px) scale(1.02);
        }

        .modern-button:disabled {
            opacity: 0.7;
            cursor: not-allowed;
        }

        /* Message box modern styling */
        .message-box {
            background: rgba(255, 255, 255, 0.1);
            backdrop-filter: blur(20px);
            border: 1px solid rgba(255, 255, 255, 0.2);
            border-radius: 16px;
            box-shadow: 0 20px 40px rgba(0, 0, 0, 0.3);
        }

        .message-box.error {
            background: rgba(239, 68, 68, 0.2);
            border-color: rgba(239, 68, 68, 0.5);
            color: #fecaca;
        }

        .message-box.success {
            background: rgba(34, 197, 94, 0.2);
            border-color: rgba(34, 197, 94, 0.5);
            color: #bbf7d0;
        }

        /* Password strength indicator */
        .strength-weak { color: #ef4444; }
        .strength-medium { color: #f59e0b; }
        .strength-strong { color: #10b981; }

        /* Icon container */
        .icon-container {
            width: 80px;
            height: 80px;
            background: linear-gradient(135deg, #5eead4 0%, #14b8a6 100%);
            border-radius: 16px;
            display: flex;
            align-items: center;
            justify-content: center;
            box-shadow: 0 25px 50px -12px rgba(0, 0, 0, 0.25);
            margin: 0 auto 2rem auto;
        }

        /* Gradient text */
        .gradient-text {
            background: linear-gradient(135deg, #ffffff 0%, #d1d5db 100%);
            background-clip: text;
            -webkit-background-clip: text;
            -webkit-text-fill-color: transparent;
            color: transparent;
        }

        /* Link styling */
        .link-primary {
            color: #5eead4;
            font-weight: 600;
            text-decoration: none;
            transition: color 0.3s ease;
        }

        .link-primary:hover {
            color: #14b8a6;
            text-decoration: underline;
            text-underline-offset: 4px;
        }

        /* Strength bar */
        .strength-bar {
            width: 100%;
            height: 8px;
            background-color: #374151;
            border-radius: 9999px;
            overflow: hidden;
            margin-top: 0.75rem;
        }

        .strength-fill {
            height: 100%;
            border-radius: 9999px;
            transition: all 0.3s ease;
            width: 0%;
        }

        /* Responsive adjustments */
        @media (max-width: 768px) {
            .glass-card {
                margin: 20px;
                padding: 32px 24px;
            }
            
            .modern-button {
                padding: 16px 24px;
                font-size: 14px;
            }

            .px-6 {
                padding-left: 1rem;
                padding-right: 1rem;
            }
        }

        /* Spinner animation */
        @keyframes spin {
            0% { transform: rotate(0deg); }
            100% { transform: rotate(360deg); }
        }

        .animate-spin {
            animation: spin 1s linear infinite;
        }

        /* Loading spinner styles */
        .spinner-container {
            display: flex;
            align-items: center;
            justify-content: center;
        }

        .spinner {
            width: 20px;
            height: 20px;
            border: 2px solid rgba(255, 255, 255, 0.3);
            border-top: 2px solid #0a0a0a;
            border-radius: 50%;
            margin-right: 12px;
        }

        /* Main content container spacing */
        .main-container-spacing {
            padding-top: 5rem;
            padding-bottom: 5rem; 
        }
    </style>
    <script>
        // Function to display custom messages
        function showMessage(message, type = 'info') {
            const messageBox = document.getElementById('messageBox');
            const messageText = document.getElementById('messageText');

            messageText.textContent = message;
            messageBox.className = `message-box fixed top-8 left-1/2 -translate-x-1\/2 p-6 rounded-2xl shadow-2xl z-1000 transition-all duration-500 ease-out transform scale-100 opacity-100 ${type}`;

            messageBox.style.display = 'block';

            // Animate in
            requestAnimationFrame(() => {
                messageBox.style.transform = 'translateX(-50%) translateY(10px) scale(1.05)';
                setTimeout(() => {
                    messageBox.style.transform = 'translateX(-50%) translateY(0px) scale(1)';
                }, 100);
            });

            // Auto hide
            setTimeout(() => {
                messageBox.style.transform = 'translateX(-50%) translateY(-20px) scale(0.95)';
                messageBox.style.opacity = '0';
                setTimeout(() => messageBox.style.display = 'none', 300);
            }, 5000);

            // Close button
            const closeBtn = document.getElementById('messageClose');
            closeBtn.onclick = () => {
                messageBox.style.transform = 'translateX(-50%) translateY(-20px) scale(0.95)';
                messageBox.style.opacity = '0';
                setTimeout(() => messageBox.style.display = 'none', 300);
            };
        }

        // Password strength validation
        function validatePasswordStrength(password) {
            const regex = /^(?=.*[a-z])(?=.*[A-Z])(?=.*[\W_])(?=.{8,})/;
            return regex.test(password);
        }

        // Form validation
        function validateForm() {
            const newPassword = document.getElementById('new_password').value;
            const confirmPassword = document.getElementById('confirm_password').value;

            if (newPassword.trim() === '' || confirmPassword.trim() === '') {
                showMessage('All fields are required.', 'error');
                return false;
            }

            if (newPassword !== confirmPassword) {
                showMessage('Passwords do not match. Please try again.', 'error');
                return false;
            }

            if (!validatePasswordStrength(newPassword)) {
                showMessage('Password must be at least 8 characters long and contain at least one uppercase letter, one lowercase letter, and one special character.', 'error');
                return false;
            }

            return true;
        }

        // Enhanced password strength checker
        function checkPasswordStrength(password) {
            const strengthMsg = document.getElementById('password_strength_msg');
            const strengthBar = document.getElementById('strength_bar');
            
            if (!password) {
                strengthMsg.textContent = '';
                strengthBar.style.width = '0%';
                return;
            }

            let score = 0;
            const checks = {
                length: password.length >= 8,
                lowercase: /[a-z]/.test(password),
                uppercase: /[A-Z]/.test(password),
                numbers: /\d/.test(password),
                symbols: /[\W_]/.test(password)
            };

            score = Object.values(checks).filter(Boolean).length;
            
            const strengthBar_fill = strengthBar.querySelector('.strength-fill');
            const width = (score / 5) * 100;
            
            strengthBar_fill.style.width = width + '%';
            
            if (score < 3) {
                strengthMsg.textContent = 'Weak password';
                strengthMsg.className = 'text-sm font-medium strength-weak mt-2';
                strengthBar_fill.className = 'strength-fill bg-red-500';
            } else if (score < 5) {
                strengthMsg.textContent = 'Medium strength';
                strengthMsg.className = 'text-sm font-medium strength-medium mt-2';
                strengthBar_fill.className = 'strength-fill bg-yellow-500';
            } else {
                strengthMsg.textContent = 'Strong password';
                strengthMsg.className = 'text-sm font-medium strength-strong mt-2';
                strengthBar_fill.className = 'strength-fill bg-green-500';
            }
        }

        document.addEventListener('DOMContentLoaded', function() {
            // Create floating particles
            for (let i = 0; i < 20; i++) {
                const particle = document.createElement('div');
                particle.className = 'particle';
                particle.style.left = Math.random() * 100 + '%';
                particle.style.top = Math.random() * 100 + '%';
                particle.style.animationDelay = Math.random() * 6 + 's';
                particle.style.animationDuration = (Math.random() * 4 + 4) + 's';
                document.body.appendChild(particle);
            }

            // Password strength checker
            const passwordInput = document.getElementById('new_password');
            passwordInput.addEventListener('input', function() {
                checkPasswordStrength(this.value);
            });

            // Form submission with modern loading
            const form = document.querySelector('.reset-form');
            const submitBtn = document.querySelector('.modern-button');
            
            form.addEventListener('submit', function(e) {
                if (validateForm()) {
                    submitBtn.innerHTML = '<span class="spinner-container"><div class="spinner animate-spin"></div>Processing...</span>';
                    submitBtn.disabled = true;
                }
            });

            // Display status message if any (you'd set this via PHP)
            // showMessage('Your message here', 'success'); // Example
        });
    </script>
</head>
<body>
    <div class="bg-animated"></div>
    
    <div id="messageBox" class="hidden" style="display: none;">
        <div class="flex items-center justify-between">
            <span id="messageText" class="font-medium"></span>
            <button id="messageClose" class="ml-4 text-xl font-bold hover:scale-110 transition-transform">&times;</button>
        </div>
    </div>

    <div class="min-h-screen flex items-center justify-center px-6 main-container-spacing">
        <div class="glass-card w-full max-w-md p-8">
            <div class="flex justify-center mb-8">
                <div class="icon-container">
                    <svg width="40" height="40" fill="#0a0a0a" viewBox="0 0 24 24">
                        <path d="M18 8h-1V6c0-2.76-2.24-5-5-5S7 3.24 7 6v2H6c-1.1 0-2 .9-2 2v10c0 1.1.9 2 2 2h12c1.1 0 2-.9 2-2V10c0-1.1-.9-2-2-2zm-6 9c-1.1 0-2-.9-2-2s.9-2 2-2 2 .9 2 2-.9 2-2 2zm3.1-9H8.9V6c0-1.71 1.39-3.1 3.1-3.1 1.71 0 3.1 1.39 3.1 3.1v2z"/>
                    </svg>
                </div>
            </div>

            <div class="text-center mb-8">
                <h2 class="text-3xl font-bold mb-3 gradient-text">
                    Reset Password
                </h2>
                <p class="text-gray-400 text-lg font-medium">
                    Create a strong, secure password for your account
                </p>
            </div>

            <form action="reset_password.php" method="post" class="reset-form space-y-6" onsubmit="return validateForm()">
                <div class="space-y-2">
                    <label for="new_password" class="block text-gray-300 text-sm font-semibold mb-3 uppercase tracking-wider">
                        New Password
                    </label>
                    <input type="password" 
                           id="new_password" 
                           name="new_password" 
                           required
                           placeholder="Enter your new password"
                           class="modern-input">
                    
                    <div class="mt-3">
                        <div id="strength_bar" class="strength-bar">
                            <div class="strength-fill"></div>
                        </div>
                        <div id="password_strength_msg" class="text-sm font-medium mt-2"></div>
                    </div>
                </div>

                <div class="space-y-2">
                    <label for="confirm_password" class="block text-gray-300 text-sm font-semibold mb-3 uppercase tracking-wider">
                        Confirm Password
                    </label>
                    <input type="password" 
                           id="confirm_password" 
                           name="confirm_password" 
                           required
                           placeholder="Confirm your new password"
                           class="modern-input">
                </div>

                <button type="submit" name="submit" class="modern-button mt-8">
                    <span class="relative" style="z-index: 10;">Set New Password</span>
                </button>
            </form>

            <div class="text-center mt-8">
                <p class="text-gray-400 text-sm">
                    Need help? 
                    <a href="contact.php" class="link-primary">
                        Contact Support
                    </a>
                </p>
            </div>
        </div>
    </div>
</body>
</html>