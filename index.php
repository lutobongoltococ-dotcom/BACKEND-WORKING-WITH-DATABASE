<?php
/**
 * RAFI Microfinance System — Entry Point
 * Redirects to the appropriate page based on login state and role
 */
session_start();

if (isset($_SESSION["logged_in"]) && $_SESSION["logged_in"] === true) {
    if ($_SESSION["role"] === "collector") {
        header("Location: collector_dashboard.php");
    } else {
        header("Location: dashboard.php");
    }
    exit;
}

header("Location: login.php");
exit;
