<?php
require_once __DIR__ . '/api/AuthService.php';
require_once __DIR__ . '/api/PaymentRepository.php';

AuthService::requireAuth(['admin', 'manager']);

$stats    = PaymentRepository::getStats();
$payments = PaymentRepository::findAllPaginated(1, 50);

$pageTitle  = 'Daily Collections';
$activePage = 'collections';
require_once __DIR__ . '/includes/header.php';
?>

<div class="main-container">
    <?php require_once __DIR__ . '/includes/sidebar.php'; ?>

    <main class="content">
        <div class="page-header">
            <h1>💰 Daily Collections</h1>
            <p style="color:#94a3b8;margin-top:4px;">Overview of all payment collections</p>
        </div>

        <!-- Stats Cards -->
        <div class="stats-grid" style="grid-template-columns:repeat(3, 1fr);">
            <div class="stat-card">
                <div class="stat-icon" style="background:rgba(52,211,153,0.15);color:#34d399;">📅</div>
                <div class="stat-info">
                    <span class="stat-value">₱<?php echo number_format($stats['today_total'], 2); ?></span>
                    <span class="stat-label">Today (<?php echo $stats['today_count']; ?> payments)</span>
                </div>
            </div>
            <div class="stat-card">
                <div class="stat-icon" style="background:rgba(74,144,217,0.15);color:#4a90d9;">📆</div>
                <div class="stat-info">
                    <span class="stat-value">₱<?php echo number_format($stats['month_total'], 2); ?></span>
                    <span class="stat-label">This Month (<?php echo $stats['month_count']; ?> payments)</span>
                </div>
            </div>
            <div class="stat-card">
                <div class="stat-icon" style="background:rgba(167,139,250,0.15);color:#a78bfa;">💰</div>
                <div class="stat-info">
                    <span class="stat-value">₱<?php echo number_format($stats['all_time_total'], 2); ?></span>
                    <span class="stat-label">All Time (<?php echo $stats['all_time_count']; ?> payments)</span>
                </div>
            </div>
        </div>

        <!-- Collection History -->
        <div class="card" style="margin-top:24px;">
            <h3 class="card-title">Payment History</h3>
            <?php if (empty($payments['payments'])): ?>
                <p style="color:#64748b;padding:40px 0;text-align:center;">No payments recorded yet.</p>
            <?php else: ?>
                <div class="table-responsive" style="margin-top:12px;">
                    <table class="data-table">
                        <thead>
                            <tr>
                                <th>Payment Code</th>
                                <th>Client</th>
                                <th>Loan Code</th>
                                <th>Amount</th>
                                <th>Method</th>
                                <th>Date</th>
                                <th>Recorded By</th>
                            </tr>
                        </thead>
                        <tbody>
                            <?php foreach ($payments['payments'] as $payment): ?>
                                <tr>
                                    <td><strong><?php echo htmlspecialchars($payment['payment_code']); ?></strong></td>
                                    <td><?php echo htmlspecialchars($payment['client_name']); ?></td>
                                    <td style="color:#4a90d9;"><?php echo htmlspecialchars($payment['loan_code']); ?></td>
                                    <td style="color:#34d399;font-weight:600;">₱<?php echo number_format($payment['amount_paid'], 2); ?></td>
                                    <td style="color:#94a3b8;"><?php echo htmlspecialchars($payment['payment_method']); ?></td>
                                    <td><?php echo date('M d, Y', strtotime($payment['payment_date'])); ?></td>
                                    <td style="color:#94a3b8;"><?php echo htmlspecialchars($payment['recorded_by_name'] ?? 'Unknown'); ?></td>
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
