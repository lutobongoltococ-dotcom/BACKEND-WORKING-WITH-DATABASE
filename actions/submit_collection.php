<?php
session_start();
require_once __DIR__ . '/../api/AuthService.php';
require_once __DIR__ . '/../api/LoanRepository.php';
require_once __DIR__ . '/../api/PaymentRepository.php';
require_once __DIR__ . '/../api/AuditLogRepository.php';

// Must be POST
if ($_SERVER['REQUEST_METHOD'] !== 'POST') {
    header("Location: ../collector_collections.php");
    exit;
}

// Auth check — collector only
AuthService::requireAuth(['collector']);
$currentUser = AuthService::getCurrentUser();

// CSRF check
if (!AuthService::validateCsrfToken($_POST['csrf_token'] ?? '')) {
    $_SESSION['collection_error'] = 'Invalid request. Please try again.';
    header("Location: ../collector_collections.php");
    exit;
}

// Collect input
$loanId        = intval($_POST['loan_id'] ?? 0);
$amountPaid    = floatval($_POST['amount_paid'] ?? 0);
$paymentDate   = trim($_POST['payment_date'] ?? date('Y-m-d'));
$paymentMethod = trim($_POST['payment_method'] ?? 'Cash');
$notes         = trim($_POST['notes'] ?? '');

// Validate
$errors = [];
if (!$loanId) $errors[] = 'Please select a loan.';
if ($amountPaid <= 0) $errors[] = 'Payment amount must be greater than 0.';
if (empty($paymentDate)) $errors[] = 'Payment date is required.';

if (!empty($errors)) {
    $_SESSION['collection_error'] = implode(' ', $errors);
    header("Location: ../collector_collections.php");
    exit;
}

try {
    // Get the loan to find client_id
    $loan = LoanRepository::findById($loanId);
    if (!$loan || !in_array($loan['status'], ['Approved', 'Active'])) {
        $_SESSION['collection_error'] = 'Invalid loan selection. The loan may not be approved.';
        header("Location: ../collector_collections.php");
        exit;
    }

    // Create payment
    $result = PaymentRepository::create([
        'loan_id'        => $loanId,
        'client_id'      => $loan['client_id'],
        'amount_paid'    => $amountPaid,
        'payment_date'   => $paymentDate,
        'payment_method' => $paymentMethod,
        'recorded_by'    => $currentUser['id'],
        'notes'          => $notes ?: null,
    ]);

    // Audit log
    AuditLogRepository::log(
        $currentUser['id'],
        'record_payment',
        'payments',
        $result['id'],
        null,
        [
            'payment_code'   => $result['payment_code'],
            'loan_id'        => $loanId,
            'loan_code'      => $loan['loan_code'],
            'amount_paid'    => $amountPaid,
            'payment_method' => $paymentMethod,
        ]
    );

    $_SESSION['collection_success'] = "Payment {$result['payment_code']} of ₱" . number_format($amountPaid, 2) . " recorded for loan {$loan['loan_code']}.";
    header("Location: ../collector_collections.php");
    exit;

} catch (Exception $e) {
    error_log("Collection submission failed: " . $e->getMessage());
    $_SESSION['collection_error'] = 'An error occurred while recording the payment. Please try again.';
    header("Location: ../collector_collections.php");
    exit;
}
