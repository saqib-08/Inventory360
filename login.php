<?php
session_start();

// If already logged in, redirect to dashboard
if (isset($_SESSION['username']) && !empty($_SESSION['username'])) {
    header("Location: index.php");
    exit();
}

// Database connection
require_once 'database.php';

// Generate CSRF token
if (empty($_SESSION['csrf_token'])) {
    $_SESSION['csrf_token'] = bin2hex(random_bytes(32));
}

// Message variables
$message = '';
$message_type = '';
$show_register = false;

// Check if redirected from registration
if (isset($_GET['registered']) && $_GET['registered'] == '1') {
    $message = 'Registration successful! Please login with your credentials.';
    $message_type = 'success';
}

// Check if showing register form
if (isset($_GET['action']) && $_GET['action'] == 'register') {
    $show_register = true;
}

// AJAX Login Handler
if ($_SERVER['REQUEST_METHOD'] === 'POST' && isset($_POST['action']) && $_POST['action'] === 'login') {
    header('Content-Type: application/json');
    
    // Verify CSRF token
    if (!isset($_POST['csrf_token']) || $_POST['csrf_token'] !== $_SESSION['csrf_token']) {
        echo json_encode(['success' => false, 'message' => 'Invalid request. Please refresh the page.']);
        exit();
    }
    
    $username = trim($_POST['username'] ?? '');
    $password = $_POST['password'] ?? '';
    
    if ($username === '' || $password === '') {
        echo json_encode(['success' => false, 'message' => 'Please fill in all fields.']);
        exit();
    }
    
    $stmt = $conn->prepare("SELECT `id`, `password` FROM `login_auth` WHERE `username`=?");
    $stmt->bind_param('s', $username);
    $stmt->execute();
    $stmt->store_result();
    
    if ($stmt->num_rows > 0) {
        $stmt->bind_result($user_id, $stored_hash);
        $stmt->fetch();
        
        if ($stored_hash !== null && password_verify($password, $stored_hash)) {
            $_SESSION['username'] = $username;
            $_SESSION['user_id'] = $user_id;
            $_SESSION['login_time'] = time();
            
            $redirect_url = $_SESSION['redirect_url'] ?? 'index.php';
            unset($_SESSION['redirect_url']);
            
            echo json_encode(['success' => true, 'redirect' => $redirect_url]);
        } else {
            echo json_encode(['success' => false, 'message' => 'Invalid password. Please try again.']);
        }
    } else {
        echo json_encode(['success' => false, 'message' => 'User not found. Please register first.']);
    }
    $stmt->close();
    exit();
}

// AJAX Register Handler
if ($_SERVER['REQUEST_METHOD'] === 'POST' && isset($_POST['action']) && $_POST['action'] === 'register') {
    header('Content-Type: application/json');
    
    // Verify CSRF token
    if (!isset($_POST['csrf_token']) || $_POST['csrf_token'] !== $_SESSION['csrf_token']) {
        echo json_encode(['success' => false, 'message' => 'Invalid request. Please refresh the page.']);
        exit();
    }
    
    $username = trim($_POST['username'] ?? '');
    $email = trim($_POST['email'] ?? '');
    $password = $_POST['password'] ?? '';
    $confirm_password = $_POST['confirm_password'] ?? '';
    
    // Validation
    if ($username === '' || $password === '' || $email === '') {
        echo json_encode(['success' => false, 'message' => 'Please fill in all required fields.']);
        exit();
    }
    
    if (strlen($username) < 3) {
        echo json_encode(['success' => false, 'message' => 'Username must be at least 3 characters long.']);
        exit();
    }
    
    if (!preg_match('/^[a-zA-Z0-9_]+$/', $username)) {
        echo json_encode(['success' => false, 'message' => 'Username can only contain letters, numbers, and underscores.']);
        exit();
    }
    
    if (!filter_var($email, FILTER_VALIDATE_EMAIL)) {
        echo json_encode(['success' => false, 'message' => 'Please enter a valid email address.']);
        exit();
    }
    
    if (strlen($password) < 6) {
        echo json_encode(['success' => false, 'message' => 'Password must be at least 6 characters long.']);
        exit();
    }
    
    if ($password !== $confirm_password) {
        echo json_encode(['success' => false, 'message' => 'Passwords do not match.']);
        exit();
    }
    
    // Check if username exists
    $stmt_check = $conn->prepare("SELECT `id` FROM `login_auth` WHERE `username`=?");
    $stmt_check->bind_param('s', $username);
    $stmt_check->execute();
    $stmt_check->store_result();
    
    if ($stmt_check->num_rows > 0) {
        echo json_encode(['success' => false, 'message' => 'Username already exists. Please choose a different one.']);
        $stmt_check->close();
        exit();
    }
    $stmt_check->close();
    
    // Insert new user
    $stmt = $conn->prepare("INSERT INTO `login_auth` (`username`, `password`, `email`) VALUES (?, ?, ?)");
    $hashed_password = password_hash($password, PASSWORD_BCRYPT);
    $stmt->bind_param('sss', $username, $hashed_password, $email);
    
    if ($stmt->execute()) {
        echo json_encode(['success' => true, 'message' => 'Registration successful! Please login.']);
    } else {
        echo json_encode(['success' => false, 'message' => 'Registration failed. Please try again.']);
    }
    $stmt->close();
    exit();
}
?>
<!DOCTYPE html>
<html lang="en">
<head>
    <meta charset="UTF-8">
    <meta name="viewport" content="width=device-width, initial-scale=1.0">
    <title>Inventory360 - Login</title>
    <link rel="stylesheet" href="https://cdnjs.cloudflare.com/ajax/libs/font-awesome/6.5.1/css/all.min.css">
    <link href="https://fonts.googleapis.com/css2?family=Inter:wght@300;400;500;600;700;800;900&display=swap" rel="stylesheet">
    <style>
        * {
            margin: 0;
            padding: 0;
            box-sizing: border-box;
        }

        /* ==================== CSS VARIABLES FOR THEMES ==================== */
        :root {
            /* Dark Theme (Default) */
            --bg-primary: #0a0f1a;
            --bg-secondary: #0f172a;
            --bg-tertiary: #1e293b;
            --bg-card: rgba(255, 255, 255, 0.03);
            --bg-card-hover: rgba(255, 255, 255, 0.06);
            --bg-input: rgba(255, 255, 255, 0.03);
            --bg-input-focus: rgba(255, 255, 255, 0.05);
            --border-color: rgba(255, 255, 255, 0.08);
            --border-focus: #3b82f6;
            --text-primary: #ffffff;
            --text-secondary: rgba(255, 255, 255, 0.85);
            --text-muted: rgba(255, 255, 255, 0.5);
            --text-hint: rgba(255, 255, 255, 0.35);
            --gradient-start: rgba(59, 130, 246, 0.25);
            --gradient-mid: rgba(139, 92, 246, 0.2);
            --gradient-end: rgba(6, 182, 212, 0.1);
            --grid-color: rgba(255, 255, 255, 0.03);
            --shape-opacity: 1;
            --shadow-color: rgba(0, 0, 0, 0.4);
            --alert-error-bg: linear-gradient(135deg, rgba(239, 68, 68, 0.15), rgba(239, 68, 68, 0.1));
            --alert-error-border: rgba(239, 68, 68, 0.2);
            --alert-error-text: #fca5a5;
            --alert-success-bg: linear-gradient(135deg, rgba(34, 197, 94, 0.15), rgba(34, 197, 94, 0.1));
            --alert-success-border: rgba(34, 197, 94, 0.2);
            --alert-success-text: #86efac;
            --social-bg: rgba(255, 255, 255, 0.03);
            --social-border: rgba(255, 255, 255, 0.1);
            --social-hover: rgba(255, 255, 255, 0.08);
        }

        /* Light Theme */
        [data-theme="light"] {
            --bg-primary: #f8fafc;
            --bg-secondary: #e2e8f0;
            --bg-tertiary: #cbd5e1;
            --bg-card: rgba(255, 255, 255, 0.8);
            --bg-card-hover: rgba(255, 255, 255, 0.95);
            --bg-input: rgba(255, 255, 255, 0.9);
            --bg-input-focus: #ffffff;
            --border-color: rgba(0, 0, 0, 0.1);
            --border-focus: #3b82f6;
            --text-primary: #1e293b;
            --text-secondary: #334155;
            --text-muted: #64748b;
            --text-hint: #94a3b8;
            --gradient-start: rgba(59, 130, 246, 0.15);
            --gradient-mid: rgba(139, 92, 246, 0.12);
            --gradient-end: rgba(6, 182, 212, 0.08);
            --grid-color: rgba(0, 0, 0, 0.03);
            --shape-opacity: 0.6;
            --shadow-color: rgba(0, 0, 0, 0.1);
            --alert-error-bg: linear-gradient(135deg, rgba(239, 68, 68, 0.1), rgba(239, 68, 68, 0.05));
            --alert-error-border: rgba(239, 68, 68, 0.3);
            --alert-error-text: #dc2626;
            --alert-success-bg: linear-gradient(135deg, rgba(34, 197, 94, 0.1), rgba(34, 197, 94, 0.05));
            --alert-success-border: rgba(34, 197, 94, 0.3);
            --alert-success-text: #16a34a;
            --social-bg: rgba(255, 255, 255, 0.8);
            --social-border: rgba(0, 0, 0, 0.1);
            --social-hover: rgba(255, 255, 255, 1);
        }

        body {
            font-family: 'Inter', -apple-system, BlinkMacSystemFont, sans-serif;
            min-height: 100vh;
            display: flex;
            background: var(--bg-primary);
            overflow-x: hidden;
            transition: background 0.4s ease;
        }

        /* Theme Toggle Button */
        .theme-toggle {
            position: fixed;
            top: 24px;
            right: 24px;
            width: 56px;
            height: 56px;
            border-radius: 50%;
            background: linear-gradient(135deg, #3b82f6 0%, #8b5cf6 100%);
            border: none;
            cursor: pointer;
            display: flex;
            align-items: center;
            justify-content: center;
            z-index: 1001;
            box-shadow: 0 8px 32px rgba(59, 130, 246, 0.4);
            transition: all 0.3s ease;
            overflow: hidden;
        }

        .theme-toggle:hover {
            transform: scale(1.1) rotate(15deg);
            box-shadow: 0 12px 40px rgba(59, 130, 246, 0.5);
        }

        .theme-toggle i {
            font-size: 22px;
            color: white;
            transition: all 0.4s ease;
        }

        .theme-toggle .fa-sun {
            position: absolute;
            transform: translateY(50px);
            opacity: 0;
        }

        .theme-toggle .fa-moon {
            transform: translateY(0);
            opacity: 1;
        }

        [data-theme="light"] .theme-toggle .fa-sun {
            transform: translateY(0);
            opacity: 1;
        }

        [data-theme="light"] .theme-toggle .fa-moon {
            transform: translateY(-50px);
            opacity: 0;
        }

        [data-theme="light"] .theme-toggle {
            background: linear-gradient(135deg, #f59e0b 0%, #ef4444 100%);
            box-shadow: 0 8px 32px rgba(245, 158, 11, 0.4);
        }

        /* Left Side - Branding */
        .branding-side {
            flex: 1;
            background: linear-gradient(135deg, var(--bg-secondary) 0%, var(--bg-tertiary) 100%);
            display: flex;
            flex-direction: column;
            justify-content: center;
            align-items: center;
            padding: 60px;
            position: relative;
            overflow: hidden;
        }

        /* Animated Background Elements */
        .branding-side::before {
            content: '';
            position: absolute;
            top: 0;
            left: 0;
            width: 100%;
            height: 100%;
            background: 
                radial-gradient(ellipse 80% 50% at 20% 20%, var(--gradient-start) 0%, transparent 50%),
                radial-gradient(ellipse 60% 40% at 80% 80%, var(--gradient-mid) 0%, transparent 50%),
                radial-gradient(ellipse 40% 40% at 50% 50%, var(--gradient-end) 0%, transparent 50%);
            animation: bgShift 15s ease-in-out infinite;
        }

        @keyframes bgShift {
            0%, 100% { opacity: 1; transform: scale(1); }
            50% { opacity: 0.8; transform: scale(1.1); }
        }

        /* Grid Pattern */
        .branding-side::after {
            content: '';
            position: absolute;
            top: 0;
            left: 0;
            width: 100%;
            height: 100%;
            background-image: 
                linear-gradient(var(--grid-color) 1px, transparent 1px),
                linear-gradient(90deg, var(--grid-color) 1px, transparent 1px);
            background-size: 60px 60px;
            pointer-events: none;
        }

        /* Floating Shapes */
        .floating-shapes {
            position: absolute;
            width: 100%;
            height: 100%;
            overflow: hidden;
            pointer-events: none;
        }

        .shape {
            position: absolute;
            border-radius: 50%;
            background: linear-gradient(135deg, rgba(59, 130, 246, 0.3), rgba(139, 92, 246, 0.2));
            filter: blur(40px);
            animation: floatShape 20s ease-in-out infinite;
            opacity: var(--shape-opacity);
        }

        .shape-1 {
            width: 300px;
            height: 300px;
            top: 10%;
            left: 10%;
            animation-delay: 0s;
        }

        .shape-2 {
            width: 200px;
            height: 200px;
            top: 60%;
            right: 20%;
            animation-delay: -5s;
            background: linear-gradient(135deg, rgba(6, 182, 212, 0.3), rgba(59, 130, 246, 0.2));
        }

        .shape-3 {
            width: 150px;
            height: 150px;
            bottom: 20%;
            left: 30%;
            animation-delay: -10s;
            background: linear-gradient(135deg, rgba(139, 92, 246, 0.3), rgba(236, 72, 153, 0.2));
        }

        @keyframes floatShape {
            0%, 100% { transform: translate(0, 0) scale(1); }
            25% { transform: translate(30px, -30px) scale(1.1); }
            50% { transform: translate(-20px, 20px) scale(0.9); }
            75% { transform: translate(20px, 10px) scale(1.05); }
        }

        .branding-content {
            position: relative;
            z-index: 1;
            text-align: center;
            max-width: 500px;
        }

        .brand-logo {
            width: 100px;
            height: 100px;
            background: linear-gradient(135deg, #3b82f6 0%, #8b5cf6 50%, #06b6d4 100%);
            border-radius: 28px;
            display: flex;
            align-items: center;
            justify-content: center;
            font-size: 48px;
            color: white;
            margin: 0 auto 40px;
            box-shadow: 
                0 20px 60px rgba(59, 130, 246, 0.4),
                0 0 0 1px rgba(255, 255, 255, 0.1) inset;
            animation: logoPulse 4s ease-in-out infinite;
        }

        @keyframes logoPulse {
            0%, 100% { transform: scale(1); box-shadow: 0 20px 60px rgba(59, 130, 246, 0.4); }
            50% { transform: scale(1.05); box-shadow: 0 25px 80px rgba(59, 130, 246, 0.6); }
        }

        .brand-title {
            font-size: 48px;
            font-weight: 800;
            color: var(--text-primary);
            margin-bottom: 20px;
            letter-spacing: -1px;
        }

        .brand-title span {
            background: linear-gradient(135deg, #3b82f6, #8b5cf6, #06b6d4);
            -webkit-background-clip: text;
            -webkit-text-fill-color: transparent;
            background-clip: text;
        }

        .brand-description {
            font-size: 18px;
            color: var(--text-muted);
            line-height: 1.8;
            margin-bottom: 50px;
        }

        .features-list {
            display: flex;
            flex-direction: column;
            gap: 20px;
            text-align: left;
        }

        .feature-item {
            display: flex;
            align-items: center;
            gap: 18px;
            padding: 20px 28px;
            background: var(--bg-card);
            border-radius: 16px;
            border: 1px solid var(--border-color);
            transition: all 0.3s ease;
        }

        .feature-item:hover {
            background: var(--bg-card-hover);
            transform: translateX(10px);
        }

        .feature-icon {
            width: 50px;
            height: 50px;
            background: linear-gradient(135deg, rgba(59, 130, 246, 0.2), rgba(139, 92, 246, 0.2));
            border-radius: 14px;
            display: flex;
            align-items: center;
            justify-content: center;
            color: #3b82f6;
            font-size: 22px;
            flex-shrink: 0;
        }

        .feature-text h4 {
            color: var(--text-primary);
            font-size: 16px;
            font-weight: 600;
            margin-bottom: 4px;
        }

        .feature-text p {
            color: var(--text-muted);
            font-size: 14px;
        }

        /* Right Side - Auth Form */
        .auth-side {
            flex: 1;
            display: flex;
            align-items: center;
            justify-content: center;
            padding: 60px;
            background: var(--bg-primary);
            position: relative;
            transition: background 0.4s ease;
        }

        .auth-container {
            width: 100%;
            max-width: 480px;
        }

        .auth-header {
            text-align: center;
            margin-bottom: 45px;
        }

        .auth-header h2 {
            font-size: 36px;
            font-weight: 800;
            color: var(--text-primary);
            margin-bottom: 12px;
            letter-spacing: -0.5px;
            transition: color 0.4s ease;
        }

        .auth-header p {
            font-size: 16px;
            color: var(--text-muted);
            transition: color 0.4s ease;
        }

        /* Tab Switcher */
        .tab-switcher {
            display: flex;
            background: var(--bg-card);
            border-radius: 18px;
            padding: 6px;
            margin-bottom: 40px;
            position: relative;
            border: 1px solid var(--border-color);
            transition: all 0.4s ease;
        }

        .tab-btn {
            flex: 1;
            padding: 18px 28px;
            border: none;
            background: transparent;
            color: var(--text-muted);
            font-size: 16px;
            font-weight: 600;
            font-family: 'Inter', sans-serif;
            cursor: pointer;
            border-radius: 14px;
            transition: all 0.3s ease;
            position: relative;
            z-index: 2;
        }

        .tab-btn.active {
            color: white;
        }

        .tab-slider {
            position: absolute;
            top: 6px;
            left: 6px;
            width: calc(50% - 6px);
            height: calc(100% - 12px);
            background: linear-gradient(135deg, #3b82f6, #8b5cf6);
            border-radius: 14px;
            transition: transform 0.4s cubic-bezier(0.4, 0, 0.2, 1);
            box-shadow: 0 4px 20px rgba(59, 130, 246, 0.4);
        }

        .tab-slider.register {
            transform: translateX(100%);
        }

        /* Alert Messages */
        .alert {
            padding: 18px 24px;
            border-radius: 16px;
            margin-bottom: 28px;
            display: flex;
            align-items: center;
            gap: 16px;
            font-size: 14px;
            font-weight: 500;
            animation: alertPop 0.4s cubic-bezier(0.16, 1, 0.3, 1);
        }

        @keyframes alertPop {
            0% { opacity: 0; transform: translateY(-10px) scale(0.95); }
            100% { opacity: 1; transform: translateY(0) scale(1); }
        }

        .alert-error {
            background: var(--alert-error-bg);
            color: var(--alert-error-text);
            border: 1px solid var(--alert-error-border);
        }

        .alert-success {
            background: var(--alert-success-bg);
            color: var(--alert-success-text);
            border: 1px solid var(--alert-success-border);
        }

        .alert i {
            font-size: 20px;
        }

        /* Forms */
        .auth-form {
            display: none;
        }

        .auth-form.active {
            display: block;
            animation: formSlide 0.4s cubic-bezier(0.16, 1, 0.3, 1);
        }

        @keyframes formSlide {
            0% { opacity: 0; transform: translateX(30px); }
            100% { opacity: 1; transform: translateX(0); }
        }

        .form-group {
            margin-bottom: 28px;
        }

        .form-group label {
            display: block;
            font-size: 14px;
            font-weight: 600;
            color: var(--text-secondary);
            margin-bottom: 12px;
            letter-spacing: 0.3px;
            transition: color 0.4s ease;
        }

        .form-group label .required {
            color: #f472b6;
            margin-left: 4px;
        }

        .input-group {
            position: relative;
        }

        .input-group i.input-icon {
            position: absolute;
            left: 22px;
            top: 50%;
            transform: translateY(-50%);
            color: var(--text-hint);
            font-size: 18px;
            transition: all 0.3s ease;
            z-index: 2;
        }

        .input-group input {
            width: 100%;
            padding: 20px 60px 20px 58px;
            border: 2px solid var(--border-color);
            border-radius: 18px;
            font-size: 16px;
            font-family: 'Inter', sans-serif;
            font-weight: 500;
            color: var(--text-primary);
            background: var(--bg-input);
            transition: all 0.3s ease;
        }

        .input-group input::placeholder {
            color: var(--text-hint);
            font-weight: 400;
        }

        .input-group input:focus {
            outline: none;
            border-color: var(--border-focus);
            background: var(--bg-input-focus);
            box-shadow: 
                0 0 0 4px rgba(59, 130, 246, 0.15),
                0 0 30px rgba(59, 130, 246, 0.1);
        }

        .input-group:focus-within i.input-icon {
            color: #3b82f6;
        }

        .toggle-password {
            position: absolute;
            right: 22px;
            top: 50%;
            transform: translateY(-50%);
            background: none;
            border: none;
            color: var(--text-hint);
            cursor: pointer;
            font-size: 18px;
            transition: all 0.3s ease;
            z-index: 2;
        }

        .toggle-password:hover {
            color: var(--text-muted);
        }

        /* Password Strength */
        .password-strength {
            display: flex;
            gap: 8px;
            margin-top: 14px;
        }

        .strength-bar {
            flex: 1;
            height: 5px;
            background: var(--border-color);
            border-radius: 5px;
            transition: all 0.3s ease;
        }

        .strength-bar.weak { background: #ef4444; box-shadow: 0 0 15px rgba(239, 68, 68, 0.5); }
        .strength-bar.medium { background: #f59e0b; box-shadow: 0 0 15px rgba(245, 158, 11, 0.5); }
        .strength-bar.strong { background: #22c55e; box-shadow: 0 0 15px rgba(34, 197, 94, 0.5); }

        /* Options Row */
        .options-row {
            display: flex;
            justify-content: space-between;
            align-items: center;
            margin-bottom: 35px;
        }

        .remember-label {
            display: flex;
            align-items: center;
            gap: 12px;
            cursor: pointer;
            font-size: 14px;
            color: var(--text-muted);
        }

        .remember-label input {
            width: 22px;
            height: 22px;
            accent-color: #3b82f6;
            cursor: pointer;
        }

        .forgot-link {
            font-size: 14px;
            color: #60a5fa;
            text-decoration: none;
            font-weight: 600;
            transition: all 0.3s ease;
        }

        .forgot-link:hover {
            color: #93c5fd;
        }

        /* Terms Checkbox */
        .terms-group {
            display: flex;
            align-items: flex-start;
            gap: 14px;
            margin-bottom: 35px;
        }

        .terms-group input[type="checkbox"] {
            width: 22px;
            height: 22px;
            accent-color: #3b82f6;
            margin-top: 2px;
            cursor: pointer;
            flex-shrink: 0;
        }

        .terms-group label {
            font-size: 14px;
            color: var(--text-muted);
            line-height: 1.6;
        }

        .terms-group a {
            color: #60a5fa;
            text-decoration: none;
            font-weight: 600;
        }

        .terms-group a:hover {
            color: #93c5fd;
        }

        /* Submit Button */
        .btn-submit {
            width: 100%;
            padding: 22px;
            background: linear-gradient(135deg, #3b82f6 0%, #8b5cf6 100%);
            color: white;
            border: none;
            border-radius: 18px;
            font-size: 17px;
            font-weight: 700;
            font-family: 'Inter', sans-serif;
            cursor: pointer;
            transition: all 0.3s ease;
            display: flex;
            align-items: center;
            justify-content: center;
            gap: 12px;
            position: relative;
            overflow: hidden;
            box-shadow: 0 10px 40px rgba(59, 130, 246, 0.4);
        }

        .btn-submit::before {
            content: '';
            position: absolute;
            top: 0;
            left: -100%;
            width: 100%;
            height: 100%;
            background: linear-gradient(90deg, transparent, rgba(255, 255, 255, 0.25), transparent);
            transition: left 0.6s ease;
        }

        .btn-submit:hover {
            transform: translateY(-4px);
            box-shadow: 0 20px 60px rgba(59, 130, 246, 0.5);
        }

        .btn-submit:hover::before {
            left: 100%;
        }

        .btn-submit:active {
            transform: translateY(-2px);
        }

        .btn-submit.loading {
            pointer-events: none;
        }

        .btn-submit.loading .btn-text {
            opacity: 0;
        }

        .btn-submit.loading .btn-loader {
            opacity: 1;
        }

        .btn-loader {
            position: absolute;
            width: 28px;
            height: 28px;
            border: 3px solid rgba(255, 255, 255, 0.3);
            border-top-color: white;
            border-radius: 50%;
            animation: spin 0.8s linear infinite;
            opacity: 0;
        }

        @keyframes spin {
            to { transform: rotate(360deg); }
        }

        /* Divider */
        .divider {
            display: flex;
            align-items: center;
            margin: 35px 0;
            gap: 20px;
        }

        .divider::before,
        .divider::after {
            content: '';
            flex: 1;
            height: 1px;
            background: linear-gradient(90deg, transparent, var(--border-color), transparent);
        }

        .divider span {
            font-size: 13px;
            color: var(--text-hint);
            text-transform: uppercase;
            letter-spacing: 1.5px;
            font-weight: 600;
        }

        /* Social Buttons */
        .social-buttons {
            display: flex;
            gap: 14px;
        }

        .btn-social {
            flex: 1;
            padding: 18px;
            border: 1px solid var(--social-border);
            border-radius: 16px;
            background: var(--social-bg);
            color: var(--text-primary);
            cursor: pointer;
            transition: all 0.3s ease;
            font-size: 22px;
            display: flex;
            align-items: center;
            justify-content: center;
        }

        .btn-social:hover {
            background: var(--social-hover);
            border-color: var(--border-color);
            transform: translateY(-4px);
            box-shadow: 0 15px 35px var(--shadow-color);
        }

        /* Footer */
        .auth-footer {
            text-align: center;
            margin-top: 40px;
        }

        .auth-footer p {
            color: var(--text-muted);
            font-size: 15px;
        }

        .auth-footer a {
            color: #60a5fa;
            font-weight: 700;
            text-decoration: none;
            cursor: pointer;
            transition: all 0.3s ease;
        }

        .auth-footer a:hover {
            color: #93c5fd;
        }

        /* Success Animation */
        .success-checkmark {
            display: none;
            text-align: center;
            padding: 50px 0;
        }

        .success-checkmark.show {
            display: block;
            animation: successPop 0.6s cubic-bezier(0.16, 1, 0.3, 1);
        }

        @keyframes successPop {
            0% { opacity: 0; transform: scale(0.5); }
            50% { transform: scale(1.1); }
            100% { opacity: 1; transform: scale(1); }
        }

        .checkmark-circle {
            width: 120px;
            height: 120px;
            background: linear-gradient(135deg, #22c55e, #16a34a);
            border-radius: 50%;
            display: flex;
            align-items: center;
            justify-content: center;
            margin: 0 auto 30px;
            font-size: 60px;
            color: white;
            box-shadow: 0 20px 60px rgba(34, 197, 94, 0.5);
        }

        .success-checkmark h3 {
            color: var(--text-primary);
            font-size: 28px;
            margin-bottom: 12px;
        }

        .success-checkmark p {
            color: var(--text-muted);
            font-size: 16px;
        }

        /* Responsive */
        @media (max-width: 1200px) {
            .branding-side {
                display: none;
            }
            
            .auth-side {
                flex: 1;
            }
        }

        @media (max-width: 640px) {
            .auth-side {
                padding: 40px 24px;
            }

            .auth-header h2 {
                font-size: 30px;
            }

            .tab-btn {
                padding: 16px 20px;
                font-size: 15px;
            }

            .input-group input {
                padding: 18px 55px 18px 52px;
                font-size: 15px;
            }

            .btn-submit {
                padding: 20px;
                font-size: 16px;
            }

            .options-row {
                flex-direction: column;
                gap: 18px;
                align-items: flex-start;
            }
        }
    </style>
</head>
<body>
    <!-- Theme Toggle Button -->
    <button class="theme-toggle" onclick="toggleTheme()" title="Toggle Theme">
        <i class="fas fa-moon"></i>
        <i class="fas fa-sun"></i>
    </button>

    <!-- Left Side - Branding -->
    <div class="branding-side">
        <div class="floating-shapes">
            <div class="shape shape-1"></div>
            <div class="shape shape-2"></div>
            <div class="shape shape-3"></div>
        </div>
        
        <div class="branding-content">
            <div class="brand-logo">
                <i class="fas fa-cubes"></i>
            </div>
            <h1 class="brand-title">Inventory<span>360</span></h1>
            <p class="brand-description">
                The complete inventory management solution for modern businesses. 
                Track, manage, and optimize your inventory with powerful analytics.
            </p>
            
            <div class="features-list">
                <div class="feature-item">
                    <div class="feature-icon">
                        <i class="fas fa-chart-line"></i>
                    </div>
                    <div class="feature-text">
                        <h4>Real-time Analytics</h4>
                        <p>Track inventory movements instantly</p>
                    </div>
                </div>
                <div class="feature-item">
                    <div class="feature-icon">
                        <i class="fas fa-shield-halved"></i>
                    </div>
                    <div class="feature-text">
                        <h4>Secure & Reliable</h4>
                        <p>Enterprise-grade security</p>
                    </div>
                </div>
                <div class="feature-item">
                    <div class="feature-icon">
                        <i class="fas fa-bolt"></i>
                    </div>
                    <div class="feature-text">
                        <h4>Lightning Fast</h4>
                        <p>Optimized for performance</p>
                    </div>
                </div>
            </div>
        </div>
    </div>

    <!-- Right Side - Auth Form -->
    <div class="auth-side">
        <div class="auth-container">
            <div class="auth-header">
                <h2 id="authTitle">Welcome Back</h2>
                <p id="authSubtitle">Sign in to continue to your dashboard</p>
            </div>

            <!-- Tab Switcher -->
            <div class="tab-switcher">
                <button class="tab-btn active" id="loginTab" onclick="switchTab('login')">Sign In</button>
                <button class="tab-btn" id="registerTab" onclick="switchTab('register')">Create Account</button>
                <div class="tab-slider" id="tabSlider"></div>
            </div>

            <!-- Alert Container -->
            <div id="alertContainer"></div>

            <!-- Login Form -->
            <form class="auth-form active" id="loginForm" onsubmit="handleLogin(event)">
                <div class="form-group">
                    <label for="loginUsername">Username</label>
                    <div class="input-group">
                        <i class="fas fa-user input-icon"></i>
                        <input type="text" id="loginUsername" name="username" placeholder="Enter your username" required autocomplete="username">
                    </div>
                </div>

                <div class="form-group">
                    <label for="loginPassword">Password</label>
                    <div class="input-group">
                        <i class="fas fa-lock input-icon"></i>
                        <input type="password" id="loginPassword" name="password" placeholder="Enter your password" required autocomplete="current-password">
                        <button type="button" class="toggle-password" onclick="togglePassword('loginPassword', this)">
                            <i class="fas fa-eye"></i>
                        </button>
                    </div>
                </div>

                <div class="options-row">
                    <label class="remember-label">
                        <input type="checkbox" name="remember_me">
                        <span>Remember me</span>
                    </label>
                    <a href="#" class="forgot-link">Forgot password?</a>
                </div>

                <button type="submit" class="btn-submit" id="loginBtn">
                    <span class="btn-text"><i class="fas fa-right-to-bracket"></i> Sign In</span>
                    <div class="btn-loader"></div>
                </button>

                <div class="divider">
                    <span>or continue with</span>
                </div>

                <div class="social-buttons">
                    <button type="button" class="btn-social"><i class="fab fa-google"></i></button>
                    <button type="button" class="btn-social"><i class="fab fa-microsoft"></i></button>
                    <button type="button" class="btn-social"><i class="fab fa-github"></i></button>
                </div>
            </form>

            <!-- Register Form -->
            <form class="auth-form" id="registerForm" onsubmit="handleRegister(event)">
                <div class="form-group">
                    <label for="regUsername">Username <span class="required">*</span></label>
                    <div class="input-group">
                        <i class="fas fa-user input-icon"></i>
                        <input type="text" id="regUsername" name="username" placeholder="Choose a username" required minlength="3" autocomplete="username">
                    </div>
                </div>

                <div class="form-group">
                    <label for="regEmail">Email Address <span class="required">*</span></label>
                    <div class="input-group">
                        <i class="fas fa-envelope input-icon"></i>
                        <input type="email" id="regEmail" name="email" placeholder="Enter your email" required autocomplete="email">
                    </div>
                </div>

                <div class="form-group">
                    <label for="regPassword">Password <span class="required">*</span></label>
                    <div class="input-group">
                        <i class="fas fa-lock input-icon"></i>
                        <input type="password" id="regPassword" name="password" placeholder="Create a password" required minlength="6" oninput="checkPasswordStrength(this.value)" autocomplete="new-password">
                        <button type="button" class="toggle-password" onclick="togglePassword('regPassword', this)">
                            <i class="fas fa-eye"></i>
                        </button>
                    </div>
                    <div class="password-strength" id="passwordStrength">
                        <div class="strength-bar"></div>
                        <div class="strength-bar"></div>
                        <div class="strength-bar"></div>
                        <div class="strength-bar"></div>
                    </div>
                </div>

                <div class="form-group">
                    <label for="regConfirmPassword">Confirm Password <span class="required">*</span></label>
                    <div class="input-group">
                        <i class="fas fa-lock input-icon"></i>
                        <input type="password" id="regConfirmPassword" name="confirm_password" placeholder="Confirm your password" required autocomplete="new-password">
                        <button type="button" class="toggle-password" onclick="togglePassword('regConfirmPassword', this)">
                            <i class="fas fa-eye"></i>
                        </button>
                    </div>
                </div>

                <div class="terms-group">
                    <input type="checkbox" id="agreeTerms" name="agree_terms" required>
                    <label for="agreeTerms">
                        I agree to the <a href="#">Terms of Service</a> and <a href="#">Privacy Policy</a>
                    </label>
                </div>

                <button type="submit" class="btn-submit" id="registerBtn">
                    <span class="btn-text"><i class="fas fa-rocket"></i> Create Account</span>
                    <div class="btn-loader"></div>
                </button>

                <div class="divider">
                    <span>or sign up with</span>
                </div>

                <div class="social-buttons">
                    <button type="button" class="btn-social"><i class="fab fa-google"></i></button>
                    <button type="button" class="btn-social"><i class="fab fa-microsoft"></i></button>
                    <button type="button" class="btn-social"><i class="fab fa-github"></i></button>
                </div>
            </form>

            <!-- Success Animation -->
            <div class="success-checkmark" id="successCheckmark">
                <div class="checkmark-circle">
                    <i class="fas fa-check"></i>
                </div>
                <h3>Success!</h3>
                <p id="successMessage">Redirecting to dashboard...</p>
            </div>

            <!-- Footer -->
            <div class="auth-footer" id="authFooter">
                <p id="footerText">Don't have an account? <a onclick="switchTab('register')">Create one</a></p>
            </div>
        </div>
    </div>

    <script>
        // Theme Toggle
        function toggleTheme() {
            const body = document.body;
            const currentTheme = body.getAttribute('data-theme');
            const newTheme = currentTheme === 'light' ? 'dark' : 'light';
            
            if (newTheme === 'dark') {
                body.removeAttribute('data-theme');
            } else {
                body.setAttribute('data-theme', newTheme);
            }
            localStorage.setItem('theme', newTheme);
        }

        // Load saved theme on page load
        function loadTheme() {
            const savedTheme = localStorage.getItem('theme') || 'dark';
            if (savedTheme === 'light') {
                document.body.setAttribute('data-theme', 'light');
            } else {
                document.body.removeAttribute('data-theme');
            }
        }

        // Initialize
        document.addEventListener('DOMContentLoaded', function() {
            // Load saved theme
            loadTheme();
            
            <?php if ($show_register): ?>
            switchTab('register');
            <?php endif; ?>
            
            <?php if ($message): ?>
            showAlert('<?php echo htmlspecialchars($message, ENT_QUOTES, 'UTF-8'); ?>', '<?php echo htmlspecialchars($message_type, ENT_QUOTES, 'UTF-8'); ?>');
            <?php endif; ?>
        });

        // Tab Switching
        function switchTab(tab) {
            const loginForm = document.getElementById('loginForm');
            const registerForm = document.getElementById('registerForm');
            const loginTab = document.getElementById('loginTab');
            const registerTab = document.getElementById('registerTab');
            const tabSlider = document.getElementById('tabSlider');
            const authTitle = document.getElementById('authTitle');
            const authSubtitle = document.getElementById('authSubtitle');
            const footerText = document.getElementById('footerText');
            const alertContainer = document.getElementById('alertContainer');
            
            alertContainer.innerHTML = '';
            
            if (tab === 'login') {
                loginForm.classList.add('active');
                registerForm.classList.remove('active');
                loginTab.classList.add('active');
                registerTab.classList.remove('active');
                tabSlider.classList.remove('register');
                authTitle.textContent = 'Welcome Back';
                authSubtitle.textContent = 'Sign in to continue to your dashboard';
                footerText.innerHTML = "Don't have an account? <a onclick=\"switchTab('register')\">Create one</a>";
            } else {
                loginForm.classList.remove('active');
                registerForm.classList.add('active');
                loginTab.classList.remove('active');
                registerTab.classList.add('active');
                tabSlider.classList.add('register');
                authTitle.textContent = 'Create Account';
                authSubtitle.textContent = 'Start managing your inventory today';
                footerText.innerHTML = "Already have an account? <a onclick=\"switchTab('login')\">Sign in</a>";
            }
        }

        // Toggle Password Visibility
        function togglePassword(inputId, btn) {
            const input = document.getElementById(inputId);
            const icon = btn.querySelector('i');
            
            if (input.type === 'password') {
                input.type = 'text';
                icon.classList.replace('fa-eye', 'fa-eye-slash');
            } else {
                input.type = 'password';
                icon.classList.replace('fa-eye-slash', 'fa-eye');
            }
        }

        // Password Strength Checker
        function checkPasswordStrength(password) {
            const bars = document.querySelectorAll('#passwordStrength .strength-bar');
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
        }

        // Show Alert
        function showAlert(message, type) {
            const alertContainer = document.getElementById('alertContainer');
            const iconClass = type === 'error' ? 'fa-circle-exclamation' : 'fa-circle-check';
            
            alertContainer.innerHTML = `
                <div class="alert alert-${type}">
                    <i class="fas ${iconClass}"></i>
                    <span>${message}</span>
                </div>
            `;
        }

        // Handle Login
        async function handleLogin(e) {
            e.preventDefault();
            
            const btn = document.getElementById('loginBtn');
            const username = document.getElementById('loginUsername').value;
            const password = document.getElementById('loginPassword').value;
            
            btn.classList.add('loading');
            
            try {
                const formData = new FormData();
                formData.append('action', 'login');
                formData.append('csrf_token', '<?php echo $_SESSION['csrf_token']; ?>');
                formData.append('username', username);
                formData.append('password', password);
                
                const response = await fetch('login.php', {
                    method: 'POST',
                    body: formData
                });
                
                const data = await response.json();
                
                if (data.success) {
                    showSuccess('Login successful!', 'Redirecting to dashboard...');
                    setTimeout(() => {
                        window.location.href = data.redirect;
                    }, 1500);
                } else {
                    showAlert(data.message, 'error');
                    btn.classList.remove('loading');
                }
            } catch (error) {
                showAlert('An error occurred. Please try again.', 'error');
                btn.classList.remove('loading');
            }
        }

        // Handle Register
        async function handleRegister(e) {
            e.preventDefault();
            
            const btn = document.getElementById('registerBtn');
            const username = document.getElementById('regUsername').value;
            const email = document.getElementById('regEmail').value;
            const password = document.getElementById('regPassword').value;
            const confirmPassword = document.getElementById('regConfirmPassword').value;
            const agreeTerms = document.getElementById('agreeTerms').checked;
            
            if (!agreeTerms) {
                showAlert('Please agree to the Terms of Service.', 'error');
                return;
            }
            
            if (password !== confirmPassword) {
                showAlert('Passwords do not match.', 'error');
                return;
            }
            
            if (password.length < 6) {
                showAlert('Password must be at least 6 characters.', 'error');
                return;
            }
            
            btn.classList.add('loading');
            
            try {
                const formData = new FormData();
                formData.append('action', 'register');
                formData.append('csrf_token', '<?php echo $_SESSION['csrf_token']; ?>');
                formData.append('username', username);
                formData.append('email', email);
                formData.append('password', password);
                formData.append('confirm_password', confirmPassword);
                
                const response = await fetch('login.php', {
                    method: 'POST',
                    body: formData
                });
                
                const data = await response.json();
                
                if (data.success) {
                    showSuccess('Account created!', 'Switching to login...');
                    setTimeout(() => {
                        document.getElementById('registerForm').reset();
                        document.getElementById('successCheckmark').classList.remove('show');
                        document.getElementById('loginForm').style.display = '';
                        document.getElementById('authFooter').style.display = '';
                        document.querySelector('.tab-switcher').style.display = '';
                        switchTab('login');
                        showAlert('Registration successful! Please login with your credentials.', 'success');
                        btn.classList.remove('loading');
                    }, 1500);
                } else {
                    showAlert(data.message, 'error');
                    btn.classList.remove('loading');
                }
            } catch (error) {
                showAlert('An error occurred. Please try again.', 'error');
                btn.classList.remove('loading');
            }
        }

        // Show Success Animation
        function showSuccess(title, message) {
            const loginForm = document.getElementById('loginForm');
            const registerForm = document.getElementById('registerForm');
            const successCheckmark = document.getElementById('successCheckmark');
            const authFooter = document.getElementById('authFooter');
            const tabSwitcher = document.querySelector('.tab-switcher');
            
            loginForm.style.display = 'none';
            registerForm.style.display = 'none';
            authFooter.style.display = 'none';
            tabSwitcher.style.display = 'none';
            
            successCheckmark.classList.add('show');
            successCheckmark.querySelector('h3').textContent = title;
            document.getElementById('successMessage').textContent = message;
        }

        // Input Focus Animation
        document.querySelectorAll('.input-group input').forEach(input => {
            input.addEventListener('focus', function() {
                this.parentElement.style.transform = 'scale(1.01)';
                this.parentElement.style.transition = 'transform 0.3s ease';
            });
            input.addEventListener('blur', function() {
                this.parentElement.style.transform = 'scale(1)';
            });
        });
    </script>
</body>
</html>
