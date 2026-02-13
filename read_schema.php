<?php
// Temporary script to read database schema - DELETE after use
try {
    $pdo = new PDO('mysql:host=localhost;dbname=rafi_microfinance', 'rafi_user', 'secure_password_here');
    $pdo->setAttribute(PDO::ATTR_ERRMODE, PDO::ERRMODE_EXCEPTION);
    
    $tables = ['users','clients','loans','loan_amortization_schedules','payments','daily_collection_summaries','audit_logs','system_settings'];
    
    foreach ($tables as $table) {
        echo "\n=== $table ===\n";
        
        // Get CREATE TABLE statement
        $stmt = $pdo->query("SHOW CREATE TABLE `$table`");
        $row = $stmt->fetch(PDO::FETCH_ASSOC);
        echo $row['Create Table'] . "\n";
    }
    
    // Also check existing data counts
    echo "\n=== ROW COUNTS ===\n";
    foreach ($tables as $table) {
        $stmt = $pdo->query("SELECT COUNT(*) as cnt FROM `$table`");
        $row = $stmt->fetch(PDO::FETCH_ASSOC);
        echo "$table: " . $row['cnt'] . " rows\n";
    }
    
    // Check users table data
    echo "\n=== USERS DATA ===\n";
    $stmt = $pdo->query("SELECT id, username, role, full_name, email FROM users");
    while ($row = $stmt->fetch(PDO::FETCH_ASSOC)) {
        echo json_encode($row) . "\n";
    }
    
} catch (Exception $e) {
    echo "Error: " . $e->getMessage() . "\n";
}
