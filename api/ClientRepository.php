<?php
/**
 * ClientRepository
 * CRUD operations for the clients table
 */

require_once __DIR__ . '/database.php';

class ClientRepository {

    /**
     * Generate a unique client code (C20260001, C20260002, etc.)
     */
    public static function generateClientCode() {
        $db = Database::getConnection();
        $year = date('Y');
        $prefix = 'C' . $year;

        $stmt = $db->prepare("
            SELECT client_code FROM clients 
            WHERE client_code LIKE ? 
            ORDER BY client_code DESC 
            LIMIT 1
        ");
        $stmt->execute([$prefix . '%']);
        $last = $stmt->fetchColumn();

        if ($last) {
            $num = intval(substr($last, strlen($prefix))) + 1;
        } else {
            $num = 1;
        }

        return $prefix . str_pad($num, 4, '0', STR_PAD_LEFT);
    }

    /**
     * Create a new client
     * @param array $data Client data
     * @return int The new client ID
     */
    public static function create($data) {
        $db = Database::getConnection();

        $clientCode = self::generateClientCode();

        $stmt = $db->prepare("
            INSERT INTO clients (client_code, first_name, last_name, email, phone, occupation, 
                                 date_of_birth, gender, marital_status, street_address, city, 
                                 province, postal_code, country, monthly_income, credit_score, 
                                 status, registration_date, created_at)
            VALUES (?, ?, ?, ?, ?, ?, ?, ?, ?, ?, ?, ?, ?, ?, ?, ?, 'Active', CURDATE(), NOW())
        ");

        $stmt->execute([
            $clientCode,
            $data['first_name'],
            $data['last_name'],
            $data['email']          ?? null,
            $data['phone'],
            $data['occupation']     ?? null,
            $data['date_of_birth']  ?? null,
            $data['gender']         ?? null,
            $data['marital_status'] ?? null,
            $data['street_address'] ?? null,
            $data['city']           ?? null,
            $data['province']       ?? null,
            $data['postal_code']    ?? null,
            $data['country']        ?? 'Philippines',
            $data['monthly_income'] ?? 0,
            $data['credit_score']   ?? 0,
        ]);

        return $db->lastInsertId();
    }

    /**
     * Find or create a client from loan application data
     * Looks up by email first, then phone. Creates if not found.
     * @return int Client ID
     */
    public static function findOrCreateFromLoanData($data) {
        // Try to find by email
        if (!empty($data['email'])) {
            $existing = self::findByEmail($data['email']);
            if ($existing) {
                return $existing['id'];
            }
        }

        // Try to find by phone
        if (!empty($data['phone'])) {
            $existing = self::findByPhone($data['phone']);
            if ($existing) {
                return $existing['id'];
            }
        }

        // Not found — create new client
        return self::create($data);
    }

    /**
     * Find client by ID
     */
    public static function findById($id) {
        $db = Database::getConnection();
        $stmt = $db->prepare("SELECT * FROM clients WHERE id = ?");
        $stmt->execute([$id]);
        return $stmt->fetch();
    }

    /**
     * Find client by email
     */
    public static function findByEmail($email) {
        $db = Database::getConnection();
        $stmt = $db->prepare("SELECT * FROM clients WHERE email = ?");
        $stmt->execute([$email]);
        return $stmt->fetch();
    }

    /**
     * Find client by phone
     */
    public static function findByPhone($phone) {
        $db = Database::getConnection();
        $stmt = $db->prepare("SELECT * FROM clients WHERE phone = ?");
        $stmt->execute([$phone]);
        return $stmt->fetch();
    }

    /**
     * Get all clients with their total remaining balance
     * @return array
     */
    public static function findAll() {
        $db = Database::getConnection();

        $stmt = $db->query("
            SELECT c.*,
                   COALESCE(loan_totals.total_to_pay, 0) as total_loan_amount,
                   COALESCE(paid_totals.total_paid, 0) as total_paid,
                   COALESCE(loan_totals.total_to_pay, 0) - COALESCE(paid_totals.total_paid, 0) as remaining_balance
            FROM clients c
            LEFT JOIN (
                SELECT client_id, SUM(total_amount_to_pay) as total_to_pay
                FROM loans
                WHERE status IN ('Approved', 'Active')
                GROUP BY client_id
            ) loan_totals ON loan_totals.client_id = c.id
            LEFT JOIN (
                SELECT p.client_id, SUM(p.amount_paid) as total_paid
                FROM payments p
                INNER JOIN loans l ON l.id = p.loan_id
                WHERE l.status IN ('Approved', 'Active')
                GROUP BY p.client_id
            ) paid_totals ON paid_totals.client_id = c.id
            ORDER BY c.created_at DESC
        ");

        return $stmt->fetchAll();
    }

    /**
     * Count active clients
     */
    public static function countActive() {
        $db = Database::getConnection();
        $stmt = $db->query("SELECT COUNT(*) FROM clients WHERE status = 'Active'");
        return (int) $stmt->fetchColumn();
    }
}
