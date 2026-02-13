<?php
session_start();
require_once __DIR__ . '/../api/AuthService.php';
require_once __DIR__ . '/../api/LoanRepository.php';

// Must be POST (no more GET-based state changes)
if ($_SERVER['REQUEST_METHOD'] !== 'POST') {
    header("Location: ../loans_list.php");
    exit;
}

// Auth check — admin or manager only
AuthService::requireAuth(['admin', 'manager']);
$currentUser = AuthService::getCurrentUser();

// CSRF check
if (!AuthService::validateCsrfToken($_POST['csrf_token'] ?? '')) {
    $_SESSION['loan_error'] = 'Invalid request. Please try again.';
    header("Location: ../loans_list.php");
    exit;
}

$loanId = intval($_POST['loan_id'] ?? 0);
$action = $_POST['action'] ?? '';

if (!$loanId || !in_array($action, ['approve', 'reject'])) {
    $_SESSION['loan_error'] = 'Invalid action.';
    header("Location: ../loans_list.php");
    exit;
}

try {
    if ($action === 'approve') {
        // Approve loan (generates amortization schedule in transaction)
        $success = LoanRepository::approveLoan($loanId, $currentUser['id']);
        
        if ($success) {
            $loan = LoanRepository::findById($loanId);
            $_SESSION['loan_success'] = "Loan {$loan['loan_code']} approved! Amortization schedule generated ({$loan['loan_term_months']} payments).";
        } else {
            $_SESSION['loan_error'] = 'Could not approve this loan. It may have already been processed.';
        }
    } else {
        // Reject loan
        $reason = trim($_POST['reason'] ?? 'Rejected by ' . $currentUser['full_name']);
        $success = LoanRepository::rejectLoan($loanId, $currentUser['id'], $reason);
        
        if ($success) {
            $_SESSION['loan_success'] = 'Loan application rejected.';
        } else {
            $_SESSION['loan_error'] = 'Could not reject this loan. It may have already been processed.';
        }
    }
} catch (Exception $e) {
    error_log("Loan action failed: " . $e->getMessage());
    $_SESSION['loan_error'] = 'An error occurred. Please try again.';
}

header("Location: ../loans_list.php");
exit;
