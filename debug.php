<?php
require_once 'backend/config.php';

echo "<h2>Teacher Evaluation System - Debug Check</h2>";

// Test database connection
$database = new Database();
$db = $database->getConnection();

if (!$db) {
    echo "<p style='color:red;'><strong>❌ DATABASE CONNECTION FAILED!</strong></p>";
    echo "<p>Please check your database credentials in <code>backend/config.php</code>.</p>";
    echo "<p>Current settings: host=localhost, db_name=web_project, username=root, password=126040275</p>";
    echo "<p>If your MySQL doesn't have a password, change the password to empty string ('').</p>";
    exit();
}

echo "<p style='color:green;'><strong>✅ Database connection successful!</strong></p>";

// Check if users table exists
try {
    $stmt = $db->query("SELECT COUNT(*) FROM users");
    $count = $stmt->fetchColumn();
    echo "<p>Users table exists with <strong>$count</strong> user(s).</p>";
} catch (PDOException $e) {
    echo "<p style='color:red;'>❌ Users table does not exist. Please run <code>backend/create_database.php</code> first.</p>";
    exit();
}

// List all users
echo "<h3>Users in Database:</h3>";
$stmt = $db->query("SELECT id, user_id, username, email, role, status FROM users");
$users = $stmt->fetchAll(PDO::FETCH_ASSOC);

if (empty($users)) {
    echo "<p style='color:orange;'>⚠️ No users found. Click 'Initialize Demo Data' on the login page first.</p>";
} else {
    echo "<table border='1' cellpadding='8' cellspacing='0'>";
    echo "<tr><th>ID</th><th>User ID</th><th>Username</th><th>Email</th><th>Role</th><th>Status</th></tr>";
    foreach ($users as $user) {
        echo "<tr>";
        echo "<td>{$user['id']}</td>";
        echo "<td>{$user['user_id']}</td>";
        echo "<td><strong>{$user['username']}</strong></td>";
        echo "<td>{$user['email']}</td>";
        echo "<td>{$user['role']}</td>";
        echo "<td>{$user['status']}</td>";
        echo "</tr>";
    }
    echo "</table>";
}

// Test password verification for admin user
echo "<h3>Password Verification Test:</h3>";
$stmt = $db->prepare("SELECT password_hash FROM users WHERE username = 'admin'");
$stmt->execute();
$admin = $stmt->fetch(PDO::FETCH_ASSOC);

if ($admin) {
    $testPassword = 'admin123';
    if (password_verify($testPassword, $admin['password_hash'])) {
        echo "<p style='color:green;'>✅ Password 'admin123' is valid for user 'admin'.</p>";
    } else {
        echo "<p style='color:red;'>❌ Password 'admin123' does NOT match for user 'admin'.</p>";
    }
} else {
    echo "<p style='color:orange;'>⚠️ Admin user not found. Please seed demo data first.</p>";
}

echo "<hr><p><a href='auth/login.php'>Go to Login Page</a></p>";
