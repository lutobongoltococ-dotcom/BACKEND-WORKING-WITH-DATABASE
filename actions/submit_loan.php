<?php
session_start();
require_once __DIR__ . '/../api/AuthService.php';
require_once __DIR__ . '/../api/ClientRepository.php';
require_once __DIR__ . '/../api/LoanRepository.php';
require_once __DIR__ . '/../api/AuditLogRepository.php';

// Must be POST
if ($_SERVER['REQUEST_METHOD'] !== 'POST') {
    header("Location: ../loan.php");
    exit;
}

// Auth check
AuthService::requireAuth(['admin', 'manager']);
$currentUser = AuthService::getCurrentUser();

// CSRF check
if (!AuthService::validateCsrfToken($_POST['csrf_token'] ?? '')) {
    $_SESSION['loan_error'] = 'Invalid request. Please try again.';
    header("Location: ../loan.php");
    exit;
}

// Collect and validate input
$firstName      = trim($_POST['first_name']      ?? '');
$lastName       = trim($_POST['last_name']       ?? '');
$clientEmail    = trim($_POST['client_email']    ?? '');
$clientPhone    = trim($_POST['client_phone']    ?? '');
$loanType       = trim($_POST['loan_type']       ?? '');
$loanAmount     = floatval($_POST['loan_amount']  ?? 0);
$interestRate   = floatval($_POST['interest_rate'] ?? 0);
$loanTerm       = intval($_POST['loan_term']      ?? 0);
$applicationDate = trim($_POST['application_date'] ?? date('Y-m-d'));

// Server-side validation
$errors = [];
if (empty($firstName))   $errors[] = 'First name is required.';
if (empty($lastName))    $errors[] = 'Last name is required.';
if (empty($clientPhone)) $errors[] = 'Phone number is required.';
if (empty($loanType))    $errors[] = 'Loan type is required.';
if ($loanAmount < 1000 || $loanAmount > 500000) $errors[] = 'Loan amount must be between ₱1,000 and ₱500,000.';
if ($interestRate < 0 || $interestRate > 50)     $errors[] = 'Interest rate must be between 0% and 50%.';
if ($loanTerm < 1 || $loanTerm > 36)             $errors[] = 'Loan term must be between 1 and 36 months.';

if (!empty($errors)) {
    $_SESSION['loan_error'] = implode(' ', $errors);
    header("Location: ../loan.php");
    exit;
}

try {
    // Step 1: Find or create the client
    $clientId = ClientRepository::findOrCreateFromLoanData([
        'first_name' => $firstName,
        'last_name'  => $lastName,
        'email'      => $clientEmail ?: null,
        'phone'      => $clientPhone,
    ]);

    // Step 2: Create the loan
    $result = LoanRepository::create([
        'client_id'            => $clientId,
        'loan_type'            => $loanType,
        'loan_amount'          => $loanAmount,
        'annual_interest_rate' => $interestRate,
        'loan_term_months'     => $loanTerm,
        'application_date'     => $applicationDate,
    ]);

    // Step 3: Audit log
    AuditLogRepository::log(
        $currentUser['id'],
        'create_loan',
        'loans',
        $result['id'],
        null,
        [
            'loan_code'       => $result['loan_code'],
            'client_id'       => $clientId,
            'loan_amount'     => $loanAmount,
            'interest_rate'   => $interestRate,
            'loan_term'       => $loanTerm,
            'monthly_payment' => $result['monthly_payment'],
        ]
    );

    $_SESSION['loan_success'] = "Loan application {$result['loan_code']} submitted successfully! Monthly payment: ₱" . number_format($result['monthly_payment'], 2);
    header("Location: ../loans_list.php");
    exit;

} catch (Exception $e) {
    error_log("Loan submission failed: " . $e->getMessage());
    $_SESSION['loan_error'] = 'An error occurred while submitting the loan. Please try again.';
    header("Location: ../loan.php");
    exit;
}