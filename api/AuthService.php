<?php
/**
 * AuthService
 * Handles login, session management, role guards, and CSRF protection
 */

require_once __DIR__ . '/database.php';

class AuthService {

    /**
     * Authenticate a user against the database
     * @return array|false User data on success, false on failure
     */
    public static function login($username, $password) {
        $db = Database::getConnection();

        $stmt = $db->prepare("SELECT * FROM users WHERE username = ? AND is_active = 1");
        $stmt->execute([$username]);
        $user = $stmt->fetch();

        if ($user && password_verify($password, $user['password_hash'])) {
            if (session_status() === PHP_SESSION_NONE) session_start();

            $_SESSION['user_id']   = $user['id'];
            $_SESSION['username']  = $user['username'];
            $_SESSION['role']      = $user['role'];
            $_SESSION['full_name'] = trim(($user['first_name'] ?? '') . ' ' . ($user['last_name'] ?? ''));
            $_SESSION['logged_in'] = true;

            // Update last_login timestamp
            $db->prepare("UPDATE users SET last_login = NOW() WHERE id = ?")->execute([$user['id']]);

            return $user;
        }

        return false;
    }

    /**
     * Require authentication and optionally check roles
     * Redirects to login page if not authenticated or unauthorized
     * @param array $allowedRoles e.g., ['admin'], ['admin','manager'], ['collector']
     */
    public static function requireAuth($allowedRoles = []) {
        if (session_status() === PHP_SESSION_NONE) session_start();

        if (!isset($_SESSION['logged_in']) || $_SESSION['logged_in'] !== true) {
            header("Location: " . BASE_URL . "/login.php");
            exit;
        }

        if (!empty($allowedRoles) && !in_array($_SESSION['role'], $allowedRoles)) {
            // Wrong role — redirect to their appropriate dashboard
            if ($_SESSION['role'] === 'collector') {
                header("Location: " . BASE_URL . "/collector_dashboard.php");
            } else {
                header("Location: " . BASE_URL . "/dashboard.php");
            }
            exit;
        }
    }

    /**
     * Get current logged-in user info from session
     */
    public static function getCurrentUser() {
        if (session_status() === PHP_SESSION_NONE) session_start();
        return [
            'id'        => $_SESSION['user_id']   ?? null,
            'username'  => $_SESSION['username']   ?? null,
            'role'      => $_SESSION['role']       ?? null,
            'full_name' => $_SESSION['full_name']  ?? null,
        ];
    }

    /**
     * Check if user is logged in (without redirect)
     */
    public static function isLoggedIn() {
        if (session_status() === PHP_SESSION_NONE) session_start();
        return isset($_SESSION['logged_in']) && $_SESSION['logged_in'] === true;
    }

    /**
     * Generate a CSRF token and store in session
     */
    public static function generateCsrfToken() {
        if (session_status() === PHP_SESSION_NONE) session_start();
        if (empty($_SESSION['csrf_token'])) {
            $_SESSION['csrf_token'] = bin2hex(random_bytes(32));
        }
        return $_SESSION['csrf_token'];
    }

    /**
     * Validate a submitted CSRF token
     */
    public static function validateCsrfToken($token) {
        if (session_status() === PHP_SESSION_NONE) session_start();
        if (!isset($_SESSION['csrf_token']) || !hash_equals($_SESSION['csrf_token'], $token)) {
            return false;
        }
        // Regenerate after successful validation to prevent reuse
        unset($_SESSION['csrf_token']);
        return true;
    }

    /**
     * Output a hidden CSRF form field
     */
    public static function csrfField() {
        $token = self::generateCsrfToken();
        return '<input type="hidden" name="csrf_token" value="' . htmlspecialchars($token) . '">';
    }

    /**
     * Destroy session and log out
     */
    public static function logout() {
        if (session_status() === PHP_SESSION_NONE) session_start();
        session_unset();
        session_destroy();
    }
}
