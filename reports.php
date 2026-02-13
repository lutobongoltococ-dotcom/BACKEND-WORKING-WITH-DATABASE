<?php
require_once __DIR__ . '/api/AuthService.php';
require_once __DIR__ . '/api/LoanRepository.php';
require_once __DIR__ . '/api/PaymentRepository.php';
require_once __DIR__ . '/api/ClientRepository.php';

AuthService::requireAuth(['admin', 'manager']);

// Gather report data
$totalLoans    = LoanRepository::countAll();
$pendingLoans  = LoanRepository::countByStatus('Pending');
$approvedLoans = LoanRepository::countByStatus('Approved') + LoanRepository::countByStatus('Active');
$rejectedLoans = LoanRepository::countByStatus('Rejected');
$completedLoans = LoanRepository::countByStatus('Completed');
$activeClients = ClientRepository::countActive();
$collectionStats = PaymentRepository::getStats();
$collectorStats  = PaymentRepository::getCollectorStats();

$pageTitle  = 'Reports';
$activePage = 'reports';
require_once __DIR__ . '/includes/header.php';
?>

<div class="main-container">
    <?php require_once __DIR__ . '/includes/sidebar.php'; ?>

    <main class="content">
        <div class="page-header">
            <h1>📈 Reports & Analytics</h1>
            <p style="color:#94a3b8;margin-top:4px;">System overview and statistics</p>
        </div>

        <!-- Loan Statistics -->
        <div class="card" style="margin-bottom:20px;">
            <h3 class="card-title">Loan Statistics</h3>
            <div style="display:grid;grid-template-columns:repeat(auto-fit, minmax(180px, 1fr));gap:16px;margin-top:16px;">
                <div style="background:rgba(255,255,255,0.03);padding:16px;border-radius:8px;text-align:center;">
                    <div style="font-size:2em;font-weight:700;color:#e2e8f0;"><?php echo $totalLoans; ?></div>
                    <div style="color:#94a3b8;font-size:0.9em;">Total Applications</div>
                </div>
                <div style="background:rgba(251,191,36,0.05);padding:16px;border-radius:8px;text-align:center;">
                    <div style="font-size:2em;font-weight:700;color:#fbbf24;"><?php echo $pendingLoans; ?></div>
                    <div style="color:#94a3b8;font-size:0.9em;">Pending</div>
                </div>
                <div style="background:rgba(52,211,153,0.05);padding:16px;border-radius:8px;text-align:center;">
                    <div style="font-size:2em;font-weight:700;color:#34d399;"><?php echo $approvedLoans; ?></div>
                    <div style="color:#94a3b8;font-size:0.9em;">Active Loans</div>
                </div>
                <div style="background:rgba(248,113,113,0.05);padding:16px;border-radius:8px;text-align:center;">
                    <div style="font-size:2em;font-weight:700;color:#f87171;"><?php echo $rejectedLoans; ?></div>
                    <div style="color:#94a3b8;font-size:0.9em;">Rejected</div>
                </div>
                <div style="background:rgba(167,139,250,0.05);padding:16px;border-radius:8px;text-align:center;">
                    <div style="font-size:2em;font-weight:700;color:#a78bfa;"><?php echo $completedLoans; ?></div>
                    <div style="color:#94a3b8;font-size:0.9em;">Completed</div>
                </div>
            </div>
        </div>

        <!-- Collection Stats + Collector Performance -->
        <div style="display:grid;grid-template-columns:1fr 1fr;gap:20px;">
            <div class="card">
                <h3 class="card-title">Collection Summary</h3>
                <div style="margin-top:16px;">
                    <div style="display:flex;justify-content:space-between;padding:14px 0;border-bottom:1px solid rgba(255,255,255,0.05);">
                        <span style="color:#94a3b8;">Today's Collections</span>
                        <span style="color:#34d399;font-weight:600;font-size:1.1em;">₱<?php echo number_format($collectionStats['today_total'], 2); ?></span>
                    </div>
                    <div style="display:flex;justify-content:space-between;padding:14px 0;border-bottom:1px solid rgba(255,255,255,0.05);">
                        <span style="color:#94a3b8;">This Month</span>
                        <span style="color:#4a90d9;font-weight:600;font-size:1.1em;">₱<?php echo number_format($collectionStats['month_total'], 2); ?></span>
                    </div>
                    <div style="display:flex;justify-content:space-between;padding:14px 0;border-bottom:1px solid rgba(255,255,255,0.05);">
                        <span style="color:#94a3b8;">All Time Total</span>
                        <span style="color:#a78bfa;font-weight:600;font-size:1.1em;">₱<?php echo number_format($collectionStats['all_time_total'], 2); ?></span>
                    </div>
                    <div style="display:flex;justify-content:space-between;padding:14px 0;">
                        <span style="color:#94a3b8;">Active Clients</span>
                        <span style="color:#e2e8f0;font-weight:600;font-size:1.1em;"><?php echo $activeClients; ?></span>
                    </div>
                </div>
            </div>

            <div class="card">
                <h3 class="card-title">Collector Performance</h3>
                <?php if (empty($collectorStats)): ?>
                    <p style="color:#64748b;padding:20px 0;text-align:center;">No collection data yet.</p>
                <?php else: ?>
                    <div class="table-responsive" style="margin-top:12px;">
                        <table class="data-table">
                            <thead>
                                <tr>
                                    <th>Collector</th>
                                    <th>Payments</th>
                                    <th>Total Collected</th>
                                </tr>
                            </thead>
                            <tbody>
                                <?php foreach ($collectorStats as $cs): ?>
                                    <tr>
                                        <td><?php echo htmlspecialchars($cs['collector_full_name'] ?? $cs['collector_name']); ?></td>
                                        <td><?php echo $cs['payment_count']; ?></td>
                                        <td style="color:#34d399;font-weight:600;">₱<?php echo number_format($cs['total_collected'], 2); ?></td>
                                    </tr>
                                <?php endforeach; ?>
                            </tbody>
                        </table>
                    </div>
                <?php endif; ?>
            </div>
        </div>
    </main>
</div>

<?php require_once __DIR__ . '/includes/footer.php'; ?>
