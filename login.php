<?php
session_start();

// If already logged in, redirect to appropriate dashboard
if (isset($_SESSION["logged_in"]) && $_SESSION["logged_in"] === true) {
    if ($_SESSION["role"] === "collector") {
        header("Location: collector_dashboard.php");
    } else {
        header("Location: dashboard.php");
    }
    exit;
}

require_once __DIR__ . '/api/AuthService.php';
$csrfToken = AuthService::generateCsrfToken();

// Check for error message
$error = $_SESSION['login_error'] ?? null;
unset($_SESSION['login_error']);
?>
<!DOCTYPE html>
<html lang="en">
<head>
    <meta charset="UTF-8">
    <meta name="viewport" content="width=device-width, initial-scale=1.0">
    <title>Login — RAFI Microfinance</title>
    <link rel="stylesheet" href="style.css">
</head>
<body class="login-body">
    <div class="login-card">
        <div class="login-header">
            <img src="img/rafi-logo.png" alt="RAFI Logo" class="login-logo">
            <h1>RAFI Microfinance</h1>
            <p>Lending Management System</p>
        </div>
        
        <?php if ($error): ?>
            <div style="background: rgba(248,113,113,0.15); border: 1px solid #f87171; color: #fca5a5; padding: 12px 16px; border-radius: 8px; margin-bottom: 24px; font-size: 0.9em; text-align: center;">
                <?php echo htmlspecialchars($error); ?>
            </div>
        <?php endif; ?>

        <form method="POST" action="actions/login_process.php" id="loginForm">
            <input type="hidden" name="csrf_token" value="<?php echo htmlspecialchars($csrfToken); ?>">
            <div class="form-group">
                <label for="username">Username</label>
                <input type="text" id="username" name="username" required autocomplete="username" placeholder="Enter your username" style="background:rgba(0,0,0,0.2);">
            </div>
            <div class="form-group">
                <label for="password">Password</label>
                <input type="password" id="password" name="password" required autocomplete="current-password" placeholder="Enter your password" style="background:rgba(0,0,0,0.2);">
            </div>
            <button type="submit" class="btn-primary" style="width:100%;justify-content:center;margin-top:8px;padding:12px;">Sign In</button>
        </form>
    </div>
</body>
</html>
