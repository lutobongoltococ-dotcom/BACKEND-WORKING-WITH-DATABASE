<?php
session_start();
require_once __DIR__ . '/../api/AuthService.php';

if ($_SERVER['REQUEST_METHOD'] !== 'POST') {
    header("Location: ../login.php");
    exit;
}

// Validate CSRF token
$csrfToken = $_POST['csrf_token'] ?? '';
if (!AuthService::validateCsrfToken($csrfToken)) {
    $_SESSION['login_error'] = 'Invalid request. Please try again.';
    header("Location: ../login.php");
    exit;
}

// Get credentials
$username = trim($_POST['username'] ?? '');
$password = $_POST['password'] ?? '';

if (empty($username) || empty($password)) {
    $_SESSION['login_error'] = 'Please enter both username and password.';
    header("Location: ../login.php");
    exit;
}

// Authenticate against database
$user = AuthService::login($username, $password);

if ($user) {
    // Redirect based on role
    if ($user['role'] === 'collector') {
        header("Location: ../collector_dashboard.php");
    } else {
        header("Location: ../dashboard.php");
    }
    exit;
} else {
    $_SESSION['login_error'] = 'Invalid username or password.';
    header("Location: ../login.php");
    exit;
}
