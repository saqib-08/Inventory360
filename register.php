<?php
// DATABASE CONNECTION
session_start();
require_once 'database.php';

// Message variables
$message = '';
$message_type = '';

// POST HANDLING (REGISTER LOGIC)
if ($_SERVER['REQUEST_METHOD'] === 'POST') {
    $USER_NAME_INPUT = trim($_POST['username'] ?? '');
    $EMAIL_INPUT = trim($_POST['email'] ?? '');
    $PASSWORD_USER = $_POST['password'] ?? '';
    $CONFIRM_PASSWORD = $_POST['confirm_password'] ?? '';
    $AGREE_TERMS = isset($_POST['agree_terms']);

    // Validation
    if ($USER_NAME_INPUT === '' || $PASSWORD_USER === '' || $EMAIL_INPUT === '') {
        $message = 'Please fill in all required fields.';
        $message_type = 'error';
    } elseif (strlen($USER_NAME_INPUT) < 3) {
        $message = 'Username must be at least 3 characters long.';
        $message_type = 'error';
    } elseif (!filter_var($EMAIL_INPUT, FILTER_VALIDATE_EMAIL)) {
        $message = 'Please enter a valid email address.';
        $message_type = 'error';
    } elseif (strlen($PASSWORD_USER) < 6) {
        $message = 'Password must be at least 6 characters long.';
        $message_type = 'error';
    } elseif ($PASSWORD_USER !== $CONFIRM_PASSWORD) {
        $message = 'Passwords do not match.';
        $message_type = 'error';
    } elseif (!$AGREE_TERMS) {
        $message = 'You must agree to the Terms of Service.';
        $message_type = 'error';
    } else {
        // Check if username already exists
        $stmt_check = $conn->prepare("SELECT `id` FROM `login_auth` WHERE `username`=?");
        $stmt_check->bind_param('s', $USER_NAME_INPUT);
        $stmt_check->execute();
        $stmt_check->store_result();

        if ($stmt_check->num_rows > 0) {
            $message = 'Username already exists. Please choose a different one.';
            $message_type = 'error';
            $stmt_check->close();
        } else {
            $stmt_check->close();
            
            // Insert new user
            $stmt = $conn->prepare("INSERT INTO `login_auth` (`username`, `password`, `email`) VALUES (?, ?, ?)");
            if ($stmt === false) {
                die('Prepare failed: ' . $conn->error);
            }
            $HASHED_PASSWORD = password_hash($PASSWORD_USER, PASSWORD_BCRYPT);
            $stmt->bind_param('sss', $USER_NAME_INPUT, $HASHED_PASSWORD, $EMAIL_INPUT);

            if ($stmt->execute()) {
                $stmt->close();
                header("Location: login.php?registered=1");
                exit();
            } else {
                $message = 'Registration failed. Please try again.';
                $message_type = 'error';
            }
            $stmt->close();
        }
    }
}
$conn->close();
?>
<!DOCTYPE html>
<html lang="en">
<head>
    <meta charset="UTF-8">
    <meta name="viewport" content="width=device-width, initial-scale=1.0">
    <title>Register - Inventory360</title>
    <link rel="stylesheet" href="https://cdnjs.cloudflare.com/ajax/libs/font-awesome/6.5.1/css/all.min.css">
    <link href="https://fonts.googleapis.com/css2?family=Poppins:wght@300;400;500;600;700;800&display=swap" rel="stylesheet">
    <style>
        * {
            margin: 0;
            padding: 0;
            box-sizing: border-box;
        }

        body {
            font-family: 'Poppins', sans-serif;
            min-height: 100vh;
            display: flex;
            align-items: center;
            justify-content: center;
            background: linear-gradient(135deg, #1a1a2e 0%, #16213e 50%, #0f3460 100%);
            position: relative;
            overflow-x: hidden;
            padding: 40px 20px;
        }

        /* Animated Background */
        .bg-animation {
            position: fixed;
            top: 0;
            left: 0;
            width: 100%;
            height: 100%;
            z-index: 0;
            overflow: hidden;
        }

        .bg-animation::before {
            content: '';
            position: absolute;
            top: -50%;
            left: -50%;
            width: 200%;
            height: 200%;
            background: 
                radial-gradient(circle at 30% 70%, rgba(236, 72, 153, 0.2) 0%, transparent 50%),
                radial-gradient(circle at 70% 30%, rgba(139, 92, 246, 0.25) 0%, transparent 50%),
                radial-gradient(circle at 50% 50%, rgba(59, 130, 246, 0.15) 0%, transparent 40%);
            animation: bgMove 25s ease-in-out infinite;
        }

        @keyframes bgMove {
            0%, 100% { transform: translate(0, 0) rotate(0deg); }
            33% { transform: translate(3%, -2%) rotate(3deg); }
            66% { transform: translate(-2%, 3%) rotate(-3deg); }
        }

        /* Floating Shapes */
        .shape {
            position: absolute;
            border-radius: 50%;
            filter: blur(80px);
            opacity: 0.5;
            animation: shapeFloat 10s ease-in-out infinite;
        }

        .shape-1 {
            width: 350px;
            height: 350px;
            background: linear-gradient(135deg, #ec4899, #8b5cf6);
            top: -100px;
            left: -100px;
            animation-delay: 0s;
        }

        .shape-2 {
            width: 450px;
            height: 450px;
            background: linear-gradient(135deg, #8b5cf6, #3b82f6);
            bottom: -150px;
            right: -150px;
            animation-delay: -5s;
        }

        .shape-3 {
            width: 250px;
            height: 250px;
            background: linear-gradient(135deg, #06b6d4, #8b5cf6);
            top: 40%;
            right: 20%;
            animation-delay: -3s;
        }

        @keyframes shapeFloat {
            0%, 100% { transform: translateY(0) scale(1); }
            50% { transform: translateY(-40px) scale(1.08); }
        }

        /* Main Container */
        .register-wrapper {
            position: relative;
            z-index: 10;
            width: 100%;
            max-width: 480px;
        }

        /* Back Link */
        .back-link {
            display: inline-flex;
            align-items: center;
            gap: 8px;
            color: rgba(255, 255, 255, 0.6);
            text-decoration: none;
            font-size: 14px;
            font-weight: 500;
            margin-bottom: 20px;
            transition: all 0.3s ease;
        }

        .back-link:hover {
            color: #c4b5fd;
            transform: translateX(-5px);
        }

        /* Glass Card */
        .glass-card {
            background: rgba(255, 255, 255, 0.05);
            backdrop-filter: blur(20px);
            -webkit-backdrop-filter: blur(20px);
            border-radius: 28px;
            padding: 45px 40px;
            border: 1px solid rgba(255, 255, 255, 0.1);
            box-shadow: 
                0 25px 50px -12px rgba(0, 0, 0, 0.4),
                0 0 0 1px rgba(255, 255, 255, 0.05) inset;
            animation: cardAppear 0.8s cubic-bezier(0.16, 1, 0.3, 1);
            position: relative;
            overflow: hidden;
        }

        .glass-card::before {
            content: '';
            position: absolute;
            top: 0;
            left: 0;
            right: 0;
            height: 1px;
            background: linear-gradient(90deg, transparent, rgba(255, 255, 255, 0.4), transparent);
        }

        @keyframes cardAppear {
            from {
                opacity: 0;
                transform: translateY(30px) scale(0.95);
            }
            to {
                opacity: 1;
                transform: translateY(0) scale(1);
            }
        }

        /* Brand Section */
        .brand-section {
            text-align: center;
            margin-bottom: 35px;
        }

        .brand-icon {
            width: 75px;
            height: 75px;
            background: linear-gradient(135deg, #ec4899 0%, #8b5cf6 100%);
            border-radius: 22px;
            display: flex;
            align-items: center;
            justify-content: center;
            margin: 0 auto 22px;
            font-size: 30px;
            color: white;
            box-shadow: 
                0 20px 40px -10px rgba(236, 72, 153, 0.5),
                0 0 0 1px rgba(255, 255, 255, 0.2) inset;
            animation: iconBounce 3s ease-in-out infinite;
            position: relative;
        }

        .brand-icon::after {
            content: '';
            position: absolute;
            inset: -3px;
            border-radius: 25px;
            background: linear-gradient(135deg, rgba(236, 72, 153, 0.5), rgba(139, 92, 246, 0.5));
            z-index: -1;
            animation: iconGlow 3s ease-in-out infinite;
        }

        @keyframes iconBounce {
            0%, 100% { transform: scale(1) rotate(0deg); }
            50% { transform: scale(1.05) rotate(3deg); }
        }

        @keyframes iconGlow {
            0%, 100% { opacity: 0.5; transform: scale(1); }
            50% { opacity: 0.8; transform: scale(1.1); }
        }

        .brand-title {
            font-size: 26px;
            font-weight: 700;
            color: white;
            margin-bottom: 8px;
            letter-spacing: -0.5px;
        }

        .brand-subtitle {
            font-size: 14px;
            color: rgba(255, 255, 255, 0.6);
            font-weight: 400;
        }

        /* Alert Messages */
        .alert {
            padding: 16px 20px;
            border-radius: 14px;
            margin-bottom: 25px;
            display: flex;
            align-items: center;
            gap: 14px;
            font-size: 14px;
            font-weight: 500;
            animation: alertSlide 0.4s cubic-bezier(0.16, 1, 0.3, 1);
        }

        @keyframes alertSlide {
            from { opacity: 0; transform: translateY(-10px); }
            to { opacity: 1; transform: translateY(0); }
        }

        .alert-error {
            background: rgba(239, 68, 68, 0.15);
            color: #fca5a5;
            border: 1px solid rgba(239, 68, 68, 0.25);
        }

        .alert-success {
            background: rgba(34, 197, 94, 0.15);
            color: #86efac;
            border: 1px solid rgba(34, 197, 94, 0.25);
        }

        .alert i {
            font-size: 18px;
        }

        /* Form Styles */
        .form-group {
            margin-bottom: 22px;
        }

        .form-group label {
            display: block;
            font-size: 13px;
            font-weight: 600;
            color: rgba(255, 255, 255, 0.9);
            margin-bottom: 10px;
            letter-spacing: 0.3px;
        }

        .form-group label .required {
            color: #f472b6;
            margin-left: 2px;
        }

        .input-group {
            position: relative;
        }

        .input-group i.input-icon {
            position: absolute;
            left: 18px;
            top: 50%;
            transform: translateY(-50%);
            color: rgba(255, 255, 255, 0.4);
            font-size: 15px;
            transition: all 0.3s ease;
            z-index: 2;
        }

        .input-group input {
            width: 100%;
            padding: 15px 48px 15px 48px;
            border: 2px solid rgba(255, 255, 255, 0.1);
            border-radius: 14px;
            font-size: 14px;
            font-family: 'Poppins', sans-serif;
            font-weight: 500;
            color: white;
            background: rgba(255, 255, 255, 0.05);
            transition: all 0.3s ease;
        }

        .input-group input::placeholder {
            color: rgba(255, 255, 255, 0.35);
            font-weight: 400;
        }

        .input-group input:focus {
            outline: none;
            border-color: #a78bfa;
            background: rgba(255, 255, 255, 0.08);
            box-shadow: 0 0 0 4px rgba(167, 139, 250, 0.15);
        }

        .input-group:focus-within i.input-icon {
            color: #a78bfa;
        }

        .toggle-password {
            position: absolute;
            right: 18px;
            top: 50%;
            transform: translateY(-50%);
            background: none;
            border: none;
            color: rgba(255, 255, 255, 0.4);
            cursor: pointer;
            font-size: 15px;
            transition: all 0.3s ease;
            z-index: 2;
        }

        .toggle-password:hover {
            color: rgba(255, 255, 255, 0.8);
        }

        /* Form Row */
        .form-row {
            display: grid;
            grid-template-columns: 1fr 1fr;
            gap: 16px;
        }

        /* Password Strength */
        .password-strength {
            display: flex;
            gap: 6px;
            margin-top: 10px;
        }

        .strength-bar {
            flex: 1;
            height: 4px;
            background: rgba(255, 255, 255, 0.15);
            border-radius: 4px;
            transition: all 0.3s ease;
        }

        .strength-bar.weak { background: #ef4444; box-shadow: 0 0 10px rgba(239, 68, 68, 0.5); }
        .strength-bar.medium { background: #f59e0b; box-shadow: 0 0 10px rgba(245, 158, 11, 0.5); }
        .strength-bar.strong { background: #22c55e; box-shadow: 0 0 10px rgba(34, 197, 94, 0.5); }

        .password-hint {
            font-size: 12px;
            color: rgba(255, 255, 255, 0.45);
            margin-top: 8px;
        }

        /* Terms Checkbox */
        .terms-group {
            display: flex;
            align-items: flex-start;
            gap: 12px;
            margin: 28px 0;
        }

        .terms-group input[type="checkbox"] {
            width: 20px;
            height: 20px;
            accent-color: #a78bfa;
            margin-top: 2px;
            cursor: pointer;
            flex-shrink: 0;
        }

        .terms-group label {
            font-size: 13px;
            color: rgba(255, 255, 255, 0.65);
            line-height: 1.6;
        }

        .terms-group a {
            color: #c4b5fd;
            text-decoration: none;
            font-weight: 500;
            transition: all 0.3s ease;
        }

        .terms-group a:hover {
            color: #e9d5ff;
            text-decoration: underline;
        }

        /* Submit Button */
        .btn-submit {
            width: 100%;
            padding: 16px;
            background: linear-gradient(135deg, #ec4899 0%, #8b5cf6 100%);
            color: white;
            border: none;
            border-radius: 14px;
            font-size: 16px;
            font-weight: 600;
            font-family: 'Poppins', sans-serif;
            cursor: pointer;
            transition: all 0.3s ease;
            display: flex;
            align-items: center;
            justify-content: center;
            gap: 10px;
            position: relative;
            overflow: hidden;
            box-shadow: 0 10px 30px -10px rgba(236, 72, 153, 0.5);
        }

        .btn-submit::before {
            content: '';
            position: absolute;
            top: 0;
            left: -100%;
            width: 100%;
            height: 100%;
            background: linear-gradient(90deg, transparent, rgba(255, 255, 255, 0.2), transparent);
            transition: left 0.6s ease;
        }

        .btn-submit:hover {
            transform: translateY(-3px);
            box-shadow: 0 20px 40px -15px rgba(236, 72, 153, 0.6);
        }

        .btn-submit:hover::before {
            left: 100%;
        }

        .btn-submit:active {
            transform: translateY(-1px);
        }

        /* Divider */
        .divider {
            display: flex;
            align-items: center;
            margin: 28px 0;
            gap: 16px;
        }

        .divider::before,
        .divider::after {
            content: '';
            flex: 1;
            height: 1px;
            background: linear-gradient(90deg, transparent, rgba(255, 255, 255, 0.2), transparent);
        }

        .divider span {
            font-size: 12px;
            color: rgba(255, 255, 255, 0.4);
            text-transform: uppercase;
            letter-spacing: 1px;
            font-weight: 500;
        }

        /* Social Buttons */
        .social-buttons {
            display: flex;
            gap: 12px;
        }

        .btn-social {
            flex: 1;
            padding: 14px;
            border: 1px solid rgba(255, 255, 255, 0.15);
            border-radius: 12px;
            background: rgba(255, 255, 255, 0.05);
            color: white;
            cursor: pointer;
            transition: all 0.3s ease;
            font-size: 18px;
            display: flex;
            align-items: center;
            justify-content: center;
        }

        .btn-social:hover {
            background: rgba(255, 255, 255, 0.1);
            border-color: rgba(255, 255, 255, 0.25);
            transform: translateY(-2px);
        }

        /* Login Link */
        .login-section {
            text-align: center;
            margin-top: 28px;
            padding-top: 25px;
            border-top: 1px solid rgba(255, 255, 255, 0.1);
        }

        .login-section p {
            color: rgba(255, 255, 255, 0.6);
            font-size: 14px;
        }

        .login-section a {
            color: #c4b5fd;
            font-weight: 600;
            text-decoration: none;
            transition: all 0.3s ease;
        }

        .login-section a:hover {
            color: #e9d5ff;
        }

        /* Responsive */
        @media (max-width: 520px) {
            .register-wrapper {
                padding: 0;
            }

            .glass-card {
                padding: 35px 25px;
                border-radius: 24px;
            }

            .brand-icon {
                width: 65px;
                height: 65px;
                font-size: 26px;
            }

            .brand-title {
                font-size: 22px;
            }

            .form-row {
                grid-template-columns: 1fr;
            }
        }
    </style>
</head>
<body>
    <!-- Animated Background -->
    <div class="bg-animation">
        <div class="shape shape-1"></div>
        <div class="shape shape-2"></div>
        <div class="shape shape-3"></div>
    </div>

    <!-- Register Form -->
    <div class="register-wrapper">
        <a href="login.php" class="back-link">
            <i class="fas fa-arrow-left"></i>
            Back to Login
        </a>

        <div class="glass-card">
            <!-- Brand -->
            <div class="brand-section">
                <div class="brand-icon">
                    <i class="fas fa-user-plus"></i>
                </div>
                <h1 class="brand-title">Create Account</h1>
                <p class="brand-subtitle">Join Inventory360 today</p>
            </div>

            <!-- Alert -->
            <?php if ($message): ?>
                <div class="alert alert-<?php echo $message_type; ?>">
                    <i class="fas <?php echo $message_type === 'error' ? 'fa-circle-exclamation' : 'fa-circle-check'; ?>"></i>
                    <span><?php echo htmlspecialchars($message); ?></span>
                </div>
            <?php endif; ?>

            <!-- Form -->
            <form method="POST" action="register.php" id="registerForm">
                <div class="form-group">
                    <label for="username">Username <span class="required">*</span></label>
                    <div class="input-group">
                        <i class="fas fa-user input-icon"></i>
                        <input type="text" id="username" name="username" placeholder="Choose a username" required minlength="3"
                               value="<?php echo isset($_POST['username']) ? htmlspecialchars($_POST['username']) : ''; ?>">
                    </div>
                </div>

                <div class="form-group">
                    <label for="email">Email Address <span class="required">*</span></label>
                    <div class="input-group">
                        <i class="fas fa-envelope input-icon"></i>
                        <input type="email" id="email" name="email" placeholder="Enter your email" required
                               value="<?php echo isset($_POST['email']) ? htmlspecialchars($_POST['email']) : ''; ?>">
                    </div>
                </div>

                <div class="form-row">
                    <div class="form-group">
                        <label for="password">Password <span class="required">*</span></label>
                        <div class="input-group">
                            <i class="fas fa-lock input-icon"></i>
                            <input type="password" id="password" name="password" placeholder="Create password" required minlength="6">
                            <button type="button" class="toggle-password" onclick="togglePassword('password', 'eye1')">
                                <i class="fas fa-eye" id="eye1"></i>
                            </button>
                        </div>
                        <div class="password-strength" id="strengthBars">
                            <div class="strength-bar"></div>
                            <div class="strength-bar"></div>
                            <div class="strength-bar"></div>
                            <div class="strength-bar"></div>
                        </div>
                        <p class="password-hint">Minimum 6 characters</p>
                    </div>

                    <div class="form-group">
                        <label for="confirm_password">Confirm <span class="required">*</span></label>
                        <div class="input-group">
                            <i class="fas fa-lock input-icon"></i>
                            <input type="password" id="confirm_password" name="confirm_password" placeholder="Confirm password" required>
                            <button type="button" class="toggle-password" onclick="togglePassword('confirm_password', 'eye2')">
                                <i class="fas fa-eye" id="eye2"></i>
                            </button>
                        </div>
                    </div>
                </div>

                <div class="terms-group">
                    <input type="checkbox" id="agree_terms" name="agree_terms" required>
                    <label for="agree_terms">
                        I agree to the <a href="#">Terms of Service</a> and <a href="#">Privacy Policy</a>
                    </label>
                </div>

                <button type="submit" class="btn-submit">
                    <i class="fas fa-rocket"></i>
                    Create Account
                </button>
            </form>

            <!-- Divider -->
            <div class="divider">
                <span>or sign up with</span>
            </div>

            <!-- Social Buttons -->
            <div class="social-buttons">
                <button type="button" class="btn-social">
                    <i class="fab fa-google"></i>
                </button>
                <button type="button" class="btn-social">
                    <i class="fab fa-microsoft"></i>
                </button>
                <button type="button" class="btn-social">
                    <i class="fab fa-github"></i>
                </button>
            </div>

            <!-- Login Link -->
            <div class="login-section">
                <p>Already have an account? <a href="login.php">Sign in here</a></p>
            </div>
        </div>
    </div>

    <script>
        function togglePassword(inputId, eyeId) {
            const input = document.getElementById(inputId);
            const icon = document.getElementById(eyeId);
            if (input.type === 'password') {
                input.type = 'text';
                icon.classList.replace('fa-eye', 'fa-eye-slash');
            } else {
                input.type = 'password';
                icon.classList.replace('fa-eye-slash', 'fa-eye');
            }
        }

        // Password strength indicator
        document.getElementById('password').addEventListener('input', function(e) {
            const password = e.target.value;
            const bars = document.querySelectorAll('.strength-bar');
            let strength = 0;

            if (password.length >= 6) strength++;
            if (password.length >= 8) strength++;
            if (/[A-Z]/.test(password) && /[a-z]/.test(password)) strength++;
            if (/[0-9]/.test(password) || /[^A-Za-z0-9]/.test(password)) strength++;

            bars.forEach((bar, index) => {
                bar.classList.remove('weak', 'medium', 'strong');
                if (index < strength) {
                    if (strength <= 2) bar.classList.add('weak');
                    else if (strength === 3) bar.classList.add('medium');
                    else bar.classList.add('strong');
                }
            });
        });

        // Input animations
        document.querySelectorAll('.input-group input').forEach(input => {
            input.addEventListener('focus', function() {
                this.parentElement.style.transform = 'scale(1.02)';
            });
            input.addEventListener('blur', function() {
                this.parentElement.style.transform = 'scale(1)';
            });
        });
    </script>
</body>
</html>
