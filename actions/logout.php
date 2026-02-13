<?php
session_start();
require_once __DIR__ . '/../api/AuthService.php';

AuthService::logout();
header("Location: ../login.php");
exit;
