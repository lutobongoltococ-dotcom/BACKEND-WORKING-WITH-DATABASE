<?php
require_once __DIR__ . '/api/AuthService.php';
require_once __DIR__ . '/api/LoanRepository.php';

AuthService::requireAuth(['admin', 'manager']);
$csrfToken = AuthService::generateCsrfToken();

// Check for messages
$success = $_SESSION['loan_success'] ?? null;
$error   = $_SESSION['loan_error']   ?? null;
unset($_SESSION['loan_success'], $_SESSION['loan_error']);

// Filters
$statusFilter = $_GET['status'] ?? '';
$searchFilter = $_GET['search'] ?? '';
$page         = max(1, intval($_GET['page'] ?? 1));
$perPage      = 10;

$filters = [];
if ($statusFilter) $filters['status'] = $statusFilter;
if ($searchFilter) $filters['search'] = $searchFilter;

$result = LoanRepository::findAll($filters, $page, $perPage);
$loans  = $result['loans'];
$totalPages = $result['pages'];
$totalLoans = $result['total'];

$pageTitle  = 'Loan Applications';
$activePage = 'loans';
require_once __DIR__ . '/includes/header.php';
?>

<div class="main-container">
    <?php require_once __DIR__ . '/includes/sidebar.php'; ?>

    <main class="content">
        <div class="page-header" style="display:flex;justify-content:space-between;align-items:center;">
            <div>
                <h1>📑 Loan Applications</h1>
                <p style="color:#94a3b8;margin-top:4px;"><?php echo $totalLoans; ?> total applications</p>
            </div>
            <a href="loan.php" class="btn-primary" style="text-decoration:none;padding:10px 20px;">+ New Application</a>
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

        <!-- Filters -->
        <div class="card" style="margin-bottom:20px;">
            <form method="GET" style="display:flex;gap:12px;align-items:flex-end;flex-wrap:wrap;">
                <div class="form-group" style="margin:0;flex:1;min-width:200px;">
                    <label style="font-size:0.85em;margin-bottom:4px;">Search</label>
                    <input type="text" name="search" value="<?php echo htmlspecialchars($searchFilter); ?>" placeholder="Search by name or loan code...">
                </div>
                <div class="form-group" style="margin:0;">
                    <label style="font-size:0.85em;margin-bottom:4px;">Status</label>
                    <select name="status">
                        <option value="">All Statuses</option>
                        <?php foreach (['Pending','Approved','Rejected','Active','Completed','Defaulted'] as $s): ?>
                            <option value="<?php echo $s; ?>" <?php echo $statusFilter === $s ? 'selected' : ''; ?>><?php echo $s; ?></option>
                        <?php endforeach; ?>
                    </select>
                </div>
                <button type="submit" class="btn-primary" style="padding:10px 20px;margin-bottom:0;">Filter</button>
                <?php if ($statusFilter || $searchFilter): ?>
                    <a href="loans_list.php" style="color:#94a3b8;text-decoration:none;padding:10px;">✕ Clear</a>
                <?php endif; ?>
            </form>
        </div>

        <!-- Loans Table -->
        <div class="card">
            <?php if (empty($loans)): ?>
                <p style="color:#64748b;padding:40px 0;text-align:center;">No loan applications found.</p>
            <?php else: ?>
                <div class="table-responsive">
                    <table class="data-table">
                        <thead>
                            <tr>
                                <th>Loan Code</th>
                                <th>Client</th>
                                <th>Type</th>
                                <th>Amount</th>
                                <th>Rate</th>
                                <th>Term</th>
                                <th>Monthly</th>
                                <th>Remaining</th>
                                <th>Status</th>
                                <th>Actions</th>
                            </tr>
                        </thead>
                        <tbody>
                            <?php foreach ($loans as $loan): ?>
                                <?php
                                $statusColors = [
                                    'Pending'   => '#fbbf24',
                                    'Approved'  => '#34d399',
                                    'Rejected'  => '#f87171',
                                    'Active'    => '#4a90d9',
                                    'Completed' => '#a78bfa',
                                    'Defaulted' => '#ef4444',
                                ];
                                $color = $statusColors[$loan['status']] ?? '#94a3b8';
                                ?>
                                <tr>
                                    <td><strong><?php echo htmlspecialchars($loan['loan_code']); ?></strong></td>
                                    <td>
                                        <?php echo htmlspecialchars($loan['client_name']); ?>
                                        <br><small style="color:#64748b;"><?php echo htmlspecialchars($loan['client_email'] ?? ''); ?></small>
                                    </td>
                                    <td style="color:#94a3b8;"><?php echo htmlspecialchars($loan['loan_type']); ?></td>
                                    <td>₱<?php echo number_format($loan['loan_amount'], 2); ?></td>
                                    <td style="color:#94a3b8;"><?php echo number_format($loan['annual_interest_rate'], 1); ?>%</td>
                                    <td><?php echo $loan['loan_term_months']; ?>mo</td>
                                    <td style="color:#4a90d9;">₱<?php echo number_format($loan['monthly_payment'], 2); ?></td>
                                    <td>
                                        <?php if (in_array($loan['status'], ['Approved', 'Active'])): ?>
                                            <span style="color:<?php echo $loan['remaining_balance'] > 0 ? '#fbbf24' : '#34d399'; ?>;">
                                                ₱<?php echo number_format(max(0, $loan['remaining_balance']), 2); ?>
                                            </span>
                                        <?php else: ?>
                                            <span style="color:#64748b;">—</span>
                                        <?php endif; ?>
                                    </td>
                                    <td>
                                        <span style="color:<?php echo $color; ?>;font-weight:500;background:<?php echo $color; ?>15;padding:3px 10px;border-radius:12px;font-size:0.85em;">
                                            <?php echo $loan['status']; ?>
                                        </span>
                                    </td>
                                    <td>
                                        <?php if ($loan['status'] === 'Pending'): ?>
                                            <div style="display:flex;gap:6px;">
                                                <form method="POST" action="actions/approve_loan.php" style="display:inline;" onsubmit="return confirm('Approve this loan application?');">
                                                    <input type="hidden" name="csrf_token" value="<?php echo htmlspecialchars($csrfToken); ?>">
                                                    <input type="hidden" name="loan_id" value="<?php echo $loan['id']; ?>">
                                                    <input type="hidden" name="action" value="approve">
                                                    <button type="submit" style="background:#34d399;color:#000;border:none;padding:5px 12px;border-radius:6px;cursor:pointer;font-size:0.85em;font-weight:600;">✓ Approve</button>
                                                </form>
                                                <form method="POST" action="actions/approve_loan.php" style="display:inline;" onsubmit="return confirm('Reject this loan application?');">
                                                    <input type="hidden" name="csrf_token" value="<?php echo htmlspecialchars($csrfToken); ?>">
                                                    <input type="hidden" name="loan_id" value="<?php echo $loan['id']; ?>">
                                                    <input type="hidden" name="action" value="reject">
                                                    <button type="submit" style="background:#f87171;color:#fff;border:none;padding:5px 12px;border-radius:6px;cursor:pointer;font-size:0.85em;font-weight:600;">✕ Reject</button>
                                                </form>
                                            </div>
                                        <?php elseif (in_array($loan['status'], ['Approved', 'Active'])): ?>
                                            <a href="loan_schedule.php?id=<?php echo $loan['id']; ?>" style="color:#4a90d9;text-decoration:none;font-size:0.85em;">📅 Schedule</a>
                                        <?php else: ?>
                                            <span style="color:#64748b;">—</span>
                                        <?php endif; ?>
                                    </td>
                                </tr>
                            <?php endforeach; ?>
                        </tbody>
                    </table>
                </div>

                <!-- Pagination -->
                <?php if ($totalPages > 1): ?>
                    <div style="display:flex;justify-content:center;gap:8px;margin-top:20px;">
                        <?php
                        $queryParams = [];
                        if ($statusFilter) $queryParams['status'] = $statusFilter;
                        if ($searchFilter) $queryParams['search'] = $searchFilter;
                        ?>
                        <?php if ($page > 1): ?>
                            <?php $queryParams['page'] = $page - 1; ?>
                            <a href="?<?php echo http_build_query($queryParams); ?>" style="padding:8px 14px;background:rgba(255,255,255,0.05);color:#e2e8f0;border-radius:6px;text-decoration:none;">← Prev</a>
                        <?php endif; ?>
                        
                        <?php for ($p = max(1, $page - 2); $p <= min($totalPages, $page + 2); $p++): ?>
                            <?php $queryParams['page'] = $p; ?>
                            <a href="?<?php echo http_build_query($queryParams); ?>" style="padding:8px 14px;background:<?php echo $p === $page ? '#4a90d9' : 'rgba(255,255,255,0.05)'; ?>;color:<?php echo $p === $page ? '#fff' : '#e2e8f0'; ?>;border-radius:6px;text-decoration:none;font-weight:<?php echo $p === $page ? '600' : '400'; ?>;">
                                <?php echo $p; ?>
                            </a>
                        <?php endfor; ?>
                        
                        <?php if ($page < $totalPages): ?>
                            <?php $queryParams['page'] = $page + 1; ?>
                            <a href="?<?php echo http_build_query($queryParams); ?>" style="padding:8px 14px;background:rgba(255,255,255,0.05);color:#e2e8f0;border-radius:6px;text-decoration:none;">Next →</a>
                        <?php endif; ?>
                    </div>
                <?php endif; ?>
            <?php endif; ?>
        </div>
    </main>
</div>

<?php require_once __DIR__ . '/includes/footer.php'; ?>
