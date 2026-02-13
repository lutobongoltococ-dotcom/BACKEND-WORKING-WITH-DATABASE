<?php
/**
 * Shared Header Include
 * Usage: Set $pageTitle before including, then include this file
 * Example:
 *   $pageTitle = 'Dashboard';
 *   require_once 'includes/header.php';
 */

// Start session if not already started
if (session_status() === PHP_SESSION_NONE) session_start();

$currentUser = [
    'username'  => $_SESSION['username']  ?? 'User',
    'role'      => $_SESSION['role']      ?? 'guest',
    'full_name' => $_SESSION['full_name'] ?? 'User',
];
$pageTitle = $pageTitle ?? 'RAFI Microfinance';
?>
<!DOCTYPE html>
<html lang="en">
<head>
    <meta charset="UTF-8">
    <meta name="viewport" content="width=device-width, initial-scale=1.0">
    <title><?php echo htmlspecialchars($pageTitle); ?> — RAFI Microfinance</title>
    <link rel="stylesheet" href="style.css">
    <meta name="description" content="RAFI Microfinance Lending System">
</head>
<body>
    <header class="header">
        <a class="brand" href="<?php echo $currentUser['role'] === 'collector' ? 'collector_dashboard.php' : 'dashboard.php'; ?>">
            <img src="img/rafi-logo.png" alt="RAFI Logo" style="height:32px;margin-right:8px;vertical-align:middle;">
            RAFI Microfinance
        </a>
        <nav class="nav">
            <span style="margin-right: 16px; color: #aaa; font-size: 0.9em;">
                <?php echo htmlspecialchars($currentUser['full_name']); ?>
                <span style="background: #4a90d9; color: #fff; padding: 2px 8px; border-radius: 10px; font-size: 0.8em; margin-left: 6px;">
                    <?php echo ucfirst(htmlspecialchars($currentUser['role'])); ?>
                </span>
            </span>
            <div class="dropdown" style="position:relative; display:inline-block;">
                <button class="dropdown-toggle" onclick="toggleDropdown()" style="background:none;border:none;color:#fff;font-size:1.4em;cursor:pointer;padding:4px 8px;">⋮</button>
                <div class="dropdown-menu" id="headerDropdown" style="display:none;position:absolute;right:0;top:100%;background:#1e293b;border-radius:8px;min-width:160px;box-shadow:0 4px 12px rgba(0,0,0,0.3);z-index:1000;">
                    <a href="<?php echo $currentUser['role'] === 'collector' ? 'collector_dashboard.php' : 'dashboard.php'; ?>" style="display:block;padding:10px 16px;color:#e2e8f0;text-decoration:none;font-size:0.9em;">🏠 Dashboard</a>
                    <hr style="border-color:#334155;margin:0;">
                    <a href="actions/logout.php" style="display:block;padding:10px 16px;color:#f87171;text-decoration:none;font-size:0.9em;">🚪 Logout</a>
                </div>
            </div>
        </nav>
    </header>
