<?php
session_start();
require '../config/database.php'; // Adjust path

require '../vendor/autoload.php'; // Load Composer autoloader

use PHPMailer\PHPMailer\PHPMailer;
use PHPMailer\PHPMailer\Exception;

$status_message = '';

// Handle form submission
if ($_SERVER['REQUEST_METHOD'] === 'POST') {
    $email = trim($_POST['email']);

    // Check if email exists in DB
    $stmt = $pdo->prepare("SELECT * FROM users WHERE email = ?");
    $stmt->execute([$email]);
    $user = $stmt->fetch(PDO::FETCH_ASSOC);

    if ($user) {
        // Generate token
        $token = bin2hex(random_bytes(32));
        $expires_at = date('Y-m-d H:i:s', strtotime('+1 hour'));

        // Store token in DB
        $update = $pdo->prepare("UPDATE users SET reset_token = ?, token_expires = ? WHERE email = ?");
        $update->execute([$token, $expires_at, $email]);

        // Create reset link
        $reset_link = "http://" . $_SERVER['HTTP_HOST'] . "/ticketbooking/public/reset_password.php?token=$token&email=" . urlencode($email);

        // Send email
        $mail = new PHPMailer(true);
        try {
            $mail->isSMTP();
            $mail->Host = 'smtp.gmail.com'; 
            $mail->SMTPAuth = true;
            $mail->Username = 'ericuwinezastarboy@gmail.com'; // <-- Replace with your email
            $mail->Password = 'wagbvbyowxhbwrsg';             // <-- Replace with your app password
            $mail->SMTPSecure = 'tls';
            $mail->Port = 587;

            $mail->setFrom('ericuwinezastarboy@gmail.com', 'Online Ticket Booking');
            $mail->addAddress($email, $user['user_name']);

            $mail->isHTML(true);
            $mail->Subject = 'Password Reset Request';
            $mail->Body = "Hi {$user['user_name']},<br><br>Click the link below to reset your password:<br><a href='$reset_link'>$reset_link</a><br><br>This link expires in 1 hour.";
            $mail->AltBody = "Hi {$user['user_name']},\n\nUse the link to reset your password: $reset_link";
            $mail->CharSet = 'UTF-8';

            $mail->send();

            // Set message including email, success style
            $status_message = "Reset token sent to your email <strong>{$email}</strong>. Please check your email.";
        } catch (Exception $e) {
            $status_message = "<div class='error'>Email failed: {$mail->ErrorInfo}</div>";
        }
    } else {
        $status_message = "<div class='error'>Email not found in our records.</div>";
    }
}
?>

<!DOCTYPE html>
<html lang="en">
<head>
    <meta charset="UTF-8">
    <meta name="viewport" content="width=device-width, initial-scale=1.0">
    <title>Forgot Password - Online Ticket Management System</title>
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
            font-family: -apple-system, BlinkMacSystemFont, "Segoe UI", Roboto, "Helvetica Neue", Arial, sans-serif;
            background: linear-gradient(135deg, #667eea 0%, #764ba2 100%);
            min-height: 100vh;
            position: relative;
            overflow-x: hidden;
            line-height: 1.6;
        }

        /* Utility classes */
        .flex { display: flex; }
        .items-center { align-items: center; }
        .justify-center { justify-content: center; }
        .min-h-screen { min-height: 100vh; }
        .w-full { width: 100%; }
        .max-w-md { max-width: 28rem; }
        .p-8 { padding: 2rem; }
        .p-4 { padding: 1rem; }
        .px-4 { padding-left: 1rem; padding-right: 1rem; }
        .pt-24 { padding-top: 6rem; }
        .pb-24 { padding-bottom: 6rem; }
        .pt-4 { padding-top: 1rem; }
        .pt-6 { padding-top: 1.5rem; }
        .mb-8 { margin-bottom: 2rem; }
        .mb-6 { margin-bottom: 1.5rem; }
        .mb-4 { margin-bottom: 1rem; }
        .mb-3 { margin-bottom: 0.75rem; }
        .mb-2 { margin-bottom: 0.5rem; }
        .mt-8 { margin-top: 2rem; }
        .mx-auto { margin-left: auto; margin-right: auto; }
        .ml-1 { margin-left: 0.25rem; }
        .mr-1 { margin-right: 0.25rem; }
        .mr-4 { margin-right: 1rem; }
        .text-center { text-align: center; }
        .text-white { color: white; }
        .text-3xl { font-size: 1.875rem; line-height: 2.25rem; }
        .text-2xl { font-size: 1.5rem; line-height: 2rem; }
        .text-xl { font-size: 1.25rem; line-height: 1.75rem; }
        .text-sm { font-size: 0.875rem; line-height: 1.25rem; }
        .font-bold { font-weight: 700; }
        .font-semibold { font-weight: 600; }
        .font-medium { font-weight: 500; }
        .rounded-2xl { border-radius: 1rem; }
        .rounded-xl { border-radius: 0.75rem; }
        .rounded-full { border-radius: 9999px; }
        .shadow-lg { box-shadow: 0 10px 15px -3px rgba(0, 0, 0, 0.1), 0 4px 6px -2px rgba(0, 0, 0, 0.05); }
        .shadow-2xl { box-shadow: 0 25px 50px -12px rgba(0, 0, 0, 0.25); }
        .space-y-6 > * + * { margin-top: 1.5rem; }
        .space-y-2 > * + * { margin-top: 0.5rem; }
        .space-x-2 > * + * { margin-left: 0.5rem; }
        .space-x-3 > * + * { margin-left: 0.75rem; }
        .leading-none { line-height: 1; }
        .fixed { position: fixed; }
        .top-6 { top: 1.5rem; }
        .left-1-2 { left: 50%; }
        .hidden { display: none; }
        .z-1000 { z-index: 1000; }
        .relative { position: relative; }
        .z-10 { z-index: 10; }
        .border-t { border-top: 1px solid; }

        /* Animated background particles */
        .bg-particles {
            position: fixed;
            top: 0;
            left: 0;
            width: 100%;
            height: 100%;
            pointer-events: none;
            z-index: 0;
        }

        .particle {
            position: absolute;
            background: rgba(255, 255, 255, 0.1);
            border-radius: 50%;
            animation: float 6s ease-in-out infinite;
        }

        @keyframes float {
            0%, 100% { transform: translateY(0px) rotate(0deg); }
            50% { transform: translateY(-20px) rotate(180deg); }
        }

        /* Glassmorphism effect for main container */
        .glass-container {
            background: rgba(255, 255, 255, 0.1);
            backdrop-filter: blur(10px);
            border: 1px solid rgba(255, 255, 255, 0.2);
            box-shadow: 0 8px 32px rgba(0, 0, 0, 0.1);
        }

        /* Modern input styling with floating labels */
        .input-group {
            position: relative;
            margin-bottom: 1.5rem;
        }

        .floating-input {
            width: 100%;
            padding: 1rem 1rem 0.5rem 3rem;
            border: 2px solid rgba(255, 255, 255, 0.3);
            border-radius: 0.75rem;
            background: rgba(255, 255, 255, 0.9);
            font-size: 1rem;
            outline: none;
            transition: all 0.3s ease;
        }

        .floating-input:focus {
            border-color: #6366f1;
            box-shadow: 0 0 0 3px rgba(99, 102, 241, 0.1);
            transform: translateY(-2px);
        }

        .floating-label {
            position: absolute;
            left: 3rem;
            top: 50%;
            transform: translateY(-50%);
            background: transparent;
            color: #6b7280;
            font-size: 1rem;
            font-weight: 500;
            pointer-events: none;
            transition: all 0.3s ease;
        }

        .floating-input:focus + .floating-label,
        .floating-input:not(:placeholder-shown) + .floating-label {
            top: 0.5rem;
            font-size: 0.75rem;
            color: #6366f1;
            font-weight: 600;
        }

        /* Modern button with gradient and hover effects */
        .modern-btn {
            background: linear-gradient(135deg, #6366f1 0%, #8b5cf6 100%);
            border: none;
            padding: 0.875rem 2rem;
            border-radius: 0.75rem;
            color: white;
            font-weight: 600;
            font-size: 1rem;
            cursor: pointer;
            transition: all 0.3s ease;
            position: relative;
            overflow: hidden;
            box-shadow: 0 4px 15px rgba(99, 102, 241, 0.3);
            width: 100%;
        }

        .modern-btn:hover {
            transform: translateY(-2px);
            box-shadow: 0 6px 20px rgba(99, 102, 241, 0.4);
        }

        .modern-btn:active {
            transform: translateY(0);
        }

        .modern-btn:disabled {
            opacity: 0.7;
            cursor: not-allowed;
            transform: none;
        }

        /* Ripple effect */
        .modern-btn::before {
            content: '';
            position: absolute;
            top: 50%;
            left: 50%;
            width: 0;
            height: 0;
            border-radius: 50%;
            background: rgba(255, 255, 255, 0.3);
            transform: translate(-50%, -50%);
            transition: width 0.6s, height 0.6s;
        }

        .modern-btn:active::before {
            width: 300px;
            height: 300px;
        }

        /* Enhanced message box */
        .message-box {
            background: rgba(255, 255, 255, 0.95);
            backdrop-filter: blur(10px);
            border: 1px solid rgba(255, 255, 255, 0.2);
            position: fixed;
            top: 1.5rem;
            left: 50%;
            transform: translateX(-50%);
            padding: 1rem;
            border-radius: 0.75rem;
            box-shadow: 0 25px 50px -12px rgba(0, 0, 0, 0.25);
            z-index: 1000;
            transition: all 0.5s ease-in-out;
            max-width: 28rem;
            opacity: 1;
            scale: 1;
        }

        .message-box.error {
            border-left: 4px solid #ef4444;
            color: #991b1b;
        }

        .message-box.success {
            border-left: 4px solid #10b981;
            color: #065f46;
        }

        .message-box.info {
            border-left: 4px solid #3b82f6;
            color: #1e40af;
        }

        /* Icon styling */
        .input-icon {
            position: absolute;
            left: 1rem;
            top: 50%;
            transform: translateY(-50%);
            color: #9ca3af;
            transition: color 0.3s ease;
            z-index: 10;
            font-size: 1rem;
        }

        .floating-input:focus ~ .input-icon {
            color: #6366f1;
        }

        /* Animation for page load */
        @keyframes slideInUp {
            from {
                opacity: 0;
                transform: translateY(30px);
            }
            to {
                opacity: 1;
                transform: translateY(0);
            }
        }

        .slide-in {
            animation: slideInUp 0.6s ease-out;
        }

        /* Info card styling */
        .info-card {
            background: rgba(255, 255, 255, 0.1);
            backdrop-filter: blur(5px);
            border: 1px solid rgba(255, 255, 255, 0.2);
            border-radius: 1rem;
            padding: 1rem;
            margin-bottom: 2rem;
        }

        /* Pulse animation for icons */
        @keyframes pulse {
            0%, 100% { opacity: 1; }
            50% { opacity: 0.6; }
        }

        .pulse {
            animation: pulse 2s infinite;
        }

        /* Loading animation */
        @keyframes spin {
            0% { transform: rotate(0deg); }
            100% { transform: rotate(360deg); }
        }

        .loading-spinner {
            animation: spin 1s linear infinite;
        }

        /* Icon container */
        .icon-container {
            width: 4rem;
            height: 4rem;
            background: linear-gradient(to right, #6366f1, #8b5cf6);
            border-radius: 50%;
            display: flex;
            align-items: center;
            justify-content: center;
            margin: 0 auto 1rem;
            box-shadow: 0 10px 15px -3px rgba(0, 0, 0, 0.1), 0 4px 6px -2px rgba(0, 0, 0, 0.05);
        }

        /* Close button */
        .close-btn {
            background: none;
            border: none;
            color: #6b7280;
            font-size: 1.25rem;
            font-weight: bold;
            cursor: pointer;
            transition: color 0.3s ease;
            line-height: 1;
            padding: 0;
        }

        .close-btn:hover {
            color: #374151;
        }

        /* Link styles */
        a {
            color: white;
            text-decoration: none;
            transition: color 0.3s ease;
        }

        a:hover {
            color: #c7d2fe;
        }

        /* Text opacity */
        .text-white-80 {
            color: rgba(255, 255, 255, 0.8);
        }

        .text-white-90 {
            color: rgba(255, 255, 255, 0.9);
        }

        /* Button flex styles */
        .btn-content {
            display: flex;
            align-items: center;
            justify-content: center;
            gap: 0.5rem;
        }

        /* Border styles */
        .border-white-20 {
            border-color: rgba(255, 255, 255, 0.2);
        }

        /* Color classes for icons */
        .text-blue-300 { color: #93c5fd; }
        .text-green-300 { color: #86efac; }

        /* Responsive */
        @media (max-width: 640px) {
            .px-4 { padding-left: 1rem; padding-right: 1rem; }
            .p-8 { padding: 1.5rem; }
            .text-3xl { font-size: 1.5rem; line-height: 2rem; }
            .message-box { max-width: calc(100vw - 2rem); }
        }
    </style>
</head>
<body>
    <!-- Animated background particles -->
    <div class="bg-particles"></div>

    <!-- Modern message box -->
    <div id="messageBox" class="hidden message-box">
        <div style="display: flex; align-items: center; justify-content: space-between;">
            <span id="messageText" class="font-medium"></span>
            <button id="messageClose" class="close-btn">&times;</button>
        </div>
    </div>

    <!-- Main content -->
    <div class="flex items-center justify-center min-h-screen pt-24 pb-24 px-4">
        <div class="glass-container w-full max-w-md p-8 rounded-2xl slide-in">
            <!-- Header with icon -->
            <div class="text-center mb-8">
                <div class="icon-container pulse">
                    <span style="color: white; font-size: 1.5rem;">🔑</span>
                </div>
                <h2 class="text-3xl font-bold text-white mb-2">Forgot Password?</h2>
                <p class="text-white-80 text-sm">No worries, we'll send you reset instructions</p>
            </div>

            <!-- Info card -->
            <div class="info-card text-center mb-6">
                <div class="flex items-center justify-center space-x-2 text-white-90">
                    <span class="text-blue-300">ℹ️</span>
                    <span class="text-sm font-medium">Enter your email to receive a reset link</span>
                </div>
            </div>

            <form action="forgot_password.php" method="post" class="space-y-6" onsubmit="return handleSubmit(this)">
                <!-- Email field with floating label -->
                <div class="input-group">
                    <input type="email" 
                           id="email" 
                           name="email" 
                           required
                           placeholder=" "
                           class="floating-input">
                    <label for="email" class="floating-label">Email Address</label>
                    <span class="input-icon">✉️</span>
                </div>

                <!-- Submit button -->
                <div class="pt-4">
                    <button type="submit" class="modern-btn">
                        <span class="relative z-10 btn-content">
                            <span class="button-icon">📧</span>
                            <span class="button-text">Send Reset Link</span>
                        </span>
                    </button>
                </div>

                <!-- Back to login link -->
                <div class="text-center pt-4">
                    <p class="text-white-80 text-sm">
                        Remember your password? 
                        <a href="login.php" class="font-semibold ml-1">
                            <span class="mr-1">←</span>
                            Back to login
                        </a>
                    </p>
                </div>
            </form>

            <!-- Additional help section -->
            <div class="mt-8 pt-6 border-t border-white-20">
                <div class="text-center">
                    <h3 class="text-white font-semibold mb-3 flex items-center justify-center space-x-2">
                        <span>❓</span>
                        <span>Need Help?</span>
                    </h3>
                    <div class="space-y-2 text-white-80 text-sm">
                        <div class="flex items-center space-x-2">
                            <span class="text-blue-300">⏰</span>
                            <span>Reset links expire in 1 hour</span>
                        </div>
                        <div class="flex items-center space-x-2">
                            <span class="text-green-300">🛡️</span>
                            <span>Your account security is protected</span>
                        </div>
                    </div>
                </div>
            </div>
        </div>
    </div>

    <script>
        // Create floating particles
        function createParticles() {
            const container = document.querySelector('.bg-particles');
            const particleCount = 20;

            for (let i = 0; i < particleCount; i++) {
                const particle = document.createElement('div');
                particle.className = 'particle';
                particle.style.left = Math.random() * 100 + '%';
                particle.style.top = Math.random() * 100 + '%';
                particle.style.width = Math.random() * 4 + 2 + 'px';
                particle.style.height = particle.style.width;
                particle.style.animationDelay = Math.random() * 6 + 's';
                particle.style.animationDuration = (Math.random() * 3 + 3) + 's';
                container.appendChild(particle);
            }
        }

        // Initialize particles when page loads
        document.addEventListener('DOMContentLoaded', function() {
            createParticles();
        });

        // Function to display custom messages with modern styling
        function showMessage(message, type = 'info') {
            const messageBox = document.getElementById('messageBox');
            const messageText = document.getElementById('messageText');
            const messageClose = document.getElementById('messageClose');

            messageText.innerHTML = message;
            messageBox.className = 'message-box';
            
            if (type === 'error') {
                messageBox.classList.add('error');
            } else if (type === 'success') {
                messageBox.classList.add('success');
            } else {
                messageBox.classList.add('info');
            }

            messageBox.style.display = 'block';

            // Automatically hide after 5 seconds
            setTimeout(() => {
                messageBox.style.opacity = '0';
                messageBox.style.transform = 'translateX(-50%) scale(0.95)';
                setTimeout(() => messageBox.style.display = 'none', 500);
            }, 5000);

            messageClose.onclick = () => {
                messageBox.style.opacity = '0';
                messageBox.style.transform = 'translateX(-50%) scale(0.95)';
                setTimeout(() => messageBox.style.display = 'none', 500);
            };
        }

        // Add input focus animations
        document.addEventListener('DOMContentLoaded', function() {
            const inputs = document.querySelectorAll('.floating-input');
            inputs.forEach(input => {
                input.addEventListener('focus', function() {
                    this.parentElement.classList.add('focused');
                });
                input.addEventListener('blur', function() {
                    this.parentElement.classList.remove('focused');
                });
            });
        });

        // Form submission with loading state
        function handleSubmit(form) {
            const button = form.querySelector('.modern-btn');
            const buttonText = button.querySelector('.button-text');
            const buttonIcon = button.querySelector('.button-icon');
            
            // Show loading state
            buttonText.textContent = 'Sending...';
            buttonIcon.textContent = '⏳';
            button.disabled = true;
            
            return true; // Allow form submission
        }

        document.addEventListener('DOMContentLoaded', function () {
            <?php if ($status_message): ?>
                showMessage('<?php echo addslashes($status_message); ?>', '<?php echo strpos($status_message, "error") !== false ? 'error' : 'success'; ?>');

                // Redirect to login after 5 seconds if success
                <?php if (strpos($status_message, "error") === false): ?>
                setTimeout(() => {
                    window.location.href = 'login.php';
                }, 5000);
                <?php endif; ?>
            <?php endif; ?>
        });
    </script>
</body>
</html>