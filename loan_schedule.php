<?php
require_once __DIR__ . '/api/AuthService.php';
require_once __DIR__ . '/api/LoanRepository.php';

AuthService::requireAuth(['admin', 'manager']);

$loanId = intval($_GET['id'] ?? 0);
if (!$loanId) {
    header("Location: loans_list.php");
    exit;
}

$loan     = LoanRepository::findById($loanId);
$schedule = LoanRepository::getAmortizationSchedule($loanId);

if (!$loan) {
    header("Location: loans_list.php");
    exit;
}

$pageTitle  = 'Amortization Schedule — ' . $loan['loan_code'];
$activePage = 'loans';
require_once __DIR__ . '/includes/header.php';
?>

<div class="main-container">
    <?php require_once __DIR__ . '/includes/sidebar.php'; ?>

    <main class="content">
        <div class="page-header" style="display:flex;justify-content:space-between;align-items:center;">
            <div>
                <h1>📅 Amortization Schedule</h1>
                <p style="color:#94a3b8;margin-top:4px;">Loan <?php echo htmlspecialchars($loan['loan_code']); ?> — <?php echo htmlspecialchars($loan['client_name']); ?></p>
            </div>
            <a href="loans_list.php" style="color:#4a90d9;text-decoration:none;">← Back to Loans</a>
        </div>

        <!-- Loan Summary -->
        <div class="card" style="margin-bottom:20px;">
            <div style="display:grid;grid-template-columns:repeat(auto-fit, minmax(200px, 1fr));gap:20px;">
                <div>
                    <span style="color:#64748b;font-size:0.85em;">Loan Amount</span>
                    <div style="color:#e2e8f0;font-size:1.2em;font-weight:600;">₱<?php echo number_format($loan['loan_amount'], 2); ?></div>
                </div>
                <div>
                    <span style="color:#64748b;font-size:0.85em;">Interest Rate</span>
                    <div style="color:#e2e8f0;font-size:1.2em;font-weight:600;"><?php echo number_format($loan['annual_interest_rate'], 1); ?>% per annum</div>
                </div>
                <div>
                    <span style="color:#64748b;font-size:0.85em;">Term</span>
                    <div style="color:#e2e8f0;font-size:1.2em;font-weight:600;"><?php echo $loan['loan_term_months']; ?> months</div>
                </div>
                <div>
                    <span style="color:#64748b;font-size:0.85em;">Monthly Payment</span>
                    <div style="color:#34d399;font-size:1.2em;font-weight:600;">₱<?php echo number_format($loan['monthly_payment'], 2); ?></div>
                </div>
                <div>
                    <span style="color:#64748b;font-size:0.85em;">Total to Pay</span>
                    <div style="color:#4a90d9;font-size:1.2em;font-weight:600;">₱<?php echo number_format($loan['total_amount_to_pay'], 2); ?></div>
                </div>
                <div>
                    <span style="color:#64748b;font-size:0.85em;">Total Interest</span>
                    <div style="color:#fbbf24;font-size:1.2em;font-weight:600;">₱<?php echo number_format($loan['total_amount_to_pay'] - $loan['loan_amount'], 2); ?></div>
                </div>
            </div>
        </div>

        <!-- Schedule Table -->
        <div class="card">
            <h3 class="card-title">Payment Schedule</h3>
            <?php if (empty($schedule)): ?>
                <p style="color:#64748b;padding:30px 0;text-align:center;">No amortization schedule generated yet. Schedule is created when the loan is approved.</p>
            <?php else: ?>
                <div class="table-responsive" style="margin-top:12px;">
                    <table class="data-table">
                        <thead>
                            <tr>
                                <th>#</th>
                                <th>Payment Date</th>
                                <th>Beginning Balance</th>
                                <th>Monthly Payment</th>
                                <th>Principal</th>
                                <th>Interest</th>
                                <th>Ending Balance</th>
                                <th>Status</th>
                            </tr>
                        </thead>
                        <tbody>
                            <?php foreach ($schedule as $entry): ?>
                                <tr style="<?php echo $entry['is_paid'] ? 'opacity:0.6;' : ''; ?>">
                                    <td><?php echo $entry['payment_number']; ?></td>
                                    <td><?php echo date('M d, Y', strtotime($entry['payment_date'])); ?></td>
                                    <td>₱<?php echo number_format($entry['beginning_balance'], 2); ?></td>
                                    <td style="color:#4a90d9;font-weight:600;">₱<?php echo number_format($entry['monthly_payment'], 2); ?></td>
                                    <td>₱<?php echo number_format($entry['principal_payment'], 2); ?></td>
                                    <td style="color:#fbbf24;">₱<?php echo number_format($entry['interest_payment'], 2); ?></td>
                                    <td>₱<?php echo number_format($entry['ending_balance'], 2); ?></td>
                                    <td>
                                        <?php if ($entry['is_paid']): ?>
                                            <span style="color:#34d399;background:rgba(52,211,153,0.15);padding:3px 10px;border-radius:12px;font-size:0.85em;">✓ Paid</span>
                                        <?php else: ?>
                                            <span style="color:#fbbf24;background:rgba(251,191,36,0.15);padding:3px 10px;border-radius:12px;font-size:0.85em;">Due</span>
                                        <?php endif; ?>
                                    </td>
                                </tr>
                            <?php endforeach; ?>
                        </tbody>
                        <tfoot>
                            <tr style="border-top:2px solid rgba(255,255,255,0.1);font-weight:700;">
                                <td colspan="3" style="text-align:right;color:#94a3b8;">TOTALS</td>
                                <td style="color:#4a90d9;">₱<?php echo number_format(array_sum(array_column($schedule, 'monthly_payment')), 2); ?></td>
                                <td>₱<?php echo number_format(array_sum(array_column($schedule, 'principal_payment')), 2); ?></td>
                                <td style="color:#fbbf24;">₱<?php echo number_format(array_sum(array_column($schedule, 'interest_payment')), 2); ?></td>
                                <td colspan="2"></td>
                            </tr>
                        </tfoot>
                    </table>
                </div>
            <?php endif; ?>
        </div>
    </main>
</div>

<?php require_once __DIR__ . '/includes/footer.php'; ?>
