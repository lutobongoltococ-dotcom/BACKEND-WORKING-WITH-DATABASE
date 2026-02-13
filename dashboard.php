<?php
require_once __DIR__ . '/api/AuthService.php';
require_once __DIR__ . '/api/LoanRepository.php';
require_once __DIR__ . '/api/ClientRepository.php';
require_once __DIR__ . '/api/PaymentRepository.php';

AuthService::requireAuth(['admin', 'manager']);
$currentUser = AuthService::getCurrentUser();

// Dashboard stats
$totalLoans     = LoanRepository::countAll();
$pendingLoans   = LoanRepository::countByStatus('Pending');
$approvedLoans  = LoanRepository::countByStatus('Approved') + LoanRepository::countByStatus('Active');
$activeClients  = ClientRepository::countActive();
$collectionStats = PaymentRepository::getStats();
$recentLoans    = LoanRepository::getRecentLoans(5);

// Page setup
$pageTitle  = 'Dashboard';
$activePage = 'dashboard';
require_once __DIR__ . '/includes/header.php';
?>

<div class="main-container">
    <?php require_once __DIR__ . '/includes/sidebar.php'; ?>

    <main class="content">
        <div class="page-header">
            <h1>Dashboard</h1>
            <p style="color:#94a3b8;margin-top:4px;">Welcome back, <?php echo htmlspecialchars($currentUser['full_name']); ?></p>
        </div>

        <!-- Stats Cards -->
        <div class="stats-grid">
            <div class="stat-card">
                <div class="stat-icon" style="background:rgba(74,144,217,0.15);color:#4a90d9;">📑</div>
                <div class="stat-info">
                    <span class="stat-value"><?php echo $totalLoans; ?></span>
                    <span class="stat-label">Total Loans</span>
                </div>
            </div>
            <div class="stat-card">
                <div class="stat-icon" style="background:rgba(251,191,36,0.15);color:#fbbf24;">⏳</div>
                <div class="stat-info">
                    <span class="stat-value"><?php echo $pendingLoans; ?></span>
                    <span class="stat-label">Pending Approval</span>
                </div>
            </div>
            <div class="stat-card">
                <div class="stat-icon" style="background:rgba(52,211,153,0.15);color:#34d399;">👥</div>
                <div class="stat-info">
                    <span class="stat-value"><?php echo $activeClients; ?></span>
                    <span class="stat-label">Active Clients</span>
                </div>
            </div>
            <div class="stat-card">
                <div class="stat-icon" style="background:rgba(167,139,250,0.15);color:#a78bfa;">💰</div>
                <div class="stat-info">
                    <span class="stat-value">₱<?php echo number_format($collectionStats['all_time_total'], 2); ?></span>
                    <span class="stat-label">Total Collected</span>
                </div>
            </div>
        </div>

        <!-- Quick Actions + Pending Approvals -->
        <div class="dashboard-grid" style="display:grid;grid-template-columns:1fr 1fr;gap:20px;margin-top:24px;">
            <div class="card">
                <h3 class="card-title">Quick Actions</h3>
                <div style="display:flex;flex-direction:column;gap:10px;margin-top:12px;">
                    <a href="loan.php" class="btn-action" style="display:flex;align-items:center;gap:8px;padding:12px 16px;background:rgba(74,144,217,0.1);border:1px solid rgba(74,144,217,0.3);border-radius:8px;color:#4a90d9;text-decoration:none;transition:all 0.2s;">
                        📝 New Loan Application
                    </a>
                    <a href="loans_list.php?status=Pending" class="btn-action" style="display:flex;align-items:center;gap:8px;padding:12px 16px;background:rgba(251,191,36,0.1);border:1px solid rgba(251,191,36,0.3);border-radius:8px;color:#fbbf24;text-decoration:none;transition:all 0.2s;">
                        ⏳ Review Pending (<?php echo $pendingLoans; ?>)
                    </a>
                    <a href="client_records.php" class="btn-action" style="display:flex;align-items:center;gap:8px;padding:12px 16px;background:rgba(52,211,153,0.1);border:1px solid rgba(52,211,153,0.3);border-radius:8px;color:#34d399;text-decoration:none;transition:all 0.2s;">
                        👥 View Client Records
                    </a>
                    <a href="collection.php" class="btn-action" style="display:flex;align-items:center;gap:8px;padding:12px 16px;background:rgba(167,139,250,0.1);border:1px solid rgba(167,139,250,0.3);border-radius:8px;color:#a78bfa;text-decoration:none;transition:all 0.2s;">
                        💰 Daily Collections
                    </a>
                </div>
            </div>

            <div class="card">
                <h3 class="card-title">Collection Summary</h3>
                <div style="margin-top:12px;">
                    <div style="display:flex;justify-content:space-between;padding:12px 0;border-bottom:1px solid rgba(255,255,255,0.05);">
                        <span style="color:#94a3b8;">Today</span>
                        <span style="color:#34d399;font-weight:600;">₱<?php echo number_format($collectionStats['today_total'], 2); ?></span>
                    </div>
                    <div style="display:flex;justify-content:space-between;padding:12px 0;border-bottom:1px solid rgba(255,255,255,0.05);">
                        <span style="color:#94a3b8;">This Month</span>
                        <span style="color:#4a90d9;font-weight:600;">₱<?php echo number_format($collectionStats['month_total'], 2); ?></span>
                    </div>
                    <div style="display:flex;justify-content:space-between;padding:12px 0;">
                        <span style="color:#94a3b8;">All Time</span>
                        <span style="color:#a78bfa;font-weight:600;">₱<?php echo number_format($collectionStats['all_time_total'], 2); ?></span>
                    </div>
                </div>
            </div>
        </div>

        <!-- Recent Loan Activity -->
        <div class="card" style="margin-top:24px;">
            <h3 class="card-title">Recent Loan Activity</h3>
            <?php if (empty($recentLoans)): ?>
                <p style="color:#64748b;padding:20px 0;text-align:center;">No loan applications yet.</p>
            <?php else: ?>
                <div class="table-responsive" style="margin-top:12px;">
                    <table class="data-table">
                        <thead>
                            <tr>
                                <th>Loan Code</th>
                                <th>Client</th>
                                <th>Amount</th>
                                <th>Term</th>
                                <th>Status</th>
                                <th>Date</th>
                            </tr>
                        </thead>
                        <tbody>
                            <?php foreach ($recentLoans as $loan): ?>
                                <tr>
                                    <td><strong><?php echo htmlspecialchars($loan['loan_code']); ?></strong></td>
                                    <td><?php echo htmlspecialchars($loan['client_name']); ?></td>
                                    <td>₱<?php echo number_format($loan['loan_amount'], 2); ?></td>
                                    <td><?php echo $loan['loan_term_months']; ?> months</td>
                                    <td>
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
                                        <span style="color:<?php echo $color; ?>;font-weight:500;background:<?php echo $color; ?>15;padding:3px 10px;border-radius:12px;font-size:0.85em;">
                                            <?php echo $loan['status']; ?>
                                        </span>
                                    </td>
                                    <td style="color:#94a3b8;"><?php echo date('M d, Y', strtotime($loan['application_date'])); ?></td>
                                </tr>
                            <?php endforeach; ?>
                        </tbody>
                    </table>
                </div>
            <?php endif; ?>
        </div>
    </main>
</div>

<?php require_once __DIR__ . '/includes/footer.php'; ?>
