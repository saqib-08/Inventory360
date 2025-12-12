<?php
/**
 * Authentication Check
 * Include this file at the top of any page that requires login
 */

// Start session if not already started
if (session_status() === PHP_SESSION_NONE) {
    session_start();
}

// Check if user is logged in
if (!isset($_SESSION['username']) || empty($_SESSION['username'])) {
    // Store the requested page for redirect after login
    $_SESSION['redirect_url'] = $_SERVER['REQUEST_URI'];
    
    // Redirect to login page
    header("Location: login.php");
    exit();
}

// Optional: Function to get current username
function getCurrentUser() {
    return $_SESSION['username'] ?? null;
}

// Optional: Function to logout
function logout() {
    if (session_status() === PHP_SESSION_NONE) {
        session_start();
    }
    session_unset();
    session_destroy();
    header("Location: login.php");
    exit();
}
?>
