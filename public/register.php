<?php
session_start();
require '../config/database.php'; // Adjust path as per your file structure

if ($_SERVER['REQUEST_METHOD'] == 'POST') {
    // Sanitize and get input values, using the null coalescing operator (??)
    // to prevent "Undefined index" notices when a field might be missing from POST data.
    // This is good practice for robust form handling.
    $username = htmlspecialchars(trim($_POST['username'] ?? '')); // Corrected: using 'username' from form
    $password = $_POST['password'] ?? '';
    $fullname = htmlspecialchars(trim($_POST['fullname'] ?? ''));
    $email = htmlspecialchars(trim($_POST['email'] ?? ''));
    $phone = htmlspecialchars(trim($_POST['phone'] ?? ''));

    // Initialize an error array to collect messages
    $errors = [];

    // Validation for empty fields
    if (empty($username) || empty($password) || empty($fullname) || empty($email) || empty($phone)) {
        $errors[] = 'Please fill in all required fields.';
    } else {
        // Password validation (server-side, matching client-side rules)
        if (strlen($password) < 8 ||
            !preg_match("/[A-Z]/", $password) ||
            !preg_match("/[a-z]/", $password) ||
            !preg_match("/[!@#$%^&*()_+\-=\[\]{};':\"\\|,.<>\/?]/", $password) ||
            stripos($password, $username) !== false || // Case-insensitive check
            stripos($password, $fullname) !== false // Case-insensitive check
        ) {
            $errors[] = 'Password must be at least 8 characters long, include uppercase, lowercase, and a special character. It should not contain your username or full name.';
        }

        // Email validation
        if (!filter_var($email, FILTER_VALIDATE_EMAIL)) {
            $errors[] = 'Invalid email format. Please enter a valid email address.';
        }

        // Phone number format validation (Rwanda) - Updated to include 078, 079, 072, 073 and +25 format
        if (!preg_match("/^(078|079|072|073)[0-9]{7}$|^\+25[0-9]{10}$/", $phone)) {
            $errors[] = 'Invalid phone number format. Expected format: 078xxxxxxx, 079xxxxxxx, 072xxxxxxx, 073xxxxxxx or +25xxxxxxxxxx.';
        }

        // Username validation: Starts with a letter, alphanumeric characters only
        if (!preg_match("/^[a-zA-Z][a-zA-Z0-9]*$/", $username)) {
            $errors[] = 'Username must start with a letter and can contain only alphanumeric characters.';
        }

        // If no basic validation errors, proceed to database checks
        if (empty($errors)) {
            try {
                // Check if username already exists
                // Here, 'username' from the form is used to check against 'user_name' in the DB
                $stmt = $pdo->prepare("SELECT id FROM users WHERE user_name = ?");
                $stmt->execute([$username]);
                $existingUser = $stmt->fetch(PDO::FETCH_ASSOC);
                if ($existingUser) {
                    $errors[] = 'Username already exists. Please choose a different username.';
                }

                // Check if email already exists
                $stmt = $pdo->prepare("SELECT id FROM users WHERE email = ?");
                $stmt->execute([$email]);
                $existingEmail = $stmt->fetch(PDO::FETCH_ASSOC);
                if ($existingEmail) {
                    $errors[] = 'Email already exists. Please use a different email address.';
                }

                // Check if phone number already exists
                $stmt = $pdo->prepare("SELECT id FROM users WHERE phone = ?");
                $stmt->execute([$phone]);
                $existingPhone = $stmt->fetch(PDO::FETCH_ASSOC);
                if ($existingPhone) {
                    $errors[] = 'Phone number already exists. Please use a different phone number.';
                }

                // If all checks pass, proceed with insertion
                if (empty($errors)) {
                    // Password encryption
                    $hashed_password = password_hash($password, PASSWORD_DEFAULT);

                    // Insert user data into the database
                    $stmt = $pdo->prepare("INSERT INTO users (user_name, password, email, phone) VALUES (?, ?, ?, ?)");
                    $stmt->execute([$username, $hashed_password, $email, $phone]);

                    // Redirect to login page after successful registration
                    header('Location: login.php?registration=success'); // Add a success parameter
                    exit;
                }

            } catch (PDOException $e) {
                // Log the database error for debugging
                error_log("Registration DB Error: " . $e->getMessage());
                $errors[] = 'An error occurred during registration. Please try again later.';
            }
        }
    }

    // If there are any errors, display them using the JavaScript function
    if (!empty($errors)) {
        echo "<script>showMessage('" . implode('<br>', array_map('htmlspecialchars', $errors)) . "', 'error');</script>";
    }
}
?>
<!DOCTYPE html>
<html lang="en">
<head>
    <meta charset="UTF-8">
    <meta name="viewport" content="width=device-width, initial-scale=1.0">
    <title>Register - Online Ticket Management System</title>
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
        .px-4 { padding-left: 1rem; padding-right: 1rem; }
        .pt-24 { padding-top: 6rem; }
        .pb-24 { padding-bottom: 6rem; }
        .mb-8 { margin-bottom: 2rem; }
        .mb-4 { margin-bottom: 1rem; }
        .mb-2 { margin-bottom: 0.5rem; }
        .mx-auto { margin-left: auto; margin-right: auto; }
        .ml-1 { margin-left: 0.25rem; }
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
        .pt-4 { padding-top: 1rem; }
        .leading-none { line-height: 1; }
        .fixed { position: fixed; }
        .top-6 { top: 1.5rem; }
        .left-1-2 { left: 50%; }
        .hidden { display: none; }
        .z-1000 { z-index: 1000; }
        .relative { position: relative; }
        .z-10 { z-index: 10; }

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
            padding: 1rem 3rem 0.5rem 1rem;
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
            left: 1rem;
            top: 30%;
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
            right: 1rem;
            top: 50%;
            transform: translateY(-50%);
            color: #9ca3af;
            transition: color 0.3s ease;
            width: 1rem;
            height: 1rem;
            text-align: center;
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

        /* Button flex styles */
        .btn-content {
            display: flex;
            align-items: center;
            justify-content: center;
            gap: 0.5rem;
        }

        /* Responsive */
        @media (max-width: 640px) {
            .px-4 { padding-left: 1rem; padding-right: 1rem; }
            .p-8 { padding: 1.5rem; }
            .text-3xl { font-size: 1.5rem; line-height: 2rem; }
            .message-box { max-width: calc(100vw - 2rem); }
        }

        /* Form validation styles */
        .input-error {
            border-color: #ef4444 !important;
            box-shadow: 0 0 0 3px rgba(239, 68, 68, 0.1) !important;
        }

        .input-success {
            border-color: #10b981 !important;
            box-shadow: 0 0 0 3px rgba(16, 185, 129, 0.1) !important;
        }
    </style>
</head>
<body>
    <div class="bg-particles"></div>

    <div id="messageBox" class="hidden message-box">
        <div style="display: flex; align-items: center; justify-content: space-between;">
            <span id="messageText" class="font-medium"></span>
            <button id="messageClose" class="close-btn">&times;</button>
        </div>
    </div>

    <div class="flex items-center justify-center min-h-screen pt-24 pb-24 px-4">
        <div class="glass-container w-full max-w-md p-8 rounded-2xl slide-in">
            <div class="text-center mb-8">
                <div class="icon-container">
                    <span style="color: white; font-size: 1.5rem;">👤</span>
                </div>
                <h2 class="text-3xl font-bold text-white mb-2">Create Account</h2>
                <p class="text-white-80 text-sm">Join us and manage your tickets seamlessly</p>
            </div>

            <form action="#" method="post" class="space-y-6" onsubmit="return validateForm()">
                <div class="input-group">
                    <input type="text" 
                           id="username" 
                           name="username" 
                           required
                           placeholder=" "
                           class="floating-input"
                           value="<?php echo isset($_POST['username']) ? htmlspecialchars($_POST['username']) : ''; ?>">
                    <label for="username" class="floating-label">Username</label>
                    <span class="input-icon">👤</span>
                </div>

                <div class="input-group">
                    <input type="password" 
                           id="password" 
                           name="password" 
                           required
                           placeholder=" "
                           class="floating-input">
                    <label for="password" class="floating-label">Password</label>
                    <span class="input-icon">🔒</span>
                </div>

                <div class="input-group">
                    <input type="text" 
                           id="fullname" 
                           name="fullname" 
                           required
                           placeholder=" "
                           class="floating-input"
                           value="<?php echo isset($_POST['fullname']) ? htmlspecialchars($_POST['fullname']) : ''; ?>">
                    <label for="fullname" class="floating-label">Full Name</label>
                    <span class="input-icon">🆔</span>
                </div>

                <div class="input-group">
                    <input type="email" 
                           id="email" 
                           name="email" 
                           required
                           placeholder=" "
                           class="floating-input"
                           value="<?php echo isset($_POST['email']) ? htmlspecialchars($_POST['email']) : ''; ?>">
                    <label for="email" class="floating-label">Email Address</label>
                    <span class="input-icon">✉️</span>
                </div>

                <div class="input-group">
                    <input type="text" 
                           id="phone" 
                           name="phone" 
                           required
                           placeholder=" "
                           class="floating-input"
                           value="<?php echo isset($_POST['phone']) ? htmlspecialchars($_POST['phone']) : ''; ?>">
                    <label for="phone" class="floating-label">Phone (Rwanda)</label>
                    <span class="input-icon">📱</span>
                </div>

                <div class="pt-4">
                    <button type="submit" class="modern-btn">
                        <span class="relative z-10 btn-content">
                            <span>➕</span>
                            <span>Create Account</span>
                        </span>
                    </button>
                </div>

                <div class="text-center pt-4">
                    <p class="text-white-80 text-sm">
                        Already have an account? 
                        <a href="login.php" class="font-semibold ml-1">
                            Sign in here
                        </a>
                    </p>
                </div>
            </form>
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

        // Form validation function
        function validateForm() {
            let username = document.getElementById("username").value;
            let password = document.getElementById("password").value;
            let fullname = document.getElementById("fullname").value;
            let email = document.getElementById("email").value;
            let phone = document.getElementById("phone").value;

            // Check for empty fields
            if (username.trim() === '' || password.trim() === '' || fullname.trim() === '' || email.trim() === '' || phone.trim() === '') {
                showMessage('Please fill in all required fields.', 'error');
                return false;
            }

            // Password complexity check
            let containsUppercase = /[A-Z]/.test(password);
            let containsLowercase = /[a-z]/.test(password);
            let containsSpecialChar = /[!@#$%^&*()_+\-=\[\]{};':"\\|,.<>\/?]+/.test(password);
            let containsUsername = password.toLowerCase().includes(username.toLowerCase());
            let containsFullname = password.toLowerCase().includes(fullname.toLowerCase());

            if (password.length < 8 || !containsUppercase || !containsLowercase || !containsSpecialChar || containsUsername || containsFullname) {
                showMessage('Password must be at least 8 characters long and include uppercase, lowercase, and a special character. It should not contain your username or full name.', 'error');
                return false;
            }

            // Validate email format
            if (!/\S+@\S+\.\S+/.test(email)) {
                showMessage('Invalid email format. Please enter a valid email address.', 'error');
                return false;
            }

            // Validate Rwandan phone number format - Updated validation
            if (!/^(078|079|072|073)[0-9]{7}$|^\+25[0-9]{10}$/.test(phone)) {
                showMessage('Invalid phone number format. Expected format: 078xxxxxxx, 079xxxxxxx, 072xxxxxxx, 073xxxxxxx or +25xxxxxxxxxx.', 'error');
                return false;
            }

            // Username validation: Starts with a letter, alphanumeric characters only
            if (!/^[a-zA-Z][a-zA-Z0-9]*$/.test(username)) {
                showMessage('Username must start with a letter and can contain only alphanumeric characters.', 'error');
                return false;
            }

            return true; // If all validations pass
        }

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
    </script>
</body>
</html>