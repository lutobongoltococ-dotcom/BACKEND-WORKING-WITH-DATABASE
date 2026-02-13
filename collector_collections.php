<?php
require_once __DIR__ . '/api/AuthService.php';
require_once __DIR__ . '/api/LoanRepository.php';

AuthService::requireAuth(['collector']);
$csrfToken   = AuthService::generateCsrfToken();
$currentUser = AuthService::getCurrentUser();

// Get approved loans with remaining balance
$approvedLoans = LoanRepository::getApprovedLoans();

// Check for messages
$success = $_SESSION['collection_success'] ?? null;
$error   = $_SESSION['collection_error']   ?? null;
unset($_SESSION['collection_success'], $_SESSION['collection_error']);

$pageTitle  = 'Record Collection';
$activePage = 'collector_collections';
require_once __DIR__ . '/includes/header.php';
?>

<div class="main-container">
    <?php require_once __DIR__ . '/includes/sidebar.php'; ?>

    <main class="content">
        <div class="page-header">
            <h1>💰 Record Collection</h1>
            <p style="color:#94a3b8;margin-top:4px;">Record a new payment collection</p>
        </div>

        <?php if ($success): ?>
            <div style="background:rgba(52,211,153,0.15);border:1px solid #34d399;color:#34d399;padding:12px 16px;border-radius:8px;margin-bottom:20px;">
                ✅ <?php echo htmlspecialchars($success); ?>
            </div>
        <?php endif; ?>
        <?php if ($error): ?>
            <div style="background:rgba(248,113,113,0.15);border:1px solid #f87171;color:#fca5a5;padding:12px 16px;border-radius:8px;margin-bottom:20px;">
                ❌ <?php echo htmlspecialchars($error); ?>
            </div>
        <?php endif; ?>

        <div class="card">
            <form method="POST" action="actions/submit_collection.php" id="collectionForm" onsubmit="return validateCollectionForm()">
                <input type="hidden" name="csrf_token" value="<?php echo htmlspecialchars($csrfToken); ?>">

                <div class="form-grid" style="display:grid;grid-template-columns:1fr 1fr;gap:16px;">
                    <div class="form-group">
                        <label for="loan_id">Select Loan <span style="color:#f87171;">*</span></label>
                        <select id="loan_id" name="loan_id" required onchange="updateLoanInfo()">
                            <option value="">-- Select a loan --</option>
                            <?php foreach ($approvedLoans as $loan): ?>
                                <option value="<?php echo $loan['id']; ?>" 
                                        data-client="<?php echo htmlspecialchars($loan['client_name']); ?>"
                                        data-client-id="<?php echo $loan['client_id']; ?>"
                                        data-amount="<?php echo $loan['loan_amount']; ?>"
                                        data-remaining="<?php echo max(0, $loan['remaining_balance']); ?>"
                                        data-monthly="<?php echo $loan['monthly_payment']; ?>">
                                    <?php echo $loan['loan_code']; ?> — <?php echo htmlspecialchars($loan['client_name']); ?> (Balance: ₱<?php echo number_format(max(0, $loan['remaining_balance']), 2); ?>)
                                </option>
                            <?php endforeach; ?>
                        </select>
                    </div>
                    <div class="form-group">
                        <label>Loan Info</label>
                        <div id="loanInfoDisplay" style="padding:10px 14px;background:rgba(255,255,255,0.03);border-radius:8px;color:#94a3b8;min-height:40px;display:flex;align-items:center;">
                            Select a loan to see details
                        </div>
                    </div>
                    <div class="form-group">
                        <label for="amount_paid">Amount (₱) <span style="color:#f87171;">*</span></label>
                        <input type="number" id="amount_paid" name="amount_paid" required min="1" step="0.01" placeholder="Enter payment amount">
                    </div>
                    <div class="form-group">
                        <label for="payment_date">Payment Date <span style="color:#f87171;">*</span></label>
                        <input type="date" id="payment_date" name="payment_date" required value="<?php echo date('Y-m-d'); ?>">
                    </div>
                    <div class="form-group">
                        <label for="payment_method">Payment Method <span style="color:#f87171;">*</span></label>
                        <select id="payment_method" name="payment_method" required>
                            <option value="Cash">Cash</option>
                            <option value="Check">Check</option>
                            <option value="Bank Transfer">Bank Transfer</option>
                            <option value="Mobile Payment">Mobile Payment</option>
                            <option value="Other">Other</option>
                        </select>
                    </div>
                    <div class="form-group" style="grid-column:1/-1;">
                        <label for="notes">Notes (optional)</label>
                        <textarea id="notes" name="notes" rows="2" placeholder="Any additional notes..." style="resize:vertical;"></textarea>
                    </div>
                </div>

                <div style="margin-top:20px;">
                    <button type="submit" class="btn-primary" style="padding:12px 32px;font-size:1em;">Record Payment</button>
                </div>
            </form>
        </div>

        <!-- Active Loans Summary -->
        <?php if (!empty($approvedLoans)): ?>
        <div class="card" style="margin-top:24px;">
            <h3 class="card-title">Active Loans</h3>
            <div class="table-responsive" style="margin-top:12px;">
                <table class="data-table">
                    <thead>
                        <tr>
                            <th>Loan Code</th>
                            <th>Client</th>
                            <th>Loan Amount</th>
                            <th>Monthly</th>
                            <th>Total Paid</th>
                            <th>Remaining</th>
                        </tr>
                    </thead>
                    <tbody>
                        <?php foreach ($approvedLoans as $loan): ?>
                            <tr>
                                <td><strong><?php echo htmlspecialchars($loan['loan_code']); ?></strong></td>
                                <td><?php echo htmlspecialchars($loan['client_name']); ?></td>
                                <td>₱<?php echo number_format($loan['loan_amount'], 2); ?></td>
                                <td style="color:#4a90d9;">₱<?php echo number_format($loan['monthly_payment'], 2); ?></td>
                                <td style="color:#34d399;">₱<?php echo number_format($loan['total_paid'], 2); ?></td>
                                <td style="color:#fbbf24;font-weight:600;">₱<?php echo number_format(max(0, $loan['remaining_balance']), 2); ?></td>
                            </tr>
                        <?php endforeach; ?>
                    </tbody>
                </table>
            </div>
        </div>
        <?php endif; ?>
    </main>
</div>

<script>
function updateLoanInfo() {
    var select = document.getElementById('loan_id');
    var option = select.options[select.selectedIndex];
    var display = document.getElementById('loanInfoDisplay');
    
    if (!option.value) {
        display.innerHTML = 'Select a loan to see details';
        display.style.color = '#94a3b8';
        return;
    }
    
    var client = option.getAttribute('data-client');
    var remaining = parseFloat(option.getAttribute('data-remaining'));
    var monthly = parseFloat(option.getAttribute('data-monthly'));
    
    display.innerHTML = '<div>' +
        '<div style="color:#e2e8f0;font-weight:600;">' + client + '</div>' +
        '<div style="font-size:0.85em;margin-top:4px;">Monthly: ₱' + monthly.toFixed(2) + ' &nbsp;|&nbsp; Remaining: <span style="color:#fbbf24;">₱' + remaining.toFixed(2) + '</span></div>' +
        '</div>';
}

function validateCollectionForm() {
    var loanId = document.getElementById('loan_id').value;
    var amount = parseFloat(document.getElementById('amount_paid').value);
    
    if (!loanId) { alert('Please select a loan.'); return false; }
    if (!amount || amount <= 0) { alert('Please enter a valid payment amount.'); return false; }
    
    var option = document.getElementById('loan_id').options[document.getElementById('loan_id').selectedIndex];
    var remaining = parseFloat(option.getAttribute('data-remaining'));
    
    if (amount > remaining) {
        return confirm('Payment amount (₱' + amount.toFixed(2) + ') exceeds remaining balance (₱' + remaining.toFixed(2) + '). Continue?');
    }
    
    return true;
}
</script>

<?php require_once __DIR__ . '/includes/footer.php'; ?>
