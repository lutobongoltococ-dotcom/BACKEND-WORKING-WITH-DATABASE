<?php
/**
 * Seed Default Users
 * Run this ONCE from the browser: http://localhost/RAFI_SYSTEM/api/seed_users.php
 * Creates default admin and collector accounts with hashed passwords.
 * Safe to run multiple times — skips existing users.
 */

require_once __DIR__ . '/database.php';

$db = Database::getConnection();

$users = [
    [
        'username'      => 'admin',
        'password'      => '1234',
        'first_name'    => 'System',
        'last_name'     => 'Admin',
        'email'         => 'admin@rafi.com',
        'role'          => 'admin',
    ],
    [
        'username'      => 'collector',
        'password'      => '1234',
        'first_name'    => 'Default',
        'last_name'     => 'Collector',
        'email'         => 'collector@rafi.com',
        'role'          => 'collector',
    ],
];

echo "<h2>RAFI Microfinance — Seed Users</h2>";
echo "<pre>";

foreach ($users as $user) {
    // Check if username already exists
    $stmt = $db->prepare("SELECT id FROM users WHERE username = ?");
    $stmt->execute([$user['username']]);

    if ($stmt->fetch()) {
        // Update the password hash in case it needs updating
        $hash = password_hash($user['password'], PASSWORD_BCRYPT);
        $db->prepare("UPDATE users SET password_hash = ? WHERE username = ?")
           ->execute([$hash, $user['username']]);
        echo "✓ Updated password hash for '{$user['username']}'\n";
    } else {
        $hash = password_hash($user['password'], PASSWORD_BCRYPT);
        $db->prepare("
            INSERT INTO users (username, password_hash, first_name, last_name, email, role, is_active, created_at)
            VALUES (?, ?, ?, ?, ?, ?, 1, NOW())
        ")->execute([
            $user['username'],
            $hash,
            $user['first_name'],
            $user['last_name'],
            $user['email'],
            $user['role'],
        ]);
        echo "✓ Created user '{$user['username']}' with role '{$user['role']}'\n";
    }
}

echo "\n---\n";
echo "Default credentials:\n";
echo "  admin    / 1234\n";
echo "  collector / 1234\n";
echo "\n⚠ DELETE this file after running!\n";
echo "</pre>";
