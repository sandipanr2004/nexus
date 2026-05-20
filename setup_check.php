<?php
require_once 'config/database.php';
$db = getDB();

echo "<h3>NEXUS DB Check</h3>";

// Check admin table
$stmt = $db->query("SELECT COUNT(*) as c FROM admin");
$r = $stmt->fetch();
echo "Admin table rows: " . $r['c'] . "<br>";

if ($r['c'] == 0) {
    $hash = password_hash('admin123', PASSWORD_BCRYPT);
    $db->prepare("INSERT INTO admin (username, password_hash, email) VALUES (?, ?, ?)")
       ->execute(['admin', $hash, 'admin@energypredict.com']);
    echo "✅ Admin user inserted<br>";
}

// Check users table
$stmt = $db->query("SELECT COUNT(*) as c FROM users");
$r = $stmt->fetch();
echo "Users table rows: " . $r['c'] . "<br>";

if ($r['c'] == 0) {
    $hash = password_hash('password123', PASSWORD_BCRYPT);
    $users = [
        ['john_doe', 'john@example.com', 'user'],
        ['jane_smith', 'jane@example.com', 'user'],
        ['alex_green', 'alex@example.com', 'user'],
        ['sarah_wind', 'sarah@example.com', 'admin'],
        ['mike_solar', 'mike@example.com', 'user']
    ];
    foreach ($users as $u) {
        $db->prepare("INSERT INTO users (username, email, password_hash, role) VALUES (?, ?, ?, ?)")
           ->execute([$u[0], $u[1], $hash, $u[2]]);
    }
    echo "✅ 5 users inserted<br>";
}

// Verify admin login
$stmt = $db->prepare("SELECT password_hash FROM admin WHERE username = ?");
$stmt->execute(['admin']);
$admin = $stmt->fetch();
if ($admin) {
    echo "Admin hash exists: " . substr($admin['password_hash'], 0, 20) . "...<br>";
    echo "Verify admin123: " . (password_verify('admin123', $admin['password_hash']) ? '✅ PASS' : '❌ FAIL') . "<br>";
} else {
    echo "❌ No admin found<br>";
}

echo "<br><b>Done! <a href='index.html'>Go to login</a></b>";
