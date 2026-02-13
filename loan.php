<?php
require_once __DIR__ . '/api/AuthService.php';

AuthService::requireAuth(['admin', 'manager']);
$csrfToken = AuthService::generateCsrfToken();

// Check for success/error messages
$success = $_SESSION['loan_success'] ?? null;
$error   = $_SESSION['loan_error']   ?? null;
unset($_SESSION['loan_success'], $_SESSION['loan_error']);

$pageTitle  = 'New Loan Application';
$activePage = 'loan_form';
require_once __DIR__ . '/includes/header.php';
?>

<div class="main-container">
    <?php require_once __DIR__ . '/includes/sidebar.php'; ?>

    <main class="content">
        <div class="page-header">
            <h1>📝 New Loan Application</h1>
            <p style="color:#94a3b8;margin-top:4px;">Submit a new loan application for a client</p>
        </div>

        <?php if ($success): ?>
            <div style="background: rgba(52,211,153,0.15); border: 1px solid #34d399; color: #34d399; padding: 12px 16px; border-radius: 8px; margin-bottom: 20px;">
                ✅ <?php echo htmlspecialchars($success); ?>
            </div>
        <?php endif; ?>

        <?php if ($error): ?>
            <div style="background: rgba(248,113,113,0.15); border: 1px solid #f87171; color: #fca5a5; padding: 12px 16px; border-radius: 8px; margin-bottom: 20px;">
                ❌ <?php echo htmlspecialchars($error); ?>
            </div>
        <?php endif; ?>

        <div class="card">
            <form method="POST" action="actions/submit_loan.php" id="loanForm" onsubmit="return validateLoanForm()">
                <input type="hidden" name="csrf_token" value="<?php echo htmlspecialchars($csrfToken); ?>">

                <!-- Client Information -->
                <h3 style="color:#e2e8f0;margin-bottom:16px;padding-bottom:8px;border-bottom:1px solid rgba(255,255,255,0.1);">Client Information</h3>
                <div class="form-grid" style="display:grid;grid-template-columns:1fr 1fr;gap:16px;">
                    <div class="form-group">
                        <label for="first_name">First Name <span style="color:#f87171;">*</span></label>
                        <input type="text" id="first_name" name="first_name" required placeholder="Enter first name">
                    </div>
                    <div class="form-group">
                        <label for="last_name">Last Name <span style="color:#f87171;">*</span></label>
                        <input type="text" id="last_name" name="last_name" required placeholder="Enter last name">
                    </div>
                    <div class="form-group">
                        <label for="client_email">Email Address</label>
                        <input type="email" id="client_email" name="client_email" placeholder="client@example.com">
                    </div>
                    <div class="form-group">
                        <label for="client_phone">Phone Number <span style="color:#f87171;">*</span></label>
                        <input type="text" id="client_phone" name="client_phone" required placeholder="09XX-XXX-XXXX">
                    </div>
                </div>

                <!-- Loan Details -->
                <h3 style="color:#e2e8f0;margin:24px 0 16px;padding-bottom:8px;border-bottom:1px solid rgba(255,255,255,0.1);">Loan Details</h3>
                <div class="form-grid" style="display:grid;grid-template-columns:1fr 1fr;gap:16px;">
                    <div class="form-group">
                        <label for="loan_type">Loan Type <span style="color:#f87171;">*</span></label>
                        <select id="loan_type" name="loan_type" required>
                            <option value="">Select loan type</option>
                            <option value="Personal Loan">Personal Loan</option>
                            <option value="Business Loan">Business Loan</option>
                            <option value="Agricultural Loan">Agricultural Loan</option>
                            <option value="Emergency Loan">Emergency Loan</option>
                            <option value="Educational Loan">Educational Loan</option>
                        </select>
                    </div>
                    <div class="form-group">
                        <label for="application_date">Application Date <span style="color:#f87171;">*</span></label>
                        <input type="date" id="application_date" name="application_date" required value="<?php echo date('Y-m-d'); ?>">
                    </div>
                    <div class="form-group">
                        <label for="loan_amount">Loan Amount (₱) <span style="color:#f87171;">*</span></label>
                        <input type="number" id="loan_amount" name="loan_amount" required min="1000" max="500000" step="0.01" placeholder="e.g., 10000" oninput="calculatePayment()">
                        <small style="color:#64748b;">Min: ₱1,000 — Max: ₱500,000</small>
                    </div>
                    <div class="form-group">
                        <label for="interest_rate">Annual Interest Rate (%) <span style="color:#f87171;">*</span></label>
                        <input type="number" id="interest_rate" name="interest_rate" required min="0" max="50" step="0.01" value="10" placeholder="e.g., 10" oninput="calculatePayment()">
                        <small style="color:#64748b;">0% to 50%</small>
                    </div>
                    <div class="form-group">
                        <label for="loan_term">Loan Term (months) <span style="color:#f87171;">*</span></label>
                        <input type="number" id="loan_term" name="loan_term" required min="1" max="36" value="6" placeholder="e.g., 6" oninput="calculatePayment()">
                        <small style="color:#64748b;">1 to 36 months</small>
                    </div>
                    <div class="form-group">
                        <label>Estimated Monthly Payment</label>
                        <div id="monthlyPaymentDisplay" style="font-size:1.5em;font-weight:700;color:#34d399;padding:8px 0;">₱0.00</div>
                        <small style="color:#64748b;">Total: <span id="totalPayDisplay">₱0.00</span></small>
                    </div>
                </div>

                <div style="margin-top:24px;display:flex;gap:12px;">
                    <button type="submit" class="btn-primary" style="padding:12px 32px;font-size:1em;">Submit Application</button>
                    <a href="loans_list.php" class="btn-secondary" style="padding:12px 32px;font-size:1em;text-decoration:none;">Cancel</a>
                </div>
            </form>
        </div>
    </main>
</div>

<script>
function calculatePayment() {
    var principal = parseFloat(document.getElementById('loan_amount').value) || 0;
    var annualRate = parseFloat(document.getElementById('interest_rate').value) || 0;
    var termMonths = parseInt(document.getElementById('loan_term').value) || 0;

    if (principal <= 0 || termMonths <= 0) {
        document.getElementById('monthlyPaymentDisplay').textContent = '₱0.00';
        document.getElementById('totalPayDisplay').textContent = '₱0.00';
        return;
    }

    var monthlyPayment;
    if (annualRate <= 0) {
        monthlyPayment = principal / termMonths;
    } else {
        var monthlyRate = (annualRate / 100) / 12;
        monthlyPayment = (monthlyRate * principal) / (1 - Math.pow(1 + monthlyRate, -termMonths));
    }

    var totalPay = monthlyPayment * termMonths;

    document.getElementById('monthlyPaymentDisplay').textContent = '₱' + monthlyPayment.toFixed(2).replace(/\B(?=(\d{3})+(?!\d))/g, ',');
    document.getElementById('totalPayDisplay').textContent = '₱' + totalPay.toFixed(2).replace(/\B(?=(\d{3})+(?!\d))/g, ',');
}

function validateLoanForm() {
    var amount = parseFloat(document.getElementById('loan_amount').value);
    var rate = parseFloat(document.getElementById('interest_rate').value);
    var term = parseInt(document.getElementById('loan_term').value);
    var firstName = document.getElementById('first_name').value.trim();
    var lastName = document.getElementById('last_name').value.trim();
    var phone = document.getElementById('client_phone').value.trim();

    if (!firstName || !lastName) { alert('Please enter the client\'s full name.'); return false; }
    if (!phone) { alert('Please enter the client\'s phone number.'); return false; }
    if (amount < 1000 || amount > 500000) { alert('Loan amount must be between ₱1,000 and ₱500,000.'); return false; }
    if (rate < 0 || rate > 50) { alert('Interest rate must be between 0% and 50%.'); return false; }
    if (term < 1 || term > 36) { alert('Loan term must be between 1 and 36 months.'); return false; }

    return true;
}

// Calculate on page load
calculatePayment();
</script>

<?php require_once __DIR__ . '/includes/footer.php'; ?>
