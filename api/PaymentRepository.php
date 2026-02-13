<?php
/**
 * PaymentRepository
 * CRUD operations for the payments table (collections)
 */

require_once __DIR__ . '/database.php';

class PaymentRepository {

    /**
     * Generate a unique payment code (P20260001, P20260002, etc.)
     */
    public static function generatePaymentCode() {
        $db = Database::getConnection();
        $year = date('Y');
        $prefix = 'P' . $year;

        $stmt = $db->prepare("
            SELECT payment_code FROM payments 
            WHERE payment_code LIKE ? 
            ORDER BY payment_code DESC 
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
     * Record a new payment
     * @param array $data Payment data
     * @return array ['id' => int, 'payment_code' => string]
     */
    public static function create($data) {
        $db = Database::getConnection();

        $paymentCode = self::generatePaymentCode();

        $stmt = $db->prepare("
            INSERT INTO payments (payment_code, loan_id, client_id, amount_paid, payment_date, 
                                  payment_method, recorded_by, notes, created_at)
            VALUES (?, ?, ?, ?, ?, ?, ?, ?, NOW())
        ");

        $stmt->execute([
            $paymentCode,
            $data['loan_id'],
            $data['client_id'],
            $data['amount_paid'],
            $data['payment_date'],
            $data['payment_method'],
            $data['recorded_by'],
            $data['notes'] ?? null,
        ]);

        return ['id' => $db->lastInsertId(), 'payment_code' => $paymentCode];
    }

    /**
     * Find all payments for a specific loan
     */
    public static function findByLoanId($loanId) {
        $db = Database::getConnection();
        $stmt = $db->prepare("
            SELECT p.*, 
                   CONCAT(c.first_name, ' ', c.last_name) as client_name,
                   u.username as recorded_by_name
            FROM payments p
            INNER JOIN clients c ON c.id = p.client_id
            LEFT JOIN users u ON u.id = p.recorded_by
            WHERE p.loan_id = ?
            ORDER BY p.payment_date DESC
        ");
        $stmt->execute([$loanId]);
        return $stmt->fetchAll();
    }

    /**
     * Find all payments recorded by a specific collector
     * @param int    $userId Collector user ID
     * @param string $dateFilter Optional date filter (Y-m-d)
     * @param string $methodFilter Optional payment method filter
     */
    public static function findByCollector($userId, $dateFilter = null, $methodFilter = null) {
        $db = Database::getConnection();

        $where  = "WHERE p.recorded_by = ?";
        $params = [$userId];

        if ($dateFilter) {
            $where   .= " AND p.payment_date = ?";
            $params[] = $dateFilter;
        }
        if ($methodFilter) {
            $where   .= " AND p.payment_method = ?";
            $params[] = $methodFilter;
        }

        $stmt = $db->prepare("
            SELECT p.*, 
                   CONCAT(c.first_name, ' ', c.last_name) as client_name,
                   l.loan_code
            FROM payments p
            INNER JOIN clients c ON c.id = p.client_id
            INNER JOIN loans l ON l.id = p.loan_id
            $where
            ORDER BY p.payment_date DESC, p.created_at DESC
        ");
        $stmt->execute($params);
        return $stmt->fetchAll();
    }

    /**
     * Get collection statistics (today, this month, total)
     * @param int|null $collectorId If provided, filter by collector
     * @return array Stats array
     */
    public static function getStats($collectorId = null) {
        $db = Database::getConnection();

        $collectorWhere = "";
        $params = [];
        if ($collectorId) {
            $collectorWhere = "AND recorded_by = ?";
            $params = [$collectorId];
        }

        // Today
        $stmt = $db->prepare("
            SELECT COALESCE(SUM(amount_paid), 0) as total, COUNT(*) as count
            FROM payments
            WHERE payment_date = CURDATE() $collectorWhere
        ");
        $stmt->execute($params);
        $today = $stmt->fetch();

        // This month
        $stmt = $db->prepare("
            SELECT COALESCE(SUM(amount_paid), 0) as total, COUNT(*) as count
            FROM payments
            WHERE YEAR(payment_date) = YEAR(CURDATE()) 
              AND MONTH(payment_date) = MONTH(CURDATE()) $collectorWhere
        ");
        $stmt->execute($params);
        $month = $stmt->fetch();

        // All time
        $stmt = $db->prepare("
            SELECT COALESCE(SUM(amount_paid), 0) as total, COUNT(*) as count
            FROM payments
            WHERE 1=1 $collectorWhere
        ");
        $stmt->execute($params);
        $allTime = $stmt->fetch();

        return [
            'today_total'      => (float) $today['total'],
            'today_count'      => (int) $today['count'],
            'month_total'      => (float) $month['total'],
            'month_count'      => (int) $month['count'],
            'all_time_total'   => (float) $allTime['total'],
            'all_time_count'   => (int) $allTime['count'],
        ];
    }

    /**
     * Get stats grouped by collector
     */
    public static function getCollectorStats() {
        $db = Database::getConnection();
        $stmt = $db->query("
            SELECT u.username as collector_name,
                   CONCAT(u.first_name, ' ', u.last_name) as collector_full_name,
                   SUM(p.amount_paid) as total_collected,
                   COUNT(p.id) as payment_count
            FROM payments p
            INNER JOIN users u ON u.id = p.recorded_by
            GROUP BY p.recorded_by
            ORDER BY total_collected DESC
        ");
        return $stmt->fetchAll();
    }

    /**
     * Get all payments (admin view) with pagination
     */
    public static function findAllPaginated($page = 1, $perPage = 20) {
        $db = Database::getConnection();

        $total = (int) $db->query("SELECT COUNT(*) FROM payments")->fetchColumn();

        $offset = ($page - 1) * $perPage;
        $stmt = $db->prepare("
            SELECT p.*, 
                   CONCAT(c.first_name, ' ', c.last_name) as client_name,
                   l.loan_code,
                   u.username as recorded_by_name
            FROM payments p
            INNER JOIN clients c ON c.id = p.client_id
            INNER JOIN loans l ON l.id = p.loan_id
            LEFT JOIN users u ON u.id = p.recorded_by
            ORDER BY p.created_at DESC
            LIMIT ? OFFSET ?
        ");
        $stmt->execute([$perPage, $offset]);

        return [
            'payments' => $stmt->fetchAll(),
            'total'    => $total,
            'pages'    => ceil($total / $perPage),
        ];
    }

    /**
     * Get total paid for a specific loan
     */
    public static function getTotalPaidForLoan($loanId) {
        $db = Database::getConnection();
        $stmt = $db->prepare("SELECT COALESCE(SUM(amount_paid), 0) FROM payments WHERE loan_id = ?");
        $stmt->execute([$loanId]);
        return (float) $stmt->fetchColumn();
    }
}
