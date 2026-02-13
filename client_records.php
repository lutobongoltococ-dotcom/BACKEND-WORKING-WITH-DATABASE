<?php
require_once __DIR__ . '/api/AuthService.php';
require_once __DIR__ . '/api/ClientRepository.php';

AuthService::requireAuth(['admin', 'manager']);

$clients = ClientRepository::findAll();

$pageTitle  = 'Client Records';
$activePage = 'clients';
require_once __DIR__ . '/includes/header.php';
?>

<div class="main-container">
    <?php require_once __DIR__ . '/includes/sidebar.php'; ?>

    <main class="content">
        <div class="page-header" style="display:flex;justify-content:space-between;align-items:center;">
            <div>
                <h1>👥 Client Records</h1>
                <p style="color:#94a3b8;margin-top:4px;"><?php echo count($clients); ?> registered clients</p>
            </div>
        </div>

        <div class="card">
            <?php if (empty($clients)): ?>
                <p style="color:#64748b;padding:40px 0;text-align:center;">No clients registered yet. Clients are automatically created when a loan application is submitted.</p>
            <?php else: ?>
                <div class="table-responsive">
                    <table class="data-table">
                        <thead>
                            <tr>
                                <th>Code</th>
                                <th>Name</th>
                                <th>Email</th>
                                <th>Phone</th>
                                <th>Total Loans</th>
                                <th>Total Paid</th>
                                <th>Remaining Balance</th>
                                <th>Status</th>
                            </tr>
                        </thead>
                        <tbody>
                            <?php foreach ($clients as $client): ?>
                                <tr>
                                    <td><strong><?php echo htmlspecialchars($client['client_code']); ?></strong></td>
                                    <td><?php echo htmlspecialchars($client['first_name'] . ' ' . $client['last_name']); ?></td>
                                    <td style="color:#94a3b8;"><?php echo htmlspecialchars($client['email'] ?? '—'); ?></td>
                                    <td style="color:#94a3b8;"><?php echo htmlspecialchars($client['phone']); ?></td>
                                    <td>₱<?php echo number_format($client['total_loan_amount'], 2); ?></td>
                                    <td style="color:#34d399;">₱<?php echo number_format($client['total_paid'], 2); ?></td>
                                    <td>
                                        <?php
                                        $remaining = max(0, $client['remaining_balance']);
                                        $color = $remaining > 0 ? '#fbbf24' : '#34d399';
                                        ?>
                                        <span style="color:<?php echo $color; ?>;font-weight:600;">
                                            ₱<?php echo number_format($remaining, 2); ?>
                                        </span>
                                    </td>
                                    <td>
                                        <?php
                                        $statusColor = $client['status'] === 'Active' ? '#34d399' : ($client['status'] === 'Suspended' ? '#f87171' : '#94a3b8');
                                        ?>
                                        <span style="color:<?php echo $statusColor; ?>;font-weight:500;background:<?php echo $statusColor; ?>15;padding:3px 10px;border-radius:12px;font-size:0.85em;">
                                            <?php echo $client['status']; ?>
                                        </span>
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
