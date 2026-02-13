<?php
require_once __DIR__ . '/api/AuthService.php';
require_once __DIR__ . '/api/PaymentRepository.php';

AuthService::requireAuth(['collector']);
$currentUser = AuthService::getCurrentUser();

$stats = PaymentRepository::getStats($currentUser['id']);

$pageTitle  = 'Collector Dashboard';
$activePage = 'collector_dashboard';
require_once __DIR__ . '/includes/header.php';
?>

<div class="main-container">
    <?php require_once __DIR__ . '/includes/sidebar.php'; ?>

    <main class="content">
        <div class="page-header">
            <h1>📊 Collector Dashboard</h1>
            <p style="color:#94a3b8;margin-top:4px;">Welcome, <?php echo htmlspecialchars($currentUser['full_name']); ?></p>
        </div>

        <!-- Stats Cards -->
        <div class="stats-grid" style="grid-template-columns:repeat(3, 1fr);">
            <div class="stat-card">
                <div class="stat-icon" style="background:rgba(52,211,153,0.15);color:#34d399;">📅</div>
                <div class="stat-info">
                    <span class="stat-value">₱<?php echo number_format($stats['today_total'], 2); ?></span>
                    <span class="stat-label">Today's Collections (<?php echo $stats['today_count']; ?>)</span>
                </div>
            </div>
            <div class="stat-card">
                <div class="stat-icon" style="background:rgba(74,144,217,0.15);color:#4a90d9;">📆</div>
                <div class="stat-info">
                    <span class="stat-value">₱<?php echo number_format($stats['month_total'], 2); ?></span>
                    <span class="stat-label">This Month (<?php echo $stats['month_count']; ?>)</span>
                </div>
            </div>
            <div class="stat-card">
                <div class="stat-icon" style="background:rgba(167,139,250,0.15);color:#a78bfa;">💰</div>
                <div class="stat-info">
                    <span class="stat-value">₱<?php echo number_format($stats['all_time_total'], 2); ?></span>
                    <span class="stat-label">All Time (<?php echo $stats['all_time_count']; ?>)</span>
                </div>
            </div>
        </div>

        <!-- Quick Actions -->
        <div class="card" style="margin-top:24px;">
            <h3 class="card-title">Quick Actions</h3>
            <div style="display:flex;gap:16px;margin-top:16px;">
                <a href="collector_collections.php" style="flex:1;display:flex;align-items:center;gap:10px;padding:16px 20px;background:rgba(52,211,153,0.1);border:1px solid rgba(52,211,153,0.3);border-radius:10px;color:#34d399;text-decoration:none;font-weight:600;transition:all 0.2s;">
                    💰 Record New Payment
                </a>
                <a href="collector_history.php" style="flex:1;display:flex;align-items:center;gap:10px;padding:16px 20px;background:rgba(74,144,217,0.1);border:1px solid rgba(74,144,217,0.3);border-radius:10px;color:#4a90d9;text-decoration:none;font-weight:600;transition:all 0.2s;">
                    📋 View My Collection History
                </a>
            </div>
        </div>
    </main>
</div>

<?php require_once __DIR__ . '/includes/footer.php'; ?>
