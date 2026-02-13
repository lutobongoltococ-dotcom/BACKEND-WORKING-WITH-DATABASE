<?php
/**
 * Database Connection - PDO Singleton
 * Connects to rafi_microfinance MySQL database
 */

// Base URL constant for redirects (used by all includes)
define('BASE_URL', '/RAFI_SYSTEM');

class Database {
    private static $instance = null;
    private $connection;

    private $host     = '127.0.0.1';
    private $db_name  = 'rafi_microfinance';
    private $username = 'rafi_user';
    private $password = 'secure_password_here';

    private function __construct() {
        try {
            $this->connection = new PDO(
                "mysql:host={$this->host};dbname={$this->db_name};charset=utf8mb4",
                $this->username,
                $this->password,
                [
                    PDO::ATTR_ERRMODE            => PDO::ERRMODE_EXCEPTION,
                    PDO::ATTR_DEFAULT_FETCH_MODE => PDO::FETCH_ASSOC,
                    PDO::ATTR_EMULATE_PREPARES   => false,
                ]
            );
        } catch (PDOException $e) {
            error_log("Database connection failed: " . $e->getMessage());
            die("Database connection failed. Please check your configuration.");
        }
    }

    /**
     * Get the PDO connection instance (singleton)
     */
    public static function getConnection() {
        if (self::$instance === null) {
            self::$instance = new self();
        }
        return self::$instance->connection;
    }

    // Prevent cloning and unserialization
    private function __clone() {}
    public function __wakeup() {
        throw new \Exception("Cannot unserialize singleton");
    }
}
