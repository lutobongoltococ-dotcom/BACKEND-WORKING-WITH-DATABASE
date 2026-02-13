<?php
/**
 * LoanRepository
 * CRUD operations for loans table + amortization schedule generation
 */

require_once __DIR__ . '/database.php';
require_once __DIR__ . '/LoanCalculationService.php';
require_once __DIR__ . '/AuditLogRepository.php';

class LoanRepository {

    /**
     * Generate a unique loan code (L20260001, L20260002, etc.)
     */
    public static function generateLoanCode() {
        $db = Database::getConnection();
        $year = date('Y');
        $prefix = 'L' . $year;

        $stmt = $db->prepare("
            SELECT loan_code FROM loans 
            WHERE loan_code LIKE ? 
            ORDER BY loan_code DESC 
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
     * Create a new loan application
     * @param array $data Loan data
     * @return array ['id' => int, 'loan_code' => string]
     */
    public static function create($data) {
        $db = Database::getConnection();

        $loanCode       = self::generateLoanCode();
        $monthlyPayment = LoanCalculationService::calculateMonthlyPayment(
            $data['loan_amount'],
            $data['annual_interest_rate'],
            $data['loan_term_months']
        );
        $totalToPay = LoanCalculationService::calculateTotalAmountToPay(
            $monthlyPayment,
            $data['loan_term_months']
        );

        $stmt = $db->prepare("
            INSERT INTO loans (loan_code, client_id, loan_type, loan_amount, loan_term_months, 
                               annual_interest_rate, monthly_payment, total_amount_to_pay,
                               status, application_date, created_at)
            VALUES (?, ?, ?, ?, ?, ?, ?, ?, 'Pending', ?, NOW())
        ");

        $stmt->execute([
            $loanCode,
            $data['client_id'],
            $data['loan_type'],
            $data['loan_amount'],
            $data['loan_term_months'],
            $data['annual_interest_rate'],
            $monthlyPayment,
            $totalToPay,
            $data['application_date'],
        ]);

        $loanId = $db->lastInsertId();

        return ['id' => $loanId, 'loan_code' => $loanCode, 'monthly_payment' => $monthlyPayment, 'total_amount_to_pay' => $totalToPay];
    }

    /**
     * Find loan by ID
     */
    public static function findById($id) {
        $db = Database::getConnection();
        $stmt = $db->prepare("
            SELECT l.*, 
                   CONCAT(c.first_name, ' ', c.last_name) as client_name,
                   c.email as client_email, c.phone as client_phone,
                   c.client_code
            FROM loans l
            INNER JOIN clients c ON c.id = l.client_id
            WHERE l.id = ?
        ");
        $stmt->execute([$id]);
        return $stmt->fetch();
    }

    /**
     * Find loan by code
     */
    public static function findByCode($code) {
        $db = Database::getConnection();
        $stmt = $db->prepare("
            SELECT l.*, 
                   CONCAT(c.first_name, ' ', c.last_name) as client_name,
                   c.email as client_email, c.phone as client_phone
            FROM loans l
            INNER JOIN clients c ON c.id = l.client_id
            WHERE l.loan_code = ?
        ");
        $stmt->execute([$code]);
        return $stmt->fetch();
    }

    /**
     * Get all loans with pagination and filtering
     * @param array $filters  ['status' => '...', 'search' => '...']
     * @param int   $page     Current page (1-based)
     * @param int   $perPage  Items per page
     * @return array ['loans' => [...], 'total' => int, 'pages' => int]
     */
    public static function findAll($filters = [], $page = 1, $perPage = 10) {
        $db = Database::getConnection();

        $where  = "WHERE 1=1";
        $params = [];

        if (!empty($filters['status'])) {
            $where   .= " AND l.status = ?";
            $params[] = $filters['status'];
        }

        if (!empty($filters['search'])) {
            $where   .= " AND (c.first_name LIKE ? OR c.last_name LIKE ? OR l.loan_code LIKE ?)";
            $search   = '%' . $filters['search'] . '%';
            $params[] = $search;
            $params[] = $search;
            $params[] = $search;
        }

        // Count total
        $countStmt = $db->prepare("
            SELECT COUNT(*) FROM loans l
            INNER JOIN clients c ON c.id = l.client_id
            $where
        ");
        $countStmt->execute($params);
        $total = (int) $countStmt->fetchColumn();

        // Fetch page
        $offset  = ($page - 1) * $perPage;
        $params[] = $perPage;
        $params[] = $offset;

        $stmt = $db->prepare("
            SELECT l.*, 
                   CONCAT(c.first_name, ' ', c.last_name) as client_name,
                   c.email as client_email, c.phone as client_phone,
                   c.client_code,
                   COALESCE(paid.total_paid, 0) as total_paid,
                   (l.total_amount_to_pay - COALESCE(paid.total_paid, 0)) as remaining_balance
            FROM loans l
            INNER JOIN clients c ON c.id = l.client_id
            LEFT JOIN (
                SELECT loan_id, SUM(amount_paid) as total_paid
                FROM payments
                GROUP BY loan_id
            ) paid ON paid.loan_id = l.id
            $where
            ORDER BY l.created_at DESC
            LIMIT ? OFFSET ?
        ");
        $stmt->execute($params);

        return [
            'loans' => $stmt->fetchAll(),
            'total' => $total,
            'pages' => ceil($total / $perPage),
        ];
    }

    /**
     * Get all loans for a specific client
     */
    public static function findByClientId($clientId) {
        $db = Database::getConnection();
        $stmt = $db->prepare("
            SELECT l.*,
                   COALESCE(paid.total_paid, 0) as total_paid,
                   (l.total_amount_to_pay - COALESCE(paid.total_paid, 0)) as remaining_balance
            FROM loans l
            LEFT JOIN (
                SELECT loan_id, SUM(amount_paid) as total_paid
                FROM payments GROUP BY loan_id
            ) paid ON paid.loan_id = l.id
            WHERE l.client_id = ?
            ORDER BY l.created_at DESC
        ");
        $stmt->execute([$clientId]);
        return $stmt->fetchAll();
    }

    /**
     * Approve a loan — generates amortization schedule in a transaction
     * @param int $loanId     Loan ID to approve
     * @param int $approvedBy User ID of the approver
     * @return bool
     */
    public static function approveLoan($loanId, $approvedBy) {
        $db = Database::getConnection();

        try {
            $db->beginTransaction();

            // 1. Get the loan (must be Pending)
            $stmt = $db->prepare("SELECT * FROM loans WHERE id = ? AND status = 'Pending' FOR UPDATE");
            $stmt->execute([$loanId]);
            $loan = $stmt->fetch();

            if (!$loan) {
                $db->rollBack();
                return false;
            }

            $approvalDate        = date('Y-m-d');
            $expectedMaturityDate = date('Y-m-d', strtotime("$approvalDate + {$loan['loan_term_months']} months"));

            // 2. Update loan status
            $updateStmt = $db->prepare("
                UPDATE loans SET 
                    status = 'Approved',
                    approval_date = ?,
                    disbursement_date = ?,
                    expected_maturity_date = ?,
                    approved_by = ?,
                    updated_at = NOW()
                WHERE id = ?
            ");
            $updateStmt->execute([
                $approvalDate,
                $approvalDate,
                $expectedMaturityDate,
                $approvedBy,
                $loanId,
            ]);

            // 3. Generate amortization schedule
            $schedule = LoanCalculationService::generateAmortizationSchedule(
                $loan['loan_amount'],
                $loan['annual_interest_rate'],
                $loan['loan_term_months'],
                $approvalDate
            );

            $insertSchedule = $db->prepare("
                INSERT INTO loan_amortization_schedules 
                    (loan_id, payment_number, payment_date, beginning_balance, monthly_payment,
                     principal_payment, interest_payment, ending_balance, is_paid, created_at)
                VALUES (?, ?, ?, ?, ?, ?, ?, ?, 0, NOW())
            ");

            foreach ($schedule as $entry) {
                $insertSchedule->execute([
                    $loanId,
                    $entry['payment_number'],
                    $entry['payment_date'],
                    $entry['beginning_balance'],
                    $entry['monthly_payment'],
                    $entry['principal_payment'],
                    $entry['interest_payment'],
                    $entry['ending_balance'],
                ]);
            }

            // 4. Audit log
            AuditLogRepository::log(
                $approvedBy,
                'approve_loan',
                'loans',
                $loanId,
                ['status' => 'Pending'],
                ['status' => 'Approved', 'approval_date' => $approvalDate, 'schedule_entries' => count($schedule)]
            );

            $db->commit();
            return true;

        } catch (Exception $e) {
            $db->rollBack();
            error_log("Loan approval failed: " . $e->getMessage());
            return false;
        }
    }

    /**
     * Reject a loan
     */
    public static function rejectLoan($loanId, $rejectedBy, $reason = null) {
        $db = Database::getConnection();

        try {
            $stmt = $db->prepare("SELECT * FROM loans WHERE id = ? AND status = 'Pending'");
            $stmt->execute([$loanId]);
            $loan = $stmt->fetch();

            if (!$loan) return false;

            $db->prepare("
                UPDATE loans SET status = 'Rejected', updated_at = NOW() WHERE id = ?
            ")->execute([$loanId]);

            AuditLogRepository::log(
                $rejectedBy,
                'reject_loan',
                'loans',
                $loanId,
                ['status' => 'Pending'],
                ['status' => 'Rejected', 'reason' => $reason]
            );

            return true;
        } catch (Exception $e) {
            error_log("Loan rejection failed: " . $e->getMessage());
            return false;
        }
    }

    /**
     * Get amortization schedule for a loan
     */
    public static function getAmortizationSchedule($loanId) {
        $db = Database::getConnection();
        $stmt = $db->prepare("
            SELECT * FROM loan_amortization_schedules
            WHERE loan_id = ?
            ORDER BY payment_number ASC
        ");
        $stmt->execute([$loanId]);
        return $stmt->fetchAll();
    }

    /**
     * Count loans by status
     */
    public static function countByStatus($status) {
        $db = Database::getConnection();
        $stmt = $db->prepare("SELECT COUNT(*) FROM loans WHERE status = ?");
        $stmt->execute([$status]);
        return (int) $stmt->fetchColumn();
    }

    /**
     * Count total loans
     */
    public static function countAll() {
        $db = Database::getConnection();
        return (int) $db->query("SELECT COUNT(*) FROM loans")->fetchColumn();
    }

    /**
     * Get recent loan activities for dashboard
     */
    public static function getRecentLoans($limit = 5) {
        $db = Database::getConnection();
        $stmt = $db->prepare("
            SELECT l.*, CONCAT(c.first_name, ' ', c.last_name) as client_name
            FROM loans l
            INNER JOIN clients c ON c.id = l.client_id
            ORDER BY l.created_at DESC
            LIMIT ?
        ");
        $stmt->execute([$limit]);
        return $stmt->fetchAll();
    }

    /**
     * Get remaining balance for a specific loan
     */
    public static function getRemainingBalance($loanId) {
        $db = Database::getConnection();
        $stmt = $db->prepare("
            SELECT l.total_amount_to_pay - COALESCE(SUM(p.amount_paid), 0) as remaining
            FROM loans l
            LEFT JOIN payments p ON p.loan_id = l.id
            WHERE l.id = ?
            GROUP BY l.id
        ");
        $stmt->execute([$loanId]);
        $result = $stmt->fetch();
        return $result ? max(0, $result['remaining']) : 0;
    }

    /**
     * Get all approved/active loans (for collector dropdown)
     */
    public static function getApprovedLoans() {
        $db = Database::getConnection();
        $stmt = $db->query("
            SELECT l.*, 
                   CONCAT(c.first_name, ' ', c.last_name) as client_name,
                   c.id as client_id,
                   COALESCE(paid.total_paid, 0) as total_paid,
                   (l.total_amount_to_pay - COALESCE(paid.total_paid, 0)) as remaining_balance
            FROM loans l
            INNER JOIN clients c ON c.id = l.client_id
            LEFT JOIN (
                SELECT loan_id, SUM(amount_paid) as total_paid
                FROM payments GROUP BY loan_id
            ) paid ON paid.loan_id = l.id
            WHERE l.status IN ('Approved', 'Active')
            HAVING remaining_balance > 0
            ORDER BY l.loan_code ASC
        ");
        return $stmt->fetchAll();
    }
}
