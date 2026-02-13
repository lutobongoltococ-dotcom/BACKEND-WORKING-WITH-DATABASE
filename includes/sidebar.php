<?php
/**
 * Shared Sidebar Include
 * Usage: Set $activePage before including, then include this file
 * Example:
 *   $activePage = 'dashboard';
 *   require_once 'includes/sidebar.php';
 *
 * Available $activePage values:
 *   Admin:     'dashboard', 'clients', 'loans', 'loan_form', 'collections', 'reports'
 *   Collector: 'collector_dashboard', 'collector_collections', 'collector_history'
 */

$role = $_SESSION['role'] ?? 'admin';
$activePage = $activePage ?? '';

// Define menu items based on role
if ($role === 'collector') {
    $menuItems = [
        ['page' => 'collector_dashboard',    'href' => 'collector_dashboard.php',    'icon' => '📊', 'label' => 'Dashboard'],
        ['page' => 'collector_collections',  'href' => 'collector_collections.php',  'icon' => '💰', 'label' => 'Record Collections'],
        ['page' => 'collector_history',      'href' => 'collector_history.php',      'icon' => '📋', 'label' => 'Collection History'],
    ];
} else {
    // Admin / Manager menu
    $menuItems = [
        ['page' => 'dashboard',    'href' => 'dashboard.php',      'icon' => '📊', 'label' => 'Dashboard'],
        ['page' => 'clients',      'href' => 'client_records.php', 'icon' => '👥', 'label' => 'Client Records'],
        ['page' => 'loans',        'href' => 'loans_list.php',     'icon' => '📑', 'label' => 'Loan Applications'],
        ['page' => 'loan_form',    'href' => 'loan.php',           'icon' => '📝', 'label' => 'New Loan'],
        ['page' => 'collections',  'href' => 'collection.php',     'icon' => '💰', 'label' => 'Daily Collections'],
        ['page' => 'reports',      'href' => 'reports.php',        'icon' => '📈', 'label' => 'Reports'],
    ];
}
?>
<aside class="sidebar">
    <div class="sidebar-nav">
        <?php foreach ($menuItems as $item): ?>
            <a href="<?php echo $item['href']; ?>" 
               class="sidebar-link <?php echo $activePage === $item['page'] ? 'active' : ''; ?>">
                <span class="sidebar-icon"><?php echo $item['icon']; ?></span>
                <span class="sidebar-label"><?php echo $item['label']; ?></span>
            </a>
        <?php endforeach; ?>
    </div>
</aside>
