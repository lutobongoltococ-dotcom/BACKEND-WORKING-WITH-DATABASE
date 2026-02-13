<?php
require_once __DIR__ . '/api/AuthService.php';
require_once __DIR__ . '/api/PaymentRepository.php';

AuthService::requireAuth(['collector']);
$currentUser = AuthService::getCurrentUser();

$payments = PaymentRepository::findByCollector($currentUser['id']);
$stats    = PaymentRepository::getStats($currentUser['id']);

$pageTitle  = 'Collection History';
$activePage = 'collector_history';
require_once __DIR__ . '/includes/header.php';
?>

<div class="main-container">
    <?php require_once __DIR__ . '/includes/sidebar.php'; ?>

    <main class="content">
        <div class="page-header">
            <h1>📋 My Collection History</h1>
            <p style="color:#94a3b8;margin-top:4px;">All payments recorded by <?php echo htmlspecialchars($currentUser['full_name']); ?></p>
        </div>

        <!-- Summary Stats -->
        <div class="stats-grid" style="grid-template-columns:repeat(3, 1fr);margin-bottom:24px;">
            <div class="stat-card">
                <div class="stat-info">
                    <span class="stat-value"><?php echo count($payments); ?></span>
                    <span class="stat-label">Total Payments</span>
                </div>
            </div>
            <div class="stat-card">
                <div class="stat-info">
                    <span class="stat-value">₱<?php echo number_format($stats['month_total'], 2); ?></span>
                    <span class="stat-label">This Month</span>
                </div>
            </div>
            <div class="stat-card">
                <div class="stat-info">
                    <span class="stat-value">₱<?php echo number_format($stats['all_time_total'], 2); ?></span>
                    <span class="stat-label">All Time</span>
                </div>
            </div>
        </div>

        <div class="card">
            <?php if (empty($payments)): ?>
                <p style="color:#64748b;padding:40px 0;text-align:center;">No collections recorded yet.</p>
            <?php else: ?>
                <div class="table-responsive">
                    <table class="data-table">
                        <thead>
                            <tr>
                                <th>Payment Code</th>
                                <th>Client</th>
                                <th>Loan Code</th>
                                <th>Amount</th>
                                <th>Method</th>
                                <th>Date</th>
                                <th>Notes</th>
                            </tr>
                        </thead>
                        <tbody>
                            <?php foreach ($payments as $payment): ?>
                                <tr>
                                    <td><strong><?php echo htmlspecialchars($payment['payment_code']); ?></strong></td>
                                    <td><?php echo htmlspecialchars($payment['client_name']); ?></td>
                                    <td style="color:#4a90d9;"><?php echo htmlspecialchars($payment['loan_code']); ?></td>
                                    <td style="color:#34d399;font-weight:600;">₱<?php echo number_format($payment['amount_paid'], 2); ?></td>
                                    <td style="color:#94a3b8;"><?php echo htmlspecialchars($payment['payment_method']); ?></td>
                                    <td><?php echo date('M d, Y', strtotime($payment['payment_date'])); ?></td>
                                    <td style="color:#64748b;font-size:0.85em;max-width:150px;overflow:hidden;text-overflow:ellipsis;white-space:nowrap;">
                                        <?php echo htmlspecialchars($payment['notes'] ?? '—'); ?>
                                    </td>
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
